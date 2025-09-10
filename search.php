<?php
/**
 * Template de resultados de busca do WordPress
 */

get_header(); 

// IDs das páginas para EXCLUIR - CONFIRMADO QUE 151 É VÁLIDO
$paginas_excluidas = array(151, 461, 357, 149, 191, 31, 355, 345);

// Prepara os argumentos da busca
$args = array(
    's' => get_search_query(),
    'post__not_in' => $paginas_excluidas,
    'post_type' => 'any', // Busca em TODOS os tipos de post
    'posts_per_page' => -1,
);

// Cria nova query
$search_query = new WP_Query($args);
?>

<main class="search-results">
  <div class="container">
    <h2>Resultados para: "<?php echo get_search_query(); ?>"</h2>

    <?php if ($search_query->have_posts()) : ?>
      <ul class="search-results-list">
        <?php while ($search_query->have_posts()) : $search_query->the_post(); ?>
          <li class="search-result-item">
            <a href="<?php the_permalink(); ?>" class="search-result-link">
              <h3><?php the_title(); ?> (ID: <?php echo get_the_ID(); ?>)</h3>
              <?php if (has_excerpt()) : ?>
                <p><?php the_excerpt(); ?></p>
              <?php endif; ?>
            </a>
          </li>
        <?php endwhile; ?>
      </ul>
    <?php else : ?>
      <p>Nenhum resultado encontrado. Tente outros termos.</p>
    <?php endif; ?>
    
    <?php wp_reset_postdata(); ?>
  </div>
</main>

<?php get_footer(); ?>