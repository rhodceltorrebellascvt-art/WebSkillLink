'use strict';
const menuButton = document.querySelector('[data-menu-toggle]');
const menu = document.querySelector('[data-menu]');
if (menuButton && menu) {
  menuButton.addEventListener('click', () => {
    const open = menu.classList.toggle('open');
    menuButton.setAttribute('aria-expanded', String(open));
  });
}
for (const toggle of document.querySelectorAll('[data-toggle-password]')) {
  toggle.addEventListener('click', () => {
    const input = document.getElementById(toggle.dataset.togglePassword);
    if (!input) return;
    input.type = input.type === 'password' ? 'text' : 'password';
    toggle.textContent = input.type === 'password' ? 'Show' : 'Hide';
  });
}
const passwordField = document.querySelector('[data-password-strength]');
if (passwordField) {
  const message = document.querySelector('[data-strength-label]');
  const meter = document.querySelector('[data-strength-meter]');
  const check = document.querySelector('[data-password-hint]');
  const evaluate = () => {
    const p = passwordField.value;
    const groups = [/[a-z]/,/[A-Z]/,/[0-9]/,/[^a-zA-Z0-9]/].filter(r => r.test(p)).length;
    const allowed = p.length >= 12 && new TextEncoder().encode(p).length <= 72 && groups >= 3 && !/password|qwerty|123456|skilllink/i.test(p);
    const score = p.length === 0 ? 0 : allowed ? (p.length >= 16 ? 4 : 3) : p.length >= 8 ? 2 : 1;
    const labels = ['Enter a secure password','Weak password','Fair password','Strong password','Very strong password'];
    if (message) message.textContent=labels[score];
    if (meter) { meter.dataset.strength=String(score); meter.setAttribute('aria-valuenow',String(score*25)); }
    if (check) check.textContent=allowed?'✓ Meets password requirements':'Use 12+ characters (max 72 bytes) and at least 3 of: uppercase, lowercase, numbers, symbols. Avoid common words.';
  };
  passwordField.addEventListener('input',evaluate);
  evaluate();
}
