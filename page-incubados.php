<?php
/**
 * Template Name: Gestão de Incubados
 */

get_header();
?>

<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/css/incubados.css">
<div class="voltar">
    <a href="http://portal-uscs-inova.local/incubadora/" class="btn voltar">Voltar</a>
  </div>
<!-- Adicionamos o atributo data-is-admin -->
<div class="incubados-container" data-is-admin="<?php echo current_user_can('manage_options') ? 1 : 0; ?>">



  <h2>Gestão de Incubados</h2>
<div id="barra-pesquisa">
  <input type="text" id="pesquisa-incubados" placeholder="Pesquisar..." />
</div>

  <div class="incubados-lista">
    <table>
      <thead>
        <tr>
          <th><input type="checkbox" id="selecionar-todos"></th>
          <th>Nome</th>
          <th>Telefone</th>
          <th>Email</th>
          <th>Instituição</th>
          <th>Startup</th>
        </tr>
      </thead>
      <tbody id="lista-incubados">
        <!-- Preenchido via JS -->
      </tbody>
    </table>
  </div>

  <div class="botoes-acao">
    <button type="button" id="editar-incubado" class="btn editar">Editar</button>
    <button type="button" id="excluir-incubado" class="btn excluir">Excluir</button>
  </div>

  <form id="form-adicionari" class="form-adicionar-incubado">
    <h3>Adicionar Incubado</h3>
    <input type="text" name="nome" placeholder="Nome do Incubado" required>
    <input type="text" name="telefone" placeholder="Telefone" required>
    <input type="email" name="email" placeholder="E-mail (opcional)">
    <input type="text" name="instituicao" placeholder="Instituição de origem" required>

   

<div class="botoes-modal">
    <button type="submit">Adicionar Incubado</button>
  </form>
</div>


<!-- Modal de Edição -->
<div id="modal-editar" class="modal">
  <div class="modal-conteudo">
    <h3>Editar Incubado</h3>
    <form id="form-editari">
      <input type="hidden" name="id">
      <input type="text" name="nome" placeholder="Nome" required>
      <input type="text" name="telefone" placeholder="Telefone" required>
      <input type="email" name="email" placeholder="E-mail">
      <input type="text" name="instituicao" placeholder="Instituição" required>
      <div class="botoes-modal">
        <button type="submit">Salvar</button>
        <button type="button" id="cancelar-editar">Cancelar</button>
      </div>
    </form>
  </div>
</div>
</div>

<?php get_footer(); ?>
