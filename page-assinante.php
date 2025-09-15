<?php
/**
 * Template Name: Página do Assinante
 * Description: Dashboard da startup vinculada ao e-mail do usuário assinante.
 */

// ===========================
// Verifica se usuário está logado
// ===========================
if ( ! is_user_logged_in() ) {
    wp_redirect( home_url('/login') );
    exit;
}

$current_user = wp_get_current_user();

// ===========================
// Segurança: apenas assinantes
// ===========================
if ( ! in_array('subscriber', $current_user->roles) ) {
    wp_redirect( home_url('/privada') );
    exit;
}

// ===========================
// Pega o e-mail do usuário logado
// ===========================
$email = $current_user->user_email;

// ===========================
// Conecta ao banco
// ===========================
global $wpdb;
$tabela_startups = $wpdb->prefix . 'startups';
$tabela_etapas   = $wpdb->prefix . 'etapas';
$tabela_mentores = $wpdb->prefix . 'mentores';
$tabela_incubados = $wpdb->prefix . 'incubados';

// ===========================
// Busca dados da startup pelo e-mail
// ===========================
$startup = $wpdb->get_row( $wpdb->prepare(
    "SELECT * FROM $tabela_startups WHERE email = %s LIMIT 1",
    $email
) );

// ===========================
// Nome do mentor
// ===========================
$mentor_nome = 'Não definido';
if ( $startup && ! empty($startup->mentor_id) ) {
    $mentor = $wpdb->get_row( $wpdb->prepare(
        "SELECT nome FROM $tabela_mentores WHERE id = %d",
        intval($startup->mentor_id)
    ) );
    if ( $mentor && ! empty($mentor->nome) ) {
        $mentor_nome = $mentor->nome;
    }
}

// ===========================
// Nome da equipe - CORREÇÃO
// ===========================
$equipe_nomes = 'Não definido';
if ($startup && !empty($startup->equipe)) {
    // Converte a string de IDs em array
    $ids_equipe = explode(',', $startup->equipe);
    $ids_equipe = array_map('intval', $ids_equipe);
    $ids_equipe = array_filter($ids_equipe);
    
    if (!empty($ids_equipe)) {
        $placeholders = implode(',', array_fill(0, count($ids_equipe), '%d'));
        $query = $wpdb->prepare(
            "SELECT nome FROM $tabela_incubados WHERE id IN ($placeholders)",
            $ids_equipe
        );
        
        $nomes = $wpdb->get_col($query);
        $equipe_nomes = !empty($nomes) ? implode(', ', $nomes) : 'Não definido';
    }
}

// ===========================
// Nome da etapa
// ===========================
$etapa_nome = 'Não definido';
if ( $startup && ! empty($startup->etapa_id) ) {
    $etapa = $wpdb->get_row( $wpdb->prepare(
        "SELECT nome FROM $tabela_etapas WHERE id = %d",
        intval($startup->etapa_id)
    ) );
    if ( $etapa && ! empty($etapa->nome) ) {
        $etapa_nome = $etapa->nome;
    }
}

get_header();
?>

<style>
:root {
    --cor-primaria: #1e3a8a;
    --cor-secundaria: #005177;
    --cor-sucesso: #28a745;
    --cor-perigo: #dc3545;
    --cor-cinza-claro: #f8f9fa;
    --cor-cinza-escuro: #6c757d;
    --cor-fundo: #fff;
    --raio-borda: 8px;
    --transicao-suave: 0.3s ease;
    --fonte-principal: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

.assinante-dashboard { max-width: 1100px; margin: 40px auto; font-family: var(--fonte-principal); color: var(--cor-cinza-escuro); }
.assinante-dashboard h1 { text-align: center; margin-bottom: 30px; color: var(--cor-primaria); }
.dashboard-row { display: flex; flex-wrap: wrap; gap: 20px; margin-bottom: 30px; }
.card { flex: 1 1 300px; padding: 20px; background: var(--cor-fundo); border-radius: var(--raio-borda); box-shadow: 0 2px 8px rgba(0,0,0,0.1); transition: var(--transicao-suave); word-wrap: break-word; overflow-wrap: break-word; }
.card h3 { margin-top: 0; margin-bottom: 15px; color: var(--cor-secundaria); }
.collapse-btn { padding: 10px 20px; background: var(--cor-primaria); color: #fff; border: none; border-radius: var(--raio-borda); cursor: pointer; margin-bottom: 15px; transition: var(--transicao-suave); }
.collapse-btn:hover { background: var(--cor-secundaria); }
.collapse-content { display: none; }
.collapse-content p { margin-bottom: 10px; }
.long-text { white-space: pre-wrap; word-wrap: break-word; max-height: 200px; overflow-y: auto; padding: 10px; background: var(--cor-cinza-claro); border-radius: var(--raio-borda); }
.dashboard-container { background-color: var(--cor-primaria); color: #fff; padding: 20px; border-radius: var(--raio-borda); margin-bottom: 30px; }
.dashboard-title { margin: 0 0 20px 0; font-size: 1.5em; text-align: center; }
.dashboard-cards { display: flex; flex-wrap: wrap; gap: 15px; justify-content: center; }
.dashboard-cards .card { background-color: var(--cor-fundo); color: var(--cor-cinza-escuro); flex: 1 1 150px; padding: 15px; border-radius: var(--raio-borda); text-align: center; box-shadow: 0 2px 6px rgba(0,0,0,0.1); transition: var(--transicao-suave); }
.dashboard-cards .card h3 { margin-top: 0; margin-bottom: 10px; font-size: 1.1em; color: var(--cor-secundaria); }
.dashboard-cards .card p { font-size: 1.5em; margin: 0; font-weight: bold; }
</style>

<div class="assinante-dashboard">
    <h1> <?php echo esc_html($startup->nome ?: 'Não definido'); ?></p></h1>
    <?php if ( $startup ): ?>
        <div class="dashboard-row">
            <div class="card">
                <h3>Informações Básicas</h3>
                <p><strong>Nome:</strong> <?php echo esc_html($startup->nome ?: 'Não definido'); ?></p>
                <p><strong>Etapa:</strong> <?php echo esc_html($etapa_nome); ?></p>
                <p><strong>Mentor:</strong> <?php echo esc_html($mentor_nome); ?></p>
            </div>

            <div class="card">
                <h3>Contato & Instituição</h3>
                <p><strong>Contato:</strong> <?php echo esc_html($startup->telefone ?: 'Não definido'); ?></p>
                <p><strong>Instituição:</strong> <?php echo esc_html($startup->instituicao ?: 'Não definido'); ?></p>
                <p><strong>Email:</strong> <?php echo esc_html($startup->email); ?></p>
            </div>
        </div>

        <div class="card">
            <button class="collapse-btn" onclick="this.nextElementSibling.style.display=this.nextElementSibling.style.display==='block'?'none':'block'">
                Visualizar informações gerais
            </button>
            <div class="collapse-content">
               <p><strong>Equipe:</strong> <?php echo esc_html($equipe_nomes); ?></p>
                <p><strong>Data de Início:</strong> <?php echo esc_html($startup->data_inicio ?: 'Não definido'); ?></p>
                <p><strong>Data de Fim:</strong> <?php echo esc_html($startup->data_fim ?: 'Não definido'); ?></p>
                <p><strong>Data de Renovação:</strong> <?php echo esc_html($startup->data_renovacao ?: 'Não definido'); ?></p>
                <p><strong>Data de Fechamento:</strong> <?php echo esc_html($startup->data_fechamento ?: 'Não definido'); ?></p>
                <p><strong>Área(s) de Atuação:</strong> <?php echo esc_html($startup->area ?: 'Não definido'); ?></p>
                <p><strong>Público-Alvo:</strong> <?php echo esc_html($startup->publico ?: 'Não definido'); ?></p>
                <p><strong>Empresa CNPJ:</strong> <?php echo esc_html($startup->empresa_estabelecida ?: 'Não definido'); ?></p>
                <p><strong>Solicitação de Isenção:</strong> <?php echo esc_html($startup->solicitacao ?: 'Não definido'); ?></p>
                <p><strong>Observação:</strong> <?php echo esc_html($startup->observacao ?: 'Não definido'); ?></p>

                <p class="long-text"><strong>Descrição da Ideia de Negócio:</strong><br><?php echo esc_html($startup->descricao ?: 'Não definido'); ?></p>
                <p class="long-text"><strong>Características Inovadoras:</strong><br><?php echo esc_html($startup->caracteristicas ?: 'Não definido'); ?></p>
                <p class="long-text"><strong>Problemas a Resolver:</strong><br><?php echo esc_html($startup->problemas ?: 'Não definido'); ?></p>
            </div>
        </div>

        <div class="dashboard-container">
            <h2 class="dashboard-title">Startups Ativas</h2>
            <div class="dashboard-cards">
                <div class="card"><h3>Ideação</h3><p id="dash-ideacao">0</p></div>
                <div class="card"><h3>Validação-MVP</h3><p id="dash-mvp">0</p></div>
                <div class="card"><h3>Operação</h3><p id="dash-operacao">0</p></div>
                <div class="card"><h3>Escala</h3><p id="dash-escala">0</p></div>
                <div class="card"><h3>Total</h3><p id="dash-total">0</p></div>
            </div>
        </div>

    <?php else: ?>
        <p>Nenhuma startup vinculada ao seu e-mail foi encontrada.</p>
    <?php endif; ?>
</div>

<?php get_footer(); ?>
