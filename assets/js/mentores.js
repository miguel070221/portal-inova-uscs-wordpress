jQuery(document).ready(function ($) {
  // ======================
  // Carregar mentores
  // ======================
  function carregarMentores() {
    $.get(ajaxurl, { action: 'listar_mentores' }, function (data) {
      const tbody = $('#lista-mentores').empty();
      data.forEach(mentor => {
        tbody.append(`
          <tr class="linha-mentores">
            <td><input type="checkbox" value="${mentor.id}"></td>
            <td>${mentor.nome}</td>
            <td>${mentor.email}</td>
            <td>${mentor.telefone}</td>
            <td>${mentor.instituicao}</td>
            <td>${mentor.area}</td>
            <td>${mentor.experiencia}</td>
          </tr>
        `);
      });
    });
    $('#modal-editar').hide();
  }
  carregarMentores();

  // ======================
  // Adicionar mentor (com confirmação)
  // ======================
  $('#form-adicionar-mentor').on('submit', function (e) {
    e.preventDefault();
    if (!confirm('Confirma o cadastro deste mentor? Verifique as informações antes.')) return;

    const formData = $(this).serializeArray();
    formData.push({ name: 'action', value: 'adicionar_mentor' });

    $.post(ajaxurl, formData, function (resp) {
      if (resp.success) {
        alert('Mentor adicionado!');
        $('#form-adicionar-mentor')[0].reset();
        carregarMentores();
      } else {
        alert('Erro: ' + resp.data);
      }
    });
  });

  // ======================
  // Editar mentor
  // ======================
  function carregarAreasAtuacao(target, selectedId = null) {
    $.get(ajaxurl, { action: 'listar_areas_atuacao' }, function(areas) {
      const select = $(target).empty();
      select.append('<option value="">Selecione a área de atuação</option>');
      areas.forEach(area => {
        select.append(`<option value="${area.id}"${selectedId == area.id ? ' selected' : ''}>${area.nome}</option>`);
      });
    });
  }

  function carregarExperiencias(areaId, target, selecionadas = []) {
    $.get(ajaxurl, { action: 'listar_experiencias', area_id: areaId }, function(exps) {
      const select = $(target).empty();
      exps.forEach(exp => {
        const selected = selecionadas.includes(String(exp.id)) ? 'selected' : '';
        select.append(`<option value="${exp.id}" ${selected}>${exp.nome}</option>`);
      });
    });
  }

  // Preenche checkboxes de experiências
  function carregarExperienciasCheckbox(areaId, target, selecionadas = []) {
    $.get(ajaxurl, { action: 'listar_experiencias', area_id: areaId }, function(exps) {
      const div = $(target).empty();
      exps.forEach(exp => {
        const checked = selecionadas.includes(String(exp.id)) ? 'checked' : '';
        div.append(`
          <label class="checkbox-experiencia">
            <input type="checkbox" name="experiencias[]" value="${exp.id}" ${checked}>
            ${exp.nome}
          </label>
        `);
      });
    });
  }

  // Cadastro
  carregarAreasAtuacao('#select-area-atuacao');
  $('#select-area-atuacao').on('change', function() {
    carregarExperienciasCheckbox($(this).val(), '#experiencias-checkboxes');
  });

  // Edição
  carregarAreasAtuacao('#editar-area-atuacao');
  $('#editar-area-atuacao').on('change', function() {
    carregarExperienciasCheckbox($(this).val(), '#editar-experiencias-checkboxes');
  });

  // Ao abrir o modal de edição:
  $('#btn-editar-mentor').on('click', function () {
    const selecionado = $('#lista-mentores input[type="checkbox"]:checked');
    if (selecionado.length !== 1) return alert('Selecione apenas um mentor para editar.');

    const id = selecionado.val();
    $.get(ajaxurl, { action: 'get_mentor', id }, function (mentor) {
      $('#form-editarm [name="id"]').val(mentor.id);
      $('#form-editarm [name="nome"]').val(mentor.nome);
      $('#form-editarm [name="email"]').val(mentor.email);
      $('#form-editarm [name="telefone"]').val(mentor.telefone);
      $('#form-editarm [name="instituicao"]').val(mentor.instituicao);

      carregarAreasAtuacao('#editar-area-atuacao', mentor.area_atuacao_id);

      // Carregar experiências como checkboxes
      carregarExperienciasCheckbox(
        mentor.area_atuacao_id,
        '#editar-experiencias-checkboxes',
        mentor.experiencia_ids.map(String)
      );

      $('#modal-editar').fadeIn();
    });
  });

  $('#cancelar-editar').on('click', function () {
    $('#modal-editar').fadeOut();
  });

  // ======================
  // Salvar edição
  // ======================
  $('#form-editarm').on('submit', function (e) {
    e.preventDefault();
    const formData = $(this).serializeArray();
    formData.push({ name: 'action', value: 'editar_mentor' });

    $.post(ajaxurl, formData, function (resp) {
      if (resp.success) {
        alert('Mentor editado!');
        $('#modal-editar').fadeOut();
        carregarMentores();
      } else {
        alert('Erro ao editar: ' + resp.data);
      }
    });
  });

  // ======================
  // Pesquisa de mentores
  // ======================
  $('#pesquisa-mentores').on('input', function () {
    const termo = $(this).val().toLowerCase();
    $('#lista-mentores tr.linha-mentores').each(function () {
      const nome = $(this).find('td:nth-child(2)').text().toLowerCase();
      const telefone = $(this).find('td:nth-child(4)').text().toLowerCase();
      const email = $(this).find('td:nth-child(3)').text().toLowerCase();
      const instituicao = $(this).find('td:nth-child(5)').text().toLowerCase();
      const area = $(this).find('td:nth-child(6)').text().toLowerCase();
      const experiencia = $(this).find('td:nth-child(7)').text().toLowerCase();

      if (nome.includes(termo) || 
          email.includes(termo) ||
          telefone.includes(termo) ||
          instituicao.includes(termo) ||
          area.includes(termo) ||
          experiencia.includes(termo)) {
        $(this).show();
      } else {
        $(this).hide();
      }
    });
  });

  // ======================
  // Excluir mentores
  // ======================
  $('#excluir-mentor').on('click', function () {
    const selecionados = $('#lista-mentores input[type="checkbox"]:checked');
    if (selecionados.length === 0) return alert('Selecione pelo menos um mentor.');

    if (!confirm('Deseja mesmo excluir os mentores selecionados?')) return;

    const ids = selecionados.map(function () { return this.value; }).get();

    $.post(ajaxurl, { action: 'excluir_mentores', ids }, function (resp) {
      if (resp.success) {
        alert('Mentores excluídos!');
        carregarMentores();
      } else {
        alert('Erro: ' + resp.data);
      }
    });
  });

  // ======================
  // Marcar todos
  // ======================
  $('#selecionar-todos').on('change', function () {
    $('#lista-mentores input[type="checkbox"]').prop('checked', this.checked);
  });

  // Ao trocar área no modal de edição, recarregar experiências
  $('#editar-area-atuacao').on('change', function() {
    carregarExperiencias($(this).val(), '#editar-experiencias');
  });

  // Cadastro: carregar áreas e experiências
  carregarAreasAtuacao('#select-area-atuacao');
  $('#select-area-atuacao').on('change', function() {
    carregarExperiencias($(this).val(), '#select-experiencias');
  });
});
