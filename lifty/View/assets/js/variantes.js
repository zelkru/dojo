// Con esta ventana se crea o se edita una presentación.
// Si ya existía, Guardar la actualiza. Si no, la crea.
$('#modalVariante form').on('submit', function () {
    var editando = $(this).find('[name="txtConsecutivo"]').val() !== '';
    $('#btnGuardarVariante').attr('name', editando ? 'btnActualizarVariante' : 'btnRegistrarVariante');
});

// Muestra el Estado solo al editar
document.getElementById('modalVariante').addEventListener('show.bs.modal', function (evento) {
    var editando = evento.relatedTarget && evento.relatedTarget.dataset.fill;
    $('#grupoEstadoVariante').toggle(!!editando);
    $('#tituloVariante').text(editando ? 'Editar presentación' : 'Nueva presentación');
});
