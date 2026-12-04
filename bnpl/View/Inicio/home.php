<?php include_once '../layoutInterno.php'; ?>

<!DOCTYPE html>
<html lang="es">

<?php IncludeCSS(); ?>

<body>

    <?php MostrarSidebar('inicio'); ?>

    <div class="main-wrapper">

        <?php MostrarHeader(); ?>

        <div class="page-header">
            <div>
                <h1 class="page-title">Inicio</h1>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-12 col-md-6">
                <div class="card border-light shadow-sm p-4 h-100">
                    <h5 class="card-title mb-3"><i class="bi bi-table"></i> Consulta</h5>
                    <p class="text-muted">Visualice todas las compras con su precio, saldo y estado.</p>
                    <div>
                        <a href="../Compra/consulta.php" class="btn btn-primary">Ir a Consulta</a>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-6">
                <div class="card border-light shadow-sm p-4 h-100">
                    <h5 class="card-title mb-3"><i class="bi bi-cash-coin"></i> Registro</h5>
                    <p class="text-muted">Registre un abono a una compra pendiente.</p>
                    <div>
                        <a href="../Compra/registro.php" class="btn btn-primary">Ir a Registro</a>
                    </div>
                </div>
            </div>
        </div>

        <?php MostrarFooter(); ?>

    </div>

    <?php IncludeJS(); ?>

</body>

</html>
