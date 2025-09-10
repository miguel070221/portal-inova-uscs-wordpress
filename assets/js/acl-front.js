jQuery(document).ready(function($){
    'use strict';

    var currentPageId = window.facl_current_page_id || facl_front.page_id || 0;
    var userHasEditPermission = false;
    var userHasViewPermission = false;
    var permissionChecked = false;
    var isUserLoggedIn = facl_front.user_id !== 0;

    function checkAutoPermissions() {
        if (permissionChecked || !currentPageId) return;

        // Se não está logado, não precisa verificar permissões (não bloqueia nada)
        if (!isUserLoggedIn) {
            console.log('ACL: Usuário não logado - Sem bloqueio');
            return;
        }

        $.ajax({
            url: facl_front.ajax_url,
            type: 'POST',
            data: {
                action: 'facl_auto_check_permissions',
                _wpnonce: facl_front.nonce,
                page_id: currentPageId
            },
            success: function(response) {
                permissionChecked = true;
                userHasViewPermission = response.data.can_view || false;
                userHasEditPermission = response.data.can_edit || false;
                
                console.log('ACL: Permissões - Ver:', userHasViewPermission, 'Editar:', userHasEditPermission);
                
                if (!userHasEditPermission) {
                    disableAllEditActions();
                    checkAndBlockKanbans();
                }
            },
            error: function() {
                console.log('ACL: Erro ao verificar permissões');
            }
        });
    }

    function checkAndBlockKanbans() {
        if (!isUserLoggedIn) return;

        var kanbanSelectors = ['#iu-kanban-board', '.iu-column', '.iu-column-cards', '.iu-card'];
        var hasKanban = kanbanSelectors.some(selector => $(selector).length > 0);

        if (hasKanban && !userHasEditPermission) {
            console.log('ACL: Kanban detectado - Bloqueando edição');
            blockOnlyKanbanActions();
        }
    }

    function blockOnlyKanbanActions() {
        console.log('ACL: Bloqueando apenas ações do Kanban');

        // Bloquear drag-and-drop
        $('.iu-card, .iu-column').css('cursor', 'not-allowed')
            .attr('draggable', 'false')
            .off('mousedown touchstart dragstart dragover drop');

        $(document).on('dragstart dragover drop', '.iu-card, .iu-column', function(e) {
            e.preventDefault();
            e.stopPropagation();
            return false;
        });

        // Bloquear botões de ação do Kanban
        $('.iu-add-card-btn, .iu-remove-etapa-btn, .iu-remove-startup-btn, .iu-insert-startup-btn')
            .prop('disabled', true)
            .css('opacity', '0.5')
            .css('cursor', 'not-allowed')
            .off('click')
            .on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                alert('Você não tem permissão para editar o Kanban.');
                return false;
            });

        // Bloquear formulários do Kanban
        $('.iu-select-startup, .iu-add-card-area select, .iu-add-card-area input')
            .prop('disabled', true)
            .css('background-color', '#f5f5f5')
            .off('change click');

        // Indicador visual
        if (!$('#facl-kanban-view-only').length) {
            $('#iu-kanban-board').before(
                '<div id="facl-kanban-view-only" style="background: #f8f9fa; padding: 10px; border-radius: 5px; margin-bottom: 15px; text-align: center; border-left: 4px solid #6c757d;">' +
                '<span style="color: #6c757d; font-size: 14px;">👁️ Modo Visualização - Edição bloqueada</span>' +
                '</div>'
            );
        }
    }

    function disableAllEditActions() {
        console.log('ACL: Bloqueando ações de edição gerais');

        // Formulários de edição
        $('form').not('[data-facl-exclude]').each(function() {
            var $form = $(this);
            if (isEditForm($form)) {
                disableForm($form);
            }
        });

        // Botões de ação (adicionar, editar, excluir)
        $('button, input[type="submit"], input[type="button"], a.btn, a.button').not('[data-facl-exclude]').each(function() {
            var $el = $(this);
            if (isEditButton($el) && !$el.closest('#iu-kanban-board').length) {
                disableElement($el);
            }
        });

        // Links de ação
        $('a').not('[data-facl-exclude]').each(function() {
            var $el = $(this);
            if (isEditLink($el) && !$el.closest('#iu-kanban-board').length) {
                disableElement($el);
            }
        });
    }

    function isEditForm($form) {
        var action = ($form.attr('action') || '').toLowerCase();
        var id = ($form.attr('id') || '').toLowerCase();
        var classes = ($form.attr('class') || '').toLowerCase();
        
        return action.includes('edit') || action.includes('update') || action.includes('delete') || 
               action.includes('add') || action.includes('create') ||
               id.includes('edit') || id.includes('update') || id.includes('delete') ||
               id.includes('add') || id.includes('create') ||
               classes.includes('edit') || classes.includes('update') || classes.includes('delete') ||
               classes.includes('add') || classes.includes('create');
    }

    function isEditButton($el) {
        var text = ($el.text() || $el.val() || $el.attr('title') || '').toLowerCase();
        var id = ($el.attr('id') || '').toLowerCase();
        var classes = ($el.attr('class') || '').toLowerCase();
        
        return text.includes('edit') || text.includes('editar') || text.includes('update') || 
               text.includes('delete') || text.includes('excluir') || text.includes('add') || 
               text.includes('adicionar') || text.includes('create') || text.includes('criar') ||
               text.includes('remove') || text.includes('remover') ||
               id.includes('edit') || id.includes('update') || id.includes('delete') ||
               id.includes('add') || id.includes('create') || id.includes('remove') ||
               classes.includes('edit') || classes.includes('update') || classes.includes('delete') ||
               classes.includes('add') || classes.includes('create') || classes.includes('remove');
    }

    function isEditLink($el) {
        var href = ($el.attr('href') || '').toLowerCase();
        var id = ($el.attr('id') || '').toLowerCase();
        var classes = ($el.attr('class') || '').toLowerCase();
        
        return href.includes('edit') || href.includes('update') || href.includes('delete') ||
               href.includes('add') || href.includes('create') || href.includes('remove') ||
               id.includes('edit') || id.includes('update') || id.includes('delete') ||
               id.includes('add') || id.includes('create') || id.includes('remove') ||
               classes.includes('edit') || classes.includes('update') || classes.includes('delete') ||
               classes.includes('add') || classes.includes('create') || classes.includes('remove');
    }

    function disableForm($form) {
        $form.addClass('facl-blocked-form');
        $form.find('input, select, textarea, button').not('[type="hidden"]').prop('disabled', true);
        $form.on('submit', function(e) {
            e.preventDefault();
            alert('Você não tem permissão para realizar esta ação.');
            return false;
        });
    }

    function disableElement($el) {
        $el.addClass('facl-blocked')
           .css('opacity', '0.6')
           .css('cursor', 'not-allowed')
           .prop('disabled', true)
           .on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                alert('Você não tem permissão para realizar esta ação.');
                return false;
           });
           
        // Para links, também remover o href
        if ($el.is('a')) {
            $el.attr('data-original-href', $el.attr('href'))
               .removeAttr('href');
        }
    }

    // Inicialização
    $(function() {
        if (isUserLoggedIn) {
            checkAutoPermissions();
            
            // Observar mudanças no DOM para elementos dinâmicos
            var observer = new MutationObserver(function(mutations) {
                mutations.forEach(function(mutation) {
                    if (mutation.addedNodes.length && !userHasEditPermission) {
                        setTimeout(function() {
                            // Verificar novos elementos do Kanban
                            $(mutation.addedNodes).find('#iu-kanban-board, .iu-column, .iu-card').each(function() {
                                blockOnlyKanbanActions();
                            });
                            
                            // Verificar novos botões/formulários de edição
                            $(mutation.addedNodes).find('form, button, input[type="submit"], input[type="button"], a').each(function() {
                                var $el = $(this);
                                if ((isEditForm($el) || isEditButton($el) || isEditLink($el)) && 
                                    !$el.closest('#iu-kanban-board').length && 
                                    !$el.is('[data-facl-exclude]')) {
                                    disableElement($el);
                                }
                            });
                        }, 100);
                    }
                });
            });

            observer.observe(document.body, { childList: true, subtree: true });
            
            // Verificação tardia para elementos carregados dinamicamente
            setTimeout(function() {
                checkAutoPermissions();
                checkAndBlockKanbans();
            }, 2000);
        }
    });
});