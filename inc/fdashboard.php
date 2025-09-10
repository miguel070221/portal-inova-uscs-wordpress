<?php
if (!defined('ABSPATH')) exit;

add_action('wp_ajax_get_dashboard_data', 'get_dashboard_data');
add_action('wp_ajax_nopriv_get_dashboard_data', 'get_dashboard_data');

if (!function_exists('get_dashboard_data')) {
    function get_dashboard_data() {
global $wpdb;

$startups_table = $wpdb->prefix . 'startups';
$etapas_table   = $wpdb->prefix . 'etapas';

// Contagem por etapa
$ideacao = $wpdb->get_var("
    SELECT COUNT(*) 
    FROM $startups_table s
    INNER JOIN $etapas_table e ON s.etapa_id = e.id
    WHERE e.nome = 'Ideação'
");

$mvp = $wpdb->get_var("
    SELECT COUNT(*) 
    FROM $startups_table s
    INNER JOIN $etapas_table e ON s.etapa_id = e.id
    WHERE e.nome = 'Validação - MVP'
");

$operacao = $wpdb->get_var("
    SELECT COUNT(*) 
    FROM $startups_table s
    INNER JOIN $etapas_table e ON s.etapa_id = e.id
    WHERE e.nome = 'Operação'
");

$escala = $wpdb->get_var("
    SELECT COUNT(*) 
    FROM $startups_table s
    INNER JOIN $etapas_table e ON s.etapa_id = e.id
    WHERE e.nome = 'Escala'
");


$total = $wpdb->get_var("
    SELECT COUNT(*) 
    FROM {$wpdb->prefix}startups
");

        wp_send_json_success([
            'ideacao'  => intval($ideacao),
            'mvp'      => intval($mvp),
            'operacao' => intval($operacao),
            'escala'   => intval($escala),
            'total'   => intval($total),
        ]);
    }
}
