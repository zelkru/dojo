<?php include_once '../layout.php';
      include_once $_SERVER['DOCUMENT_ROOT'] . '/lse/Controller/CasasController.php';

      $datos = ConsultarCasas();
?>

<!DOCTYPE html>
<html lang="es">

<?php IncludeCSS(); ?>

<body class="bg-light">

    <?php MostrarHeader(); ?>

    <main class="container py-5">
        <div class="p-4 p-md-5 mb-4 bg-white rounded-3 shadow-sm">
            <h1 class="h3 fw-bold mb-1"><i class="bi bi-table me-2"></i>Consulta de casas</h1>
            <p class="text-muted mb-4">Casas con precio mensual entre ₡115.000 y ₡180.000.</p>

            <?php if(isset($_GET["alquiler"])) { ?>

                <div class="alert alert-success">La casa se alquiló correctamente.</div>

            <?php } ?>

            <?php if($datos === null) { ?>

                <div class="alert alert-danger">No se pudo consultar la información de las casas.</div>

            <?php } else { ?>

                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead class="table-primary">
                            <tr>
                                <th><i class="bi bi-house-door me-2"></i>Descripción</th>
                                <th class="text-end"><i class="bi bi-cash-stack me-2"></i>Precio mensual</th>
                                <th><i class="bi bi-person me-2"></i>Usuario del alquiler</th>
                                <th class="text-center"><i class="bi bi-info-circle me-2"></i>Estado</th>
                                <th><i class="bi bi-calendar-event me-2"></i>Fecha de alquiler</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($datos as $casa) { ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($casa['DescripcionCasa']); ?></td>
                                    <td class="text-end">₡<?php echo number_format($casa['PrecioCasa'], 0, ',', '.'); ?></td>
                                    <td>
                                        <?php
                                            if($casa['UsuarioAlquiler'] != null) {
                                                echo htmlspecialchars($casa['UsuarioAlquiler']);
                                            }
                                        ?>
                                    </td>
                                    <td class="text-center">
                                        <?php
                                            if($casa['Estado'] == "Disponible") {
                                                echo '<span class="badge bg-success">Disponible</span>';
                                            } else {
                                                echo '<span class="badge bg-secondary">Reservada</span>';
                                            }
                                        ?>
                                    </td>
                                    <td>
                                        <?php
                                            if($casa['FechaAlquiler'] != null) {
                                                echo date('d/m/Y', strtotime($casa['FechaAlquiler']));
                                            }
                                        ?>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

            <?php } ?>
        </div>
    </main>

    <?php MostrarFooter(); ?>

    <?php IncludeJS(); ?>

</body>

</html>
