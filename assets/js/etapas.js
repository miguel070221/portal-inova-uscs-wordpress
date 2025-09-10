// assets/js/etapas.js
jQuery(function($){
  const ajax = iu_etapas_vars.ajax_url;

  let logsOffset = 0; // controla a paginação
  const logsLimit = 20; // quantidade de logs por página

  // util: escape
  function escapeHtml(text) {
    return String(text || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
  }

  // Carrega etapas e startups e renderiza o board
  function carregarTudo() {
    $.post(ajax, { action: 'iu_listar_etapas' }, function(res) {
      if (!res.success) return;
      const etapas = res.data;
      $('#iu-kanban-board').empty();

      // Criar coluna para cada etapa
      etapas.forEach(etapa => {
        const coluna = $(`
          <section class="iu-column" data-etapa-id="${etapa.id}">
            <div class="iu-column-header">
              <h3 class="iu-column-title" data-etapa-id="${etapa.id}">${escapeHtml(etapa.nome)}</h3>
              <div class="iu-col-actions">
                <button class="iu-add-card-btn" title="Adicionar cartão">＋</button>
                <button class="iu-remove-etapa-btn" title="Remover etapa">✖</button>
                <button class="iu-eye-btn" title="Ver quantidade de startups">👁️</button>
              </div>
            </div>

            <div class="iu-column-cards" id="iu-list-${etapa.id}"></div>

            <div class="iu-add-card-area" style="display:none;">
              <select class="iu-select-startup"><option value="">-- Selecionar startup --</option></select>
              <button class="iu-insert-startup-btn">Adicionar</button>
            </div>
          </section>
        `);

        $('#iu-kanban-board').append(coluna);

        // Inicializa Sortable na lista
        const listEl = coluna.find('.iu-column-cards')[0];
        new Sortable(listEl, {
          group: 'iu-kanban',
          animation: 150,
          onEnd: function(evt) {
            const item = $(evt.item);
            const startupId = item.data('startup-id') || item.attr('data-startup-id') || item.data('startupId');
            const newCol = $(evt.to).closest('.iu-column').data('etapa-id');

            $.post(ajax, { action: 'iu_mover_startup', startup_id: startupId, nova_etapa_id: newCol }, function(resp){
              if (!resp.success) {
                alert(resp.data || 'Erro ao mover startup.');
                carregarTudo();
              }
            });
          }
        });

        // Duplo clique para renomear título
        coluna.on('dblclick', '.iu-column-title', function(){
          const $title = $(this);
          $title.attr('contenteditable', 'true').focus();
          document.execCommand('selectAll', false, null);

          $title.on('blur keydown', function(e){
            if (e.type === 'keydown' && e.key !== 'Enter') return;
            if (e.type === 'keydown') e.preventDefault();

            $title.off('blur keydown');
            $title.removeAttr('contenteditable');

            const novo = $title.text().trim();
            const id = $title.data('etapa-id');
            if (!novo) {
              alert('Nome inválido');
              carregarTudo();
              return;
            }
            $.post(ajax, { action: 'iu_renomear_etapa', id: id, nome: novo }, function(resp){
              if (!resp.success) {
                alert(resp.data || 'Erro ao renomear etapa.');
                carregarTudo();
              }
            });
          });
        });

        // Remover etapa
        coluna.on('click', '.iu-remove-etapa-btn', function(){
          const id = $(this).closest('.iu-column').data('etapa-id');
          if (!confirm('Tem certeza que deseja remover esta etapa? Se houver startups vinculadas, a exclusão não será permitida.')) return;
          $.post(ajax, { action: 'iu_remover_etapa', id: id }, function(resp){
            if (!resp.success) alert(resp.data || 'Erro ao remover etapa.');
            carregarTudo();
          });
        });

        // Abrir modal com startups da etapa
        coluna.on('click', '.iu-eye-btn', function(){
          const etapaId = $(this).closest('.iu-column').data('etapa-id');

          const startups = $(`#iu-list-${etapaId} .iu-card`).map(function(){
            return $(this).find('.iu-card-title').text();
          }).get();

          const ul = $('#modal-startups-etapa-list');
          ul.empty();
          if (startups.length === 0) {
            ul.append('<li>Nenhuma startup nesta etapa.</li>');
          } else {
            startups.forEach(s => ul.append(`<li>${escapeHtml(s)}</li>`));
          }

          const etapaNome = $(this).closest('.iu-column').find('.iu-column-title').text();
          $('#modal-startups-etapa-title').text(`Startups da etapa: ${escapeHtml(etapaNome)}`);

          $('#modal-startups-etapa').fadeIn();
        });

        $(document).on('click', '#modal-startups-etapa-close', function(){
          $('#modal-startups-etapa').fadeOut();
        });

        // Abrir select para adicionar startup
        coluna.on('click', '.iu-add-card-btn', function(){
          const area = $(this).closest('.iu-column').find('.iu-add-card-area');
          area.toggle();

          const select = area.find('.iu-select-startup');
          select.empty().append('<option value="">-- Selecionar startup --</option>');

          $.when(
            $.post(ajax, { action: 'iu_listar_startups' }),
            $.post(ajax, { action: 'iu_listar_etapas' })
          ).done(function(startRes, etapasRes){
            const startups = startRes[0].data;
            const etapas = etapasRes[0].data;
            const mapEtapas = {};
            etapas.forEach(e => { mapEtapas[e.id] = e.nome; });

            startups.forEach(s => {
              const etapaAtualText = s.etapa_id ? ` (Etapa: ${escapeHtml(mapEtapas[s.etapa_id] || '—')})` : ' (Sem etapa)';
              select.append(`<option value="${s.id}">${escapeHtml(s.nome)}${etapaAtualText}</option>`);
            });
          });
        });

        // Inserir startup na etapa
        coluna.on('click', '.iu-insert-startup-btn', function(){
          const colunaEl = $(this).closest('.iu-column');
          const startupId = colunaEl.find('.iu-select-startup').val();
          const etapaId = colunaEl.data('etapa-id');
          if (!startupId) return alert('Selecione uma startup.');
          $.post(ajax, { action: 'iu_atualizar_etapa_startup', startup_id: startupId, nova_etapa_id: etapaId }, function(resp){
            if (!resp.success) alert(resp.data || 'Erro ao adicionar startup a esta etapa.');
            carregarTudo();
          });
        });
      });

      carregarStartups();
    });
  }

  // Carrega startups e posiciona em suas colunas
  function carregarStartups() {
    $.post(ajax, { action: 'iu_listar_startups' }, function(res) {
      if (!res.success) return;
      $('.iu-column-cards').empty();

      res.data.forEach(s => {
        const etapaId = s.etapa_id ? s.etapa_id : 0;

        const card = $(`
          <article class="iu-card" data-startup-id="${s.id}" style="position: relative; padding-top: 30px;">
            <div class="iu-card-title">${escapeHtml(s.nome)}</div>
            <div class="iu-card-meta">
              ${s.email ? `<div class="iu-card-line">${escapeHtml(s.email)}</div>` : ''}
            </div>
            <button class="iu-remove-startup-btn" title="Remover da etapa" style="
              position: absolute;
              top: 5px;
              right: 35px;
              background: transparent;
              border: none;
              font-weight: bold;
              font-size: 18px;
              color: red;
              cursor: pointer;
            ">&times;</button>
            <button class="iu-info-btn" title="Ver detalhes" style="
              position: absolute;
              top: 5px;
              right: 5px;
              background: transparent;
              border: none;
              font-weight: bold;
              font-size: 18px;
              cursor: pointer;
            ">⋮</button>
          </article>
        `);

        const target = $(`#iu-list-${etapaId}`);
        if (target.length) target.append(card);
      });
    });
  }

  // Remover startup da etapa
  $(document).on('click', '.iu-remove-startup-btn', function(e){
    e.preventDefault();
    e.stopPropagation();

    const card = $(this).closest('.iu-card');
    const startupId = card.attr('data-startup-id') || card.data('startup-id') || card.data('startupId');

    if (!confirm('Tem certeza que deseja remover esta startup da etapa?')) return;

    $.post(ajax, { action: 'iu_atualizar_etapa_startup', startup_id: startupId, nova_etapa_id: null }, function(resp){
      if (!resp.success) {
        alert(resp.data || 'Erro ao remover startup.');
        return;
      }
      card.fadeOut(200, function(){ $(this).remove(); });
    });
  });

  // Abrir modal ao clicar no botão dos três pontinhos
  $(document).on('click', '.iu-info-btn', function(e) {
    e.stopPropagation();

    const card = $(this).closest('.iu-card');
    const startupId = card.attr('data-startup-id') || card.data('startup-id') || card.data('startupId');

    if (!startupId) {
      console.error('ID da startup inválido', card);
      alert('ID da startup inválido.');
      return;
    }

    $.post(ajax, { action: 'iu_get_startup', id: startupId }, function(resp) {
      if (!resp || !resp.success) {
        alert((resp && resp.data) ? resp.data : 'Erro ao carregar informações da startup.');
        return;
      }

      const s = resp.data;

      $('#visualizar-nome').text(s.nome || '');
      $('#visualizar-email').text(s.email || '');
      $('#visualizar-telefone').text(s.telefone || '');
      $('#visualizar-instituicao').text(s.instituicao || '');
      $('#visualizar-mentor').text(s.mentor_nome || '');
      let equipeArray = Array.isArray(s.equipe) ? s.equipe : (s.equipe ? s.equipe.split(',').map(e => e.trim()) : []);
      $('#visualizar-equipe').text(equipeArray.join(', '));
      $('#visualizar-etapa').text(s.etapa_nome || 'Sem etapa');
      $('#visualizar-data-inicio').text(s.data_inicio || '');
      $('#visualizar-data-fim').text(s.data_fim || '');
      $('#visualizar-data-renovacao').text(s.data_renovacao || '');
      $('#visualizar-data-fechamento').text(s.data_fechamento || '');
      $('#visualizar-observacao').text(s.observacao || '');

      $('#modal-visualizar-startup').fadeIn();
    });
  });

  $(document).on('click', '#fechar-modal-visualizar', function(){
    $('#modal-visualizar-startup').fadeOut();
  });

  // Botão global para adicionar etapa
  $(document).on('click', '#iu-add-etapa-btn', function(){
    const nome = prompt('Nome da nova etapa:');
    if (!nome) return;
    $.post(ajax, { action: 'iu_adicionar_etapa', nome: nome, ordem: Date.now() }, function(resp){
      if (!resp.success) alert(resp.data || 'Erro ao criar etapa.');
      carregarTudo();
    });
  });

  carregarTudo();
});
