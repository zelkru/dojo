// Maneja la ventana que comparten categorías y marcas
document.getElementById('modalMaestro').addEventListener('show.bs.modal', function (evento) {
    var boton = evento.relatedTarget;
    // Define si Guardar es para una categoría o para una marca
    $('#btnGuardarMaestro').attr('name', boton.dataset.boton);
    $('#tituloMaestro').text(boton.dataset.titulo);
    // Muestra el Estado solo al editar
    $('#grupoEstadoMaestro').toggle(!!boton.dataset.fill);
});
