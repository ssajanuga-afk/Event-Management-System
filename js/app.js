/**
 * Eventre Frontend Validation & UI Helpers
 */
(function () {
  'use strict';

  const RULES = {
    name: {
      test: (val) => {
        const cleaned = val.trim().replace(/\s+/g, ' ');
        return /^[A-Za-z\s]+$/.test(cleaned) && cleaned.length >= 2 && cleaned.length <= 100;
      },
      message: 'Use letters and spaces only (2-100 characters, no numbers or symbols).'
    },
    phone: {
      test: (val, el) => {
        const trimmed = val.trim();
        if (!/^\d+$/.test(trimmed)) return false;
        if (el.dataset.allowLandline === 'true') {
          return /^(?:0[1-9]\d{8}|94[1-9]\d{8})$/.test(trimmed);
        }
        return /^(?:07\d{8}|947\d{8})$/.test(trimmed);
      },
      getMessage: (val, el) => {
        const trimmed = val.trim();
        if (trimmed !== '' && !/^\d+$/.test(trimmed)) {
          return 'Numbers only (no letters, spaces, or special characters).';
        }
        if (el.dataset.allowLandline === 'true') {
          return 'Enter a valid Sri Lankan number (07XXXXXXXX, 947XXXXXXXX, or 10-digit landline).';
        }
        return 'Enter a valid Sri Lankan mobile number: 07XXXXXXXX (10 digits) or 947XXXXXXXX (11 digits).';
      }
    },
    email: {
      test: (val) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val.trim()),
      message: 'Please enter a valid email address.'
    },
    password: {
      test: (val) =>
        val.length >= 8 &&
        /[A-Z]/.test(val) &&
        /[a-z]/.test(val) &&
        /\d/.test(val) &&
        /[^A-Za-z0-9]/.test(val),
      message: 'Password must be 8+ chars with uppercase, lowercase, number, and symbol.'
    },
    card: {
      test: (val) => /^\d{16}$/.test(val.replace(/\s+/g, '')),
      message: 'Enter a valid 16-digit card number.'
    },
    cvv: {
      test: (val) => /^\d{3,4}$/.test(val.trim()),
      message: 'Enter a valid 3 or 4 digit CVV.'
    },
    expiry: {
      test: (val) => {
        if (!/^\d{4}-\d{2}$/.test(val)) return false;
        const now = new Date();
        const ym = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0');
        return val >= ym;
      },
      message: 'Select a valid future expiry month.'
    },
    required: {
      test: (val) => val.trim().length > 0,
      message: 'This field is required.'
    },
    date: {
      test: (val, el) => {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(val)) return false;
        if (el.dataset.minToday === 'true') {
          const today = new Date();
          today.setHours(0, 0, 0, 0);
          const chosen = new Date(val + 'T00:00:00');
          return chosen >= today;
        }
        return true;
      },
      message: 'Please select a valid date.'
    },
    number: {
      test: (val, el) => {
        if (val === '') return false;
        const num = Number(val);
        if (Number.isNaN(num)) return false;
        if (el.min !== '' && num < Number(el.min)) return false;
        if (el.max !== '' && num > Number(el.max)) return false;
        return true;
      },
      message: 'Please enter a valid number within the allowed range.'
    }
  };

  function getErrorSlot(el) {
    const group = el.closest('.form-group-app') || el.parentElement;
    if (!group) return null;
    let slot = el.id ? group.querySelector('.field-error[data-for="' + el.id + '"]') : group.querySelector('.field-error');
    if (!slot) {
      slot = document.createElement('span');
      slot.className = 'field-error';
      if (el.id) slot.dataset.for = el.id;
      const wrapper = el.closest('.password-wrapper');
      if (wrapper && wrapper.parentElement === group) {
        wrapper.insertAdjacentElement('afterend', slot);
      } else {
        el.insertAdjacentElement('afterend', slot);
      }
    }
    return slot;
  }

  function clearFieldError(el) {
    el.classList.remove('is-invalid');
    const group = el.closest('.form-group-app') || el.parentElement;
    if (group) {
      const slot = el.id
        ? group.querySelector('.field-error[data-for="' + el.id + '"]') || group.querySelector('.field-error')
        : group.querySelector('.field-error');
      if (slot) slot.textContent = '';
    }
  }

  function setFieldError(el, msg) {
    el.classList.add('is-invalid');
    el.classList.remove('is-valid');
    const slot = getErrorSlot(el);
    if (slot) slot.textContent = msg;
  }

  function validateField(el) {
    if (el.disabled || el.offsetParent === null) return true;
    const ruleName = el.dataset.rule;
    if (!ruleName && !el.required) return true;

    const val = el.type === 'checkbox' ? (el.checked ? '1' : '') : el.value;

    if (el.required && val.trim() === '') {
      setFieldError(el, el.dataset.requiredMsg || 'This field is required.');
      return false;
    }

    if (!el.required && val.trim() === '') {
      clearFieldError(el);
      return true;
    }

    if (ruleName === 'confirm-password') {
      const targetId = el.dataset.match;
      const target = document.getElementById(targetId);
      if (!target || el.value !== target.value) {
        setFieldError(el, 'Passwords do not match.');
        return false;
      }
      clearFieldError(el);
      el.classList.add('is-valid');
      return true;
    }

    if (ruleName && RULES[ruleName]) {
      const rule = RULES[ruleName];
      if (!rule.test(val, el)) {
        const msg = el.dataset.msg || (typeof rule.getMessage === 'function' ? rule.getMessage(val, el) : rule.message);
        setFieldError(el, msg);
        return false;
      }
    }

    if (el.minLength > 0 && val.trim().length < el.minLength) {
      setFieldError(el, 'Please enter at least ' + el.minLength + ' characters.');
      return false;
    }

    clearFieldError(el);
    el.classList.add('is-valid');
    return true;
  }

  function updateStrengthMeter(input) {
    const meterId = input.dataset.strengthTarget;
    if (!meterId) return;
    const meter = document.getElementById(meterId);
    if (!meter) return;

    const val = input.value;
    let score = 0;
    if (val.length >= 8) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[a-z]/.test(val)) score++;
    if (/\d/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    const bar = meter.querySelector('.strength-bar');
    const label = meter.querySelector('.strength-label');
    const states = [
      { pct: '0%', color: '#cbd5e1', text: '' },
      { pct: '25%', color: '#c0392b', text: 'Weak' },
      { pct: '50%', color: '#d97706', text: 'Fair' },
      { pct: '75%', color: '#2563eb', text: 'Good' },
      { pct: '90%', color: '#168347', text: 'Strong' },
      { pct: '100%', color: '#168347', text: 'Very Strong' }
    ];
    const st = states[val.length === 0 ? 0 : score];
    if (bar) {
      bar.style.width = st.pct;
      bar.style.backgroundColor = st.color;
    }
    if (label) {
      label.textContent = st.text ? 'Strength: ' + st.text : '';
      label.style.color = st.color;
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    // Password show/hide toggles
    document.querySelectorAll('.password-toggle-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const wrapper = btn.closest('.password-wrapper');
        const input = wrapper ? wrapper.querySelector('input') : null;
        if (!input) return;
        const isPass = input.type === 'password';
        input.type = isPass ? 'text' : 'password';
        const icon = btn.querySelector('i');
        if (icon) {
          icon.classList.toggle('fa-eye', !isPass);
          icon.classList.toggle('fa-eye-slash', isPass);
        }
        btn.setAttribute('aria-label', isPass ? 'Hide password' : 'Show password');
      });
    });

    // Live validation for all data-validate forms
    document.querySelectorAll('form[data-validate="true"]').forEach(function (form) {
      const fields = form.querySelectorAll('input, select, textarea');
      fields.forEach(function (field) {
        field.addEventListener('blur', function () {
          validateField(field);
        });
        field.addEventListener('input', function () {
          if (field.dataset.strengthTarget) {
            updateStrengthMeter(field);
          }
          if (field.dataset.rule === 'name' || field.dataset.rule === 'phone' || field.classList.contains('is-invalid')) {
            validateField(field);
          }
        });
      });

      form.addEventListener('submit', function (e) {
        let valid = true;
        let firstInvalid = null;
        fields.forEach(function (field) {
          if (!validateField(field)) {
            valid = false;
            if (!firstInvalid) firstInvalid = field;
          }
        });

        if (!valid) {
          e.preventDefault();
          if (firstInvalid) firstInvalid.focus();
          return;
        }

        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn && !submitBtn.dataset.noLoading) {
          submitBtn.classList.add('btn-loading');
          submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Processing...';
        }
      });
    });

    // Portal mobile sidebar toggle
    const toggleBtn = document.getElementById('portalSidebarToggle');
    const sidebar = document.getElementById('portalSidebar');
    if (toggleBtn && sidebar) {
      toggleBtn.addEventListener('click', function () {
        sidebar.classList.toggle('open');
      });
      document.addEventListener('click', function (e) {
        if (
          sidebar.classList.contains('open') &&
          !sidebar.contains(e.target) &&
          !toggleBtn.contains(e.target)
        ) {
          sidebar.classList.remove('open');
        }
      });
    }

    // Dismiss alert buttons
    document.querySelectorAll('.app-alert .alert-close').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const alertBox = btn.closest('.app-alert');
        if (alertBox) alertBox.remove();
      });
    });
  });

  window.EventreValidator = { validateField };
})();
