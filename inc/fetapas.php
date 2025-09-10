<?php
// inc/fetapas.php
if ( ! defined( 'ABSPATH' ) ) exit;
// =========================
// SISTEMA DE LOG DE ALTERAÇÕES
// =========================

// Cria tabela de logs na ativação do tema
function iu_criar_tabela_logs_etapas() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'etapas_logs';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        startup_id BIGINT(20) UNSIGNED NULL,
        usuario VARCHAR(255) NOT NULL,
        acao TEXT NOT NULL,
        data DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) $charset_collate;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);
}
add_action('after_switch_theme', 'iu_criar_tabela_logs_etapas');

// Função para registrar log
function iu_registrar_log_etapa($startup_id, $acao) {
    if ( ! current_user_can('administrator') ) return; // Apenas admins registram
    $current_user = wp_get_current_user();
    $usuario = $current_user->display_name ?: $current_user->user_login;

    global $wpdb;
    $table_name = $wpdb->prefix . 'etapas_logs';
    $wpdb->insert($table_name, [
        'startup_id' => $startup_id,
        'usuario'    => $usuario,
        'acao'       => $acao,
        'data'       => current_time('mysql')
    ]);
}


// ---------------------
// Endpoints AJAX
// ---------------------

add_action('wp_ajax_iu_listar_etapas', 'iu_listar_etapas');
add_action('wp_ajax_nopriv_iu_listar_etapas', 'iu_listar_etapas');
function iu_listar_etapas() {
  global $wpdb;
  $table = $wpdb->prefix . 'etapas';
  $etapas = $wpdb->get_results("SELECT * FROM {$table} ORDER BY ordem ASC");
  wp_send_json_success($etapas);
}

add_action('wp_ajax_iu_listar_startups', 'iu_listar_startups');
add_action('wp_ajax_nopriv_iu_listar_startups', 'iu_listar_startups');
function iu_listar_startups() {
  global $wpdb;
  $table = $wpdb->prefix . 'startups';
  $startups = $wpdb->get_results("SELECT id, nome, etapa_id, email, telefone FROM {$table} ORDER BY nome ASC");
  wp_send_json_success($startups);
}

// Mover startup (drag & drop)
add_action('wp_ajax_iu_mover_startup', 'iu_mover_startup');
function iu_mover_startup() {
  if (!isset($_POST['startup_id']) || !isset($_POST['nova_etapa_id'])) {
    wp_send_json_error('Parâmetros ausentes.');
  }

  global $wpdb;
  $table = $wpdb->prefix . 'startups';
  $startup_id = intval($_POST['startup_id']);
  $nova_etapa_id = intval($_POST['nova_etapa_id']);

  $ok = $wpdb->update($table, ['etapa_id' => $nova_etapa_id], ['id' => $startup_id], ['%d'], ['%d']);
  if ($ok === false) wp_send_json_error('Erro ao atualizar etapa.');

  // ---------- Log da alteração ----------
  iu_registrar_log_etapa($startup_id, $nova_etapa_id, 'Movido via drag & drop');

  wp_send_json_success();
    iu_registrar_log_etapa($startup_id, "Moveu startup para etapa ID {$nova_etapa_id}");
}

// Atualizar etapa por select (Adicionar cartão)
add_action('wp_ajax_iu_atualizar_etapa_startup', 'iu_atualizar_etapa_startup');
function iu_atualizar_etapa_startup() {
  if (!isset($_POST['startup_id']) || !array_key_exists('nova_etapa_id', $_POST)) {
    wp_send_json_error('Parâmetros ausentes.');
  }

  global $wpdb;
  $table = $wpdb->prefix . 'startups';
  $startup_id = intval($_POST['startup_id']);
  $nova_etapa_id = ($_POST['nova_etapa_id'] === '' ? null : intval($_POST['nova_etapa_id']));

  $ok = $wpdb->update($table, ['etapa_id' => $nova_etapa_id], ['id' => $startup_id], ['%d'], ['%d']);
  if ($ok === false) wp_send_json_error('Erro ao atualizar etapa.');

  // ---------- Log da alteração ----------
  $acao = is_null($nova_etapa_id) ? 'Removido da etapa' : 'Movido para nova etapa';
  iu_registrar_log_etapa($startup_id, $nova_etapa_id, $acao);

  wp_send_json_success();
    iu_registrar_log_etapa($startup_id, $nova_etapa_id ? "Atribuiu startup à etapa ID {$nova_etapa_id}" : "Removeu startup da etapa");
}

// Adicionar etapa (admin)
add_action('wp_ajax_iu_adicionar_etapa', 'iu_adicionar_etapa');
function iu_adicionar_etapa() {
  if (!isset($_POST['nome'])) wp_send_json_error('Nome ausente');

  global $wpdb;
  $table = $wpdb->prefix . 'etapas';
  $nome = sanitize_text_field($_POST['nome']);
  $ordem = isset($_POST['ordem']) ? intval($_POST['ordem']) : 0;
  $wpdb->insert($table, ['nome' => $nome, 'ordem' => $ordem]);
  wp_send_json_success(['id' => $wpdb->insert_id]);
    iu_registrar_log_etapa(null, "Adicionou a etapa '{$nome}'");
}

// Renomear etapa (admin)
add_action('wp_ajax_iu_renomear_etapa', 'iu_renomear_etapa');
function iu_renomear_etapa() {
  if (!isset($_POST['id']) || !isset($_POST['nome'])) wp_send_json_error('Parâmetros ausentes');

  global $wpdb;
  $table = $wpdb->prefix . 'etapas';
  $id = intval($_POST['id']);
  $nome = sanitize_text_field($_POST['nome']);
  $wpdb->update($table, ['nome' => $nome], ['id' => $id], ['%s'], ['%d']);
  wp_send_json_success();
    iu_registrar_log_etapa(null, "Renomeou etapa ID {$id} para '{$nome}'");
}

// Remover etapa (admin)
add_action('wp_ajax_iu_remover_etapa', 'iu_remover_etapa');
function iu_remover_etapa() {
  if (!isset($_POST['id'])) wp_send_json_error('ID ausente');

  global $wpdb;
  $table_etapas = $wpdb->prefix . 'etapas';
  $table_startups = $wpdb->prefix . 'startups';
  $id = intval($_POST['id']);

  $count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table_startups} WHERE etapa_id = %d", $id));
  if (intval($count) > 0) wp_send_json_error('Existe(m) startup(s) vinculada(s) a esta etapa. Remova ou mova-as antes.');

  $wpdb->delete($table_etapas, ['id' => $id]);
  wp_send_json_success();
    iu_registrar_log_etapa(null, "Removeu a etapa ID {$id}");
}

// ---------------------
// Enqueue scripts e estilos
// ---------------------
add_action('wp_enqueue_scripts', 'iu_enqueue_etapas_assets');
function iu_enqueue_etapas_assets() {
  if ( ! is_page_template('page-etapas.php') && ! is_page('etapas') ) return;

  wp_enqueue_style('iu-etapas-css', get_template_directory_uri() . '/assets/css/etapas.css', [], '1.0');
  wp_enqueue_script('sortable-js', 'https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.0/Sortable.min.js', [], '1.15.0', true);
  wp_enqueue_script('iu-etapas-js', get_template_directory_uri() . '/assets/js/etapas.js', ['jquery','sortable-js'], '1.0', true);

  wp_localize_script('iu-etapas-js', 'iu_etapas_vars', [
    'ajax_url' => admin_url('admin-ajax.php'),
    'is_admin' => current_user_can('administrator') ? 1 : 0,
    'nonce' => wp_create_nonce('iu_etapas_nonce')
  ]);
}

// get_startup - retorna detalhes para o modal
add_action('wp_ajax_get_startup', 'iu_get_startup');
add_action('wp_ajax_nopriv_get_startup', 'iu_get_startup');
add_action('wp_ajax_iu_get_startup', 'iu_get_startup');
add_action('wp_ajax_nopriv_iu_get_startup', 'iu_get_startup');

function iu_get_startup() {
  if (!isset($_POST['id'])) wp_send_json_error('ID ausente');

  global $wpdb;
  $id = intval($_POST['id']);
  $table = $wpdb->prefix . 'startups';
  $startup = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id), ARRAY_A);

  if (!$startup) wp_send_json_error('Startup não encontrada');

  $etapa_nome = '';
  if (!empty($startup['etapa_id'])) {
    $et_table = $wpdb->prefix . 'etapas';
    $etapa_nome = $wpdb->get_var($wpdb->prepare("SELECT nome FROM {$et_table} WHERE id = %d", intval($startup['etapa_id'])));
  }

  $mentor_nome = '';
  if (!empty($startup['mentor_id'])) {
    $men_table = $wpdb->prefix . 'mentores';
    $mentor_nome = $wpdb->get_var($wpdb->prepare("SELECT nome FROM {$men_table} WHERE id = %d", intval($startup['mentor_id'])));
  }

$equipe = [];
if (!empty($startup['equipe'])) {
    $equipe = array_map('trim', explode(',', $startup['equipe']));
}

  $data = [
    'nome' => $startup['nome'] ?? '',
    'email' => $startup['email'] ?? '',
    'telefone' => $startup['telefone'] ?? '',
    'instituicao' => $startup['instituicao'] ?? '',
    'mentor_nome' => $mentor_nome,
    'equipe' => $equipe,
    'etapa_nome' => $etapa_nome,
    'data_inicio' => $startup['data_inicio'] ?? '',
    'data_fim' => $startup['data_fim'] ?? '',
    'data_renovacao' => $startup['data_renovacao'] ?? '',
    'data_fechamento' => $startup['data_fechamento'] ?? '',
    'observacao' => $startup['observacao'] ?? '',
  ];

  wp_send_json_success($data);
}


// =========================
// SISTEMA DE LOG DE ALTERAÇÕES
// =========================

// Função única para registrar log
function iu_registrar_log_etapas($startup_id = null, $acao = '', $startup_nome = null, $etapa_origem = null, $etapa_destino = null) {
    global $wpdb;
    $table_logs = $wpdb->prefix . 'etapas_logs';

    $user_id = get_current_user_id();
    $user_info = $user_id ? get_userdata($user_id) : null;
    $usuario = $user_info ? $user_info->display_name : 'Visitante';

    $wpdb->insert($table_logs, [
        'data_hora'    => current_time('mysql'),
        'usuario'      => $usuario,
        'acao'         => $acao,
        'startup_id'   => $startup_id,
        'startup_nome' => $startup_nome,
        'etapa_origem' => $etapa_origem,
        'etapa_destino'=> $etapa_destino
    ]);
}

// ---------------------
// Endpoints AJAX
// ---------------------

add_action('wp_ajax_iu_listar_etapas_logs', 'iu_listar_etapas_logs');
add_action('wp_ajax_nopriv_iu_listar_etapas_logs', 'iu_listar_etapas_logs');
function iu_listar_etapas_logs() {
    global $wpdb;
    $table = $wpdb->prefix . 'etapas';
    $etapas = $wpdb->get_results("SELECT * FROM {$table} ORDER BY ordem ASC");
    wp_send_json_success($etapas);
}

add_action('wp_ajax_iu_listar_startups_logs', 'iu_listar_startups_logs');
add_action('wp_ajax_nopriv_iu_listar_startups_logs', 'iu_listar_startups_logs');
function iu_listar_startups_logs() {
    global $wpdb;
    $table = $wpdb->prefix . 'startups';
    $startups = $wpdb->get_results("SELECT id, nome, etapa_id, email, telefone FROM {$table} ORDER BY nome ASC");
    wp_send_json_success($startups);
}

// Mover startup (drag & drop)
add_action('wp_ajax_iu_mover_startup_logs', 'iu_mover_startup_logs');
function iu_mover_startup_logs() {
    if (!isset($_POST['startup_id']) || !isset($_POST['nova_etapa_id'])) {
        wp_send_json_error('Parâmetros ausentes.');
    }

    global $wpdb;
    $table = $wpdb->prefix . 'startups';
    $startup_id = intval($_POST['startup_id']);
    $nova_etapa_id = intval($_POST['nova_etapa_id']);

    $startup_nome = $wpdb->get_var($wpdb->prepare("SELECT nome FROM {$table} WHERE id = %d", $startup_id));
    $etapa_origem_nome = $wpdb->get_var($wpdb->prepare("SELECT nome FROM {$wpdb->prefix}etapas WHERE id = (SELECT etapa_id FROM {$table} WHERE id = %d)", $startup_id));
    $etapa_destino_nome = $wpdb->get_var($wpdb->prepare("SELECT nome FROM {$wpdb->prefix}etapas WHERE id = %d", $nova_etapa_id));

    $ok = $wpdb->update($table, ['etapa_id' => $nova_etapa_id], ['id' => $startup_id], ['%d'], ['%d']);
    if ($ok === false) wp_send_json_error('Erro ao atualizar etapa.');

    iu_registrar_log_etapas($startup_id, 'Movido via drag & drop', $startup_nome, $etapa_origem_nome, $etapa_destino_nome);

    wp_send_json_success();
}

// Atualizar etapa por select (Adicionar cartão)
add_action('wp_ajax_iu_atualizar_etapa_startup_logs', 'iu_atualizar_etapa_startup_logs');
function iu_atualizar_etapa_startup_logs() {
    if (!isset($_POST['startup_id']) || !array_key_exists('nova_etapa_id', $_POST)) {
        wp_send_json_error('Parâmetros ausentes.');
    }

    global $wpdb;
    $table = $wpdb->prefix . 'startups';
    $startup_id = intval($_POST['startup_id']);
    $nova_etapa_id = ($_POST['nova_etapa_id'] === '' ? null : intval($_POST['nova_etapa_id']));

    $startup_nome = $wpdb->get_var($wpdb->prepare("SELECT nome FROM {$table} WHERE id = %d", $startup_id));
    $etapa_origem_nome = $wpdb->get_var($wpdb->prepare("SELECT nome FROM {$wpdb->prefix}etapas WHERE id = (SELECT etapa_id FROM {$table} WHERE id = %d)", $startup_id));
    $etapa_destino_nome = $nova_etapa_id ? $wpdb->get_var($wpdb->prepare("SELECT nome FROM {$wpdb->prefix}etapas WHERE id = %d", $nova_etapa_id)) : null;

    $ok = $wpdb->update($table, ['etapa_id' => $nova_etapa_id], ['id' => $startup_id], ['%d'], ['%d']);
    if ($ok === false) wp_send_json_error('Erro ao atualizar etapa.');

    iu_registrar_log_etapas($startup_id, $nova_etapa_id ? 'Atribuiu startup à nova etapa' : 'Removeu startup da etapa', $startup_nome, $etapa_origem_nome, $etapa_destino_nome);

    wp_send_json_success();
}

// ---------------------
// Endpoint AJAX para listar logs
// ---------------------
add_action('wp_ajax_iu_listar_logs_etapas', 'iu_listar_logs_etapas');
function iu_listar_logs_etapas() {
    if (!current_user_can('administrator')) {
        wp_send_json_error('Sem permissão');
    }

    global $wpdb;
    $table_logs = $wpdb->prefix . 'etapas_logs';
    $offset = intval($_POST['offset'] ?? 0);
    $limit = 20;

    $logs = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$table_logs} ORDER BY data_hora DESC LIMIT %d, %d",
        $offset, $limit
    ));

    wp_send_json_success($logs);
}
