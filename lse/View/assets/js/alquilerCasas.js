$(function () {

    let consultaPrecio = null;

    // Consulta el precio de la casa seleccionada mediante AJAX
    $('#IdCasa').on('change', function () {
        const idCasa = $(this).val();

        $('#PrecioCasa').val('');
        $('#errorPrecio').text('');

        // Cancela la consulta anterior para que no sobrescriba la selección actual
        if (consultaPrecio !== null) {
            consultaPrecio.abort();
        }

        if (idCasa === '') {
            return;
        }

        consultaPrecio = $.ajax({
            url: '../../Controller/CasasController.php',
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'consultarPrecioCasa',
                idCasa: idCasa
            },
            success: function (response) {
                const precio = Math.round(parseFloat(response.PrecioCasa));
                $('#PrecioCasa').val('₡' + precio.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.'));
            },
            error: function (xhr, estado) {
                if (estado === 'abort') {
                    return;
                }
                $('#errorPrecio').text('No se pudo obtener el precio de la casa seleccionada.');
            }
        });
    });

    // Validaciones del formulario antes de enviarlo al controlador
    $('#formAlquiler').validate({
        rules: {
            IdCasa: { required: true },
            UsuarioAlquiler: {
                required: true,
                maxlength: 30,
                normalizer: function (value) {
                    return value.trim();
                }
            }
        },
        messages: {
            IdCasa: { required: 'Debe seleccionar una casa' },
            UsuarioAlquiler: {
                required: 'El usuario del alquiler es obligatorio',
                maxlength: 'El usuario no puede superar los 30 caracteres'
            }
        },
        errorElement: 'div',
        errorClass: 'invalid-feedback',
        highlight: function (element) {
            $(element).addClass('is-invalid');
        },
        unhighlight: function (element) {
            $(element).removeClass('is-invalid');
        }
    });

});
