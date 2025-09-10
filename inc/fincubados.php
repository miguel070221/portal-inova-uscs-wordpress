<?php
// ==========================
// Função: Cadastrar Incubado
// ==========================
add_action('wp_ajax_cadastrar_incubado_direto', 'cadastrar_incubado_direto');
function cadastrar_incubado_direto() {
    // Verifica se está logado
    if (!is_user_logged_in()) {
        wp_send_json_error(['mensagem' => 'Você precisa estar logado para cadastrar incubados.']);
        wp_die();
    }

    global $wpdb;

    // Sanitização dos dados recebidos
    $nome        = sanitize_text_field($_POST['nome'] ?? '');
    $telefone    = sanitize_text_field($_POST['telefone'] ?? '');
    $email       = sanitize_email($_POST['email'] ?? '');
    $instituicao = sanitize_text_field($_POST['instituicao'] ?? '');

    if (empty($nome)) {
        wp_send_json_error(['mensagem' => 'O nome do incubado é obrigatório.']);
        wp_die();
    }

    // Inserção no banco
    $res = $wpdb->insert($wpdb->prefix . 'incubados', [
        'nome'        => $nome,
        'telefone'    => $telefone,
        'email'       => $email,
        'instituicao' => $instituicao,
    ]);

    if ($res) {
        wp_send_json_success(['mensagem' => 'Incubado cadastrado com sucesso!']);
    } else {
        wp_send_json_error(['mensagem' => 'Erro ao cadastrar incubado.']);
    }
}

// ==========================
// Função: Listar Incubados (com startup)
// ==========================
add_action('wp_ajax_listar_incubados_completo', 'listar_incubados_completo');
function listar_incubados_completo() {
    global $wpdb;

    $incubados = $wpdb->get_results("
        SELECT i.id, i.nome, i.telefone, i.email, i.instituicao, i.startup_id, s.nome AS startup_nome
        FROM {$wpdb->prefix}incubados i
        LEFT JOIN {$wpdb->prefix}startups s ON i.startup_id = s.id
        ORDER BY i.nome ASC
    ");

    wp_send_json($incubados);
}

// ==========================
// Função: Editar Incubado
// ==========================
add_action('wp_ajax_editar_incubado', 'editar_incubado_direto');
function editar_incubado_direto() {
    // Removido bloqueio por admin
    global $wpdb;

    $id          = intval($_POST['id'] ?? 0);
    $nome        = sanitize_text_field($_POST['nome'] ?? '');
    $telefone    = sanitize_text_field($_POST['telefone'] ?? '');
    $email       = sanitize_email($_POST['email'] ?? '');
    $instituicao = sanitize_text_field($_POST['instituicao'] ?? '');

    if ($id <= 0 || empty($nome)) {
        wp_send_json_error('Dados inválidos.');
        wp_die();
    }

    $res = $wpdb->update($wpdb->prefix . 'incubados', [
        'nome'        => $nome,
        'telefone'    => $telefone,
        'email'       => $email,
        'instituicao' => $instituicao,
    ], ['id' => $id]);

    if ($res !== false) {
        wp_send_json_success('Incubado atualizado com sucesso!');
    } else {
        wp_send_json_error('Erro ao atualizar incubado.');
    }
}

// ==========================
// Função: Excluir Incubado(s)
// ==========================
add_action('wp_ajax_excluir_incubados', 'excluir_incubados_direto');
function excluir_incubados_direto() {
    // Removido bloqueio por admin
    global $wpdb;

    $ids = isset($_POST['ids']) ? array_map('intval', (array) $_POST['ids']) : [];

    if (!empty($ids)) {
        $wpdb->query("DELETE FROM {$wpdb->prefix}incubados WHERE id IN (" . implode(',', $ids) . ")");
        wp_send_json_success(['mensagem' => 'Incubados excluídos com sucesso!']);
    } else {
        wp_send_json_error(['mensagem' => 'Nenhum incubado selecionado.']);
    }
}

// ==========================
// Enqueue Scripts
// ==========================
add_action('wp_enqueue_scripts', 'carregar_scripts_incubados');
function carregar_scripts_incubados() {
    wp_enqueue_script(
        'incubados-js',
        get_template_directory_uri() . '/assets/js/incubados.js',
        ['jquery'],
        null,
        true
    );

    wp_localize_script('incubados-js', 'iu_incubados_vars', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'is_admin' => current_user_can('manage_options') ? 1 : 0
    ]);
}
    