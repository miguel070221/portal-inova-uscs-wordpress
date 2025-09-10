<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php bloginfo('name'); ?></title>
  <?php wp_head(); ?>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
</head>

<body <?php body_class(); ?> data-page-id="<?php echo get_the_ID(); ?>">


<nav>
  <!-- LOGO E BOTÃO QUE ABRE O MENU DE USUÁRIO (dropdown) -->
  <div class="logo user-menu-trigger" id="userMenuToggle">
    <a href="javascript:void(0);">
      <img src="<?php echo get_template_directory_uri(); ?>/assets/img/logo.png" alt="Logo do site">
    </a>

    <!-- MENU SUSPENSO DO USUÁRIO (dropdown) -->
    <div class="user-dropdown" id="userDropdown">

      <!-- Link Início personalizado por role -->
      <?php if (is_user_logged_in()) : 
          $current_user = wp_get_current_user();
          if (in_array('subscriber', (array) $current_user->roles)) : ?>
              <a href="<?php echo home_url('/assinante'); ?>" class="btn-home">🏠 Início</a>
          <?php else : ?>
              <a href="<?php echo home_url('/privada'); ?>" class="btn-home">🏠 Início</a>
          <?php endif; ?>
      <?php else : ?>
          <a href="<?php echo home_url(); ?>" class="btn-home">🏠 Início</a>
      <?php endif; ?>

      <!-- Botão de modo escuro -->
      <button id="darkModeToggle" class="dark-mode-toggle" aria-label="Alternar tema">🌙</button>

      <?php if (is_user_logged_in()) : ?>
          <p>Olá, <?php echo esc_html($current_user->display_name); ?> 👋</p>
          <a href="<?php echo wp_logout_url(home_url()); ?>" class="btn-logout">Sair</a>
      <?php else : ?>
          <a href="<?php echo home_url('/login'); ?>" class="btn-login">Login</a>
          <a href="<?php echo home_url('/cadastro'); ?>" class="btn-cadastro">Cadastrar</a>
      <?php endif; ?>
    </div>
  </div>
  
  <!-- FORMULÁRIO DE PESQUISA -->
  <form method="get" action="/" class="menu-search-form" id="menuSearchForm">
    <input type="search" id="menu-search-input" name="s" placeholder="Buscar..." autocomplete="off">
    <button type="submit"><i class="fas fa-search"></i></button>
    <div id="menu-search-suggestions"></div>
  </form>

  <!-- AÇÕES DO CABEÇALHO: BOTÕES "MENU" e "SOBRE NÓS" -->
  <div class="header-actions">

    <?php if (is_user_logged_in()) : 
        $current_user = wp_get_current_user();

        if (in_array('subscriber', (array) $current_user->roles)) : ?>
            <!-- Botão menu desativado para assinantes -->
            <button 
                class="drawer-toggle desativado" 
                onclick="alert('O menu não está disponível para assinantes.')" 
                aria-disabled="true"
            >
                Menu <i class="fa-solid fa-lock"></i>
            </button>
        <?php else : ?>
            <!-- Botão menu para colaboradores/admins -->
            <button 
                id="drawerToggle" 
                aria-expanded="false" 
                aria-controls="drawerMenu" 
                aria-label="Abrir menu geral" 
                class="drawer-toggle"
            >
                Menu <i class="fa-solid fa-chevron-down"></i>
            </button>
        <?php endif; ?>

    <?php else : ?>
        <!-- Botão menu desativado para não logados -->
        <button 
            class="drawer-toggle desativado" 
            onclick="abrirPopupLogin()" 
            aria-disabled="true"
        >
            Menu <i class="fa-solid fa-lock"></i>
        </button>
    <?php endif; ?>

    <!-- Link separado para página "Sobre nós" -->
    <a href="<?php echo home_url('/sobre-nos'); ?>" class="drawer-sobre-btn">Sobre nós</a>
  </div>

  <!-- MENU LATERAL OCULTO (DRAWER) -->
  <div id="drawerMenu" class="drawer-menu" aria-hidden="true">
    <?php
        if (is_user_logged_in()) {
            if (in_array('subscriber', (array) $current_user->roles)) {
                wp_nav_menu(array(
                    'theme_location' => 'menu-assinantes',
                    'menu_class' => 'drawer-menu-list',
                    'container' => false
                ));
            } else {
                wp_nav_menu(array(
                    'theme_location' => 'menu-topo',
                    'menu_class' => 'drawer-menu-list',
                    'container' => false
                ));
            }
        } else {
            wp_nav_menu(array(
                'theme_location' => 'menu-publico',
                'menu_class' => 'drawer-menu-list',
                'container' => false
            ));
        }
    ?>
  </div>

  <!-- POPUP DE LOGIN -->
  <div id="popup-login" class="popup-login">
    <div class="popup-content">
      <p>Você precisa estar logado para acessar o menu.</p>
      <a href="<?php echo home_url('/login'); ?>" class="popup-login-link">Login</a>
      <button onclick="fecharPopupLogin()" class="popup-close">Fechar</button>
    </div>
  </div>
  
</nav>
