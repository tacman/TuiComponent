# Symfony TUI Component Examples

This repository contains a bleeding-edge example project demonstrating the capabilities of the experimental `symfony/tui` component.

The `symfony/tui` component shifts PHP CLI development from an **immediate mode** (manually redrawing lines) to a **retained mode** architecture. It is built on top of PHP Fibers and the Revolt event loop, enabling a fully concurrent, non-blocking terminal UI.

## Requirements

*   **PHP 8.4+** (required for Fibers and modern language features)
*   **Composer**

No database or web server is needed — this is a console-only application (see [Architecture](#architecture)).

## Installation

`symfony/tui` is now a released component, so installation is just a normal Composer install — no path repositories or experimental branches required.

1.  **Clone the repository:**
    ```bash
    git clone https://github.com/mattleads/TuiComponent.git
    cd TuiComponent
    ```

2.  **Install dependencies:**
    ```bash
    composer install
    ```

3.  **Run a demo:**
    ```bash
    php bin/console app:widgets-demo
    ```

## Architecture

This project is an **HTTP-less Symfony application** (a feature introduced in Symfony 8.1). It has no `framework-bundle`, no `http-kernel`, and no routing — only what a console app needs:

*   `Kernel` extends `Symfony\Component\DependencyInjection\Kernel\AbstractKernel` (not `HttpKernel\Kernel`).
*   `config/bundles.php` registers only `Symfony\Component\Console\ConsoleBundle`.
*   Services are wired in PHP (`config/services.php`), so `symfony/yaml` isn't needed either.

The result is a tiny dependency footprint focused on the TUI itself.

## Included Demonstrations

### 1. The Server Dashboard (`app:server-dashboard`)

A simple, reactive list widget demonstrating state changes and event listeners.

```bash
php bin/console app:server-dashboard
```

**Features Demonstrated:**
*   `SelectListWidget` initialization and configuration.
*   Listening to `SelectEvent` to update a `TextWidget` header reactively.
*   Using `Padding` and `Border` objects in the `StyleSheet`.
*   Handling `CancelEvent` (pressing `Esc` or `Ctrl+C`) to exit the TUI gracefully.

### 2. Comprehensive Widgets Demo (`app:widgets-demo`)

A fully-featured demo simulating a tabbed interface (using a sidebar) to showcase every available widget in the component.

```bash
php bin/console app:widgets-demo
```

**Controls:** use **`↑`/`↓`** to move through the sidebar menu, **`TAB` / `Shift+TAB`** to move focus between the sidebar and the active pane (e.g. into and out of the input/editor fields), and select **`Quit`** (or press `Esc`) to exit. A hint line at the bottom of the right pane repeats these keys.

**Features Demonstrated:**

#### Navigation & Focus Management
*   Simulated vertical tabs using a `SelectListWidget` bound to a `ContainerWidget`'s `SelectionChangeEvent`.
*   Custom **`TAB`** and **`Shift+TAB`** keybindings for navigating between focusable widgets (overriding the default `F6`).
*   A dedicated **`Quit`** menu item (handled via `onSelect`) so exiting isn't a guess.
*   Dynamic styling based on `FocusEvent` (e.g., highlighting the active window pane cyan).

#### Available Widgets
1.  **TextWidget & FIGlet:** Demonstrates rendering standard text and large ASCII art banners using bundled FIGlet fonts (e.g., `font: 'slant'`).
2.  **InputWidget:** A single-line text field. Includes custom logic to hide/restore placeholder text on focus/blur.
3.  **EditorWidget:** A fully functional multi-line text editor with word wrap, kill-ring, and scrolling.
4.  **SettingsListWidget:** A preference panel allowing users to cycle through predefined values (e.g., Theme: Dark/Light).
5.  **MarkdownWidget:** Renders CommonMark markdown with full syntax highlighting (requires `league/commonmark` and `tempest/highlight`).
6.  **Loaders & ProgressBarWidget:** Demonstrates background operations running concurrently via the Revolt `EventLoop`. Includes custom styling for the progress bar to differentiate filled/empty states.
