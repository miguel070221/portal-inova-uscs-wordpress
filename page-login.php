<?php
/**
 * Template Name: Página de Login
 */
get_header(); // Inclui o cabeçalho do tema
?>

<div class="login-page">
  <h2>Login</h2>

  <?php if (is_user_logged_in()) : ?>
    <!-- Mensagem e botão de sair se o usuário já estiver logado -->
    <p>Você já está logado como <?php echo wp_get_current_user()->display_name; ?>.</p>
    <a href="<?php echo wp_logout_url(home_url()); ?>">Sair</a>
  <?php else : ?>
    <!-- Formulário de login -->
    <form method="post" action="<?php echo wp_login_url(); ?>">
      
      <!-- Campo de nome de usuário -->
      <label for="username">Usuário ou Email:</label>
      <input type="text" name="log" id="username" required>

      <!-- Campo de senha com botão embutido para mostrar/ocultar -->
      <label for="password">Senha:</label>
      <div class="password-wrapper">
        <input type="password" name="pwd" id="password" required>
        <span id="togglePassword" class="toggle-password" title="Mostrar/ocultar senha">👁️</span>
      </div>

      <!-- Botão de envio -->
      <input type="submit" value="Entrar">

      <!-- Link para cadastro -->
      <p class="registro-link">
        Ainda não tem uma conta?
        <a href="<?php echo home_url('/cadastro'); ?>">Cadastre-se aqui</a>.
      </p>
    </form>
  <?php endif; ?>
</div>
    

  <?php get_footer(); ?>
