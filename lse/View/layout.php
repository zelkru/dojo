<?php

function IncludeCSS()
{
    echo '
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Casas</title>

            <link rel="preconnect" href="https://fonts.googleapis.com">
            <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
            <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@300..800&display=swap">
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
            <link rel="stylesheet" href="../assets/css/main.css">
        </head>
    ';
}

function IncludeJS()
{
    echo '
        <script src="https://cdn.jsdelivr.net/npm/jquery@4.0.0/dist/jquery.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.21.0/dist/jquery.validate.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    ';
}

function MostrarHeader()
{
    $pagina = basename($_SERVER['PHP_SELF']);
    $consulta = "";
    $alquiler = "";

    if($pagina == "consultaCasas.php") {
        $consulta = "active";
    }

    if($pagina == "alquilerCasas.php") {
        $alquiler = "active";
    }

    echo '
        <nav class="navbar navbar-expand-lg navbar-dark bg-primary py-3">
            <div class="container">
                <a class="logo" href="../Inicio/menu.php">Casas</a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navegacionPrincipal" aria-controls="navegacionPrincipal" aria-expanded="false" aria-label="Mostrar navegación">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navegacionPrincipal">
                    <div class="navbar-nav ms-auto gap-lg-2 pt-3 pt-lg-0">
                        <a class="nav-link ' . $consulta . '" href="../Casas/consultaCasas.php"><i class="bi bi-table me-2"></i>Consulta de casas</a>
                        <a class="nav-link ' . $alquiler . '" href="../Casas/alquilerCasas.php"><i class="bi bi-key me-2"></i>Alquiler de casas</a>
                    </div>
                </div>
            </div>
        </nav>
    ';
}

function MostrarFooter()
{
    echo '
        <footer class="pie bg-primary text-white py-4 mt-auto">
            <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
                <a class="logo" href="../Inicio/menu.php">Casas</a>
                <div class="d-flex gap-4">
                    <a href="../Casas/consultaCasas.php"><i class="bi bi-table me-1"></i>Consulta</a>
                    <a href="../Casas/alquilerCasas.php"><i class="bi bi-key me-1"></i>Alquiler</a>
                </div>
                <small>&copy; ' . date('Y') . ' · Casas</small>
            </div>
        </footer>
    ';
}
