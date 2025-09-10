<?php
/**
 * Template Name: Gestão de Mentores
 */
get_header();
?>

<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/css/mentores.css">

<!-- Adicionamos o atributo data-is-admin -->
 <div class="voltar">
    <a href="http://portal-uscs-inova.local/incubadora/" class="btn voltar">Voltar</a>
  </div>
<div class="mentores-container" data-is-admin="<?php echo current_user_can('manage_options') ? 1 : 0; ?>">
  
  <h2>Gestão de Mentores</h2>

  
<div id="barra-pesquisa">
  <input type="text" id="pesquisa-mentores" placeholder="Pesquisar mentores..." />
</div>
  <div class="mentores-lista">
    
    <table>
      <thead>
        <tr>
          <th><input type="checkbox" id="selecionar-todos"></th>
          <th>Nome</th>
          <th>Email</th>
          <th>Telefone</th>
          <th>Instituição</th>
          <th>Área de Atuação</th>
          <th>Experiências</th>
        </tr>
      </thead>
      <tbody id="lista-mentores">
        <!-- Populado via JS -->
      </tbody>
    </table>
  </div>

  <div class="botoes-acao">
    <button type="button" id="btn-editar-mentor" class="btn editar">Editar</button>
    <button type="button" id="excluir-mentor" class="btn excluir">Excluir</button>
  </div>

  <form id="form-adicionar-mentor" class="form-mentor">
    <h3>Adicionar Mentor</h3>
    <input type="text" name="nome" placeholder="Nome do Mentor" required>
    <input type="email" name="email" placeholder="E-mail do Mentor" required>
    <input type="text" name="telefone" placeholder="Telefone" required>
    <input type="text" name="instituicao" placeholder="Instituição" required>
    
    <label for="select-area-atuacao">Área de atuação:</label>
<select name="area_atuacao_id" id="select-area-atuacao" required>
  <option value="">Selecione a área de atuação</option>
</select>

<label>Experiências:</label>
<div id="experiencias-checkboxes"></div>

    <div class="botoes-modal">
      <button type="submit">Adicionar Mentor</button>
    </div>
  </form>
</div>

<!-- Modal de Edição -->
<div id="modal-editar" class="modal modal-editar-grande">
  <div class="modal-conteudo">
    <h3>Editar Mentor</h3>
    <form id="form-editarm">
      <input type="hidden" name="id">
      <input type="text" name="nome" placeholder="Nome" required>
      <input type="email" name="email" placeholder="E-mail" required>
      <input type="text" name="telefone" placeholder="Telefone" required>
      <input type="text" name="instituicao" placeholder="Instituição" required>

      <label for="editar-area-atuacao">Área de atuação:</label>
      <select name="area_atuacao_id" id="editar-area-atuacao">
        <option value="">Selecione a área de atuação</option>
      </select>

      <label>Experiências:</label>
      <div id="editar-experiencias-checkboxes"></div>

      <div class="botoes-modal">
        <button type="submit">Salvar</button>
        <button type="button" id="cancelar-editar">Cancelar</button>
      </div>
    </form>
  </div>
</div><?php get_footer(); ?>