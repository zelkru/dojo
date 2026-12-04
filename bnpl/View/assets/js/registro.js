$(function () {
    $.validator.addMethod('decimalPositivo', function (value, element) {
        return this.optional(element) || (/^\d+(\.\d{1,2})?$/.test(value) && parseFloat(value) > 0);
    });

    $.validator.addMethod('noMayorSaldo', function (value, element) {
        const saldo = parseFloat($('#txtSaldoAnterior').val());
        return this.optional(element) || (!isNaN(saldo) && parseFloat(value) <= saldo);
    });

    $('#AbonoForm').validate({
        rules: {
            cboCompra: { required: true },
            txtAbono: { required: true, decimalPositivo: true, noMayorSaldo: true }
        },
        messages: {
            cboCompra: { required: 'Debe seleccionar una compra' },
            txtAbono: {
                required: 'El abono es obligatorio',
                decimalPositivo: 'Ingrese un monto mayor a 0 (máximo 2 decimales)',
                noMayorSaldo: 'El abono no puede ser mayor al saldo anterior'
            }
        },
        errorElement: 'div',
        errorClass: 'login-error-message',
        errorPlacement: function (error, element) {
            const grupo = element.closest('.login-form-group');
            grupo.append(error);
        },
        invalidHandler: function (event, validator) {
            const errores = validator.errorList.map(function (error) {
                return error.message;
            });

            MostrarAlerta('warning', 'Revise el formulario', errores.join('<br>'));
        },
        highlight: function (element) {
            $(element).addClass('login-input-invalid');
        },
        unhighlight: function (element) {
            $(element).removeClass('login-input-invalid');
        }
    });

    $('#cboCompra').on('change', ConsultarSaldo);
    $('#btnConsultar').on('click', ConsultarSaldo);

    const mensajeError = $('#mensajeError').data('mensaje');

    if (mensajeError) {
        MostrarAlerta('error', 'Abono no registrado', mensajeError);
    }

    // Carga el saldo si el navegador conserva una compra seleccionada
    ConsultarSaldo();
});

function MostrarAlerta(icono, titulo, mensaje) {
    Swal.fire({
        title: titulo,
        html: mensaje,
        icon: icono,
        confirmButtonText: 'Aceptar'
    });
}

function MostrarErrorSaldo() {
    MostrarAlerta('error', 'Error', 'No se ha podido consultar el saldo de la compra');
}

function ConsultarSaldo() {
    const idCompra = $('#cboCompra').val();

    $('#txtSaldoAnterior').val('');
    if (!idCompra) {
        return;
    }

    $.ajax({
        url: '../../Controller/CompraController.php',
        type: 'POST',
        dataType: 'json',
        data: {
            idCompra: idCompra,
            action: 'ConsultarSaldo'
        },
        success: function (response) {
            // Se ignora la respuesta si cambió la compra seleccionada
            if ($('#cboCompra').val() !== idCompra) {
                return;
            }

            if (!response) {
                MostrarErrorSaldo();
                return;
            }

            $('#txtSaldoAnterior').val(response.Saldo);

            if ($('#txtAbono').val() !== '') {
                $('#txtAbono').valid();
            }
        },
        error: MostrarErrorSaldo
    });
}
