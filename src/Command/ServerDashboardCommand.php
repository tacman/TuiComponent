<?php

declare(strict_types=1);

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Tui\Tui;
use Symfony\Component\Tui\Widget\ContainerWidget;
use Symfony\Component\Tui\Widget\TextWidget;
use Symfony\Component\Tui\Widget\SelectListWidget;
use Symfony\Component\Tui\Style\Direction;
use Symfony\Component\Tui\Style\Padding;
use Symfony\Component\Tui\Style\StyleSheet;
use Symfony\Component\Tui\Style\Style;
use Symfony\Component\Tui\Style\Border;
use Symfony\Component\Tui\Event\CancelEvent;
use Symfony\Component\Tui\Event\SelectEvent;

#[AsCommand(
    name: 'app:server-dashboard',
    description: 'Launches the interactive server management TUI.'
)]
class ServerDashboardCommand extends Command
{
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // 1. Initialize the Stylesheet
        $stylesheet = new StyleSheet();
        
        // Define universal container styles
        $stylesheet->addRule('.dashboard-container', new Style(
            padding: Padding::all(2),
            border: Border::all(1, 'double', 'blue')
        ));

        // 2. Build the Header Widget
        $header = new TextWidget('Server Status Dashboard');
        // Utilizing Tailwind-like utility classes bundled in the TUI component
        $header->addStyleClass('font-big text-cyan-400 bold mb-2');

        // 3. Build the Interactive List Widget
        $serverList = new SelectListWidget(
            items: [
                ['value' => 'srv-01', 'label' => 'Web Server 01', 'description' => 'Healthy - 20ms ping'],
                ['value' => 'srv-02', 'label' => 'Database Primary', 'description' => 'Warning - 80% CPU'],
                ['value' => 'srv-03', 'label' => 'Worker Node', 'description' => 'Healthy - Idle'],
            ],
            maxVisible: 10
        );

        // 4. Handle State and Events
        // The TUI component leverages the Symfony EventDispatcher natively
        $serverList->on(SelectEvent::class, function (SelectEvent $event) use ($header) {
            // Because of the retained mode, changing the text automatically triggers a redraw
            $header->setText(sprintf('Monitoring: %s', $event->getValue()));
            $header->addStyleClass('text-emerald-500'); 
        });

        // 5. Compose the Layout Tree
        $container = new ContainerWidget();
        $container->add($header);
        $container->add($serverList);
        $container->setStyle(new Style(direction: Direction::Vertical));
        $container->addStyleClass('dashboard-container');

        // 6. Boot the TUI Engine
        $tui = new Tui($stylesheet);
        $tui->add($container);
        
        $serverList->on(CancelEvent::class, function () use ($tui) {
            $tui->stop();
        });
        
        // This takes over the terminal. 
        // Fibers will manage concurrent background tasks while listening for keystrokes.
        $tui->run();

        // Once the user exits the TUI (e.g., via Ctrl+C or a QuitEvent), control is returned.
        $output->writeln('<info>Dashboard session ended successfully.</info>');

        return Command::SUCCESS;
    }
}
