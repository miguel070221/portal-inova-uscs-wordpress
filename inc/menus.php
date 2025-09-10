<?php
/**
 * Registro de menus
 */
function tema_registrar_menus() {
    register_nav_menu('menu-topo', 'Menu Principal do Topo');
}
add_action('after_setup_theme', 'tema_registrar_menus');


if (!function_exists('add_submenu_toggles')) {
  function add_submenu_toggles($menu) {
    return preg_replace_callback(
      '/<li([^>]*)>\s*(<a[^>]*>.*?<\/a>)(\s*<ul class="sub-menu">)?/s',
      function ($matches) {
        $li = '<li' . $matches[1] . '>';
        $a = $matches[2];
        $submenuToggle = '<span class="submenu-toggle" role="button" tabindex="0">&#9660;</span>';

        // Se tiver submenu
        if (!empty($matches[3])) {
          return $li . '<div class="menu-item-wrapper">' . $a . $submenuToggle . '</div>' . $matches[3];
        } else {
          return $li . $a;
        }
      },
      $menu
    );
  }
  add_filter('wp_nav_menu', 'add_submenu_toggles');
}