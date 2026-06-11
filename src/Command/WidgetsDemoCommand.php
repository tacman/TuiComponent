<?php

declare(strict_types=1);

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Tui\Tui;
use Symfony\Component\Tui\Widget\AbstractWidget;
use Symfony\Component\Tui\Widget\ContainerWidget;
use Symfony\Component\Tui\Widget\TextWidget;
use Symfony\Component\Tui\Widget\InputWidget;
use Symfony\Component\Tui\Widget\EditorWidget;
use Symfony\Component\Tui\Widget\SelectListWidget;
use Symfony\Component\Tui\Widget\SettingsListWidget;
use Symfony\Component\Tui\Widget\SettingItem;
use Symfony\Component\Tui\Widget\MarkdownWidget;
use Symfony\Component\Tui\Widget\LoaderWidget;
use Symfony\Component\Tui\Widget\CancellableLoaderWidget;
use Symfony\Component\Tui\Widget\ProgressBarWidget;
use Symfony\Component\Tui\Style\StyleSheet;
use Symfony\Component\Tui\Style\Style;
use Symfony\Component\Tui\Style\Border;
use Symfony\Component\Tui\Style\Padding;
use Symfony\Component\Tui\Style\Direction;
use Symfony\Component\Tui\Event\SelectionChangeEvent;
use Symfony\Component\Tui\Event\SelectEvent;
use Symfony\Component\Tui\Event\InputEvent;
use Symfony\Component\Tui\Event\FocusEvent;
use Symfony\Component\Tui\Input\Keybindings;
use Symfony\Component\Tui\Input\Key;
use Revolt\EventLoop;

#[AsCommand(
    name: 'app:widgets-demo',
    description: 'Demonstrates all available widgets in the symfony/tui component (Refactored).'
)]
class WidgetsDemoCommand extends Command
{
    private const string INPUT_PLACEHOLDER = "Type something here...";
    private const string EDITOR_PLACEHOLDER = "Write your multiline text here.\n\nEnjoy the full editing capabilities!";
    private const string QUIT_ACTION = '__quit__';

    // Stateful UI Components
    private ContainerWidget $contentPane;
    private ContainerWidget $paneHolder;
    private SelectListWidget $sidebar;
    private InputWidget $inputField;
    private EditorWidget $editorField;
    private Tui $tui;
    private Keybindings $keybindings;

    // View Routing
    private array $panes = [];

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->initializeUiComponents();
        $this->bindEvents();

        $output->writeln('<info>Starting comprehensive Widgets Demo (Press Esc/Ctrl+C to quit)...</info>');

        $this->tui->run();

        $output->writeln('<info>Widgets Demo ended.</info>');
        return Command::SUCCESS;
    }

    /**
     * Bootstraps the entire UI layout.
     */
    private function initializeUiComponents(): void
    {
        // 1. Build and map the panes
        $this->panes = [
            'text'     => ['label' => 'Text & FIGlet',      'widget' => $this->buildTextPane()],
            'input'    => ['label' => 'Input Field',        'widget' => $this->buildInputPane()],
            'editor'   => ['label' => 'Editor',             'widget' => $this->buildEditorPane()],
            'settings' => ['label' => 'Settings List',      'widget' => $this->buildSettingsPane()],
            'markdown' => ['label' => 'Markdown',           'widget' => $this->buildMarkdownPane()],
            'loaders'  => ['label' => 'Loaders & Progress', 'widget' => $this->buildLoadersPane()],
        ];

        // 2. Build the Content Area
        $this->contentPane = new ContainerWidget();
        $this->contentPane->addStyleClass('content-pane')->addStyleClass('inactive-pane');
        $this->contentPane->expandVertically(true);

        // Inner holder for the active pane (swapped on tab change). The hint
        // line below it stays put because only the holder is cleared.
        $this->paneHolder = new ContainerWidget();
        $this->paneHolder->expandVertically(true);
        $this->paneHolder->add($this->panes['text']['widget']); // Set default active pane

        $hint = new TextWidget('TAB / Shift+TAB: switch focus   ·   ↑/↓ + Enter: choose menu item   ·   "Quit" to exit');
        $hint->addStyleClass('pane-hint');

        $this->contentPane->add($this->paneHolder)->add($hint);

        // 3. Build the Sidebar
        $sidebarItems = array_map(
            fn(string $key, array $data) => ['value' => $key, 'label' => $data['label']],
            array_keys($this->panes),
            $this->panes
        );
        $sidebarItems[] = ['value' => self::QUIT_ACTION, 'label' => 'Quit'];
        $this->sidebar = new SelectListWidget(items: $sidebarItems, maxVisible: 10);
        $this->sidebar->addStyleClass('sidebar')->addStyleClass('active-pane');

        // 4. Build Main Layout
        $mainLayout = new ContainerWidget();
        $mainLayout->setStyle(new Style(direction: Direction::Horizontal, gap: 2));
        $mainLayout->add($this->sidebar)->add($this->contentPane);

        // 5. Initialize TUI Engine
        $this->keybindings = new Keybindings([
            'focus_next' => [Key::TAB],
            'focus_previous' => ['shift+tab'],
        ]);
        $this->tui = new Tui(styleSheet: $this->buildStyleSheet(), keybindings: $this->keybindings);
        $this->tui->add($mainLayout);
    }

    /**
     * Wires all event listeners for the application.
     */
    private function bindEvents(): void
    {
        // Tab Navigation
        $this->sidebar->onSelectionChange(function (SelectionChangeEvent $event) {
            $value = $event->getValue();
            if (isset($this->panes[$value])) {
                $this->paneHolder->clear();
                $this->paneHolder->add($this->panes[$value]['widget']);
            }
        });

        // Quit via the menu: pressing Enter on the "Quit" item.
        $this->sidebar->onSelect(function (SelectEvent $event) {
            if (self::QUIT_ACTION === $event->getValue()) {
                $this->tui->stop();
            }
        });

        // App Exit (Esc / Ctrl+C)
        $this->sidebar->onCancel(fn() => $this->tui->stop());

        // Global Keybindings Workaround
        $this->tui->addListener(function (InputEvent $event) {
            $data = $event->getData();

            if ($this->keybindings->matches($data, 'focus_next')) {
                $this->tui->getFocusManager()->focusNext();
                $event->stopPropagation();
            } elseif ($this->keybindings->matches($data, 'focus_previous')) {
                $this->tui->getFocusManager()->focusPrevious();
                $event->stopPropagation();
            }
        });
        // Visual Focus and Placeholders
        $this->tui->addListener(function (FocusEvent $event) {
            $this->handleVisualFocus($event->getTarget());
            $this->handlePlaceholders($event->getTarget(), $event->getPrevious());
        });
    }

    /**
     * Toggles the active/inactive pane border styles based on focus.
     */
    private function handleVisualFocus(AbstractWidget $target): void
    {
        if ($target === $this->sidebar) {
            $this->sidebar->removeStyleClass('inactive-pane')->addStyleClass('active-pane');
            $this->contentPane->removeStyleClass('active-pane')->addStyleClass('inactive-pane');
        } else {
            $this->sidebar->removeStyleClass('active-pane')->addStyleClass('inactive-pane');
            $this->contentPane->removeStyleClass('inactive-pane')->addStyleClass('active-pane');
        }
    }

    /**
     * Manages simulated placeholder text for input fields.
     */
    private function handlePlaceholders(AbstractWidget $target, ?AbstractWidget $previous): void
    {
        // InputField logic
        if ($target === $this->inputField && $this->inputField->getValue() === self::INPUT_PLACEHOLDER) {
            $this->inputField->setValue("");
        } elseif ($previous === $this->inputField && $this->inputField->getValue() === "") {
            $this->inputField->setValue(self::INPUT_PLACEHOLDER);
        }

        // EditorField logic
        if ($target === $this->editorField && $this->editorField->getText() === self::EDITOR_PLACEHOLDER) {
            $this->editorField->setText("");
        } elseif ($previous === $this->editorField && $this->editorField->getText() === "") {
            $this->editorField->setText(self::EDITOR_PLACEHOLDER);
        }
    }

    private function buildStyleSheet(): StyleSheet
    {
        $stylesheet = new StyleSheet();

        $stylesheet->addRule('.sidebar', new Style(padding: Padding::all(1)));
        $stylesheet->addRule('.content-pane', new Style(padding: Padding::all(1)));
        $stylesheet->addRule('.active-pane', new Style(border: Border::all(1, 'rounded', 'cyan')));
        $stylesheet->addRule('.inactive-pane', new Style(border: Border::all(1, 'rounded', 'gray')));
        $stylesheet->addRule(ProgressBarWidget::class.'::bar-fill', new Style(color: 'cyan'));
        $stylesheet->addRule('.pane-hint', new Style(color: 'gray', dim: true));

        return $stylesheet;
    }

    /**
     * DRY Helper: Creates a standard vertical layout container.
     */
    private function createVerticalContainer(): ContainerWidget
    {
        $container = new ContainerWidget();
        $container->setStyle(new Style(direction: Direction::Vertical, gap: 1));
        return $container;
    }

    // --- Pane Builders ---

    private function buildTextPane(): ContainerWidget
    {
        $container = $this->createVerticalContainer();

        $banner = new TextWidget('symfony/tui');
        $banner->setStyle(new Style(color: 'blue', font: 'slant'));

        $label = new TextWidget("TextWidget supports regular labels, headings, and even FIGlet ASCII art banners (like the one above) via the Style system.");

        return $container->add($banner)->add($label);
    }

    private function buildInputPane(): ContainerWidget
    {
        $container = $this->createVerticalContainer();

        $this->inputField = new InputWidget();
        $this->inputField->setValue(self::INPUT_PLACEHOLDER);
        $this->inputField->setStyle(new Style(border: Border::all(1, 'rounded', 'green')));

        return $container->add(new TextWidget("Single-line text field:"))->add($this->inputField);
    }

    private function buildEditorPane(): ContainerWidget
    {
        $container = $this->createVerticalContainer();

        $this->editorField = new EditorWidget();
        $this->editorField->setText(self::EDITOR_PLACEHOLDER);
        $this->editorField->setStyle(new Style(border: Border::all(1, 'rounded', 'yellow')));
        $this->editorField->expandVertically(true);

        return $container->add(new TextWidget("Multi-line text editor:"))->add($this->editorField);
    }

    private function buildSettingsPane(): ContainerWidget
    {
        $container = $this->createVerticalContainer();

        $settingItems = [
            new SettingItem(id: 'theme', label: 'Theme', currentValue: 'Dark', description: 'Application visual theme.', values: ['Dark', 'Light', 'System']),
            new SettingItem(id: 'notifications', label: 'Notifications', currentValue: 'Enabled', description: 'Toggle alerts.', values: ['Enabled', 'Disabled']),
            new SettingItem(id: 'telemetry', label: 'Telemetry', currentValue: 'Opt-out', description: 'Share usage statistics.', values: ['Opt-in', 'Opt-out']),
        ];

        return $container
            ->add(new TextWidget("SettingsListWidget: Preference panels with value cycling."))
            ->add(new SettingsListWidget($settingItems, 10));
    }

    private function buildMarkdownPane(): ContainerWidget
    {
        $container = $this->createVerticalContainer();
        $mdText = "# MarkdownWidget\n\nSupports **CommonMark** with syntax highlighting!\n\n```php\n// Look at this code\necho 'Hello TUI!';\n```\n\n- Lists are supported too.";

        return $container->add(new MarkdownWidget($mdText));
    }

    private function buildLoadersPane(): ContainerWidget
    {
        $container = $this->createVerticalContainer();

        $loader = new LoaderWidget('Booting system...');
        $cancellableLoader = new CancellableLoaderWidget('Downloading updates...');

        $progressBar = new ProgressBarWidget(100);
        $progressBar->setBarCharacter('━')->setEmptyBarCharacter('─')->setProgressCharacter('╸');
        $progressBar->start();

        EventLoop::repeat(0.1, function() use ($progressBar, $loader, $cancellableLoader) {
            $progressBar->getProgress() < 100 ? $progressBar->advance(1) : $progressBar->setProgress(0);

            $percent = $progressBar->getProgress();
            $loader->setMessage("Booting system... {$percent}%");
            $cancellableLoader->setMessage("Downloading updates... {$percent}%");
        });

        return $container
            ->add(new TextWidget("LoaderWidget, CancellableLoaderWidget & ProgressBarWidget"))
            ->add($loader)
            ->add($cancellableLoader)
            ->add($progressBar);
    }
}
