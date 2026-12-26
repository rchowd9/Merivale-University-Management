document.querySelectorAll('[data-password-visibility]').forEach(box => box.addEventListener('change', () => {
  box.getAttribute('aria-controls').split(' ').forEach(id => document.getElementById(id).type = box.checked ? 'text' : 'password');
}));
