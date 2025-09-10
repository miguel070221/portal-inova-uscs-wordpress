<?php
/**
 * Inclusão de scripts e estilos
 */
function meu_tema_enqueue_scripts() {
    wp_enqueue_style('meu-tema-style', get_stylesheet_uri());
    wp_enqueue_style('menu-transitions', get_template_directory_uri() . '', array(), null);
    wp_enqueue_style('swiper-css', 'https://unpkg.com/swiper/swiper-bundle.min.css', array(), null);
    wp_enqueue_style('fontawesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css', array(), null);

    wp_enqueue_script('swiper-js', 'https://unpkg.com/swiper/swiper-bundle.min.js', array(), null, true);
    wp_enqueue_script('meu-tema-scripts', get_template_directory_uri() . '/assets/js/script.js', array('swiper-js'), null, true);
}
add_action('wp_enqueue_scripts', 'meu_tema_enqueue_scripts');
