# Tekto Elementor Widgets

WordPress plugin that adds custom Elementor widgets under the **Tekto** category.

## Structure

- `tekto-elementor-widgets.php` - plugin bootstrap
- `includes/class-plugin.php` - registers category, assets and widgets
- `widgets/` - one class per widget
- `assets/` - CSS/JS

## Adding a widget

1. Create `widgets/class-<name>-widget.php` extending `Elementor\Widget_Base`.
2. Require and register it in `Plugin::register_widgets()`.
