<?php

function MostrarHeader()
{
    echo '
        <header class="navbar-custom">
            <div class="navbar-left">
                <button class="btn-desktop-toggle d-none d-xl-flex align-items-center justify-content-center me-3"
                    id="desktop-sidebar-toggle" aria-label="Minimize Sidebar">
                    <i class="bi bi-chevron-bar-left"></i>
                </button>
                <button class="sidebar-toggle-btn me-2" id="sidebar-toggle" aria-label="Toggle Navigation">
                    <i class="bi bi-list"></i>
                </button>
                <span class="fw-semibold">¡Bienvenido al Sistema de Control de Abonos!</span>
            </div>
        </header>
    ';
}

function MostrarFooter()
{
    echo '
        <footer class="footer-custom">
            <div class="footer-left">
                <span class="footer-logo">
                    <i class="bi bi-wallet2"></i> Control de Abonos
                </span>
            </div>
        </footer>
    ';
}

function MostrarSidebar($activo)
{
    $esInicio = $activo == 'inicio' ? 'active' : '';
    $esConsulta = $activo == 'consulta' ? 'active' : '';
    $esRegistro = $activo == 'registro' ? 'active' : '';

    echo '
        <div class="sidebar-wrapper" id="sidebar">
            <a href="../Inicio/home.php" class="sidebar-brand">
                <i class="bi bi-wallet2"></i>
                <span>Abonos</span>
            </a>

            <div class="flex-grow-1 overflow-y-auto">
                <div class="sidebar-menu-section">
                    <div class="sidebar-menu-title">Menú</div>
                    <ul class="sidebar-menu-list">
                        <li class="sidebar-menu-item">
                            <a href="../Inicio/home.php" class="sidebar-menu-link ' . $esInicio . '" title="Inicio">
                                <i class="bi bi-house-door"></i>
                                <span>Inicio</span>
                            </a>
                        </li>
                        <li class="sidebar-menu-item">
                            <a href="../Compra/consulta.php" class="sidebar-menu-link ' . $esConsulta . '" title="Consulta">
                                <i class="bi bi-table"></i>
                                <span>Consulta</span>
                            </a>
                        </li>
                        <li class="sidebar-menu-item">
                            <a href="../Compra/registro.php" class="sidebar-menu-link ' . $esRegistro . '" title="Registro">
                                <i class="bi bi-cash-coin"></i>
                                <span>Registro</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    ';
}

function IncludeCSS()
{
    echo '
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Control de Abonos</title>

            <link rel="icon" type="image/svg+xml" href="../assets/images/favicon.svg">
            <link rel="stylesheet" href="../assets/libs/bootstrap/css/bootstrap.min.css">
            <link rel="stylesheet" href="../assets/libs/bootstrap-icons/bootstrap-icons.css">
            <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
            <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
            <link rel="stylesheet" href="../assets/css/main.css">
            <link rel="stylesheet" href="../assets/css/abonos.css">
        </head>
    ';
}

function IncludeJS()
{
    echo '
        <script src="https://cdn.jsdelivr.net/npm/jquery@4.0.0/dist/jquery.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.21.0/dist/jquery.validate.min.js"></script>
        <script src="../assets/libs/bootstrap/js/bootstrap.bundle.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
        <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
        <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script src="../assets/js/dashboard.js"></script>
    ';
}
