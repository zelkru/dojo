// En la vista Mi cuenta, con esta ventana se registra o se edita una dirección.
// Si ya existía, Guardar la actualiza. Si no, la crea.
$('#modalDireccion form').on('submit', function () {
    $('#btnGuardarDireccion').attr('name', $(this).find('[name="txtConsecutivo"]').val() ? 'btnActualizarDireccion' : 'btnRegistrarDireccion');
});
