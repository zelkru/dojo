<?php include_once '../layout.php'; ?>

<!DOCTYPE html>
<html lang="es">

<?php IncludeCSS(); ?>

<body class="bg-light">

    <?php MostrarHeader(); ?>

    <main class="container py-5">
        <div class="text-center mb-4">
            <h1 class="display-3 fw-bold">Sistema de alquiler de casas</h1>
            <p class="fs-4 text-muted">Seleccione una opción para consultar las casas disponibles o registrar un alquiler.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-6">
                <div class="card h-100 border-0 shadow-sm text-center p-4">
                    <i class="bi bi-table display-3 text-primary" aria-hidden="true"></i>
                    <h2 class="h3 fw-bold mt-3">Consulta de casas</h2>
                    <p class="text-muted mb-4">Revise el precio, el estado y la fecha de alquiler de cada casa.</p>
                    <a class="btn btn-primary btn-lg mt-auto stretched-link" href="../Casas/consultaCasas.php"><i class="bi bi-search me-2" aria-hidden="true"></i>Consultar casas</a>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100 border-0 shadow-sm text-center p-4">
                    <i class="bi bi-key display-3 text-primary" aria-hidden="true"></i>
                    <h2 class="h3 fw-bold mt-3">Alquiler de casas</h2>
                    <p class="text-muted mb-4">Elija una casa disponible y registre el usuario que la alquila.</p>
                    <a class="btn btn-outline-primary btn-lg mt-auto stretched-link" href="../Casas/alquilerCasas.php"><i class="bi bi-key me-2" aria-hidden="true"></i>Alquilar una casa</a>
                </div>
            </div>
        </div>
    </main>

    <?php MostrarFooter(); ?>

    <?php IncludeJS(); ?>

</body>

</html>
