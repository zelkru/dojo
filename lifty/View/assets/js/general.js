// Maneja contraseñas, tablas, preguntas y ventanas de varias pantallas
$(function () {

    // Muestra u oculta la contraseña con el botón del ojo
    $(document).on('click', '.toggle-password', function () {
        var campo = $($(this).data('target'));
        var visible = campo.attr('type') === 'text';
        campo.attr('type', visible ? 'password' : 'text');
        $(this).find('i').toggleClass('ti-eye', visible).toggleClass('ti-eye-off', !visible);
    });

    // Pone el nombre de la columna a cada dato, para ver la tabla en el celular
    $('table.tabla-apilada').each(function () {
        var etiquetas = $(this).find('thead th').map(function () { return $(this).text().trim(); }).get();
        $(this).find('tbody tr').each(function () {
            $(this).children('td').each(function (indice) {
                if (!$(this).attr('data-etiqueta') && etiquetas[indice]) { $(this).attr('data-etiqueta', etiquetas[indice]); }
            });
        });
    });

    // Pregunta antes de enviar los formularios que tienen data-confirm
    $(document).on('submit', 'form[data-confirm]', function (evento) {
        var formulario = this;

        // Envía el formulario si ya se aceptó la pregunta
        if (formulario.dataset.confirmado) {
            delete formulario.dataset.confirmado;
            return;
        }

        // Si no, frena el envío para preguntar primero
        evento.preventDefault();
        var boton = evento.originalEvent ? evento.originalEvent.submitter : null;

        // Muestra la pregunta con Aceptar y Cancelar
        Swal.fire({
            icon: 'question',
            text: $(formulario).data('confirm'),
            showCancelButton: true,
            confirmButtonText: 'Aceptar',
            cancelButtonText: 'Cancelar'
        }).then(function (resultado) {
            if (resultado.isConfirmed) {
                formulario.dataset.confirmado = '1';
                formulario.requestSubmit(boton);
            }
        });
    });

    // Prepara la ventana cada vez que se abre
    document.addEventListener('show.bs.modal', function (evento) {
        var boton = evento.relatedTarget;
        var modal = $(evento.target);
        var formulario = modal.find('form');

        if (!formulario.length) { return; }

        formulario.find('.is-invalid').removeClass('is-invalid');
        formulario.find('.invalid-feedback').remove();

        if (boton && boton.dataset && boton.dataset.fill) {
            // Llena los campos con los datos de la fila cuando se abre con Editar
            var datos = JSON.parse(boton.dataset.fill);
            Object.keys(datos).forEach(function (nombre) {
                var campo = formulario.find('[name="' + nombre + '"]');

                if (campo.is(':checkbox')) {
                    campo.prop('checked', String(datos[nombre]) === campo.val());
                }
                else {
                    campo.val(datos[nombre]);
                }
            });
        }
        else if (boton && boton.dataset && boton.dataset.nuevo !== undefined) {
            // Deja la ventana en blanco cuando se abre con Nuevo
            formulario[0].reset();
            // Borra solo el consecutivo, para no perder a cuál producto pertenece
            formulario.find('[name="txtConsecutivo"]').val('');
        }
    });
});

// Aplica el filtro apenas se escoge una opción
$(document).on('change', 'select[data-autoenvio]', function () {
    this.form.submit();
});
