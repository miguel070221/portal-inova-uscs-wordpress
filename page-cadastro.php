<?php
/**
 * Template Name: Página de Cadastro
 * ----------------------------------------
 * Este é um template de página personalizada para o cadastro de usuários.
 * Ele valida se o domínio do e-mail é "@uscs.edu.br", se o nome de usuário
 * e e-mail já existem, e agora inclui confirmação de senha.
 */

get_header(); // Carrega o cabeçalho do tema

// =====================
// Processamento do formulário
// =====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_register'])) {
    // Sanitiza os dados recebidos do formulário
    $username = sanitize_user($_POST['username']);
    $email = sanitize_email($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    $errors = []; // Array para armazenar mensagens de erro

    // Domínios permitidos para cadastro
$dominios_permitidos = ['@uscs.edu.br', '@gmail.com', '@uscsonline.com.br', '@onlineuscs.com.br'];

$dominio_valido = false; // Flag para indicar se algum domínio bateu

// Percorre cada domínio permitido e verifica se o e-mail termina com ele
foreach ($dominios_permitidos as $dominio) {
    if (str_ends_with($email, $dominio)) {
        $dominio_valido = true;
        break;
    }
}

// Se nenhum domínio for válido, adiciona erro
if (!$dominio_valido) {
    $errors[] = 'Cadastro permitido apenas para e-mails dos seguintes domínios: ' . implode(', ', $dominios_permitidos);
}


    // Verifica se o nome de usuário ou e-mail já estão em uso
    if (username_exists($username) || email_exists($email)) {
        $errors[] = 'Usuário ou e-mail já existem.';
    }

    // Verifica se as senhas coincidem
    if ($password !== $confirm_password) {
        $errors[] = 'As senhas não coincidem.';
    }

    // Se não houver erros, cria o usuário
if (empty($errors)) {
    $user_id = wp_create_user($username, $password, $email);

    if (is_wp_error($user_id)) {
        $errors[] = $user_id->get_error_message();
    } else {
        // Gera o código e salva como meta do usuário
        $codigo = rand(100000, 999999);
        update_user_meta($user_id, 'codigo_verificacao', $codigo);
        update_user_meta($user_id, 'email_verificado', false);

        // Cria o link com o nome de usuário e código
        $link = home_url("/verificar-email?user=$username&codigo=$codigo");

        // Monta o e-mail
        $assunto = "Confirmação de e-mail - Portal Inova USCS";
        $mensagem = "Olá $username,\n\n";
        $mensagem .= "Clique no link abaixo para confirmar seu e-mail:\n$link";

       $codigo = rand(100000, 999999);
update_user_meta($user_id, 'codigo_verificacao', $codigo);

$to = $email;
$subject = 'Confirmação de e-mail - Portal Inova USCS';

$link = home_url("/verificar-email?user=" . urlencode($username) . "&codigo=" . urlencode($codigo));

$body = "
Olá {$username},<br><br>

Seu código de verificação é: <strong>{$codigo}</strong><br><br>

Clique no botão abaixo para confirmar seu e-mail:<br><br>

<a href='{$link}' style='
  padding: 12px 24px;
  background-color: #0073aa;
  color: white;
  text-decoration: none;
  border-radius: 6px;
  font-weight: bold;
  display: inline-block;
'>Confirmar e-mail</a><br><br>

Ou copie e cole este link no seu navegador:<br>
{$link}
";


$headers = [
  'Content-Type: text/html; charset=UTF-8',
  'From: Inova USCS <inovauscs@gmail.com>'
];

// Envia o e-mail
wp_mail($to, $subject, $body, $headers);


        // Mensagem de sucesso na tela
        echo '<div class="alert-success">📧 Um e-mail com link de verificação foi enviado. Verifique sua caixa de entrada!</div>';
    }
  }
}
?>

<!-- =====================
     Estrutura HTML do formulário de cadastro
     ===================== -->
<div class="cadastro-page">
  <h2>Cadastro</h2>

  <!-- Exibe os erros, se houver -->
  <?php if (!empty($errors)) : ?>
    <ul class="erros">
      <?php foreach ($errors as $erro) : ?>
        <li><?php echo esc_html($erro); ?></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <!-- Formulário de cadastro -->
  <form method="post">
    <label for="username">Nome de usuário:</label>
    <input type="text" name="username" id="username" required>

    <label for="email">Email :</label>
    <input type="email" name="email" id="email" required>

    <label for="password">Senha:</label>
    <input type="password" name="password" id="password" required>

    <label for="confirm_password">Confirmar senha:</label>
    <input type="password" name="confirm_password" id="confirm_password" required>

    <input type="submit" name="user_register" value="Cadastrar">
  </form>
</div>

<?php get_footer(); // Carrega o rodapé do tema ?>
