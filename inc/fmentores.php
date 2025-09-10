<?php
// ============================
// LISTAR MENTORES
// ============================
add_action('wp_ajax_listar_mentores', 'listar_mentores');
function listar_mentores() {
  global $wpdb;
  $mentores = $wpdb->get_results("
    SELECT m.id, m.nome, m.email, m.telefone, m.instituicao, a.nome AS area
    FROM {$wpdb->prefix}mentores m
    LEFT JOIN {$wpdb->prefix}areas_atuacao a ON m.area_atuacao_id = a.id
  ");

  // Para cada mentor, buscar as experiências
  foreach ($mentores as &$mentor) {
    $exps = $wpdb->get_col($wpdb->prepare(
      "SELECT e.nome FROM {$wpdb->prefix}mentores_experiencias me
       JOIN {$wpdb->prefix}experiencias e ON me.experiencia_id = e.id
       WHERE me.mentor_id = %d", $mentor->id
    ));
    $mentor->experiencia = implode(', ', $exps);
  }

  wp_send_json($mentores);
}

// ============================
// OBTER UM MENTOR
// ============================
add_action('wp_ajax_get_mentor', 'get_mentor');
function get_mentor() {
  global $wpdb;
  $id = intval($_GET['id']);
  $mentor = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}mentores WHERE id = %d", $id));
  // Buscar experiências (IDs)
  $mentor->experiencia_ids = $wpdb->get_col($wpdb->prepare(
    "SELECT experiencia_id FROM {$wpdb->prefix}mentores_experiencias WHERE mentor_id = %d", $id
  ));
  wp_send_json($mentor);
}

// ============================
// ADICIONAR MENTOR
// ============================
add_action('wp_ajax_adicionar_mentor', 'adicionar_mentor');
function adicionar_mentor() {
  global $wpdb;

  $dados = [
    'nome'        => sanitize_text_field($_POST['nome']),
    'email'       => sanitize_email($_POST['email']),
    'telefone'    => sanitize_text_field($_POST['telefone']),
    'instituicao' => sanitize_text_field($_POST['instituicao']),
    'area_atuacao_id' => intval($_POST['area_atuacao_id']),
  ];

  $res = $wpdb->insert("{$wpdb->prefix}mentores", $dados);

  // Ao adicionar mentor
  $mentor_id = $wpdb->insert_id;
  if (!empty($_POST['experiencias'])) {
    foreach ($_POST['experiencias'] as $exp_id) {
      $wpdb->insert("{$wpdb->prefix}mentores_experiencias", [
        'mentor_id' => $mentor_id,
        'experiencia_id' => intval($exp_id)
      ]);
    }
  }

  if ($res) {
    wp_send_json_success();
  } else {
    wp_send_json_error('Erro ao inserir mentor.');
  }
}

// ============================
// EDITAR MENTOR
// ============================
add_action('wp_ajax_editar_mentor', 'editar_mentor');
function editar_mentor() {
  global $wpdb;
  $id = intval($_POST['id']);

  $dados = [
    'nome'        => sanitize_text_field($_POST['nome']),
    'email'       => sanitize_email($_POST['email']),
    'telefone'    => sanitize_text_field($_POST['telefone']),
    'instituicao' => sanitize_text_field($_POST['instituicao']),
    'area_atuacao_id' => intval($_POST['area_atuacao_id']),
  ];

  $res = $wpdb->update("{$wpdb->prefix}mentores", $dados, ['id' => $id]);

  // Experiências (múltiplas) - crie tabela startups_experiencias se quiser vincular
  if (!empty($_POST['experiencias'])) {
    // Exclua antigas e insira novas
    $wpdb->query("DELETE FROM {$wpdb->prefix}mentores_experiencias WHERE mentor_id = $id");
    foreach ($_POST['experiencias'] as $exp_id) {
      $wpdb->insert("{$wpdb->prefix}mentores_experiencias", [
        'mentor_id' => $id,
        'experiencia_id' => intval($exp_id)
      ]);
    }
  }

  if ($res !== false) {
    wp_send_json_success();
  } else {
    wp_send_json_error('Erro ao atualizar mentor.');
  }
}

// ============================
// EXCLUIR MENTORES
// ============================
add_action('wp_ajax_excluir_mentores', 'excluir_mentores');
function excluir_mentores() {
  global $wpdb;
  $ids = isset($_POST['ids']) ? array_map('intval', (array) $_POST['ids']) : [];

  if (!empty($ids)) {
    $wpdb->query("DELETE FROM {$wpdb->prefix}mentores WHERE id IN (" . implode(',', $ids) . ")");
    wp_send_json_success();
  } else {
    wp_send_json_error('Nenhum mentor selecionado.');
  }
}

add_action('wp_ajax_buscar_mentores', 'buscar_mentores');
add_action('wp_ajax_nopriv_buscar_mentores', 'buscar_mentores');

function buscar_mentores() {
    global $wpdb;
    $termo = sanitize_text_field($_GET['termo'] ?? '');
    $tabela = $wpdb->prefix . 'mentores'; // ajuste se necessário

    $query = $wpdb->prepare("SELECT * FROM $tabela WHERE nome LIKE %s", '%' . $wpdb->esc_like($termo) . '%');
    $result = $wpdb->get_results($query);

    wp_send_json($result);
}

// ============================
// LISTAR ÁREAS DE ATUAÇÃO
// ============================
add_action('wp_ajax_listar_areas_atuacao', function() {
  global $wpdb;
  $areas = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}areas_atuacao ORDER BY nome ASC");
  wp_send_json($areas);
});

// ============================
// LISTAR EXPERIÊNCIAS
// ============================
add_action('wp_ajax_listar_experiencias', function() {
  global $wpdb;
  $area_id = intval($_GET['area_id']);
  $experiencias = $wpdb->get_results($wpdb->prepare(
    "SELECT * FROM {$wpdb->prefix}experiencias WHERE area_id = %d ORDER BY nome ASC", $area_id
  ));
  wp_send_json($experiencias);
});
?>