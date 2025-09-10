<?php
/**
 * Template Name: Verificar E-mail
 * ----------------------------------------
 * Esta página permite que o usuário confirme o cadastro
 * clicando no link com o código enviado por e-mail.
 */

get_header();

// Captura os dados da URL
$user_login = isset($_GET['user']) ? sanitize_user($_GET['user']) : '';
$codigo_url = isset($_GET['codigo']) ? sanitize_text_field($_GET['codigo']) : '';

$mensagem = '';

// Se usuário e código foram passados
if ($user_login && $codigo_url) {
    $user = get_user_by('login', $user_login);

    if ($user) {
        $codigo_salvo = get_user_meta($user->ID, 'codigo_verificacao', true);

        if ($codigo_url === $codigo_salvo) {
            update_user_meta($user->ID, 'email_verificado', true);
            delete_user_meta($user->ID, 'codigo_verificacao');

            $mensagem = '<p style="color: green;">✅ E-mail verificado com sucesso! Agora você pode fazer login.</p>';
        } else {
            $mensagem = '<p style="color: red;">❌ Código inválido ou expirado. Tente reenviar o código.</p>';
        }
    } else {
        $mensagem = '<p style="color: red;">❌ Usuário não encontrado.</p>';
    }
} else {
    $mensagem = '<p style="color: red;">❌ Link inválido. Parâmetros ausentes.</p>';
}
?>

<div class="verificar-email-page">
  <h2>Verificação de E-mail</h2>
  <?php echo $mensagem; ?>
  <p><a href="<?php echo home_url('/login'); ?>" style="color:#0073aa;">Voltar para o login</a></p>
</div>

<?php get_footer(); ?>
