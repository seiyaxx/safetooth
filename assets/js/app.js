function toggleModal(id, show = true) {
  const el = document.getElementById(id);
  if (!el) return;
  el.style.display = show ? 'block' : 'none';
}

document.addEventListener('click', (e) => {
  if (e.target.matches('[data-modal-open]')) toggleModal(e.target.dataset.modalOpen, true);
  if (e.target.matches('[data-modal-close]')) toggleModal(e.target.dataset.modalClose, false);
  if (e.target.classList.contains('modal')) e.target.style.display = 'none';
  if (e.target.matches('.password-toggle')) {
    const input = e.target.parentElement.querySelector('input');
    if (!input) return;
    input.type = input.type === 'password' ? 'text' : 'password';
    e.target.textContent = input.type === 'password' ? 'Show' : 'Hide';
  }
});

document.querySelectorAll('[data-password-strength]').forEach((input) => {
  const meter = document.querySelector(input.dataset.passwordStrength);
  const bar = meter?.querySelector('span');
  input.addEventListener('input', () => {
    const value = input.value;
    let score = 0;
    if (value.length >= 8) score++;
    if (/[A-Z]/.test(value)) score++;
    if (/[0-9]/.test(value)) score++;
    if (/[^A-Za-z0-9]/.test(value)) score++;
    const width = (score / 4) * 100;
    if (bar) {
      bar.style.width = width + '%';
      bar.style.background = score <= 1 ? '#d64045' : score <= 2 ? '#dd8a00' : score === 3 ? '#0f5bd7' : '#1f9d66';
    }
  });
});

document.querySelectorAll('.datepicker').forEach(el => flatpickr(el, {dateFormat:'Y-m-d'}));
document.querySelectorAll('.datetimepicker').forEach(el => flatpickr(el, {enableTime:true, dateFormat:'Y-m-d H:i'}));
