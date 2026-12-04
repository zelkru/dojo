// Se carga en el <head> para aplicar el tema guardado antes de dibujar la pagina
(() => {
  const raiz = document.documentElement;
  const leer = () => { try { return localStorage.getItem('tema'); } catch { return null; } };
  raiz.setAttribute('data-bs-theme', leer() || 'dark');

  document.addEventListener('click', (e) => {
    const boton = e.target.closest('[data-accion]');
    if (boton?.dataset.accion === 'tema') {
      const nuevo = raiz.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
      raiz.setAttribute('data-bs-theme', nuevo);
      try { localStorage.setItem('tema', nuevo); } catch { /* sin almacenamiento */ }
    } else if (boton?.dataset.accion === 'menu') {
      document.body.classList.toggle('menu-abierto');
    } else if (boton?.dataset.accion === 'ver-clave') {
      const campo = boton.parentElement.querySelector('input');
      campo.type = campo.type === 'password' ? 'text' : 'password';
      boton.querySelector('.material-icons').textContent = campo.type === 'password' ? 'visibility' : 'visibility_off';
    } else if (boton?.dataset.accion === 'usuario') {
      document.getElementById('u').value = boton.dataset.valor;
      document.getElementById('p').focus();
    } else if (!e.target.closest('.lateral')) {
      document.body.classList.remove('menu-abierto');
    }
  });

  // Filtro instantaneo de las filas de una tabla
  document.addEventListener('input', (e) => {
    const filtro = e.target.dataset?.filtra;
    if (!filtro) return;
    const normal = (t) => t.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    const texto = normal(e.target.value);
    document.querySelectorAll('#' + filtro + ' tbody tr').forEach((f) => { f.hidden = !normal(f.textContent).includes(texto); });
  });
})();
