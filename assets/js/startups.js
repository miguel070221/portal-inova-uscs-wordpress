jQuery(document).ready(function ($) {
  // ===========================
  // Selecionar/Deselecionar todos os checkboxes
  // ===========================
  $('#selecionar-todos').off('change').on('change', function () {
    const marcado = $(this).is(':checked');
    $('#lista-startups input[type="checkbox"]').prop('checked', marcado);
  });

  $(document).off('change', '#lista-startups input[type="checkbox"]').on('change', '#lista-startups input[type="checkbox"]', function () {
    const total = $('#lista-startups input[type="checkbox"]').length;
    const marcados = $('#lista-startups input[type="checkbox"]:checked').length;
    $('#selecionar-todos').prop('checked', total === marcados);
  });

  // ===========================
  // Variáveis globais
  // ===========================
  let incubadosDisponiveis = [];
  let incubadosSelecionados = [];
  let incubadosSelecionadosEdicao = [];

  // ===========================
  // Carregar incubados
  // ===========================
  async function carregarIncubados() {
    const res = await fetch('/wp-admin/admin-ajax.php?action=listar_incubados');
    incubadosDisponiveis = await res.json();
  }
  carregarIncubados();

  // ===========================
  // Carregar mentores
  // ===========================
  function carregarMentores() {
    $.get(ajaxurl, { action: 'get_mentores' }, function (data) {
      const select1 = $('#select-mentor');
      const select2 = $('#editar-mentor');

      select1.empty().append('<option value="">Selecione um mentor</option>');
      select2.empty().append('<option value="">Selecione um mentor</option>');

      data.forEach(function (mentor) {
        const area = mentor.area || mentor.area_nome || '—';
        const experiencias = mentor.experiencias || '—';

        const option = `<option value="${mentor.id}">
                          ${mentor.nome} — Área: ${area} — Exp: ${experiencias}
                        </option>`;
        select1.append(option);
        select2.append(option);
      });
    });
  }
  carregarMentores();

  // ===========================
  // Carregar áreas de atuação
  // ===========================
  function carregarAreasAtuacao() {
    $.get(ajaxurl, { action: 'listar_areas_select' }, function (response) {
      if (response.success) {
        $('#area_atuacao_id').html(response.data);
      }
    });
  }
  carregarAreasAtuacao();

  // ===========================
  // Carregar experiências quando área for selecionada
  // ===========================
  $('#area_atuacao_id').off('change').on('change', function () {
    const areaId = $(this).val();
    if (areaId) {
      $.get(ajaxurl, { action: 'listar_experiencias', area_id: areaId }, function (exps) {
        const container = $('#experiencias-checkboxes-mentor').empty();
        if (exps.length > 0) {
          exps.forEach(function (exp) {
            container.append(`
              <div>
                <input type="checkbox" name="experiencia_ids[]" value="${exp.id}" id="exp-${exp.id}">
                <label for="exp-${exp.id}">${exp.nome}</label>
              </div>
            `);
          });
        } else {
          container.append('<p>Nenhuma experiência encontrada para esta área.</p>');
        }
      });
    } else {
      $('#experiencias-checkboxes-mentor').empty();
    }
  });
  // ===========================
  // FUNÇÕES PARA INCUBADOS (CRIAÇÃO)
  // ===========================
  
  // Abrir modal de incubados (criação)
  $('#adicionar-equipe').off('click').on('click', function() {
    $('#modal-tabela-incubados').data('modo', 'criacao').fadeIn();
    carregarTabelaIncubados();
  });

  // Carregar incubados do backend
  function carregarTabelaIncubados() {
    $.get(ajaxurl, { action: 'listar_incubados' }, function(incubados) {
      window.incubadosCache = incubados;
      renderTabelaIncubados();
    });
  }

  // Renderizar tabela com incubados
  function renderTabelaIncubados() {
    let lista = window.incubadosCache || [];
    const termo = $('#pesquisa-incubados-modal').val()?.toLowerCase() || '';
    
    if (termo) {
      lista = lista.filter(i => 
        (i.nome || '').toLowerCase().includes(termo) ||
        (i.instituicao || '').toLowerCase().includes(termo) ||
        (i.email || '').toLowerCase().includes(termo)
      );
    }
    
    const tbody = $('#tabela-lista-incubados').empty();
    
    lista.forEach(function(incubado) {
      const estaSelecionado = incubadosSelecionados.find(sel => sel.id == incubado.id);
      
      tbody.append(`
        <tr class="${estaSelecionado ? 'selected' : ''}">
          <td><input type="checkbox" name="incubado_checkbox" value="${incubado.id}" 
               data-nome="${incubado.nome}" data-instituicao="${incubado.instituicao}" 
               data-email="${incubado.email}" ${estaSelecionado ? 'checked' : ''}></td>
          <td>${incubado.nome}</td>
          <td>${incubado.instituicao || '—'}</td>
          <td>${incubado.email || '—'}</td>
        </tr>
      `);
    });
  }

  // Confirmar seleção de incubados
  $('#confirmar-incubados-selecionados').off('click').on('click', function() {
    const modo = $('#modal-tabela-incubados').data('modo');
    
    if (modo === 'criacao') {
      incubadosSelecionados = [];
      
      $('#tabela-lista-incubados input[name="incubado_checkbox"]:checked').each(function() {
        incubadosSelecionados.push({
          id: $(this).val(),
          nome: $(this).data('nome'),
          instituicao: $(this).data('instituicao'),
          email: $(this).data('email')
        });
      });
      
      atualizarIncubadosEscolhidos();
      renderEquipeCampos();
    } else if (modo === 'edicao') {
      incubadosSelecionadosEdicao = [];
      
      $('#tabela-lista-incubados input[name="incubado_checkbox"]:checked').each(function() {
        incubadosSelecionadosEdicao.push({
          id: $(this).val(),
          nome: $(this).data('nome'),
          instituicao: $(this).data('instituicao'),
          email: $(this).data('email')
        });
      });
      
      atualizarIncubadosEscolhidosEdicao();
      renderEquipeCamposEdicao();
    }
    
    $('#modal-tabela-incubados').fadeOut();
  });

  // Atualizar visualização dos incubados escolhidos
  function atualizarIncubadosEscolhidos() {
    if (incubadosSelecionados.length) {
      $('#incubados-escolhidos').html(
        '<strong>Incubados selecionados:</strong> ' +
        incubadosSelecionados.map(i => i.nome).join(', ')
      );
    } else {
      $('#incubados-escolhidos').empty();
    }
  }

  // Renderizar campos de equipe
  function renderEquipeCampos() {
    $('#equipe-campos').empty();
    incubadosSelecionados.forEach(function(incubado) {
      $('#equipe-campos').append(`
        <div class="incubado-card">
          <span>${incubado.nome}</span>
          <input type="hidden" name="equipe_incubados[]" value="${incubado.id}">
          <button type="button" class="remover-incubado" title="Remover">×</button>
        </div>
      `);
    });
  }

  // Remover incubado
  $(document).on('click', '.remover-incubado', function() {
    const id = $(this).siblings('input').val();
    incubadosSelecionados = incubadosSelecionados.filter(i => i.id != id);
    atualizarIncubadosEscolhidos();
    renderEquipeCampos();
  });

  // ===========================
  // FUNÇÕES PARA INCUBADOS (EDIÇÃO)
  // ===========================
  
  // Abrir modal de incubados (edição)
  $('#adicionar-equipe-edicao').off('click').on('click', function() {
    $('#modal-tabela-incubados').data('modo', 'edicao').fadeIn();
    carregarTabelaIncubadosEdicao();
  });

  // Carregar incubados do backend para edição
  function carregarTabelaIncubadosEdicao() {
    $.get(ajaxurl, { action: 'listar_incubados' }, function(incubados) {
      window.incubadosCacheEdicao = incubados;
      renderTabelaIncubadosEdicao();
    });
  }

  // Renderizar tabela com incubados (edição)
  function renderTabelaIncubadosEdicao() {
    let lista = window.incubadosCacheEdicao || [];
    const termo = $('#pesquisa-incubados-modal').val()?.toLowerCase() || '';
    
    if (termo) {
      lista = lista.filter(i => 
        (i.nome || '').toLowerCase().includes(termo) ||
        (i.instituicao || '').toLowerCase().includes(termo) ||
        (i.email || '').toLowerCase().includes(termo)
      );
    }
    
    const tbody = $('#tabela-lista-incubados').empty();
    
    lista.forEach(function(incubado) {
      const estaSelecionado = incubadosSelecionadosEdicao.find(sel => sel.id == incubado.id);
      
      tbody.append(`
        <tr class="${estaSelecionado ? 'selected' : ''}">
          <td><input type="checkbox" name="incubado_checkbox" value="${incubado.id}" 
               data-nome="${incubado.nome}" data-instituicao="${incubado.instituicao}" 
               data-email="${incubado.email}" ${estaSelecionado ? 'checked' : ''}></td>
          <td>${incubado.nome}</td>
          <td>${incubado.instituicao || '—'}</td>
          <td>${incubado.email || '—'}</td>
        </tr>
      `);
    });
  }

  // Atualizar visualização dos incubados escolhidos (edição)
  function atualizarIncubadosEscolhidosEdicao() {
    if (incubadosSelecionadosEdicao.length) {
      $('#incubados-escolhidos-edicao').html(
        '<strong>Incubados selecionados:</strong> ' +
        incubadosSelecionadosEdicao.map(i => i.nome).join(', ')
      );
    } else {
      $('#incubados-escolhidos-edicao').empty();
    }
  }

  // Renderizar campos de equipe (edição)
  function renderEquipeCamposEdicao() {
    $('#equipe-campos-edicao').empty();
    incubadosSelecionadosEdicao.forEach(function(incubado) {
      $('#equipe-campos-edicao').append(`
        <div class="incubado-card">
          <span>${incubado.nome}</span>
          <input type="hidden" name="equipe_incubados_edicao[]" value="${incubado.id}">
          <button type="button" class="remover-incubado-edicao" title="Remover">×</button>
        </div>
      `);
    });
  }

  // Remover incubado (edição)
  $(document).on('click', '.remover-incubado-edicao', function() {
    const id = $(this).siblings('input').val();
    incubadosSelecionadosEdicao = incubadosSelecionadosEdicao.filter(i => i.id != id);
    atualizarIncubadosEscolhidosEdicao();
    renderEquipeCamposEdicao();
  });

  // Pesquisa no modal de incubados
  $(document).on('input', '#pesquisa-incubados-modal', function() {
    const modo = $('#modal-tabela-incubados').data('modo');
    if (modo === 'criacao') {
      renderTabelaIncubados();
    } else if (modo === 'edicao') {
      renderTabelaIncubadosEdicao();
    }
  });

  // ===========================
  // SELEÇÃO DE MENTORES
  // ===========================
  
  // Selecionar mentor no formulário principal
  $(document).on('click', '#abrir-mentor-selecionado', function() {
    const mentorSelecionado = $('input[name="mentor_radio"]:checked');
    if (mentorSelecionado.length) {
      $('#mentor-escolhido-id').val(mentorSelecionado.val());
      $('#mentor-escolhido-nome').text(mentorSelecionado.data('nome'));
      $('#modal-tabela-mentores').fadeOut();
    } else {
      alert('Selecione um mentor');
    }
  });

  // Selecionar mentor no formulário de edição
  $(document).on('click', '#confirmar-mentor-selecionado-edicao', function() {
    const mentorSelecionado = $('input[name="mentor_radio_edicao"]:checked');
    if (mentorSelecionado.length) {
      $('#mentor-escolhido-id-edicao').val(mentorSelecionado.val());
      $('#mentor-escolhido-nome-edicao').text(mentorSelecionado.data('nome'));
      $('#modal-tabela-mentores-edicao').fadeOut();
    } else {
      alert('Selecione um mentor');
    }
  });

  // ===========================
  // Modal de mentor
  // ===========================
  $('#abrir-novo-mentor').off('click').on('click', function () { $('#abrir-modal-mentor').fadeIn(); });
  $('#cancelar-novo-mentor').off('click').on('click', function () { 
    $('#form-novo-mentor')[0].reset(); 
    $('#experiencias-checkboxes-mentor').empty();
    $('#abrir-modal-mentor').fadeOut(); 
  });

  $('#form-novo-mentor').off('submit').on('submit', function (e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('action', 'adicionar_mentor');
    
    // Adicionar experiências selecionadas
    $('#experiencias-checkboxes-mentor input[type="checkbox"]:checked').each(function() {
        formData.append('experiencia_ids[]', this.value);
    });

    $.ajax({
        url: ajaxurl,
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        success: function (resp) {
            if (resp.success) {
                alert('Mentor adicionado com sucesso!');
                $('#form-novo-mentor')[0].reset();
                $('#experiencias-checkboxes-mentor').empty();
                $('#abrir-modal-mentor').fadeOut();
                carregarMentores();
            } else {
                alert('Erro ao adicionar mentor: ' + resp.data);
            }
        },
        error: function (xhr, status, error) {
            console.error("Erro AJAX:", status, error);
            alert("Erro no envio. Veja o console para detalhes.");
        }
    });
  });

  // ===========================
  // Modal de incubado
  // ===========================
  $('#abrir-modal-incubado').off('click').on('click', () => $('#modal-incubado').fadeIn());
  $('#fechar-incubado').off('click').on('click', () => $('#modal-incubado').fadeOut());
  $('#form-adicionar-incubado').off('submit').on('submit', async function (e) {
    e.preventDefault();
    const formData = new FormData(this);
    formData.append('action', 'cadastrar_incubado');
    const res = await fetch('/wp-admin/admin-ajax.php', { method: 'POST', body: formData });
    const data = await res.json();
    if (data.success) {
      alert(data.data.mensagem);
      this.reset();
      await carregarIncubados();
      $('#modal-incubado').fadeOut();
    } else alert('Erro: ' + data.data.mensagem);
  });

  // ===========================
  // Cadastrar startup
  // ===========================
  $('#form-adicionars').off('submit').on('submit', function (e) {
    e.preventDefault();
    if (!confirm('Você revisou todas as informações? Só será possível editar com um administrador.')) return;

    const formData = new FormData(this);
    formData.append('action', 'salvar_startup');

    $('#equipe-campos input[type="hidden"]').each(function () {
      formData.append('equipe_incubados[]', this.value);
    });

    $.ajax({
      url: startups_vars.ajaxurl,
      type: 'POST',
      data: formData,
      processData: false,
      contentType: false,
      success: function (resp) {
        if (resp.success) {
          alert(resp.data);
          $('#form-adicionars')[0].reset();
          incubadosSelecionados = [];
          atualizarIncubadosEscolhidos();
          renderEquipeCampos();
          carregarStartups();
        } else alert('Erro: ' + resp.data);
      },
      error: function (xhr, status, error) {
        console.error("Erro AJAX:", status, error);
        alert("Erro no envio. Veja o console para detalhes.");
      }
    });
  });

  // ===========================
  // Listar startups
  // ===========================
  function carregarStartups() {
      $.get(ajaxurl, { action: 'listar_startups' }, function (data) {
          const tbody = $('#lista-startups').empty();
          data.forEach(function (item) {
              let equipeTexto = '';
              if (item.equipe && typeof item.equipe === 'string') {
                  equipeTexto = item.equipe;
              } else if (Array.isArray(item.equipe)) {
                  equipeTexto = item.equipe.join(', ');
              }
              
              tbody.append(`
                  <tr class="linha-startup" data-id="${item.id}">
                      <td><input type="checkbox" value="${item.id}"></td>
                      <td>${item.nome || ''}</td>
                      <td>${item.mentor_nome || ''}</td>
                      <td>${equipeTexto || ''}</td>
                      <td>${item.email || ''}</td>
                      <td>${item.etapa_nome || 'Não definido'}</td>
                  </tr>
              `);
          });
      });
  }
  carregarStartups();

  // ===========================
  // Pesquisa de startups
  // ===========================
  $('#pesquisa-startups').off('input').on('input', function () {
    const termo = $(this).val().toLowerCase();
    $('#lista-startups tr.linha-startup').each(function () {
      const nome = $(this).find('td:nth-child(2)').text().toLowerCase();
      const mentor = $(this).find('td:nth-child(3)').text().toLowerCase();
      const email = $(this).find('td:nth-child(5)').text().toLowerCase();
      const etapa_nome = $(this).find('td:nth-child(6)').text().toLowerCase();
      if (nome.includes(termo) || mentor.includes(termo) || email.includes(termo) || etapa_nome.includes(termo)) $(this).show();
    
      else $(this).hide();
    });
  });

  // ===========================
  // Visualizar startup
  // ===========================
  $(document).off('dblclick', '.linha-startup').on('dblclick', '.linha-startup', function (e) {
    if ($(e.target).is('input[type="checkbox"]')) return;
    const id = $(this).data('id');
    $.get(ajaxurl, { action: 'get_startup', id }, function (data) {
      Object.keys(data).forEach(key => {
        $('#modal-visualizar [data-field="' + key + '"]').text(Array.isArray(data[key]) ? data[key].join(', ') : data[key]);
      });
      $('#modal-visualizar').fadeIn();
    });
  });
  $('#fechar-visualizar').off('click').on('click', () => $('#modal-visualizar').fadeOut());

  // ===========================
  // Editar startup (admin)
  // ===========================
  $('#btn-editar').off('click').on('click', async function () {
    
    if (incubadosDisponiveis.length === 0) await carregarIncubados();
    const selecionado = $('#lista-startups input[type="checkbox"]:checked');
    if (selecionado.length !== 1) return alert('Selecione apenas uma startup.');
    const id = selecionado.val();
    
    $.get(ajaxurl, { action: 'get_startup', id }, function (data) {
      Object.entries(data).forEach(([key, value]) => {
        const input = $('#form-editars [name="' + key + '"]');
        if (input.length) {
          if (key === 'mentor_id') {
            $('#mentor-escolhido-id-edicao').val(value);
            // Buscar nome do mentor
            $.get(ajaxurl, { action: 'get_mentores' }, function(mentores) {
              const mentor = mentores.find(m => m.id == value);
              if (mentor) {
                $('#mentor-escolhido-nome-edicao').text(mentor.nome);
              }
            });
          } else {
            input.val(value);
          }
        }
      });
      
      // Preencher incubados selecionados na edição
      incubadosSelecionadosEdicao = [];
      if (Array.isArray(data.equipe)) {
        data.equipe.forEach(nome => {
          const match = incubadosDisponiveis.find(i => i.nome === nome);
          if (match) {
            incubadosSelecionadosEdicao.push({
              id: match.id,
              nome: match.nome
            });
          }
        });
      }
      atualizarIncubadosEscolhidosEdicao();
      renderEquipeCamposEdicao();
      
      $('#modal-editar').fadeIn();
    });
  });
  $('#fechar-editar').off('click').on('click', () => $('#modal-editar').fadeOut());
  $('#form-editars').off('submit').on('submit', function (e) {
    e.preventDefault();
    const formData = new FormData(this);
    formData.append('action', 'editar_startup');
    $('#equipe-campos-edicao input[type="hidden"]').each(function () { 
      formData.append('equipe_incubados[]', this.value); 
    });

    $.ajax({
      url: ajaxurl,
      type: 'POST',
      data: formData,
      processData: false,
      contentType: false,
      success: function (resp) {
        if (resp.success) {
          alert(resp.data);
          $('#modal-editar').fadeOut();
          carregarStartups();
        } else alert('Erro: ' + resp.data);
      }
    });
  });

  // ===========================
  // Excluir startups (admin)
  // ===========================
  $('#btn-excluir').off('click').on('click', function () {
    
    const selecionados = $('#lista-startups input[type="checkbox"]:checked');
    if (selecionados.length === 0) return alert('Selecione pelo menos uma startup.');
    if (confirm('Deseja realmente excluir as startups selecionadas?')) {
      const ids = selecionados.map(function () { return this.value; }).get();
      $.post(ajaxurl, { action: 'excluir_startups', ids }, function (resp) {
        if (resp.success) {
          alert('Startups excluídas com sucesso!');
          carregarStartups();
        } else alert('Erro ao excluir: ' + resp.data);
      });
    }
  });

// ===========================
// Carregar e renderizar tabela de mentores
// ===========================
let mentoresCache = [];

function carregarTabelaMentores() {
  $.get(ajaxurl, { action: 'get_mentores' }, function (mentores) {
    mentoresCache = mentores;
    renderTabelaMentores();
  }).fail(function() {
    console.error('Erro ao carregar mentores');
  });
}

function renderTabelaMentores() {
  let lista = [...mentoresCache];
  const termo = $('#pesquisa-mentores-modal').val()?.toLowerCase() || '';
  
  if (termo) {
    lista = lista.filter(m =>
      (m.nome || '').toLowerCase().includes(termo) ||
      (m.area_nome || '').toLowerCase().includes(termo) ||
      (m.experiencias || '').toLowerCase().includes(termo)
    );
  }

  const ordem = $('#ordenar-mentores').val();
  lista.sort((a, b) => {
    if (ordem === 'nome') return a.nome.localeCompare(b.nome);
    if (ordem === 'area') return (a.area_nome || '').localeCompare(b.area_nome || '');
    if (ordem === 'experiencia') return (a.experiencias || '').localeCompare(b.experiencias || '');
    return 0;
  });

  const tbody = $('#tabela-lista-mentores').empty();
  
  if (lista.length === 0) {
    tbody.append(`
      <tr>
        <td colspan="4" class="text-center">Nenhum mentor encontrado</td>
      </tr>
    `);
    return;
  }
  
  lista.forEach(function (mentor) {
    // Formatar as experiências para exibição
    const experiencias = mentor.experiencias 
      ? mentor.experiencias.split(', ').map(exp => `<span class="badge bg-secondary me-1">${exp}</span>`).join('') 
      : '—';
    
    tbody.append(`
      <tr>
        <td><input type="radio" name="mentor_radio" value="${mentor.id}" data-nome="${mentor.nome}"></td>
        <td>${mentor.nome}</td>
        <td>${mentor.area_nome || '—'}</td>
        <td>${experiencias}</td>
      </tr>
    `);
  });
}

// ===========================
// Carregar tabela de mentores (edição)
// ===========================
let mentoresCacheEdicao = [];

function carregarTabelaMentoresEdicao() {
  $.get(ajaxurl, { action: 'get_mentores' }, function (mentores) {
    mentoresCacheEdicao = mentores;
    renderTabelaMentoresEdicao();
  }).fail(function() {
    console.error('Erro ao carregar mentores para edição');
  });
}

function renderTabelaMentoresEdicao() {
  let lista = [...mentoresCacheEdicao];
  const termo = $('#pesquisa-mentores-modal-edicao').val()?.toLowerCase() || '';
  
  if (termo) {
    lista = lista.filter(m =>
      (m.nome || '').toLowerCase().includes(termo) ||
      (m.area_nome || '').toLowerCase().includes(termo) ||
      (m.experiencias || '').toLowerCase().includes(termo)
    );
  }

  const ordem = $('#ordenar-mentores-edicao').val();
  lista.sort((a, b) => {
    if (ordem === 'nome') return a.nome.localeCompare(b.nome);
    if (ordem === 'area') return (a.area_nome || '').localeCompare(b.area_nome || '');
    if (ordem === 'experiencia') return (a.experiencias || '').localeCompare(b.experiencias || '');
    return 0;
  });

  const tbody = $('#tabela-lista-mentores-edicao').empty();
  
  if (lista.length === 0) {
    tbody.append(`
      <tr>
        <td colspan="4" class="text-center">Nenhum mentor encontrado</td>
      </tr>
    `);
    return;
  }
  
  lista.forEach(function (mentor) {
    // Formatar as experiências para exibição
    const experiencias = mentor.experiencias 
      ? mentor.experiencias.split(', ').map(exp => `<span class="badge bg-secondary me-1">${exp}</span>`).join('') 
      : '—';
    
    tbody.append(`
      <tr>
        <td><input type="radio" name="mentor_radio_edicao" value="${mentor.id}" data-nome="${mentor.nome}"></td>
        <td>${mentor.nome}</td>
        <td>${mentor.area_nome || '—'}</td>
        <td>${experiencias}</td>
      </tr>
    `);
  });
}

// Eventos de filtro/pesquisa
$(document).on('input', '#pesquisa-mentores-modal', renderTabelaMentores);
$(document).on('change', '#ordenar-mentores', renderTabelaMentores);

// Eventos de filtro/pesquisa no modal de edição
$(document).on('input', '#pesquisa-mentores-modal-edicao', renderTabelaMentoresEdicao);
$(document).on('change', '#ordenar-mentores-edicao', renderTabelaMentoresEdicao);


  // Abrir modal de seleção de mentor (edição)
  $('#abrir-tabela-mentores-edicao').off('click').on('click', function () {
    $('#modal-tabela-mentores-edicao').fadeIn();
    carregarTabelaMentoresEdicao();
  });

  // Fechar modal
  $('#fechar-tabela-mentores-edicao').off('click').on('click', function () {
    $('#modal-tabela-mentores-edicao').fadeOut();
  });

  // Abrir modal de seleção de mentor
  $('#abrir-tabela-mentores').off('click').on('click', function () {
    $('#modal-tabela-mentores').fadeIn();
    carregarTabelaMentores();
  });

  // Fechar modal
  $('#fechar-tabela-mentores').off('click').on('click', function () {
    $('#modal-tabela-mentores').fadeOut();
  });

  // Fechar modal de incubados
  $('#fechar-tabela-incubados').off('click').on('click', function () {
    $('#modal-tabela-incubados').fadeOut();
  });
});