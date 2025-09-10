<?php get_header(); ?>

<main>  
  <div class="container">
    <?php
      $paginas_sem_titulo = ['login', 'cadastro', 'publico', 'privada']; // slugs das páginas que NÃO devem exibir título

      if (have_posts()) :
        while (have_posts()) : the_post();

          // Só mostra o título se não estiver na lista
          if (!is_page($paginas_sem_titulo)) {
            the_title('<h2>', '</h2>');
          }

          the_content();
        endwhile;
      else :
        echo '<p>Nenhum conteúdo encontrado.</p>';
      endif;
    ?>
  </div>
</main>

<?php get_footer(); ?>
