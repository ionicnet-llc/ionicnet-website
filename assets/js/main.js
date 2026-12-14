/* IonicNet LLC site scripts. Joined into production.js by inc/js-bundle (edit this file, never production.js). */

document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('ul br').forEach(function(br) {
    br.remove();
  });
});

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
