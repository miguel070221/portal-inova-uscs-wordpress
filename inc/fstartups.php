<?php
// =======================================================
// Funções AJAX para Gestão de Startups
// =======================================================

// ==========================
// Carregar mentores (CORRIGIDA)
// ==========================
add_action('wp_ajax_get_mentores', 'get_mentores');
function get_mentores() {
    global $wpdb;
    
    // Busca todos os mentores com área de atuação
    $mentores = $wpdb->get_results("
        SELECT 
            m.id, 
            m.nome,
            m.area_atuacao_id,
            a.nome AS area_nome
        FROM {$wpdb->prefix}mentores m
        LEFT JOIN {$wpdb->prefix}areas_atuacao a ON m.area_atuacao_id = a.id
        ORDER BY m.nome ASC
    ");
    
    // Para cada mentor, buscar experiências
    foreach ($mentores as &$mentor) {
        // Buscar experiências do mentor
        $experiencias = $wpdb->get_results(
            $wpdb->prepare("
                SELECT e.nome 
                FROM {$wpdb->prefix}experiencias e
                INNER JOIN {$wpdb->prefix}mentores_experiencias me ON e.id = me.experiencia_id
                WHERE me.mentor_id = %d
                ORDER BY e.nome ASC
            ", $mentor->id)
        );
        
        // Converter array de objetos em array de nomes
        $nomes_experiencias = array_map(function($exp) {
            return $exp->nome;
        }, $experiencias);
        
        // Adicionar experiências como string separada por vírgula
        $mentor->experiencias = implode(', ', $nomes_experiencias);
        
        // Se não tiver experiências, mostrar traço
        if (empty($mentor->experiencias)) {
            $mentor->experiencias = '—';
        }
        
        // Se não tiver área, mostrar traço
        if (empty($mentor->area_nome)) {
            $mentor->area_nome = '—';
        }
    }
    
    wp_send_json($mentores);
}

// ==========================
// Listar áreas de atuação para select
// ==========================
add_action('wp_ajax_listar_areas_select', 'listar_areas_select');
function listar_areas_select() {
    global $wpdb;
    $areas = $wpdb->get_results("SELECT id, nome FROM {$wpdb->prefix}areas_atuacao ORDER BY nome ASC");
    
    $options = '<option value="">Selecione a área de atuação</option>';
    foreach ($areas as $area) {
        $options .= '<option value="' . $area->id . '">' . $area->nome . '</option>';
    }
    
    wp_send_json_success($options);
}

// ==========================
// Cadastrar nova startup
// ==========================
add_action('wp_ajax_salvar_startup', 'salvar_startup');
function salvar_startup() {
    global $wpdb;

    // Recebe os dados do formulário
    $nome = sanitize_text_field($_POST['nome']);
    $email = sanitize_email($_POST['email']);
    $mentor_id = intval($_POST['mentor_id']);
    
    // Verificar se o mentor existe
    if ($mentor_id > 0) {
        $mentor_existe = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}mentores WHERE id = %d", 
            $mentor_id
        ));
        
        if (!$mentor_existe) {
            wp_send_json_error('Mentor selecionado não existe.');
            return;
        }
    } else {
        wp_send_json_error('Selecione um mentor válido.');
        return;
    }
    
    // Recebe os incubados como array de IDs
    $incubado_ids = isset($_POST['equipe_incubados']) ? 
        array_map('intval', (array)$_POST['equipe_incubados']) : [];

    // Junta os IDs em uma string separada por vírgula
    $equipe = implode(',', $incubado_ids);

    // Salva no banco
    $result = $wpdb->insert(
        "{$wpdb->prefix}startups",
        [
            'nome' => $nome,
            'email' => $email,
            'mentor_id' => $mentor_id,
            'equipe' => $equipe
        ],
        ['%s', '%s', '%d', '%s']
    );

    if ($result) {
        wp_send_json_success('Startup cadastrada com sucesso!');
    } else {
        wp_send_json_error('Erro ao cadastrar startup: ' . $wpdb->last_error);
    }
}

// ==========================
// Listar startups
// ==========================
add_action('wp_ajax_listar_startups', 'listar_startups');
function listar_startups() {
    global $wpdb;
    $sql = "
        SELECT 
            s.id, s.nome, s.email, s.equipe,
            m.nome AS mentor_nome,
            e.nome AS etapa_nome
        FROM {$wpdb->prefix}startups s
        LEFT JOIN {$wpdb->prefix}mentores m ON s.mentor_id = m.id
        LEFT JOIN {$wpdb->prefix}etapas e ON s.etapa_id = e.id
    ";
    $startups = $wpdb->get_results($sql);

    // Para cada startup, buscar incubados vinculados
    foreach ($startups as &$startup) {
        if (!empty($startup->equipe)) {
            // Converter a string de IDs em array
            $incubado_ids = array_filter(explode(',', $startup->equipe));
            
            if (!empty($incubado_ids)) {
                // Buscar nomes dos incubados
                $ids_placeholders = implode(',', array_fill(0, count($incubado_ids), '%d'));
                $incubados = $wpdb->get_results(
                    $wpdb->prepare(
                        "SELECT nome FROM {$wpdb->prefix}incubados WHERE id IN ($ids_placeholders)",
                        $incubado_ids
                    )
                );
                
                $nomes = array_map(function($i) { return $i->nome; }, $incubados);
                $startup->equipe = implode(', ', $nomes);
            } else {
                $startup->equipe = '';
            }
        } else {
            $startup->equipe = '';
        }
    }
    
    wp_send_json($startups);
}

// ==========================
// Obter dados de uma startup
// ==========================
add_action('wp_ajax_get_startup', 'get_startup');
function get_startup() {
    global $wpdb;
    $id = intval($_GET['id']);
    $startup = $wpdb->get_row($wpdb->prepare("
        SELECT s.*, m.nome AS mentor_nome, e.nome AS etapa_nome
        FROM {$wpdb->prefix}startups s
        LEFT JOIN {$wpdb->prefix}mentores m ON s.mentor_id = m.id
        LEFT JOIN {$wpdb->prefix}etapas e ON s.etapa_id = e.id
        WHERE s.id = %d
    ", $id), ARRAY_A);

    // Buscar nomes dos incubados da equipe
    if (!empty($startup['equipe'])) {
        $incubado_ids = array_filter(explode(',', $startup['equipe']));
        
        if (!empty($incubado_ids)) {
            $ids_placeholders = implode(',', array_fill(0, count($incubado_ids), '%d'));
            $incubados = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT nome FROM {$wpdb->prefix}incubados WHERE id IN ($ids_placeholders)",
                    $incubado_ids
                )
            );
            
            $startup['equipe'] = array_map(function($i) { return $i->nome; }, $incubados);
        } else {
            $startup['equipe'] = [];
        }
    } else {
        $startup['equipe'] = [];
    }

    wp_send_json($startup);
}

// ==========================
// Editar startup
// ==========================
add_action('wp_ajax_editar_startup', 'editar_startup');
function editar_startup() {
    global $wpdb;
    $dados = $_POST;
    $id = intval($dados['id']);
    $nomes = [];

    $incubado_ids = !empty($dados['equipe_incubados']) && is_array($dados['equipe_incubados'])
        ? array_unique(array_map('intval', $dados['equipe_incubados']))
        : [];

    foreach ($incubado_ids as $incubado_id) {
        $nome = $wpdb->get_var($wpdb->prepare("SELECT nome FROM {$wpdb->prefix}incubados WHERE id = %d", $incubado_id));
        if ($nome) $nomes[] = $nome;

        $wpdb->update("{$wpdb->prefix}incubados", ['startup_id' => $id], ['id' => $incubado_id]);
    }

    $res = $wpdb->update(
        "{$wpdb->prefix}startups",
        [
            'nome' => sanitize_text_field($dados['nome']),
            'email' => sanitize_email($dados['email']),
            'telefone' => sanitize_text_field($dados['telefone']),
            'instituicao' => sanitize_text_field($dados['instituicao']),
            'mentor_id' => intval($dados['mentor_id']),
            'equipe' => implode(',', $incubado_ids),
            'data_inicio' => sanitize_text_field($dados['data_inicio']),
            'data_fim' => sanitize_text_field($dados['data_fim']),
            'data_renovacao' => sanitize_text_field($dados['data_renovacao']),
            'data_fechamento' => sanitize_text_field($dados['data_fechamento']),
            'descricao' => sanitize_textarea_field($dados['descricao']),
            'caracteristicas' => sanitize_textarea_field($dados['caracteristicas']),
            'problemas' => sanitize_textarea_field($dados['problemas']),
            'publico' => sanitize_text_field($dados['publico']),
            'area' => sanitize_text_field($dados['area']),
            'empresa_cnpj' => sanitize_text_field($dados['empresa_cnpj']),
            'empresa_estabelecida' => sanitize_textarea_field($dados['empresa_estabelecida']),
            'solicitacao' => sanitize_textarea_field($dados['solicitacao']),
            'observacao' => sanitize_textarea_field($dados['observacao']),
        ],
        ['id' => $id]
    );

    $res !== false
        ? wp_send_json_success('Startup editada com sucesso!')
        : wp_send_json_error('Erro ao editar startup: ' . $wpdb->last_error);
}

// ==========================
// Excluir startup(s)
// ==========================
add_action('wp_ajax_excluir_startups', 'excluir_startups');
function excluir_startups() {
    global $wpdb;
    $ids = isset($_POST['ids']) ? array_map('intval', (array)$_POST['ids']) : [];

    if (!empty($ids)) {
        $wpdb->query("DELETE FROM {$wpdb->prefix}startups WHERE id IN (" . implode(',', $ids) . ")");
        wp_send_json_success();
    } else {
        wp_send_json_error('Nenhuma startup selecionada.');
    }
}

// ==========================
// Cadastrar incubado
// ==========================
add_action('wp_ajax_cadastrar_incubado', 'cadastrar_incubado');
function cadastrar_incubado() {
    global $wpdb;
    $dados = [
        'nome' => sanitize_text_field($_POST['nome']),
        'telefone' => sanitize_text_field($_POST['telefone']),
        'email' => sanitize_email($_POST['email']),
        'instituicao' => sanitize_text_field($_POST['instituicao']),
    ];

    $res = $wpdb->insert("{$wpdb->prefix}incubados", $dados);

    $res
        ? wp_send_json_success(['mensagem' => 'Incubado cadastrado com sucesso!'])
        : wp_send_json_error(['mensagem' => 'Erro ao cadastrar incubado.']);
}

// ==========================
// Listar incubados
// ==========================
add_action('wp_ajax_listar_incubados', 'listar_incubados');
function listar_incubados() {
    global $wpdb;
    $incubados = $wpdb->get_results("SELECT id, nome, instituicao, email FROM {$wpdb->prefix}incubados ORDER BY nome ASC");
    wp_send_json($incubados);
}

// ==========================
// Cadastrar novo mentor
// ==========================
add_action('wp_ajax_adicionar_mentor', 'adicionar_mentor');

function adicionar_startup_mentor() {
    global $wpdb;
    
    $dados = [
        'nome' => sanitize_text_field($_POST['nome']),
        'email' => sanitize_email($_POST['email']),
        'telefone' => sanitize_text_field($_POST['telefone']),
        'instituicao' => sanitize_text_field($_POST['instituicao']),
        'area_atuacao_id' => intval($_POST['area_atuacao_id'])
    ];
    
    // Processar experiências selecionadas
    $experiencia_ids = isset($_POST['experiencia_ids']) ? 
        array_map('intval', (array)$_POST['experiencia_ids']) : [];
    $dados['experiencia_ids'] = implode(',', $experiencia_ids);
    
    $result = $wpdb->insert(
        "{$wpdb->prefix}mentores",
        $dados,
        ['%s', '%s', '%s', '%s', '%d', '%s']
    );
    
    if ($result) {
        wp_send_json_success('Mentor cadastrado com sucesso!');
    } else {
        wp_send_json_error('Erro ao cadastrar mentor: ' . $wpdb->last_error);
    }
}

// ==========================
// Listar mentores completos para tabela
// ==========================
add_action('wp_ajax_listar_mentores', 'listar_mentores');
function listar_startup_mentores() {
    global $wpdb;
    
    $mentores = $wpdb->get_results("
        SELECT m.*, a.nome AS area_nome
        FROM {$wpdb->prefix}mentores m
        LEFT JOIN {$wpdb->prefix}areas_atuacao a ON m.area_atuacao_id = a.id
        ORDER BY m.nome ASC
    ");
    
    // Para cada mentor, buscar nomes das experiências
    foreach ($mentores as &$mentor) {
        if (!empty($mentor->experiencia_ids)) {
            $exp_ids = array_filter(explode(',', $mentor->experiencia_ids));
            if (!empty($exp_ids)) {
                $ids_placeholders = implode(',', array_fill(0, count($exp_ids), '%d'));
                $experiencias = $wpdb->get_results(
                    $wpdb->prepare(
                        "SELECT nome FROM {$wpdb->prefix}experiencias WHERE id IN ($ids_placeholders)",
                        $exp_ids
                    )
                );
                $mentor->experiencia_nomes = array_map(function($e) { return $e->nome; }, $experiencias);
            } else {
                $mentor->experiencia_nomes = [];
            }
        } else {
            $mentor->experiencia_nomes = [];
        }
    }
    
    wp_send_json($mentores);
}

// ==========================
// Carregar scripts JS da página de startups
// ==========================
function carregar_scripts_startups() {
    wp_enqueue_script(
        'startups-js',
        get_template_directory_uri() . '/assets/js/startups.js',
        array('jquery'),
        null,
        true
    );

    // Remove distinção de admin, todos usuários são iguais
    wp_localize_script(
        'startups-js',
        'startups_vars',
        [
            'is_admin' => 0,
            'ajaxurl'  => admin_url('admin-ajax.php')
        ]
    );
}
add_action('wp_enqueue_scripts', 'carregar_scripts_startups');

// ==========================
// Buscar startups via AJAX (filtro)
// ==========================
add_action('wp_ajax_buscar_startups', 'buscar_startups');
add_action('wp_ajax_nopriv_buscar_startups', 'buscar_startups');
function buscar_startups() {
    global $wpdb;
    $termo = sanitize_text_field($_GET['termo'] ?? '');
    $tabela = $wpdb->prefix . 'startups';

    $query = $wpdb->prepare("SELECT * FROM $tabela WHERE nome LIKE %s", '%' . $wpdb->esc_like($termo) . '%');
    $result = $wpdb->get_results($query);

    wp_send_json($result);
}

// ==========================
// Listar áreas de atuação
// ==========================
add_action('wp_ajax_listar_areas_atuacao', function() {
  global $wpdb;
  $areas = $wpdb->get_results("SELECT id, nome FROM {$wpdb->prefix}areas_atuacao ORDER BY nome ASC");
  wp_send_json($areas);
});

// ==========================
// Listar experiências por área de atuação
// ==========================
add_action('wp_ajax_listar_experiencias', function() {
    global $wpdb;
    $area_id = intval($_GET['area_id'] ?? 0);
    $exps = [];
    if ($area_id) {
        $exps = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id, nome FROM {$wpdb->prefix}experiencias WHERE area_atuacao_id = %d ORDER BY nome ASC",
                $area_id
            )
        );
    }
    wp_send_json($exps);
});