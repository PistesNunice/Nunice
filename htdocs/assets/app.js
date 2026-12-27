// Validació al client i confirmacions
document.querySelectorAll('form[data-confirm]').forEach(f =>
  f.addEventListener('submit', ev => { if (!confirm(f.dataset.confirm)) ev.preventDefault(); }));
const n = document.querySelector('#persones');
if (n) n.addEventListener('input', () => document.querySelector('#total').textContent = ((n.value || 0) * n.dataset.preu).toLocaleString('ca-ES', { minimumFractionDigits: Number.isInteger(+n.dataset.preu) ? 0 : 2, maximumFractionDigits: 2 }));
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
// Horas de la reserva
const triat = document.querySelector('#triat');
if (triat) {
  const mostrar = () => {
    const h = document.querySelector('input[name="hora"]:checked');
    if (h) triat.textContent = 'Has triat: ' + h.dataset.text;
  };
  document.addEventListener('change', mostrar);
  mostrar();
  // Si se pulsa Reservar sin hora, abre los días
  document.addEventListener('invalid', ev => ev.target.closest('details')?.setAttribute('open', ''), true);
}
// Els avisos desapareixen als 5 segons
const avis = document.querySelector('.avis');
if (avis) setTimeout(() => avis.remove(), 5000);
