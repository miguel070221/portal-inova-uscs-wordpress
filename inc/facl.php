<?php
if (!defined('ABSPATH')) exit;

/**
 * ==========================================================
 * 1) Criar tabela ACL (acessos_colaboradores)
 * ==========================================================
 */
function facl_create_table() {
    global $wpdb;
    $table = $wpdb->prefix . 'acessos_colaboradores';
    $charset = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE IF NOT EXISTS $table (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        user_id BIGINT UNSIGNED NOT NULL,
        page_id BIGINT UNSIGNED NOT NULL,
        pode_visualizar TINYINT(1) NOT NULL DEFAULT 1,
        pode_editar TINYINT(1) NOT NULL DEFAULT 0,
        PRIMARY KEY(id),
        UNIQUE KEY uniq_user_page (user_id,page_id)
    ) $charset;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);
}
add_action('after_setup_theme', 'facl_create_table');

/**
 * ==========================================================
 * 2) Funções auxiliares (helpers) - CORRIGIDAS
 * ==========================================================
 */

// Definir páginas públicas por SLUG 
function facl_get_public_pages() {
    // Páginas liberadas para usuários não logados/assinantes
    $public_slugs = [
        'publico',
        'login',
        'cadastro',
        'sobre-nos',
        'verificar-email',
        'reenviar-verificacao',
        'corrigir-email'
    ];
    
    return apply_filters('facl_public_pages', [
        'slugs' => $public_slugs,
        'ids' => []
    ]);
}

// Verificar se uma página é pública
function facl_is_public_page($page_id = null) {
    if (!$page_id) {
        $page_id = get_queried_object_id();
    }
    
    $public_pages = facl_get_public_pages();
    $post = get_post($page_id);
    
    // Verificar por slug
    if ($post && in_array($post->post_name, $public_pages['slugs'], true)) {
        return true;
    }
    
    // Verificar por ID
    if (in_array($page_id, $public_pages['ids'], true)) {
        return true;
    }
    
    return apply_filters('facl_is_public_page', false, $page_id);
}

function facl_is_admin($user_id = null) {
    $user = $user_id ? get_user_by('id', $user_id) : wp_get_current_user();
    return $user && in_array('administrator', (array) $user->roles, true);
}

function facl_can($user_id, $page_id, $tipo) {
    // 1. Administradores têm acesso total
    if (facl_is_admin($user_id)) return true;

    // 2. Páginas públicas são sempre acessíveis para todos
    if (facl_is_public_page($page_id)) {
        return true;
    }

    // 3. Usuários não logados podem acessar tudo (sem bloqueio)
    if ($user_id === 0 || !$user_id) {
        return true; // SEM BLOQUEIO PARA USUÁRIOS NÃO LOGADOS
    }

    global $wpdb;
    $table = $wpdb->prefix . 'acessos_colaboradores';

    $row = $wpdb->get_row($wpdb->prepare(
        "SELECT pode_visualizar, pode_editar FROM $table WHERE user_id=%d AND page_id=%d",
        $user_id, $page_id
    ));

    // Comportamento padrão: visualização liberada, edição bloqueada
    $default_view = apply_filters('facl_default_view', true);
    $default_edit = apply_filters('facl_default_edit', false);

    if (!$row) {
        if ($tipo === 'view') return $default_view;
        if ($tipo === 'edit') return $default_edit;
    }

    if ($tipo === 'view') return (bool) $row->pode_visualizar;
    if ($tipo === 'edit') return (bool) $row->pode_editar;

    return false;
}

/**
 * ==========================================================
 * NOVA FUNÇÃO: Filtrar itens do menu por permissões
 * ==========================================================
 */
function facl_filter_menu_items($items, $args) {
    // Se não há usuário logado ou é admin, não filtrar
    if (!is_user_logged_in() || facl_is_admin()) {
        return $items;
    }
    
    $user_id = get_current_user_id();
    $filtered_items = array();
    
    foreach ($items as $item) {
        // Verificar se é uma página
        if ($item->type === 'post_type' && $item->object === 'page') {
            $page_id = $item->object_id;
            
            // Verificar se usuário tem permissão para visualizar esta página
            if (facl_can($user_id, $page_id, 'view')) {
                $filtered_items[] = $item;
            }
        } else {
            // Para outros tipos de itens (categorias, custom links, etc.), manter no menu
            $filtered_items[] = $item;
        }
    }
    
    return $filtered_items;
}
add_filter('wp_nav_menu_objects', 'facl_filter_menu_items', 10, 2);

/**
 * ==========================================================
 * 3) Painel no Admin
 * ==========================================================
 */
add_action('admin_menu', function () {
    add_menu_page(
        'Controle de Acesso',
        'Controle de Acesso',
        'manage_options',
        'controle-acesso',
        'facl_render_page',
        'dashicons-shield-alt',
        25
    );
});

function facl_render_page() {
    if (!current_user_can('manage_options')) wp_die('Sem permissão');

    $users = get_users([
        'role__not_in' => ['administrator'],
        'fields' => ['ID', 'display_name', 'user_email']
    ]);

    echo '<div class="wrap"><h1>Controle de Acesso</h1>';
    
    // Barra de pesquisa
    echo '<div style="margin: 20px 0;">';
    echo '<input type="text" id="facl-search" placeholder="Pesquisar usuário por nome ou email..." style="padding: 8px; width: 300px;">';
    echo '</div>';
    
    echo '<table class="widefat striped" id="facl-users-table">';
    echo '<thead><tr><th>Nome</th><th>Email</th><th>Ações</th></tr></thead><tbody>';

    foreach ($users as $u) {
        echo '<tr data-user="' . esc_attr($u->ID) . '" data-name="' . esc_attr(strtolower($u->display_name)) . '" data-email="' . esc_attr(strtolower($u->user_email)) . '">';
        echo '<td>' . esc_html($u->display_name) . '</td>';
        echo '<td>' . esc_html($u->user_email) . '</td>';
        echo '<td><button class="button button-primary facl-edit-user">Editar Permissões</button></td>';
        echo '</tr>';
    }

    echo '</tbody></table></div>';

    // Modal
    echo '<div id="facl-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:9999;overflow:auto;">
            <div style="background:#fff;width:90%;max-width:900px;margin:50px auto;padding:20px;border-radius:10px;position:relative;">
                <span id="facl-modal-close" style="position:absolute;top:10px;right:15px;font-size:20px;cursor:pointer;">&times;</span>
                <div id="facl-modal-content">Carregando...</div>
            </div>
          </div>';
          
    // Script para a barra de pesquisa
    echo '
    <script>
    jQuery(document).ready(function($) {
        $("#facl-search").on("keyup", function() {
            var value = $(this).val().toLowerCase();
            $("#facl-users-table tbody tr").filter(function() {
                var name = $(this).data("name");
                var email = $(this).data("email");
                $(this).toggle(name.indexOf(value) > -1 || email.indexOf(value) > -1);
            });
        });
    });
    </script>
    ';
}

/**
 * ==========================================================
 * 4) Admin AJAX
 * ==========================================================
 */
add_action('wp_ajax_facl_get_user_pages', function () {
    check_ajax_referer('facl_nonce', '_wpnonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error('Sem permissão');
    }

    $user_id = isset($_POST['user_id']) ? (int) $_POST['user_id'] : 0;
    if (!$user_id || !get_user_by('id', $user_id)) {
        wp_send_json_error('Usuário inválido');
    }

    global $wpdb;
    $table = $wpdb->prefix . 'acessos_colaboradores';
    
    // Buscar todas as permissões de uma vez
    $permissions = $wpdb->get_results($wpdb->prepare(
        "SELECT page_id, pode_visualizar, pode_editar FROM $table WHERE user_id = %d",
        $user_id
    ), OBJECT_K);

    // Obter todas as páginas, exceto as páginas públicas
    $public_slugs = facl_get_public_pages()['slugs'];
    $pages = get_pages([
        'sort_column' => 'post_title',
        'exclude' => array_map('get_page_by_path', $public_slugs) // Excluir páginas públicas
    ]);
    
    // Alternativa: filtrar após obter todas as páginas
    $filtered_pages = array_filter($pages, function($page) use ($public_slugs) {
        return !in_array($page->post_name, $public_slugs, true);
    });

    $user = get_userdata($user_id);

    $html = '<h3>Permissões de ' . esc_html($user->display_name) . '</h3>';
    
    // Barra de pesquisa para páginas
    $html .= '<div style="margin: 15px 0;">';
    $html .= '<input type="text" id="facl-pages-search" placeholder="Pesquisar página..." style="padding: 8px; width: 300px;">';
    $html .= '</div>';
    
    $html .= '<table class="widefat striped" id="facl-pages-table">';
    $html .= '<thead><tr><th>Página</th><th>Ver</th><th>Editar</th></tr></thead><tbody>';

    foreach ($filtered_pages as $p) {
        $perm = $permissions[$p->ID] ?? null;
        $checked_view = $perm && (int) $perm->pode_visualizar === 1 ? 'checked' : '';
        $checked_edit = $perm && (int) $perm->pode_editar === 1 ? 'checked' : '';

        $html .= '<tr data-title="' . esc_attr(strtolower($p->post_title)) . '">';
        $html .= '<td>' . esc_html($p->post_title) . '</td>';
        $html .= '<td><input type="checkbox" class="facl-checkbox" data-user="' . $user_id . '" data-page="' . $p->ID . '" data-tipo="view" ' . $checked_view . '></td>';
        $html .= '<td><input type="checkbox" class="facl-checkbox" data-user="' . $user_id . '" data-page="' . $p->ID . '" data-tipo="edit" ' . $checked_edit . '></td>';
        $html .= '</tr>';
    }

    $html .= '</tbody></table>';
    
    // Script para pesquisa de páginas
    $html .= '
    <script>
    jQuery(document).ready(function($) {
        $("#facl-pages-search").on("keyup", function() {
            var value = $(this).val().toLowerCase();
            $("#facl-pages-table tbody tr").filter(function() {
                var title = $(this).data("title");
                $(this).toggle(title.indexOf(value) > -1);
            });
        });
    });
    </script>
    ';
    
    wp_send_json_success($html);
});

add_action('wp_ajax_facl_update', function () {
    check_ajax_referer('facl_nonce', '_wpnonce');
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error('Sem permissão');
    }

    $user_id = isset($_POST['user_id']) ? (int) $_POST['user_id'] : 0;
    $page_id = isset($_POST['page_id']) ? (int) $_POST['page_id'] : 0;
    $tipo = isset($_POST['tipo']) ? sanitize_text_field($_POST['tipo']) : '';
    $valor = isset($_POST['valor']) ? (int) $_POST['valor'] : 0;

    if (!$user_id || !$page_id || !in_array($tipo, ['view','edit'], true)) {
        wp_send_json_error('Parâmetros inválidos');
    }

    global $wpdb;
    $table = $wpdb->prefix . 'acessos_colaboradores';
    $campo = $tipo === 'view' ? 'pode_visualizar' : 'pode_editar';

    $wpdb->query($wpdb->prepare(
        "INSERT INTO $table (user_id, page_id, pode_visualizar, pode_editar) 
         VALUES (%d, %d, %d, %d)
         ON DUPLICATE KEY UPDATE $campo = VALUES($campo)",
        $user_id, 
        $page_id,
        ($tipo === 'view') ? $valor : 1,
        ($tipo === 'edit') ? $valor : 0
    ));

    wp_send_json_success('Permissão atualizada');
});

/**
 * ==========================================================
 * 5) Bloqueio Automático no Front-end (MODIFICADO)
 * ==========================================================
 */
add_action('template_redirect', function () {
    if (is_admin()) return;

    $page_id = get_queried_object_id();
    if (!$page_id) return;

    $user_id = get_current_user_id();
    
    // 1. Administradores têm acesso total
    if (facl_is_admin($user_id)) {
        return;
    }

    // 2. Usuários não logados podem acessar tudo (SEM BLOQUEIO)
    if ($user_id === 0) {
        return; // NÃO REDIRECIONA USUÁRIOS NÃO LOGADOS
    }

    // 3. Verifica se o usuário logado (colaborador/assinante) pode visualizar a página
    if (!facl_can($user_id, $page_id, 'view')) {
        wp_redirect(site_url('/sem-permissao'));
        exit;
    }
});

// AJAX para verificação automática (MODIFICADO)
add_action('wp_ajax_facl_auto_check_permissions', 'facl_auto_check_permissions');

function facl_auto_check_permissions() {
    check_ajax_referer('facl_nonce', '_wpnonce');
    
    $user_id = get_current_user_id();
    $page_id = isset($_POST['page_id']) ? (int) $_POST['page_id'] : 0;
    
    // Administradores têm acesso total
    if (facl_is_admin($user_id)) {
        wp_send_json_success(['can_view' => true, 'can_edit' => true]);
    }
    
    // Usuários não logados podem ver tudo (SEM BLOQUEIO)
    if ($user_id === 0) {
        wp_send_json_success(['can_view' => true, 'can_edit' => false]);
    }
    
    $response = [
        'can_view' => facl_can($user_id, $page_id, 'view'),
        'can_edit' => facl_can($user_id, $page_id, 'edit')
    ];
    
    wp_send_json_success($response);
}

// AJAX para verificação do Kanban (MODIFICADO)
add_action('wp_ajax_facl_check_kanban_permission', 'facl_check_kanban_permission');

function facl_check_kanban_permission() {
    check_ajax_referer('facl_nonce', '_wpnonce');
    
    $user_id = get_current_user_id();
    $page_id = isset($_POST['page_id']) ? (int) $_POST['page_id'] : 0;
    
    // Administradores têm acesso total
    if (facl_is_admin($user_id)) {
        wp_send_json_success('Permissão concedida para Kanban (Admin)');
    }
    
    // Usuários não logados não podem editar (mas podem visualizar)
    if ($user_id === 0) {
        wp_send_json_error('Faça login para editar o Kanban');
    }
    
    if (facl_can($user_id, $page_id, 'edit')) {
        wp_send_json_success('Permissão concedida para Kanban');
    } else {
        wp_send_json_error('Você não tem permissão para editar o Kanban nesta página');
    }
}

// Shortcode para conteúdo restrito (adicionar no final do arquivo)
add_shortcode('restrito', function($atts, $content = null) {
    $atts = shortcode_atts([
        'tipo' => 'edit',
        'page_id' => null
    ], $atts);
    
    $user_id = get_current_user_id();
    $page_id = $atts['page_id'] ?: get_queried_object_id();
    
    if (facl_can($user_id, $page_id, $atts['tipo'])) {
        return do_shortcode($content);
    }
    
    return '<div class="facl-restricted">Você não tem permissão para visualizar este conteúdo.</div>';
});

// Enfileirar scripts automaticamente
add_action('wp_enqueue_scripts', 'facl_auto_enqueue_scripts');
function facl_auto_enqueue_scripts() {
    wp_enqueue_script('acl-front', get_template_directory_uri() . '/assets/js/acl-front.js', ['jquery'], '1.0', true);
    
    wp_localize_script('acl-front', 'facl_front', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('facl_nonce'),
        'page_id'  => get_queried_object_id(),
        'user_id'  => get_current_user_id()
    ]);
}

// Enfileirar scripts do admin
add_action('admin_enqueue_scripts', function ($hook) {
    if ($hook !== 'toplevel_page_controle-acesso') return;
    
    wp_enqueue_script('acl-admin', get_template_directory_uri() . '/assets/js/acl.js', ['jquery'], null, true);
    wp_localize_script('acl-admin', 'facl_ajax', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce'    => wp_create_nonce('facl_nonce')
    ]);
    
    wp_enqueue_style('facl-admin-css', get_template_directory_uri() . '/assets/css/acl.css');
});

// Adicionar page-id automaticamente no body
add_action('wp_head', 'facl_add_page_id_script');
function facl_add_page_id_script() {
    if (is_singular()) {
        global $post;
        echo '<script>var facl_current_page_id = ' . $post->ID . ';</script>';
    }
}