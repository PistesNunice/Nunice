// Validació al client i confirmacions
document.querySelectorAll('form[data-confirm]').forEach(f =>
  f.addEventListener('submit', ev => { if (!confirm(f.dataset.confirm)) ev.preventDefault(); }));
const n = document.querySelector('#persones');
if (n) n.addEventListener('input', () => document.querySelector('#total').textContent = (n.value || 0) * n.dataset.preu);
// Copos de nieve
const neu = document.querySelector('.neu');
if (neu) for (let i = 0; i < 30; i++) {
  const c = document.createElement('span');
  c.textContent = '❄';
  c.style.left = Math.random() * 100 + '%';
  c.style.fontSize = 8 + Math.random() * 16 + 'px';
  c.style.animationDuration = 6 + Math.random() * 8 + 's';
  c.style.animationDelay = -Math.random() * 14 + 's';
  neu.appendChild(c);
}