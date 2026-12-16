$(function () {
    // Evita pedir más de lo que hay de la presentación escogida
    $('input[name="txtVariante"]').on('change', function () {
        var stock = parseInt($(this).data('stock'), 10);
        var $cantidad = $('#txtCantidad');
        $cantidad.attr('max', stock);
        if (parseInt($cantidad.val(), 10) > stock) { $cantidad.val(stock); }
    });

    // Muestra el aviso si no se escoge ninguna presentación
    $('input[name="txtVariante"]').rules('add', { messages: { required: 'Seleccione una presentación.' } });
    var validator = $('form.validar').data('validator');
    if (validator) {
        validator.settings.errorPlacement = function (error, element) {
            if (element.attr('name') === 'txtVariante') { error.appendTo('#errorVariante'); }
            else { error.insertAfter(element); }
        };
    }
});

// Agrega al carrito sin recargar la página
$(function () {
    // Frena el envío normal y revisa los datos antes de agregar
    $('#formAgregarCarrito').on('submit', function (evento) {
        var $formulario = $(this);
        evento.preventDefault();

        if (!$formulario.valid()) {
            return;
        }

        var $boton = $formulario.find('[name="btnAgregarCarrito"]').prop('disabled', true);

        // Manda los datos al servidor sin salir de la página
        $.ajax({
            url: window.location.href,
            type: 'POST',
            dataType: 'json',
            data: $formulario.serialize() + '&btnAgregarCarrito=1&ajax=1',
            success: function (respuesta) {
                actualizarContador(respuesta.cantidad);
                mostrarResultado(respuesta);
            },
            // Recarga la página si algo falla
            error: function () {
                window.location.reload();
            },
            complete: function () {
                $boton.prop('disabled', false);
            }
        });
    });

    // Actualiza el numerito del carrito
    function actualizarContador(cantidad) {
        var $enlace = $('.tienda-nav a[aria-label="Carrito"]');

        if (cantidad > 0 && !$enlace.find('.tienda-contador').length) {
            $enlace.append('<span class="tienda-contador"></span>');
        }
        $enlace.find('.tienda-contador').text(cantidad);
    }

    // Muestra el aviso, con opción de ir al carrito o de iniciar sesión
    function mostrarResultado(respuesta) {
        var agregado = respuesta.tipo === 'success';
        var necesitaSesion = respuesta.tipo === 'info';

        Swal.fire({
            icon: respuesta.tipo === 'danger' ? 'error' : respuesta.tipo,
            text: respuesta.mensaje,
            showCancelButton: agregado || necesitaSesion,
            confirmButtonText: agregado ? 'Ver carrito' : (necesitaSesion ? 'Iniciar sesión' : 'Aceptar'),
            cancelButtonText: 'Seguir comprando'
        }).then(function (resultado) {
            if (resultado.isConfirmed && (agregado || necesitaSesion)) {
                window.location.href = respuesta.retorno;
            }
        });
    }
});
