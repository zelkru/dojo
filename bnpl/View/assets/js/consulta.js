$(function () {
    const mensajeExito = $('#mensajeExito').data('mensaje');

    if (mensajeExito) {
        Swal.fire({
            title: 'Abono registrado',
            text: mensajeExito,
            icon: 'success',
            confirmButtonText: 'Aceptar'
        });
    }

    $('#tablaPrincipal').DataTable({
        responsive: true,
        pageLength: 10,
        // Se mantiene el orden del procedimiento almacenado (pendientes primero)
        order: [],
        language: {
            url: '../assets/json/datatables-es.json'
        }
    });
});
