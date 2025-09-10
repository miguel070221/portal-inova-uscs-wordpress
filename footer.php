<footer class="site-footer">

  <!-- Slider de Logos de Parceiros -->
  <div class="partners-slider swiper-container">
    <div class="swiper-wrapper">
      <div class="swiper-slide">
        <img src="<?php echo get_template_directory_uri(); ?>/assets/img/logo-fauscs.png" alt="Logo do Parceiro 1">
      </div>
      <div class="swiper-slide">
        <img src="<?php echo get_template_directory_uri(); ?>/assets/img/logo-uscs.png" alt="Logo do Parceiro 2">
      </div>
      <div class="swiper-slide">
        <img src="<?php echo get_template_directory_uri(); ?>/assets/img/logo-finep.png" alt="Logo do Parceiro 3">
      </div>
      <div class="swiper-slide">
        <img src="<?php echo get_template_directory_uri(); ?>/assets/img/logo-scs.png" alt="Logo do Parceiro 4">
      </div>
    </div>
  </div>

  <!-- Conteúdo fixo do Footer -->
  <div class="container footer-content">
    <div class="footer-logo-info">
      <img src="<?php echo get_template_directory_uri(); ?>/assets/img/logo-footer.png" alt="Logo do Rodapé">
      <p><?php bloginfo('name'); ?></p>
    </div>

    <div class="footer-address">
      <p>Rua Santo Antônio, 50 - 5º andar - Centro - São Caetano do Sul - CEP 09521-160</p>
      <p>(11) 4239-3652</p>
    </div>

    <div class="footer-social">
      <a href="https://www.instagram.com/uscsoficial/"><i class="fab fa-instagram"></i></a>
      <a href="#"><i class="fab fa-dribbble"></i></a>
      <a href="#"><i class="fab fa-twitter"></i></a>
      <a href="#"><i class="fab fa-whatsapp"></i></a>
    </div>
  </div>

  <div class="footer-bottom">
    <p>&copy; <?php echo date('Y'); ?> <?php bloginfo('name'); ?> - Todos os direitos reservados.</p>
  </div>
  
</footer>
<?php wp_footer(); ?>
</body>
</html>