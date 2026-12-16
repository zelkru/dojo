// Con esta ventana se crea o se edita un usuario
document.getElementById('modalUsuario').addEventListener('show.bs.modal', function (evento) {
    var boton = evento.relatedTarget;
    // Revisa si es un usuario nuevo, una edición o la cuenta propia
    var editando = !!(boton && boton.dataset.fill);
    var esCuentaPropia = editando && boton.dataset.propio === '1';
    var $contrasenna = $('#txtContrasenna');
    var ayudaContrasenna = 'Mínimo 8 caracteres, con letras y números.';

    $('#tituloUsuario').text(editando ? 'Editar usuario' : 'Nuevo usuario');
    // Impide cambiar el rol o el estado de la cuenta propia
    $('#grupoEstadoUsuario').toggle(editando && !esCuentaPropia);
    $('#txtRol').prop('disabled', esCuentaPropia);
    $('#avisoPropio').toggle(esCuentaPropia);
    // Pide contraseña al crear, al editar se puede dejar vacía
    $('#etiquetaContrasenna').text(editando ? 'Nueva contraseña (opcional)' : 'Contraseña inicial');
    $('#ayudaContrasenna').text(editando ? 'Déjela vacía para conservar la actual. ' + ayudaContrasenna : ayudaContrasenna);
    $contrasenna.prop('required', !editando);

    // Borra la regla anterior para que se pida la contraseña solo al crear
    if ($contrasenna.data('rule-required') !== undefined) {
        $contrasenna.removeData('rule-required');
    }
    // Deja la ventana en blanco para un usuario nuevo
    if (!editando) {
        $('#modalUsuario form')[0].reset();
    }
});

// Habilita el rol para que se envíe al guardar
$('#modalUsuario form').on('submit', function () {
    $('#txtRol').prop('disabled', false);
});
