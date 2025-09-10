<?php

// =============================
// Inclusões principais do tema
// =============================
require_once get_template_directory() . '/inc/menus.php';
require_once get_template_directory() . '/inc/scripts.php';
require_once get_template_directory() . '/inc/login-redirect.php';
require_once get_template_directory() . '/inc/admin-bar.php';
require_once get_template_directory() . '/inc/menu-personalizado.php';
require_once get_template_directory() . '/inc/editor.php';
require_once get_template_directory() . '/inc/restricoes.php';




// =============================
// Inclusão dos módulos AJAX separados
// =============================
require_once get_template_directory() . '/inc/fmentores.php';
require_once get_template_directory() . '/inc/fstartups.php';
require_once get_template_directory() . '/inc/fincubados.php';
require_once get_template_directory() . '/inc/fetapas.php';
require_once get_template_directory() . '/inc/fdashboard.php';
require_once get_template_directory() . '/inc/facl.php';




// =============================
// Desativa emojis (Twemoji)
// =============================
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
remove_filter('the_content_feed', 'wp_staticize_emoji');
remove_filter('comment_text_rss', 'wp_staticize_emoji');
remove_filter('wp_mail', 'wp_staticize_emoji_for_email');

// =============================
// Suporte ao editor Gutenberg
// =============================
add_theme_support('editor-color-palette', [
  ['name' => __('Primária', 'inovauscs'),   'slug' => 'primaria',   'color' => '#1e3a8a'],
  ['name' => __('Secundária', 'inovauscs'), 'slug' => 'secundaria', 'color' => '#005177'],
  ['name' => __('Branco', 'inovauscs'),     'slug' => 'claro',      'color' => '#ffffff'],
]);

add_theme_support('editor-font-sizes', [
  ['name' => __('Pequeno', 'inovauscs'), 'size' => 14, 'slug' => 'pequeno'],
  ['name' => __('Médio',   'inovauscs'), 'size' => 18, 'slug' => 'medio'],
  ['name' => __('Grande',  'inovauscs'), 'size' => 24, 'slug' => 'grande'],
]);

add_theme_support('editor-styles');
add_editor_style('assets/css/editor.css');

// =============================
// AJAX: Sugestão de busca por páginas
// =============================
function ajax_search_enqueue_script() {
  wp_localize_script('meu-tema-scripts', 'ajaxSearch', [
    'ajax_url' => admin_url('admin-ajax.php')
  ]);
}
add_action('wp_enqueue_scripts', 'ajax_search_enqueue_script');

function ajax_search_suggestions() {
  $term = sanitize_text_field($_GET['term']);
  $args = [
    's' => $term,
    'post_type' => 'page',
    'post_status' => 'publish',
    'posts_per_page' => 5
  ];

  $query = new WP_Query($args);
  $results = [];

  if ($query->have_posts()) {
    while ($query->have_posts()) {
      $query->the_post();
      $results[] = [
        'title' => get_the_title(),
        'link'  => get_permalink()
      ];
    }
  }

  wp_reset_postdata();
  wp_send_json($results);
}
add_action('wp_ajax_ajax_search_suggestions', 'ajax_search_suggestions');
add_action('wp_ajax_nopriv_ajax_search_suggestions', 'ajax_search_suggestions');

// =============================
// Filtro: Bloqueia login sem verificação de e-mail
// =============================
add_filter('authenticate', function ($user, $username, $password) {
  if (is_wp_error($user) || !is_object($user)) return $user;

  $verificado = get_user_meta($user->ID, 'email_verificado', true);
  if (!$verificado) {
    $login = $user->user_login;
    $reenviar = esc_url(home_url('/reenviar-verificacao/?user=' . urlencode($login)));
    return new WP_Error('email_nao_verificado', __(
      '⚠️ Você precisa confirmar seu e-mail antes de acessar.<br><br>' .
      '🔄 <a href="' . $reenviar . '">Reenviar código</a><br>'
    ));
  }

  return $user;
}, 30, 3);


// =============================
// Enqueue scripts para a página de startups
// =============================
function startups_enqueue_scripts() {
  wp_enqueue_script('startups-js', get_template_directory_uri() . '/assets/js/startups.js', ['jquery'], null, true);
 wp_localize_script('startups-js', 'startups_ajax', [
  'ajax_url' => admin_url('admin-ajax.php')
]);

}
add_action('wp_enqueue_scripts', 'startups_enqueue_scripts');

// =============================
// Enqueue scripts para a página de mentores
// =============================
function mentores_enqueue_scripts() {
  wp_enqueue_script('mentores-js', get_template_directory_uri() . '/assets/js/mentores.js', ['jquery'], null, true);
  wp_localize_script('mentores-js', 'ajaxurl', admin_url('admin-ajax.php'));
}
add_action('wp_enqueue_scripts', 'mentores_enqueue_scripts');


// Enfileirar incubados.js somente na page-incubados.php
function incubados_enqueue_scripts() {
  wp_enqueue_script('incubados-js', get_template_directory_uri() . '/assets/js/incubados.js', ['jquery'], null, true);
  wp_localize_script('incubados-js', 'ajaxurl', admin_url('admin-ajax.php'));
}
add_action('wp_enqueue_scripts', 'incubados_enqueue_scripts');

add_action('rest_api_init', function () {
    register_rest_route('inovauscs/v1', '/etapas', [
        'methods' => 'GET',
        'callback' => function() {
            global $wpdb;

            // DEBUG: mostrar tabela completa
            $table_name = $wpdb->prefix . 'etapas';
            
            if($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name){
                return ['erro' => 'Tabela não encontrada: '.$table_name];
            }

            $results = $wpdb->get_results("SELECT * FROM $table_name", ARRAY_A);

            if(empty($results)){
                return ['aviso' => 'Tabela vazia'];
            }

            return $results;
        },
        'permission_callback' => '__return_true',
    ]);
});

function inovauscs_dashboard_scripts() {
    // Carregar jQuery e dashboard.js
    wp_enqueue_script(
        'dashboard-js',
        get_template_directory_uri() . '/assets/js/dashboard.js',
        array('jquery'),
        '1.0',
        true
    );

    // Passar a URL do AJAX para o JS
    wp_localize_script('dashboard-js', 'ajax_obj', array(
        'ajax_url' => admin_url('admin-ajax.php')
    ));
}
add_action('wp_enqueue_scripts', 'inovauscs_dashboard_scripts');


