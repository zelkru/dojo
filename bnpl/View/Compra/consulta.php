<?php include_once '../layoutInterno.php';
      include_once __DIR__ . '/../../Controller/CompraController.php';

      $datos = ConsultarCompras();
      $mensajeExito = ConsultarMensajeExito();
?>

<!DOCTYPE html>
<html lang="es">

<?php IncludeCSS(); ?>

<body>

    <?php MostrarSidebar('consulta'); ?>

    <div class="main-wrapper">

        <?php MostrarHeader(); ?>

        <div class="page-header">
            <div>
                <h1 class="page-title">Consulta</h1>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-12">
                <div class="card border-light shadow-sm p-4">

                    <?php if($datos === null) { ?>
                    <div class="alert alert-secondary text-center" role="alert">
                        No se ha podido consultar la información
                    </div>
                    <?php } ?>

                    <table id="tablaPrincipal" class="table align-middle w-100">
                        <thead>
                            <tr>
                                <th class="text-center">Código Compra</th>
                                <th>Descripción</th>
                                <th class="text-end">Precio</th>
                                <th class="text-end">Saldo</th>
                                <th class="text-center">Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($datos ?? [] as $compra) { ?>
                                <tr>
                                    <td class="text-center"><strong><?php echo $compra['Id_Compra']; ?></strong></td>
                                    <td><?php echo htmlspecialchars($compra['Descripcion']); ?></td>
                                    <td class="text-end">₡<?php echo number_format($compra['Precio'], 2); ?></td>
                                    <td class="text-end">₡<?php echo number_format($compra['Saldo'], 2); ?></td>
                                    <td class="text-center">
                                        <span class="badge <?php echo $compra['Estado'] == 'Pendiente' ? 'bg-warning text-dark' : 'bg-success'; ?>">
                                            <?php echo htmlspecialchars($compra['Estado']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>

                </div>
            </div>
        </div>

        <?php if($mensajeExito !== null) { ?>
        <div id="mensajeExito" class="d-none" data-mensaje="<?php echo htmlspecialchars($mensajeExito); ?>"></div>
        <?php } ?>

        <?php MostrarFooter(); ?>

    </div>

    <?php IncludeJS(); ?>
    <script src="../assets/js/consulta.js"></script>

</body>

</html>
