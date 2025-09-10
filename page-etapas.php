<?php
/**
 * Template Name: Etapas Startups (Kanban)
 * Use este template para exibir o quadro Kanban.
 */

get_header();
?>

<div class="iu-kanban-wrap">
  <div class="voltar">
    <a href="http://portal-uscs-inova.local/incubadora/" class="btn voltar">Voltar</a>
  </div>
  <header class="iu-kanban-header">
    <h1>Etapas das Startups</h1>
    <p class="iu-kanban-sub">Caso identifique alguma informação incorreta, solicitamos que entre em contato com o administrador.</p>
    
  </header>

  <main id="iu-kanban-board" class="iu-kanban-board">
    <!-- Colunas serão renderizadas via JS (dados vindos dos endpoints AJAX) -->
  </main>

<div class="dashboard">
  <div class="card" >
    <h3>Ideação</h3>
    <p id="dash-ideacao">0</p>
  </div>

  <div class="card">
    <h3>Validação-MVP</h3>
    <p id="dash-mvp">0</p>
  </div>

  <div class="card">
    <h3>Operação</h3>
    <p id="dash-operacao">0</p>
  </div>

 <div class="card">
    <h3>Escala</h3>
    <p id="dash-escala">0</p>
  </div>

<div class="card">
    <h3>Total</h3>
    <p id="dash-total">0</p>
  </div>
</div>

  <!-- Botão flutuante para adicionar etapa (apenas visual; backend checa permissão) -->
  <button id="iu-add-etapa-btn" class="iu-add-etapa-btn" title="Adicionar etapa">＋</button>
</div>
<!-- Modal visualizar startup -->
<div id="modal-visualizar-startup" class="iu-modal" style="display:none;">
  <div class="iu-modal-overlay"></div>
  <div class="iu-modal-content">
    <button id="fechar-modal-visualizar" class="iu-modal-close" title="Fechar">×</button>
    <h2 id="visualizar-nome"></h2>
    <p><strong>Email:</strong> <span id="visualizar-email"></span></p>
    <p><strong>Telefone:</strong> <span id="visualizar-telefone"></span></p>
    <p><strong>Instituição:</strong> <span id="visualizar-instituicao"></span></p>
    <p><strong>Mentor:</strong> <span id="visualizar-mentor"></span></p>
    <p><strong>Equipe:</strong> <span id="visualizar-equipe"></span></p>
    <p><strong>Etapa:</strong> <span id="visualizar-etapa"></span></p>
    <p><strong>Início:</strong> <span id="visualizar-data-inicio"></span></p>
    <p><strong>Fim:</strong> <span id="visualizar-data-fim"></span></p>
    <p><strong>Renovação:</strong> <span id="visualizar-data-renovacao"></span></p>
    <p><strong>Fechamento:</strong> <span id="visualizar-data-fechamento"></span></p>
    <div><strong>Observação:</strong><div id="visualizar-observacao"></div></div>
  </div>
</div>

<div id="modal-startups-etapa" style="display:none; position:fixed; top:50%; left:50%; transform:translate(-50%,-50%); background:#fff; padding:20px; border-radius:8px; box-shadow:0 4px 10px rgba(0,0,0,0.3); z-index:9999; max-width:500px; width:90%;">
  <h3 id="modal-startups-etapa-title">Startups da etapa</h3>
  <ul id="modal-startups-etapa-list" style="margin-top:10px; padding-left:20px;"></ul>
  <button id="modal-startups-etapa-close" style="margin-top:10px;">Fechar</button>
</div>


<?php
get_footer();
