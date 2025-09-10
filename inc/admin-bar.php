<?php
/**
 * Ocultar barra e painel para assinantes
 */
function bloquear_painel_para_assinantes() {
    if (
        is_admin() &&
        !current_user_can('edit_posts') &&
        !(defined('DOING_AJAX') && DOING_AJAX)
    ) {
        wp_redirect(home_url());
        exit;
    }
}
add_action('admin_init', 'bloquear_painel_para_assinantes');

function ocultar_admin_bar_para_assinantes() {
    if (!current_user_can('edit_posts')) {
        show_admin_bar(false);
    }
}
add_action('after_setup_theme', 'ocultar_admin_bar_para_assinantes');
