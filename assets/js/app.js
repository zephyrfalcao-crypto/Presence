(function () {
  'use strict';

  function onReady(fn) {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', fn, { once: true });
    } else {
      fn();
    }
  }

  function prefersReducedMotion() {
    return window.matchMedia &&
      window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  }

  function initAnimations() {
    document.documentElement.classList.add('js');
    if (prefersReducedMotion()) return;

    var selectors = [
      '.boite-login',
      'main h1',
      'main h2',
      'main > .succes',
      'main > .erreur',
      'main > .info',
      '.cartes .carte',
      '.formulaire',
      '.bloc',
      'main > table',
      '.barre-appel',
      '.actions-seance',
      'main > p > .btn',
      'main > .vide'
    ];

    var seen = [];
    selectors.forEach(function (selector) {
      document.querySelectorAll(selector).forEach(function (el) {
        if (seen.indexOf(el) === -1) seen.push(el);
      });
    });

    seen.forEach(function (el, index) {
      el.classList.add('anim-enter');
      if (el.classList.contains('boite-login') || el.classList.contains('carte') || el.classList.contains('bloc')) {
        el.classList.add('anim-pop');
      }

      var delay = Math.min(index * 55, 440);
      el.style.transitionDelay = delay + 'ms';
      void el.offsetWidth;

      requestAnimationFrame(function () {
        requestAnimationFrame(function () {
          el.classList.add('anim-enter-active');
        });
      });

      window.setTimeout(function () {
        el.style.transitionDelay = '';
      }, delay + 700);
    });

    initCountUp();
  }

  function initCountUp() {
    var counters = document.querySelectorAll('.carte .nombre');
    counters.forEach(function (el) {
      var raw = (el.textContent || '').replace(/\s+/g, '').trim();
      if (!/^\d+$/.test(raw)) return;

      var target = parseInt(raw, 10);
      if (!isFinite(target) || target <= 0) {
        el.textContent = raw || '0';
        return;
      }

      var duration = Math.min(900, 350 + target * 12);
      var start = null;
      el.textContent = '0';

      function step(timestamp) {
        if (start === null) start = timestamp;
        var progress = Math.min((timestamp - start) / duration, 1);
        var eased = 1 - Math.pow(1 - progress, 3);
        var value = Math.round(target * eased);
        el.textContent = String(value);
        if (progress < 1) {
          requestAnimationFrame(step);
        } else {
          el.textContent = String(target);
        }
      }

      requestAnimationFrame(step);
    });
  }

  function initFlashMessages() {
    var messages = document.querySelectorAll('.succes');
    if (!messages.length) return;

    var reduceMotion = prefersReducedMotion();

    window.setTimeout(function () {
      messages.forEach(function (el) {
        if (!el.isConnected) return;
        if (reduceMotion) {
          el.remove();
          return;
        }

        el.style.transition = 'opacity 0.35s ease, transform 0.35s ease';
        el.style.opacity = '0';
        el.style.transform = 'translateY(-4px)';

        window.setTimeout(function () {
          if (el.parentNode) el.parentNode.removeChild(el);
        }, 380);
      });
    }, 4000);
  }

  function initConfirmForms() {
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
      if (form.dataset.confirmReady === '1') return;
      form.dataset.confirmReady = '1';
      form.addEventListener('submit', function (e) {
        var msg = form.getAttribute('data-confirm') || 'Confirmer cette action ?';
        if (!window.confirm(msg)) {
          e.preventDefault();
        }
      });
    });
  }

  function initPasswordToggles() {
    var inputs = document.querySelectorAll('input[type="password"]');

    inputs.forEach(function (input) {
      if (input.dataset.toggleReady === '1' || !input.parentNode) return;
      input.dataset.toggleReady = '1';

      var wrapper = document.createElement('span');
      wrapper.className = 'champ-motdepasse';
      input.parentNode.insertBefore(wrapper, input);
      wrapper.appendChild(input);

      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'btn-toggle-mdp';
      btn.textContent = 'Afficher';
      btn.setAttribute('aria-label', 'Afficher le mot de passe');
      btn.setAttribute('aria-pressed', 'false');
      btn.setAttribute('title', 'Afficher le mot de passe');

      btn.addEventListener('click', function () {
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.textContent = show ? 'Masquer' : 'Afficher';
        btn.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
        btn.setAttribute('title', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
        btn.setAttribute('aria-pressed', show ? 'true' : 'false');

        try {
          input.focus({ preventScroll: true });
        } catch (_) {
          input.focus();
        }

        var end = input.value ? input.value.length : 0;
        try {
          if (typeof input.setSelectionRange === 'function') {
            input.setSelectionRange(end, end);
          }
        } catch (_) {}
      });

      wrapper.appendChild(btn);
    });
  }

  function initCustomSelects() {
    document.querySelectorAll('select').forEach(function (select) {
      if (select.dataset.customSelectReady === '1' || select.size > 1) return;
      select.dataset.customSelectReady = '1';

      var wrapper = document.createElement('div');
      wrapper.className = 'liste-personnalisee';
      select.parentNode.insertBefore(wrapper, select);
      wrapper.appendChild(select);

      var trigger = document.createElement('button');
      trigger.type = 'button';
      trigger.className = 'liste-personnalisee-bouton';
      trigger.setAttribute('aria-haspopup', 'listbox');
      trigger.setAttribute('aria-expanded', 'false');

      var menu = document.createElement('div');
      menu.className = 'liste-personnalisee-menu';
      menu.setAttribute('role', 'listbox');

      wrapper.appendChild(trigger);
      wrapper.appendChild(menu);

      select.classList.add('liste-native');
      select.setAttribute('aria-hidden', 'true');
      select.tabIndex = -1;

      var open = false;
      var activeIndex = -1;

      function refreshTrigger() {
        var option = select.options[select.selectedIndex];
        trigger.textContent = option ? option.textContent.trim() : '';
      }

      function closeMenu(returnFocus) {
        open = false;
        wrapper.classList.remove('est-ouvert');
        trigger.setAttribute('aria-expanded', 'false');
        if (returnFocus) trigger.focus();
      }

      function setActive(index) {
        var items = menu.querySelectorAll('.liste-personnalisee-option');
        if (!items.length) return;
        if (index < 0) index = items.length - 1;
        if (index >= items.length) index = 0;
        activeIndex = index;
        items.forEach(function (item, itemIndex) {
          item.classList.toggle('est-actif', itemIndex === index);
        });
        items[index].scrollIntoView({ block: 'nearest' });
      }

      function buildMenu() {
        menu.textContent = '';
        for (var i = 0; i < select.options.length; i++) {
          var option = select.options[i];
          if (option.disabled) continue;

          var item = document.createElement('button');
          item.type = 'button';
          item.className = 'liste-personnalisee-option';
          item.setAttribute('role', 'option');
          item.dataset.index = String(i);
          item.setAttribute('aria-selected', i === select.selectedIndex ? 'true' : 'false');

          var label = document.createElement('span');
          label.textContent = option.textContent.trim();
          item.appendChild(label);

          if (i === select.selectedIndex) {
            var check = document.createElement('span');
            check.className = 'liste-personnalisee-coche';
            check.setAttribute('aria-hidden', 'true');
            check.textContent = '✓';
            item.appendChild(check);
            item.classList.add('est-selectionne');
          }

          item.addEventListener('mouseenter', function () {
            var items = menu.querySelectorAll('.liste-personnalisee-option');
            setActive(Array.prototype.indexOf.call(items, this));
          });
          item.addEventListener('click', function () {
            var items = menu.querySelectorAll('.liste-personnalisee-option');
            var index = Array.prototype.indexOf.call(items, this);
            select.selectedIndex = parseInt(this.dataset.index, 10);
            select.dispatchEvent(new Event('change', { bubbles: true }));
            closeMenu(true);
          });
          menu.appendChild(item);
        }
        refreshTrigger();
      }

      function openMenu() {
        open = true;
        wrapper.classList.add('est-ouvert');
        trigger.setAttribute('aria-expanded', 'true');
        var selected = menu.querySelector('.est-selectionne');
        var items = menu.querySelectorAll('.liste-personnalisee-option');
        var index = selected ? Array.prototype.indexOf.call(items, selected) : 0;
        setActive(index);
      }

      trigger.addEventListener('click', function () {
        open ? closeMenu(false) : openMenu();
      });

      trigger.addEventListener('keydown', function (e) {
        if ((e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') && !open) {
          e.preventDefault();
          openMenu();
        } else if (e.key === 'ArrowDown' && open) {
          e.preventDefault();
          setActive(activeIndex + 1);
        } else if (e.key === 'ArrowUp' && open) {
          e.preventDefault();
          setActive(activeIndex - 1);
        } else if (e.key === 'Escape' && open) {
          e.preventDefault();
          closeMenu(true);
        } else if (e.key === 'Enter' && open) {
          e.preventDefault();
          var items = menu.querySelectorAll('.liste-personnalisee-option');
          if (items[activeIndex]) items[activeIndex].click();
        }
      });

      select.addEventListener('change', buildMenu);
      buildMenu();
    });

    document.addEventListener('click', function (e) {
      document.querySelectorAll('.liste-personnalisee.est-ouvert').forEach(function (wrapper) {
        if (!wrapper.contains(e.target)) {
          wrapper.classList.remove('est-ouvert');
          wrapper.querySelector('.liste-personnalisee-bouton').setAttribute('aria-expanded', 'false');
        }
      });
    });
  }

  function initSubmitProtection() {
    document.querySelectorAll('form').forEach(function (form) {
      if (form.dataset.submitProtectionReady === '1') return;
      form.dataset.submitProtectionReady = '1';

      form.addEventListener('submit', function (e) {
        if (form.dataset.submitting === '1') {
          e.preventDefault();
          return;
        }

        var method = (form.getAttribute('method') || 'get').toLowerCase();
        if (method === 'get') return;

        window.setTimeout(function () {
          if (e.defaultPrevented || !form.isConnected || form.dataset.submitting === '1') {
            return;
          }

          form.dataset.submitting = '1';
          form.classList.add('is-submitting');

          var controls = form.querySelectorAll('button, input[type="submit"], input[type="button"]');
          controls.forEach(function (control) {
            var type = (control.getAttribute('type') || '').toLowerCase();
            var isSubmit = type === 'submit' || (control.tagName === 'BUTTON' && type === '');
            if (isSubmit) {
              control.disabled = true;
            }
          });
        }, 0);
      });
    });
  }

  onReady(function () {
    initAnimations();
    initFlashMessages();
    initConfirmForms();
    initPasswordToggles();
    initCustomSelects();
    initSubmitProtection();
  });
})();
