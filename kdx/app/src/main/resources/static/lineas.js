// Filas de producto en los formularios de factura y de compra, con total estimado
(() => {
  const cuerpo = document.getElementById('lineas');
  const dinero = (n) => '₡ ' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  function recalcular() {
    let subtotal = 0, descuento = 0;
    for (const fila of cuerpo.rows) {
      const opcion = fila.querySelector('[name="producto"]').selectedOptions[0];
      const cantidad = Number(fila.querySelector('[name="cantidad"]').value) || 0;
      const costo = fila.querySelector('[name="costo"]');
      const precio = costo ? Number(costo.value) || 0 : Number(opcion?.dataset.precio) || 0;
      const bruto = opcion?.value ? precio * cantidad : 0;
      const rebaja = bruto * (Number(fila.querySelector('[name="descuento"]')?.value) || 0) / 100;
      subtotal += bruto;
      descuento += rebaja;
      fila.querySelector('.quitar').disabled = cuerpo.rows.length === 1;
    }
    const iva = document.getElementById('iva') ? (subtotal - descuento) * 0.13 : 0;
    const poner = (id, v) => { const e = document.getElementById(id); if (e) e.textContent = dinero(v); };
    poner('subtotal', subtotal);
    poner('descuento', descuento);
    poner('iva', iva);
    poner('total', subtotal - descuento + iva);
  }

  document.getElementById('agregar').addEventListener('click', () => {
    const fila = cuerpo.rows[0].cloneNode(true);
    fila.querySelectorAll('input, select').forEach((c) => { c.value = c.defaultValue || ''; });
    cuerpo.appendChild(fila);
    recalcular();
  });
  cuerpo.addEventListener('click', (e) => {
    const quitar = e.target.closest('.quitar');
    if (quitar && cuerpo.rows.length > 1) { quitar.closest('tr').remove(); recalcular(); }
  });
  cuerpo.addEventListener('input', recalcular);
  cuerpo.addEventListener('change', recalcular);

  // Contado (plazo 0) usa metodo y referencia; a credito no se cobra al emitir
  const dias = document.querySelector('[name="dias"]');
  if (dias) {
    const modo = () => {
      const credito = Number(dias.value) > 0;
      document.querySelectorAll('.solo-contado').forEach((e) => { e.style.opacity = credito ? .45 : 1; });
      document.getElementById('modo').textContent = credito ? 'Venta a crédito' : 'Venta de contado';
    };
    dias.addEventListener('input', modo);
    modo();
  }
  recalcular();
})();
