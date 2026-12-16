// Valida los formularios antes de enviarlos
$(function () {

    // Pone en español los mensajes de error
    $.extend($.validator.messages, {
        required: 'Este campo es obligatorio.',
        email: 'Ingrese un correo electrónico válido.',
        number: 'Ingrese un número válido.',
        digits: 'Solo se permiten números.',
        url: 'Ingrese una dirección web válida (https://...).',
        equalTo: 'Los valores no coinciden.',
        maxlength: $.validator.format('Máximo {0} caracteres.'),
        minlength: $.validator.format('Ingrese al menos {0} caracteres.'),
        min: $.validator.format('Ingrese un valor mayor o igual a {0}.'),
        max: $.validator.format('Ingrese un valor menor o igual a {0}.')
    });

    // Valida que el teléfono tenga 8 números
    $.validator.addMethod('telefono', function (value, element) {
        return this.optional(element) || /^[0-9]{8}$/.test(value);
    }, 'El teléfono debe tener 8 dígitos.');

    // Valida que la contraseña tenga mínimo 8 caracteres, con letras y números
    $.validator.addMethod('contrasenna', function (value, element) {
        return this.optional(element) || (value.length >= 8 && /[A-Za-z]/.test(value) && /\d/.test(value));
    }, 'Mínimo 8 caracteres, con letras y números.');

    // Valida que el vencimiento venga como MM/AA
    $.validator.addMethod('vencimiento', function (value, element) {
        return this.optional(element) || /^(0[1-9]|1[0-2])\/[0-9]{2}$/.test(value);
    }, 'Use el formato MM/AA.');

    // Valida que la tarjeta no esté vencida
    $.validator.addMethod('vigente', function (value, element) {
        var partes = value.split('/');
        var hoy = new Date();
        var finDeMes = new Date(2000 + parseInt(partes[1], 10), parseInt(partes[0], 10), 1);
        return this.optional(element) || partes.length !== 2 || finDeMes > hoy;
    }, 'La tarjeta está vencida.');

    // Valida que el número de tarjeta tenga entre 13 y 19 números
    $.validator.addMethod('tarjeta', function (value, element) {
        return this.optional(element) || /^[0-9]{13,19}$/.test(value.replace(/\s+/g, ''));
    }, 'El número de tarjeta debe tener entre 13 y 19 dígitos.');

    // Marca en rojo el campo con error y pone el mensaje debajo
    $.validator.setDefaults({
        errorElement: 'div',
        errorClass: 'invalid-feedback d-block',
        highlight: function (element) { $(element).addClass('is-invalid'); },
        unhighlight: function (element) { $(element).removeClass('is-invalid'); },
        errorPlacement: function (error, element) {
            var grupo = element.closest('.input-group');
            error.insertAfter(grupo.length ? grupo : element);
        }
    });

    // Activa la validación en los formularios con la clase "validar"
    $('form.validar').each(function () {
        $(this).validate();
    });
});
