<?php
include_once __DIR__ . '/../layoutInterno.php';
include_once __DIR__ . '/../../Controller/PedidosController.php';
include_once __DIR__ . '/../../Controller/CarritoController.php';

ValidarSesion();

$pedido = ConsultarPedido((int) ($_GET['id'] ?? 0));

if (!$pedido) {
    AsignarMensaje('El pedido no existe.', 'warning');
    Redirigir('orders.php');
}

$detalle = ConsultarDetallePedido($pedido['Consecutivo']);
$esAdmin = EsAdministrador();
$siguientes = TransicionesPedido($pedido['EstadoPedido']);

$pasos = ['Pagado', 'Enviado', 'Entregado'];
$indice = array_search($pedido['EstadoPedido'], $pasos);
?>

<!DOCTYPE html>
<html lang="es">

<?php IncludeCSS('Pedido #' . $pedido['Consecutivo'] . ' - Lifty'); ?>

<body>

    <?php MostrarHeader(); ?>
    <?php MostrarSidebar(); ?>

    <main id="content" class="content py-10">
        <div class="container-fluid">

            <nav aria-label="breadcrumb" class="mb-2">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="orders.php"><?php echo $esAdmin ? 'Pedidos' : 'Mis pedidos'; ?></a></li>
                    <li class="breadcrumb-item active" aria-current="page">#<?php echo $pedido['Consecutivo']; ?></li>
                </ol>
            </nav>

            <div class="page-head">
                <div>
                    <h1>Pedido #<?php echo $pedido['Consecutivo']; ?>
                        <span class="badge fs-6 align-middle text-bg-<?php echo ClaseEstadoPedido($pedido['EstadoPedido']); ?>"><?php echo $pedido['EstadoPedido']; ?></span>
                    </h1>
                    <p>Realizado el <?php echo date('d/m/Y \a \l\a\s H:i', strtotime($pedido['FechaPedido'])); ?></p>
                </div>
                <?php if ($esAdmin && count($siguientes) > 0) { ?>
                    <form data-confirm="¿Cambiar el estado de este pedido?" action="" method="POST" class="d-flex gap-2 m-0">
                        <?php CampoCsrf(); ?>
                        <input type="hidden" name="txtConsecutivo" value="<?php echo $pedido['Consecutivo']; ?>">
                        <input type="hidden" name="txtRetorno" value="detalle">
                        <select name="txtEstadoPedido" class="form-select" aria-label="Nuevo estado">
                            <?php foreach ($siguientes as $estadoSiguiente) { ?><option value="<?php echo $estadoSiguiente; ?>"><?php echo $estadoSiguiente; ?></option><?php } ?>
                        </select>
                        <button type="submit" name="btnCambiarEstadoPedido" class="btn btn-primary text-nowrap">Cambiar estado</button>
                    </form>
                <?php } ?>
            </div>

            <?php MostrarMensaje(); ?>

            <?php if ($indice !== false) { ?>
                <div class="order-steps mb-4">
                    <?php foreach ($pasos as $posicion => $paso) { ?>
                        <div class="order-step <?php echo $posicion < $indice ? 'done' : ($posicion == $indice ? 'current' : ''); ?>"><?php echo $paso; ?></div>
                    <?php } ?>
                </div>
            <?php } ?>

            <div class="row g-4">
                <div class="col-12 col-xl-8">
                    <div class="l-card">
                        <div class="table-responsive">
                            <table class="table l-table">
                                <thead><tr><th>Producto</th><th class="text-end">Precio</th><th class="text-center">Cant.</th><th class="text-end">Importe</th></tr></thead>
                                <tbody>
                                <?php foreach ($detalle as $linea) { ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold"><?php echo Texto($linea['NombreProducto']); ?></div>
                                            <div class="small text-secondary"><?php echo Texto($linea['Presentacion']); ?> &middot; <?php echo Texto($linea['Sku']); ?></div>
                                        </td>
                                        <td class="text-end text-nowrap"><?php echo Dinero($linea['PrecioUnitario']); ?></td>
                                        <td class="text-center"><?php echo $linea['Cantidad']; ?></td>
                                        <td class="text-end text-nowrap"><?php echo Dinero($linea['Subtotal']); ?></td>
                                    </tr>
                                <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-xl-4">
                    <div class="l-card l-card-body mb-3">
                        <h2 class="l-card-title">Totales</h2>
                        <div class="d-flex justify-content-between mb-1"><span class="text-secondary">Subtotal</span><span><?php echo Dinero($pedido['Subtotal']); ?></span></div>
                        <div class="d-flex justify-content-between mb-1"><span class="text-secondary">IVA (13 %)</span><span><?php echo Dinero($pedido['Impuesto']); ?></span></div>
                        <div class="d-flex justify-content-between mb-2"><span class="text-secondary">Envío</span><span><?php echo Dinero($pedido['CostoEnvio']); ?></span></div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between fs-5 fw-bold"><span>Total</span><span><?php echo Dinero($pedido['Total']); ?></span></div>
                    </div>

                    <div class="l-card l-card-body mb-3">
                        <h2 class="l-card-title">Entrega y pago</h2>
                        <?php if ($esAdmin) { ?>
                            <div class="small text-secondary">Cliente</div>
                            <div class="mb-2"><?php echo Texto($pedido['NombreCliente']); ?> &middot; <?php echo Texto($pedido['CorreoElectronico']); ?></div>
                        <?php } ?>
                        <div class="small text-secondary">Dirección</div>
                        <div class="mb-2"><?php echo Texto($pedido['Direccion']); ?></div>
                        <div class="small text-secondary">Método de pago</div>
                        <div><?php echo Texto($pedido['NombreMetodoPago']); ?> <span class="badge text-bg-light border fw-normal">Simulado</span></div>
                    </div>
                </div>
            </div>

            <?php MostrarFooter(); ?>

        </div>
    </main>

    <?php IncludeJS(); ?>

</body>

</html>
