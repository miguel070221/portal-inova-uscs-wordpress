<?php
/**
 * Template Name: Reenviar Verificação
 * ----------------------------------------
 * Esta página permite reenviar o código de verificação para o e-mail do usuário.
 */

get_header();

$mensagem = '';
$user_login = isset($_GET['user']) ? sanitize_user($_GET['user']) : '';

if ($user_login) {
    $user = get_user_by('login', $user_login);

    if ($user) {
        $email = $user->user_email;
        $codigo = rand(100000, 999999);

        update_user_meta($user->ID, 'codigo_verificacao', $codigo);
        update_user_meta($user->ID, 'email_verificado', false);

        // Monta o e-mail em HTML
        $assunto = '🔄 Novo código de verificação - Portal Inova USCS';

        $body = "
        Olá {$user_login},<br><br>

        Clique no link abaixo ou acesse e insira o código:<br>
        <a href='" . home_url("/verificar-email?user={$user_login}&codigo={$codigo}") . "'>Verificar e-mail</a>
        ";

        $headers = [
            'Content-Type: text/html; charset=UTF-8',
            'From: Inova USCS <inovauscs@gmail.com>'
        ];

        wp_mail($email, $assunto, $body, $headers);

        $mensagem = '<p style="color: green;">📨 Um novo código foi enviado para seu e-mail.</p>';
    } else {
        $mensagem = '<p style="color: red;">❌ Usuário não encontrado.</p>';
    }
} else {
    $mensagem = '<p style="color: red;">❌ Nenhum usuário especificado.</p>';
}
?>

<div class="reenviar-verificacao-page">
  <h2>Reenviar Código</h2>
  <?php echo $mensagem; ?>
  <p><a href="<?php echo home_url('/login'); ?>" style="color:#0073aa;">Voltar para o login</a></p>
</div>

<?php get_footer(); ?>
