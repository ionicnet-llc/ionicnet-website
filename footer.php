</main>
<!-- /main-->
<footer class="footer" role="contentinfo">
  <div class="container">
    <div class="row align-items-center">
      <div class="col-md-4 text-center text-md-start">
        <div class="ioniclogofooter">
          ionicNET <i class="fa-solid fa-circle" aria-hidden="true"></i>
        </div>
      </div>

      <div class="col-md-4 text-center">
        <div class="socials">
          <a aria-label="Follow us on Facebook" class="facebook" href="https://www.facebook.com/pages/Ionicnet/164709326881018">
            <i class="fa-brands fa-facebook-square" aria-hidden="true"></i>
          </a>
          <a aria-label="Follow us on Instagram" class="instagram" href="https://www.instagram.com/ionicnet/">
            <i class="fa-brands fa-instagram" aria-hidden="true"></i>
          </a>
          <a aria-label="Follow us on LinkedIn" class="linkedin" href="https://www.linkedin.com/company/ionicnet">
            <i class="fa-brands fa-linkedin-in" aria-hidden="true"></i>
          </a>
        </div>
      </div>

      <div class="col-md-4 text-center text-md-end">
        <p class="mb-0">
          &copy; 2004 – <?php echo date_i18n('Y'); ?> |
          <a title="Web Accessibility Solutions for Libraries" href="https://ionicnet.com">ionicNET</a>
        </p>
      </div>
    </div>
  </div>
</footer>

<?php wp_footer(); ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('ul br').forEach(function(br) {
    br.remove();
  });
});
</script>
<?php if ( is_page_template( array( 'page-templates/work.php', 'page-templates/other-projects.php' ) ) ) : ?>
<!-- Fancybox JS (only on pages with screenshot galleries) -->
<script src="https://cdn.jsdelivr.net/npm/@fancyapps/ui/dist/fancybox.umd.js" defer></script>
<?php endif; ?>

<script>
/* === Accessible Mobile Menu === */
document.addEventListener('DOMContentLoaded', () => {
  const mobileMenuButton = document.querySelector('.mobile-menu-button');
  const navMenu = document.querySelector('.nav-menu');
  const triggers = document.querySelectorAll('.menu-trigger');
  const menuItems = document.querySelectorAll('.menu-item');
  let isMobile = window.innerWidth <= 991;

  function closeAllSubmenus() {
    menuItems.forEach(item => {
      const submenu = item.querySelector('.submenu');
      const trigger = item.querySelector('.menu-trigger');
      if (submenu && trigger) {
        if (isMobile) submenu.classList.remove('active');
        else submenu.style.display = 'none';
        trigger.classList.remove('active');
        trigger.setAttribute('aria-expanded', 'false');
      }
    });
  }

  function closeOtherSubmenus(currentItem) {
    menuItems.forEach(item => {
      if (item !== currentItem && !item.contains(currentItem) && !currentItem.contains(item)) {
        const submenu = item.querySelector('.submenu');
        const trigger = item.querySelector('.menu-trigger');
        if (submenu && trigger) {
          if (isMobile) submenu.classList.remove('active');
          else submenu.style.display = 'none';
          trigger.classList.remove('active');
          trigger.setAttribute('aria-expanded', 'false');
        }
      }
    });
  }

  function handleResize() {
    const wasDesktop = !isMobile;
    isMobile = window.innerWidth <= 991;
    if (wasDesktop !== !isMobile) {
      closeAllSubmenus();
      navMenu.style.display = isMobile ? 'none' : 'block';
      document.querySelectorAll('.submenu').forEach(submenu => {
        submenu.style.display = isMobile ? 'block' : 'none';
        submenu.classList.remove('active');
      });
      mobileMenuButton.classList.remove('active');
      mobileMenuButton.setAttribute('aria-expanded', 'false');
    }
  }

  mobileMenuButton.addEventListener('click', () => {
    mobileMenuButton.classList.toggle('active');
    navMenu.style.display =
      navMenu.style.display === 'none' || !navMenu.style.display ? 'block' : 'none';
    mobileMenuButton.setAttribute('aria-expanded', navMenu.style.display === 'block' ? 'true' : 'false');
    if (navMenu.style.display === 'none') closeAllSubmenus();
  });

  triggers.forEach(trigger => {
    trigger.addEventListener('click', e => {
      e.preventDefault();
      e.stopPropagation();
      const menuItem = trigger.closest('.menu-item');
      const submenu = menuItem.querySelector('.submenu');
      const isOpen = isMobile
        ? submenu.classList.contains('active')
        : submenu.style.display === 'block';

      if (!isMobile) {
        closeOtherSubmenus(menuItem);
        submenu.style.display = isOpen ? 'none' : 'block';
      } else {
        submenu.classList.toggle('active');
      }
      trigger.classList.toggle('active');
      trigger.setAttribute('aria-expanded', !isOpen);
    });
  });

  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
      closeAllSubmenus();
      if (isMobile) {
        navMenu.style.display = 'none';
        mobileMenuButton.classList.remove('active');
        mobileMenuButton.setAttribute('aria-expanded', 'false');
      }
    }
  });

  document.addEventListener('click', e => {
    if (!isMobile && !e.target.closest('.menu-item')) closeAllSubmenus();
  });

  window.addEventListener('resize', handleResize);
  handleResize();
});

</script>
<script>
document.addEventListener('DOMContentLoaded', function () {

  const urlRegex = /(https?:\/\/[^\s,)]+)/g;

  /* Turn plain URLs in Quform option labels into links, building nodes so no text is parsed as HTML. */
  document.querySelectorAll('.quform-option-text').forEach(function (el) {
    const text = el.textContent;
    if (!urlRegex.test(text)) return;
    urlRegex.lastIndex = 0;
    const frag = document.createDocumentFragment();
    let last = 0;
    text.replace(urlRegex, function (url, _m, offset) {
      frag.append(text.slice(last, offset));
      const a = document.createElement('a');
      a.href = url;
      a.target = '_blank';
      a.rel = 'noopener';
      a.textContent = url;
      a.addEventListener('click', function (event) { event.stopPropagation(); });
      frag.append(a);
      last = offset + url.length;
      return url;
    });
    frag.append(text.slice(last));
    el.replaceChildren(frag);
  });

});
</script>


</body>
</html>
