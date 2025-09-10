document.addEventListener("DOMContentLoaded", function () {
  // =====================
  // Elementos DOM
  // =====================
  const drawerToggle = document.getElementById('drawerToggle');
  const drawerMenu = document.getElementById('drawerMenu');
  const userMenuToggle = document.getElementById('userMenuToggle');
  const userDropdown = document.getElementById('userDropdown');
  const searchInput = document.getElementById("menu-search-input");
  const suggestionsBox = document.getElementById("menu-search-suggestions");
  const searchForm = document.getElementById("menuSearchForm");
  const darkModeToggle = document.getElementById('darkModeToggle');
  const html = document.documentElement;
  const passwordToggle = document.getElementById("togglePassword");
  const passwordInput = document.getElementById("password");

  // =====================
  // Função para fechar menus ao clicar fora
  // =====================
  function closeOnOutsideClick(element, toggleButton, className = 'open') {
    if (element?.classList.contains(className) &&
        !element.contains(event.target) &&
        !toggleButton.contains(event.target)) {
      element.classList.remove(className);
    }
  }

  document.addEventListener('click', function (event) {
    closeOnOutsideClick(userDropdown, userMenuToggle);
    closeOnOutsideClick(drawerMenu, drawerToggle);
    if (suggestionsBox) suggestionsBox.innerHTML = ""; // fecha sugestões
  });

  // =====================
  // Toggle menu usuário
  // =====================
  if (userMenuToggle && userDropdown) {
    userMenuToggle.addEventListener('click', function (e) {
      e.stopPropagation();
      const isOpen = userDropdown.classList.toggle('open');

      // Fecha drawer se estiver aberto
      if (isOpen && drawerMenu?.classList.contains('open')) {
        drawerMenu.classList.remove('open');
        drawerToggle.setAttribute('aria-expanded', false);
        drawerMenu.setAttribute('aria-hidden', true);
      }
    });

    userDropdown.addEventListener('click', e => e.stopPropagation());
  }

  // =====================
  // Toggle drawer lateral
  // =====================
  if (drawerToggle && drawerMenu) {
    drawerToggle.addEventListener('click', function (e) {
      e.stopPropagation();
      const isOpen = drawerMenu.classList.toggle('open');

      drawerToggle.setAttribute('aria-expanded', isOpen);
      drawerMenu.setAttribute('aria-hidden', !isOpen);

      // Fecha menu usuário se estiver aberto
      if (isOpen && userDropdown?.classList.contains('open')) {
        userDropdown.classList.remove('open');
      }
    });

    drawerMenu.addEventListener('click', e => e.stopPropagation());
  }

  // =====================
  // Submenus no drawer
  // =====================
  document.querySelectorAll('.submenu-toggle').forEach(toggle => {
    toggle.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();

      const parent = toggle.closest('li');
      const submenu = parent.querySelector('.sub-menu');

      if (submenu) {
        submenu.classList.toggle('open');
        toggle.classList.toggle('open');
        parent.classList.toggle('submenu-open');
      }
    });
  });

  // =====================
  // Slider de logos (Swiper.js)
  // =====================
  if (typeof Swiper !== 'undefined') {
    new Swiper('.swiper-container', {
      slidesPerView: 4,
      spaceBetween: 30,
      loop: true,
      autoplay: { delay: 3000, disableOnInteraction: false },
      pagination: false,
      breakpoints: { 768: { slidesPerView: 2 }, 480: { slidesPerView: 1 } }
    });
  }

  // =====================
  // Popup login
  // =====================
  window.abrirPopupLogin = () => document.getElementById('popup-login')?.classList.add('active');
  window.fecharPopupLogin = () => document.getElementById('popup-login')?.classList.remove('active');

  // =====================
  // Dark mode
  // =====================
  if (localStorage.getItem('theme') === 'dark') html.classList.add('dark-mode');
  if (darkModeToggle) {
    darkModeToggle.addEventListener('click', () => {
      html.classList.toggle('dark-mode');
      localStorage.setItem('theme', html.classList.contains('dark-mode') ? 'dark' : 'light');
    });
  }

  // =====================
  // Toggle visibilidade senha
  // =====================
  if (passwordToggle && passwordInput) {
    passwordToggle.addEventListener('click', () => {
      const visible = passwordInput.type === "text";
      passwordInput.type = visible ? "password" : "text";
      passwordToggle.textContent = visible ? "👁️" : "🙈";
    });
  }

  // =====================
  // Pesquisa com sugestões (AJAX) + debounce
  // =====================
  if (searchInput && suggestionsBox) {
    let searchTimeout;

    searchInput.addEventListener("input", function () {
      const term = searchInput.value.trim();

      if (term.length < 2) {
        suggestionsBox.innerHTML = "";
        return;
      }

      clearTimeout(searchTimeout);
      searchTimeout = setTimeout(() => {
        fetch(`${ajaxSearch.ajax_url}?action=ajax_search_suggestions&term=${encodeURIComponent(term)}`)
          .then(res => res.json())
          .then(results => {
            suggestionsBox.innerHTML = "";
            if (!results.length) {
              suggestionsBox.innerHTML = `<div class="no-results">Nenhum resultado encontrado</div>`;
              return;
            }
            results.forEach(item => {
              const link = document.createElement("a");
              link.href = item.link;
              link.className = "suggestion-item";
              link.textContent = item.title;
              suggestionsBox.appendChild(link);
            });
          })
          .catch(err => console.error("Erro ao buscar sugestões:", err));
      }, 300);
    });

    suggestionsBox.addEventListener("click", e => e.stopPropagation());
  }

  // =====================
  // Validação do formulário de busca
  // =====================
  if (searchForm && searchInput) {
    searchForm.addEventListener("submit", e => {
      if (searchInput.value.trim().length < 3) {
        e.preventDefault();
        // Substituído alert por mensagem inline opcional
        alert("Digite pelo menos 3 letras para pesquisar.");
      }
    });
  }
});
