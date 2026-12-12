/**
 * LocalHire Board - Interactive UI Scripts
 */
document.addEventListener('DOMContentLoaded', function () {
  // 1. Mobile Navigation Toggle
  const navToggle = document.getElementById('navToggle');
  const mainNav = document.getElementById('mainNav');
  if (navToggle && mainNav) {
    navToggle.addEventListener('click', function () {
      const isOpen = mainNav.classList.toggle('open');
      navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
  }

  // 2. Dismissible Flash Alerts & Auto-dismiss
  document.querySelectorAll('.alert.dismissible').forEach(function (alertEl) {
    const closeBtn = alertEl.querySelector('.alert-close');
    if (closeBtn) {
      closeBtn.addEventListener('click', function () {
        alertEl.remove();
      });
    }
    const delay = parseInt(alertEl.getAttribute('data-auto-dismiss') || '0', 10);
    if (delay > 0) {
      setTimeout(function () {
        alertEl.style.transition = 'opacity 0.35s ease';
        alertEl.style.opacity = '0';
        setTimeout(function () {
          if (alertEl.parentNode) alertEl.remove();
        }, 380);
      }, delay);
    }
  });

  // 3. Password Visibility Toggle
  document.querySelectorAll('.toggle-pass').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const targetId = btn.getAttribute('data-target');
      const input = document.getElementById(targetId);
      if (!input) return;
      if (input.type === 'password') {
        input.type = 'text';
        btn.textContent = 'Hide';
      } else {
        input.type = 'password';
        btn.textContent = 'Show';
      }
    });
  });

  // 4. Role Tabs on Login Page
  const roleInput = document.getElementById('loginRoleInput');
  const roleHint = document.getElementById('loginRoleHint');
  const roleTabs = document.querySelectorAll('.role-tab[data-role]');
  if (roleTabs.length && roleInput) {
    const hints = {
      worker: 'Sign in as a skilled worker to search jobs, apply, and track application status.',
      employer: 'Sign in as a local employer to post jobs, review applicants, and hire workers.',
      admin: 'Sign in as platform administrator to manage workers, employers, and job listings.'
    };
    roleTabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        const chosen = tab.getAttribute('data-role');
        roleInput.value = chosen;
        roleTabs.forEach(function (t) { t.classList.remove('active'); });
        tab.classList.add('active');
        if (roleHint && hints[chosen]) {
          roleHint.textContent = hints[chosen];
        }
      });
    });
  }

  // 5. Confirmation Dialogs for Delete / Critical Actions
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (evt) {
      const msg = el.getAttribute('data-confirm') || 'Are you sure?';
      if (!window.confirm(msg)) {
        evt.preventDefault();
      }
    });
  });
});
