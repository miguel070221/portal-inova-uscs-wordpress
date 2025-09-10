<?php
/**
 * Bloqueio de acesso baseado em roles
 */
add_action('template_redirect', function() {

    // Páginas liberadas para todos (não logados ou assinantes)
    $paginas_liberadas = [
        'publico',
        'login',
        'cadastro',
        'sobre-nos',
        'verificar-email',
        'reenviar-verificacao',
        'corrigir-email',
        'assinante' // página exclusiva dos assinantes
    ];

    if (!is_user_logged_in()) {
        // Usuários não logados só podem acessar páginas liberadas
        if (is_page() && !is_page($paginas_liberadas)) {
            wp_redirect(home_url('/login'));
            exit;
        }
        return;
    }

    // Usuários logados
    $current_user = wp_get_current_user();
    $roles = (array) $current_user->roles;

    // Assinantes
    if (in_array('subscriber', $roles)) {
        // Bloqueia o acesso a todas as páginas exceto as liberadas
        if (is_page() && !is_page($paginas_liberadas)) {
            wp_redirect(home_url('/assinante'));
            exit;
        }
    }

    // Colaboradores e Admins podem acessar tudo, então não há bloqueio
});
