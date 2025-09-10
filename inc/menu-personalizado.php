<?php
/**
 * Filtros de personalização do menu
 */
function remover_inicio_do_menu($items, $args) {
    if ($args->theme_location == 'menu-topo') {
        foreach ($items as $key => $item) {
            if (trim($item->title) === 'Inicio') {
                unset($items[$key]);
            }
        }
    }
    return $items;
}
add_filter('wp_nav_menu_objects', 'remover_inicio_do_menu', 10, 2);



function ocultar_itens_menu_por_titulo($items, $args) {
    $titulos_para_ocultar = ['publico', 'privada','sobre-nos'];
    foreach ($items as $key => $item) {
        if (in_array($item->title, $titulos_para_ocultar)) {
            unset($items[$key]);
        }
    }
    return $items;
}
add_filter('wp_nav_menu_objects', 'ocultar_itens_menu_por_titulo', 10, 2);

