<?php
/**
 * Redirecionamento pós-login
 */
add_filter('login_redirect', function($redirect_to, $request, $user) {
    if (!isset($user->roles) || empty($user->roles)) {
        return home_url('/login'); // fallback de segurança
    }

    // Se for assinante, manda para /assinante
    if (in_array('subscriber', $user->roles)) {
        return home_url('/assinante');
    }

    // Se for colaborador ou administrador, manda para /privada
    if (array_intersect(['contributor', 'author', 'editor', 'administrator'], $user->roles)) {
        return home_url('/privada');
    }

    // Padrão (caso surja outro role)
    return home_url('/');
}, 10, 3);

/**
 * Redirecionamento ao acessar a home (front page)
 */
function redirecionar_usuario_logado_para_home() {
    if (is_user_logged_in() && is_front_page()) {
        $user = wp_get_current_user();

        if (in_array('subscriber', $user->roles)) {
            wp_redirect(home_url('/assinante'));
            exit;
        }

        if (array_intersect(['contributor', 'author', 'editor', 'administrator'], $user->roles)) {
            wp_redirect(home_url('/privada'));
            exit;
        }
    }
}
add_action('template_redirect', 'redirecionar_usuario_logado_para_home');
