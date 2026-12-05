/* Show or hide the password field. Optional enhancement: sign-in works without JavaScript. */
(() => {
  'use strict';
  const toggle = document.getElementById('toggle-password');
  const field = document.getElementById('password');
  if (!toggle || !field) return;
  toggle.hidden = false;
  toggle.addEventListener('click', () => {
    const showing = field.type === 'text';
    field.type = showing ? 'password' : 'text';
    toggle.textContent = showing ? 'Show' : 'Hide';
    toggle.setAttribute('aria-pressed', String(!showing));
  });
})();
