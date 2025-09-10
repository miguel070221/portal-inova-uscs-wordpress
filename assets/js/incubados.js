jQuery(document).ready(function ($) {
    const ajaxUrl = iu_incubados_vars.ajax_url;

    // ===========================
    // Carregar incubados na tabela
    // ===========================
    function carregarIncubados() {
        $.get(ajaxUrl, { action: 'listar_incubados_completo' }, function (data) {
            const tbody = $('#lista-incubados').empty();
            data.forEach(item => {
                tbody.append(`
                    <tr class="linha-incubados" data-id="${item.id}">
                        <td><input type="checkbox" value="${item.id}"></td>
                        <td>${item.nome}</td>
                        <td>${item.telefone || ''}</td>
                        <td>${item.email || ''}</td>
                        <td>${item.instituicao || ''}</td>
                        <td>${item.startup_nome || ''}</td>
                    </tr>
                `);
            });
        });
    }
    carregarIncubados();

    // ===========================
    // Adicionar incubado
    // ===========================
    $('#form-adicionari').on('submit', function (e) {
        e.preventDefault();
        const formData = new FormData(this);
        formData.append('action', 'cadastrar_incubado_direto');

        fetch(ajaxUrl, { method: 'POST', body: formData })
            .then(res => res.json())
            .then(resp => {
                if (resp.success) {
                    alert(resp.data.mensagem);
                    this.reset();
                    carregarIncubados();
                } else {
                    alert(resp.data.mensagem || 'Erro ao cadastrar.');
                }
            });
    });

    // ===========================
    // Abrir modal de edição
    // ===========================
    $('#editar-incubado').on('click', function () {
        const selecionado = $('#lista-incubados input[type="checkbox"]:checked');
        if (selecionado.length !== 1) {
            alert('Selecione apenas um incubado para editar.');
            return;
        }

        const id = selecionado.val();
        $.get(ajaxUrl, { action: 'listar_incubados_completo' }, function (data) {
            const incubado = data.find(i => i.id == id);
            if (!incubado) return;

            $('#form-editari [name="id"]').val(incubado.id);
            $('#form-editari [name="nome"]').val(incubado.nome);
            $('#form-editari [name="telefone"]').val(incubado.telefone);
            $('#form-editari [name="email"]').val(incubado.email);
            $('#form-editari [name="instituicao"]').val(incubado.instituicao);
            $('#modal-editar').fadeIn();
        });
    });

    $('#cancelar-editar').on('click', function () {
        $('#modal-editar').fadeOut();
    });

    // ===========================
    // Editar incubado
    // ===========================
    $('#form-editari').on('submit', function (e) {
        e.preventDefault();
        const formData = new FormData(this);
        formData.append('action', 'editar_incubado');

        fetch(ajaxUrl, { method: 'POST', body: formData })
            .then(res => res.json())
            .then(resp => {
                if (resp.success) {
                    alert(resp.data);
                    $('#modal-editar').fadeOut();
                    carregarIncubados();
                } else {
                    alert(resp.data || 'Erro ao atualizar.');
                }
            });
    });

    // ===========================
    // Excluir incubados
    // ===========================
    $('#excluir-incubado').on('click', function () {
        const selecionados = $('#lista-incubados input[type="checkbox"]:checked');
        if (selecionados.length === 0) {
            alert('Selecione pelo menos um incubado para excluir.');
            return;
        }

        if (!confirm('Deseja realmente excluir os incubados selecionados?')) return;

        const ids = selecionados.map(function () { return this.value; }).get();

        $.post(ajaxUrl, { action: 'excluir_incubados', ids }, function (resp) {
            if (resp.success) {
                alert('Incubados excluídos com sucesso!');
                carregarIncubados();
            } else {
                alert(resp.data || 'Erro ao excluir.');
            }
        });
    });

    // ===========================
    // Selecionar todos
    // ===========================
    $('#selecionar-todos').on('change', function () {
        const check = this.checked;
        $('#lista-incubados input[type="checkbox"]').prop('checked', check);
    });

    // ===========================
    // Pesquisa de incubados
    // ===========================
    $('#pesquisa-incubados').on('input', function () {
        const termo = $(this).val().toLowerCase();
        $('#lista-incubados tr.linha-incubados').each(function () {
            const nome = $(this).find('td:nth-child(2)').text().toLowerCase();
            const telefone = $(this).find('td:nth-child(3)').text().toLowerCase();
            const email = $(this).find('td:nth-child(4)').text().toLowerCase();
            const instituicao = $(this).find('td:nth-child(5)').text().toLowerCase();
            const startup_nome = $(this).find('td:nth-child(6)').text().toLowerCase();

            if (nome.includes(termo) || telefone.includes(termo) || email.includes(termo) || instituicao.includes(termo) || startup_nome.includes(termo)) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    });
});
