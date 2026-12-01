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

  function initSelectSearch() {
    document.querySelectorAll('select').forEach(function (select) {
      if (select.dataset.searchReady === '1' || select.size > 1) return;

      select.dataset.searchReady = '1';
      select.classList.add('liste-recherche');
      select.title = 'Tapez pour rechercher dans cette liste';

      var typed = '';
      var timer = null;

      select.addEventListener('keydown', function (e) {
        if (e.ctrlKey || e.altKey || e.metaKey) return;
        if (e.key.length !== 1) return;

        typed += e.key.toLocaleLowerCase();
        window.clearTimeout(timer);
        timer = window.setTimeout(function () {
          typed = '';
        }, 700);

        var match = null;
        for (var i = 0; i < select.options.length; i++) {
          var option = select.options[i];
          var label = (option.textContent || '').toLocaleLowerCase();
          if (option.value !== '' && label.indexOf(typed) !== -1) {
            match = option;
            break;
          }
        }

        if (match) {
          select.value = match.value;
          select.dispatchEvent(new Event('change', { bubbles: true }));
          e.preventDefault();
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
    initSelectSearch();
    initSubmitProtection();
  });
})();
