<?php
/**
 * Template Name: Gestão de Startups
 */
get_header();
?>

<!-- CSS da página -->
<link rel="stylesheet" href="<?php echo get_template_directory_uri(); ?>/assets/css/startups.css">
<style>
.incubado-card {
  display: inline-block;
  background: #f0f0f0;
  padding: 5px 10px;
  margin: 5px;
  border-radius: 4px;
  position: relative;
}

.remover-incubado {
  background: #ff4444;
  color: white;
  border: none;
  border-radius: 50%;
  width: 20px;
  height: 20px;
  cursor: pointer;
  margin-left: 5px;
}

.selected {
  background-color: #e8f5e8;
}
</style>

<div class="voltar">
    <a href="http://portal-uscs-inova.local/incubadora/" class="btn voltar">Voltar</a>
</div>

<div class="startups-container">
  <h2>Gestão de Startups</h2>

  <!-- Tabela de visualização -->
  <div id="barra-pesquisa">
    <input type="text" id="pesquisa-startups" placeholder="Pesquisar startups..." />
  </div>
  
  <div class="startups-lista">
    <table>
      <thead>
        <tr>
          <th><input type="checkbox" id="selecionar-todos"></th>
          <th>Startup</th>
          <th>Mentor</th>
          <th>Equipe</th>
          <th>Email</th>
          <th>Etapa</th>
        </tr>
      </thead>
      <tbody id="lista-startups">
        <!-- Preenchido dinamicamente via JavaScript -->
      </tbody>
    </table>
  </div>

  <!-- Botões de ação -->
  <div class="botoes-acao">
    <button type="button" id="btn-editar" class="btn">Editar</button>
    <button type="button" id="btn-excluir" class="btn">Excluir</button>
  </div>

  <!-- Formulário de cadastro de startup -->
  <form id="form-adicionars">
    <h3>Adicionar Startup</h3>

    <input type="text" name="nome" placeholder="Nome da Startup" required>
    <input type="email" name="email" placeholder="E-mail de Contato">
    <input type="text" name="telefone" placeholder="Telefone de Contato">
    <input type="text" name="instituicao" placeholder="Instituição de Origem">

    <label>Mentor:</label>
    <span id="mentor-escolhido-nome" style="margin-left:10px;color:green;"></span>
    <button type="button" id="abrir-tabela-mentores">Selecionar Mentor</button>
    <input type="hidden" name="mentor_id" id="mentor-escolhido-id" required>
    <button type="button" id="abrir-novo-mentor">Cadastrar novo mentor</button>

    <!-- Campo para adicionar membros da equipe -->
    <div class="equipe-wrapper">
      <label>Equipe / Incubados:</label>
      <div id="incubados-escolhidos" style="margin: 10px 0;"></div>
      <div id="equipe-campos"></div>
      <button type="button" id="adicionar-equipe">Selecionar Membros</button>
    </div>

    <button type="button" id="abrir-modal-incubado">Cadastrar Membro da Equipe</button>
  
    <!-- Datas -->
    <div class="datas-wrapper">
      <label>Data de Início da Incubação:</label>
      <input type="date" name="data_inicio" required>

      <label>Data de Fim da Incubação:</label>
      <input type="date" name="data_fim" required>

      <label>Data de Renovação:</label>
      <input type="date" name="data_renovacao">

      <label>Data de Fechamento:</label>
      <input type="date" name="data_fechamento">
    </div>

    <label>Descrição da Idéia de Negócio:</label>
    <textarea name="descricao" rows="4"></textarea>
    
    <label>Características inovadoras do produto ou serviço:</label>
    <textarea name="caracteristicas" rows="4"></textarea>

    <label>Problemas que o produto ou serviço buscará resolver:</label>
    <textarea name="problemas" rows="4"></textarea>

    <label>Público-alvo potencial da solução (mercado):</label>
    <textarea name="publico" rows="4"></textarea>

    <label>Área(s) de atuação do empreendimento:</label>
    <textarea name="area" rows="4"></textarea>

    <label>Se já possui empresa estabelecida, indique o nome da empresa e CNPJ:</label>
    <input type="text" name="empresa_cnpj" placeholder="Nome da empresa e CNPJ">

    <label>Caso possua empresa estabelecida, a empresa possui faturamento? Serão solicitadas informações 
      comprobatórias posteriormente:</label>
    <textarea name="empresa_estabelecida" rows="4"></textarea>

    <label>Gostaria de solicitar isenção da mensalidade/taxa de incubação 
      (apenas para empreendimentos SEM FATURAMENTO) a 
      partir da contribuição em forma de contrapartida de 10 horas
      mensais para atuação em atividades do Inova USCS?:</label>
    <textarea name="solicitacao" rows="4"></textarea>

    <!-- Observações -->
    <label>Observações:</label>
    <textarea name="observacao" rows="4" placeholder="Observações adicionais..."></textarea>

    <button type="submit" id="add-startup">Adicionar Startup</button>
  </form>
</div>

<!-- Modal de Edição de Startup -->
<div id="modal-editar" class="modal1" style="display: none;">
  <div class="modal-conteudo">
    <h3>Editar Startup</h3>
    <form id="form-editars">
      <input type="hidden" name="id">
      <input type="text" name="nome" placeholder="Nome" required>
      <input type="email" name="email" placeholder="E-mail">
      <input type="text" name="telefone" placeholder="Telefone">
      <input type="text" name="instituicao" placeholder="Instituição">

      <button type="button" id="abrir-tabela-mentores-edicao">Selecionar Mentor</button>
      <span id="mentor-escolhido-nome-edicao" style="margin-left:10px;color:green;"></span>
      <input type="hidden" name="mentor_id" id="mentor-escolhido-id-edicao" required>

      <!-- Container onde os incubados selecionados aparecerão -->
      <div class="equipe-wrapper">
        <label>Equipe / Incubados:</label>
        <div id="incubados-escolhidos-edicao" style="margin: 10px 0;"></div>
        <div id="equipe-campos-edicao"></div>
        <button type="button" id="adicionar-equipe-edicao">Selecionar Membros</button>
      </div>

      <label>Data de Início:</label>
      <input type="date" name="data_inicio" required>

      <label>Data de Fim:</label>
      <input type="date" name="data_fim" required>

      <label>Data de Renovação:</label>
      <input type="date" name="data_renovacao">

      <label>Data de Fechamento:</label>
      <input type="date" name="data_fechamento">

      <label>Descrição da Idéia de Negócio:</label>
      <textarea name="descricao" rows="4"></textarea>
      
      <label>Características inovadoras do produto ou serviço:</label>
      <textarea name="caracteristicas" rows="4"></textarea>

      <label>Problemas que o produto ou serviço buscará resolver:</label>
      <textarea name="problemas" rows="4"></textarea>

      <label>Público-alvo potencial da solução (mercado):</label>
      <textarea name="publico" rows="4"></textarea>

      <label>Área(s) de atuação do empreendimento:</label>
      <textarea name="area" rows="4"></textarea>

      <label>Se já possui empresa estabelecida, indique o nome da empresa e CNPJ:</label>
      <input type="text" name="empresa_cnpj" placeholder="Nome da empresa e CNPJ">

      <label>Caso possua empresa estabelecida, a empresa possui faturamento? Serão solicitadas informações 
        comprobatórias posteriormente:</label>
      <textarea name="empresa_estabelecida" rows="4"></textarea>

      <label>Gostaria de solicitar isenção da mensalidade/taxa de incubação 
        (apenas para empreendimentos SEM FATURAMENTO) a 
        partir da contribuição em forma de contrapartida de 10 horas
        mensais para atuação em atividades do Inova USCS?:</label>
      <textarea name="solicitacao" rows="4"></textarea>

      <!-- Observações -->
      <label>Observações:</label>
      <textarea name='observacao' rows="4" placeholder="Observações adicionais..."></textarea>

      <div class="botoes-modal">
        <button type="submit">Salvar</button>
        <button type="button" id="fechar-editar">Cancelar</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal de Cadastro de Novo Mentor -->
<div id="abrir-modal-mentor" class="modal" style="display: none;">
  <div class="modal-conteudo">
    <h3>Cadastrar Novo Mentor</h3>
    <form id="form-novo-mentor">
      <input type="text" name="nome" placeholder="Nome do Mentor" required>
      <input type="email" name="email" placeholder="E-mail do Mentor" required>
      <input type="text" name="telefone" placeholder="Telefone" required>
      <input type="text" name="instituicao" placeholder="Instituição" required>
      <label for="area_atuacao_id">Área de atuação:</label>
      <select name="area_atuacao_id" id="area_atuacao_id" required>
        <option value="">Selecione a área de atuação</option>
        <!-- Preencher via JS se desejar -->
      </select>
      <label>Experiências:</label>
      <div id="experiencias-checkboxes-mentor"></div>
      <div class="botoes-modal">
        <button type="submit">Salvar mentor</button>
        <button type="button" id="cancelar-novo-mentor">Cancelar</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal de Visualização de Startup -->
<div id="modal-visualizar" class="modal" style="display:none;">
  <div class="modal-conteudo">
    <h3>Visualizar Startup</h3>
    <p><strong>Nome:</strong> <span data-field="nome"></span></p>
    <p><strong>Email:</strong> <span data-field="email"></span></p>
    <p><strong>Telefone:</strong> <span data-field="telefone"></span></p>
    <p><strong>Instituição:</strong> <span data-field="instituicao"></span></p>
    <p><strong>Mentor:</strong> <span data-field="mentor_nome"></span></p>
    <p><strong>Equipe:</strong> <span data-field="equipe"></span></p>
    <p><strong>Data de Início:</strong> <span data-field="data_inicio"></span></p>
    <p><strong>Data de Fim:</strong> <span data-field="data_fim"></span></p>
    <p><strong>Data de Renovação:</strong> <span data-field="data_renovacao"></span></p>
    <p><strong>Data de Fechamento:</strong> <span data-field="data_fechamento"></span></p>
    <p data-long="true"><strong>Descrição da Idéia de Negócio:</strong> <span data-field="descricao"></span></p>
    <p data-long="true"><strong>Características Inovadoras:</strong> <span data-field="caracteristicas"></span></p>
    <p data-long="true"><strong>Problemas a Resolver:</strong> <span data-field="problemas"></span></p>
    <p data-long="true"><strong>Público-Alvo:</strong> <span data-field="publico"></span></p>
    <p data-long="true"><strong>Área(s) de Atuação:</strong> <span data-field="area"></span></p>
    <p><strong>Empresa CNPJ:</strong> <span data-field="empresa_cnpj"></span></p>
    <p><strong>Empresa Estabelecida:</strong> <span data-field="empresa_estabelecida"></span></p>
    <p data-long="true"><strong>Solicitação de Isenção:</strong> <span data-field="solicitacao"></span></p>
    <p><strong>Etapa:</strong> <span data-field="etapa_nome"></span></p>
    <p data-long="true"><strong>Observação:</strong> <span data-field="observacao"></span></p>
    <button class="fechar" id="fechar-visualizar">Fechar</button>
  </div>
</div>

<!-- Modal para cadastrar incubado -->
<div id="modal-incubado" class="modal1" style="display: none;">
  <div class="modal-conteudo">
    <form id="form-adicionar-incubado">
      <h3>Adicionar Incubado</h3>
      <input type="text" name="nome" placeholder="Nome do Incubado" required>
      <input type="text" name="telefone" placeholder="Telefone" required>
      <input type="email" name="email" placeholder="E-mail (opcional)">
      <input type="text" name="instituicao" placeholder="Instituição de origem" required>
      <div class="botoes-modal">
        <button type="submit">Adicionar Incubado</button>
        <button type="button" id="fechar-incubado">Cancelar</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal de seleção de mentor -->
<div id="modal-tabela-mentores" class="modal1" style="display:none;">
  <div class="modal-conteudo">
    <h3>Selecione um Mentor</h3>
    <!-- Barra de pesquisa e filtros no modal de mentor -->
    <div class="filtros-mentores">
      <input type="text" id="pesquisa-mentores-modal" placeholder="Pesquisar mentor..." >
      <label for="ordenar-mentores">Ordenar por:</label>
      <select id="ordenar-mentores" style="padding:8px 12px; border-radius:6px; border:1px solid #ccc;">
        <option value="nome">Nome</option>
        <option value="area">Área de Atuação</option>
        <option value="experiencia">Experiência</option>
      </select>
    </div>
    <table style="width:100%;">
      <thead>
        <tr>
          <th></th>
          <th>Nome</th>
          <th>Área de Atuação</th>
          <th>Experiências</th>
        </tr>
      </thead>
      <tbody id="tabela-lista-mentores">
        <!-- Preenchido via JS -->
      </tbody>
    </table>
    <div class="botoes-modal">
      <button type="button" id="fechar-tabela-mentores">Cancelar</button>
      <button type="button" id="abrir-mentor-selecionado">Selecionar Mentor</button>
    </div>
  </div>
</div>

<!-- Modal de seleção de mentor (edição) -->
<div id="modal-tabela-mentores-edicao" class="modal1" style="display:none;">
  <div class="modal-conteudo">
    <h3>Selecione um Mentor</h3>
    <!-- Barra de pesquisa e filtros no modal de mentor -->
    <div class="filtros-mentores" style="display:flex; gap:12px; margin-bottom:12px; align-items:center;">
      <input type="text" id="pesquisa-mentores-modal-edicao" placeholder="Pesquisar mentor..." style="flex:1; padding:8px 12px; border-radius:6px; border:1px solid #ccc;">
      <label for="ordenar-mentores-edicao">Ordenar por:</label>
      <select id="ordenar-mentores-edicao" style="padding:8px 12px; border-radius:6px; border:1px solid #ccc;">
        <option value="nome">Nome</option>
        <option value="area">Área de Atuação</option>
        <option value='experiencia'>Experiência</option>
      </select>
    </div>
    <table style="width:100%;">
      <thead>
        <tr>
          <th></th>
          <th>Nome</th>
          <th>Área de Atuação</th>
          <th>Experiências</th>
        </tr>
      </thead>
      <tbody id="tabela-lista-mentores-edicao">
        <!-- Preenchido via JS -->
      </tbody>
    </table>
    <div class="botoes-modal">
      <button type="button" id="fechar-tabela-mentores-edicao">Cancelar</button>
      <button type="button" id="confirmar-mentor-selecionado-edicao">Selecionar Mentor</button>
    </div>
  </div>
</div>

<!-- Container para detalhes do mentor selecionado -->
<div id="mentor-detalhes" style="display:none; margin-top:10px;">
  <table>
    <thead>
      <tr>
        <th>Nome</th>
        <th>Área de Atuação</th>
        <th>Experiências</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td id="mentor-nome"></td>
        <td id="mentor-area"></td>
        <td id="mentor-experiencias"></td>
      </tr>
    </tbody>
  </table>
</div>

<!-- Modal de seleção de incubado -->
<div id="modal-tabela-incubados" class="modal1" style="display:none;">
  <div class="modal-conteudo">
    <h3>Selecione Incubados</h3>
    <div class="filtros-incubados" style="display:flex; gap:12px; margin-bottom:12px; align-items:center;">
      <input type="text" id="pesquisa-incubados-modal" placeholder="Pesquisar incubado..." style="flex:1; padding:8px 12px; border-radius:6px; border:1px solid #ccc;">
    </div>
    <table style="width:100%;">
      <thead>
        <tr>
          <th></th>
          <th>Nome</th>
          <th>Instituição</th>
          <th>Email</th>
        </tr>
      </thead>
      <tbody id="tabela-lista-incubados">
        <!-- Preenchido via JS -->
      </tbody>
    </table>
    <div class="botoes-modal">
      <button type="button" id="fechar-tabela-incubados">Cancelar</button>
      <button type="button" id="confirmar-incubados-selecionados">Selecionar</button>
    </div>
  </div>
</div>

<?php
get_footer();