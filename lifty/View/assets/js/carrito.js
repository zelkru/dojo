// Maneja el pago y las cantidades del carrito
$(function () {
    // Muestra los campos de tarjeta o de SINPE, según cuál se escoja
    function mostrarCamposDePago() {
        var tipoPago = $('.metodo-pago:checked').data('tipo');
        $('.pay-box').removeClass('active').filter('[data-tipo="' + tipoPago + '"]').addClass('active');
    }

    $('.metodo-pago').on('change', mostrarCamposDePago);
    mostrarCamposDePago();

    // Cada producto del carrito tiene sus propios botones de cantidad
    $('.form-cantidad').each(function () {
        var $formulario = $(this);
        var $cantidad = $formulario.find('input[type=number]');
        var stockMaximo = parseInt($cantidad.attr('max'), 10);

        // Lee la cantidad que está en la casilla
        function leerCantidad() {
            return parseInt($cantidad.val(), 10);
        }

        // Guarda la cantidad y actualiza los totales
        function guardarCantidad(cantidad) {
            $cantidad.val(cantidad);
            $formulario[0].submit();
        }

        // Suma uno con el botón +, sin pasarse del stock
        $formulario.find('.mas').on('click', function () {
            if (leerCantidad() < stockMaximo) {
                guardarCantidad(leerCantidad() + 1);
            }
        });

        // Resta uno con el botón -, sin bajar de 1
        $formulario.find('.menos').on('click', function () {
            if (leerCantidad() > 1) {
                guardarCantidad(leerCantidad() - 1);
            }
        });

        // Guarda la cantidad si se escribe a mano
        $cantidad.on('change', function () {
            $formulario[0].submit();
        });
    });
});
