jQuery(document).ready(function($) {
    'use strict';

    var ajaxInProgress = false;

    // 1) Abrir modal ao clicar em "Editar Permissões"
    $(document).on('click', '.facl-edit-user', function() {
        if (ajaxInProgress) return;
        
        var $button = $(this);
        var user_id = $button.closest('tr').data('user');
        var $modal = $('#facl-modal');
        var $content = $('#facl-modal-content');

        $modal.fadeIn();
        $content.html('<div class="facl-loading">Carregando permissões...</div>');
        $button.prop('disabled', true).text('Carregando...');

        $.ajax({
            url: facl_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'facl_get_user_pages',
                _wpnonce: facl_ajax.nonce,
                user_id: user_id
            },
            beforeSend: function() {
                ajaxInProgress = true;
            },
            success: function(response) {
                if(response.success) {
                    $content.html(response.data);
                } else {
                    $content.html('<div class="facl-error"><p>Erro ao carregar permissões.</p></div>');
                }
            },
            error: function() {
                $content.html('<div class="facl-error"><p>Erro na requisição.</p></div>');
            },
            complete: function() {
                ajaxInProgress = false;
                $button.prop('disabled', false).text('Editar Permissões');
            }
        });
    });

    // 2) Fechar modal
    $(document).on('click', '#facl-modal-close, #facl-modal', function(e) {
        if ($(e.target).is('#facl-modal') || $(e.target).is('#facl-modal-close')) {
            $('#facl-modal').fadeOut();
        }
    });

    $(document).on('keyup', function(e) {
        if (e.key === 'Escape' && $('#facl-modal').is(':visible')) {
            $('#facl-modal').fadeOut();
        }
    });

    // 3) Atualizar permissões ao clicar em checkbox
    $(document).on('change', '.facl-checkbox', function() {
        if (ajaxInProgress) {
            $(this).prop('checked', !$(this).prop('checked'));
            return;
        }

        var $checkbox = $(this);
        var user_id  = $checkbox.data('user');
        var page_id  = $checkbox.data('page');
        var tipo     = $checkbox.data('tipo');
        var valor    = $checkbox.is(':checked') ? 1 : 0;
        var $row     = $checkbox.closest('tr');

        $row.addClass('facl-updating');
        $checkbox.prop('disabled', true);

        $.ajax({
            url: facl_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'facl_update',
                _wpnonce: facl_ajax.nonce,
                user_id: user_id,
                page_id: page_id,
                tipo: tipo,
                valor: valor
            },
            beforeSend: function() {
                ajaxInProgress = true;
            },
            success: function(response) {
                if(response.success) {
                    $row.addClass('facl-success').delay(1000).queue(function(next) {
                        $(this).removeClass('facl-success facl-updating');
                        next();
                    });
                } else {
                    $checkbox.prop('checked', !$checkbox.prop('checked'));
                    alert('Erro: ' + (response.data || 'Não foi possível atualizar'));
                }
            },
            error: function() {
                $checkbox.prop('checked', !$checkbox.prop('checked'));
                alert('Erro na requisição');
            },
            complete: function() {
                ajaxInProgress = false;
                $checkbox.prop('disabled', false);
                $row.removeClass('facl-updating');
            }
        });
    });
});