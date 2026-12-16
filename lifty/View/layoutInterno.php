<?php
include_once __DIR__ . '/../Controller/ConfigController.php';
include_once __DIR__ . '/../Controller/CatalogoController.php';
include_once __DIR__ . '/layoutTienda.php';

// Evita que el navegador use un archivo viejo
function Version($ruta)
{
    $archivo = __DIR__ . '/' . $ruta;
    return $ruta . (file_exists($archivo) ? '?v=' . filemtime($archivo) : '');
}

// Decide si se muestra la tienda o el panel
function UsaTienda()
{
    return !EsAdministrador() || basename(dirname($_SERVER['SCRIPT_NAME'])) == 'Catalogo';
}

function IncludeCSS($titulo = 'Lifty - Suplementos deportivos')
{
    $tienda = UsaTienda()
        ? '<link rel="stylesheet" href="../' . Version('assets/css/tienda.css') . '">'
        : '<link rel="stylesheet" href="../' . Version('assets/css/admin.css') . '">';

    echo '
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>' . htmlspecialchars($titulo) . '</title>
            <link rel="icon" type="image/svg+xml" href="../assets/img/favicon.svg">

            <link rel="preconnect" href="https://fonts.googleapis.com">
            <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
            <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Big+Shoulders+Display:wght@700;800;900&family=Manrope:wght@400;500;600;700;800&display=swap">
            <link rel="stylesheet" href="../assets/libs/plantilla/css/main.css">
            <link rel="stylesheet" href="../' . Version('assets/css/lifty.css') . '">
            ' . $tienda . '
        </head>
    ';
}

// Barra de arriba: carrito y menú del usuario, o los botones para entrar
function MostrarHeader()
{
    if (UsaTienda()) {
        MostrarHeaderTienda();
        return;
    }

    $cantidad = EsCliente() ? count($_SESSION['Carrito'] ?? []) : 0;

    echo '
          <div id="overlay" class="overlay"></div>
          <nav id="topbar" class="navbar bg-white border-bottom fixed-top topbar px-3">
            <div class="d-flex align-items-center">
              <button id="toggleBtn" class="d-none d-lg-inline-flex btn btn-light btn-icon btn-sm ">
                <i class="ti ti-layout-sidebar-left-expand"></i>
              </button>
              <button id="mobileBtn" class="btn btn-light btn-icon btn-sm d-lg-none me-2">
                <i class="ti ti-layout-sidebar-left-expand"></i>
              </button>
            </div>
            <div>
              <ul class="list-unstyled d-flex align-items-center mb-0 gap-2">';

    if (EsCliente()) {
        echo '
                <li>
                  <a href="../Pedidos/cart.php" class="position-relative btn btn-light btn-icon btn-sm rounded-circle" aria-label="Carrito">
                    <i class="ti ti-shopping-cart"></i>' .
                    ($cantidad > 0 ? '<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-primary">' . $cantidad . '</span>' : '') . '
                  </a>
                </li>';
    }

    if (EstaAutenticado()) {
        echo '
                <li class="ms-2 dropdown">
                  <a href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" class="admin-usuario text-decoration-none">
                    <span class="admin-avatar"><i class="ti ti-user"></i></span>
                    <span class="admin-usuario-texto d-none d-sm-flex"><strong>' . Texto($_SESSION['NombreUsuario']) . '</strong><small>' . Texto($_SESSION['NombreRol']) . '</small></span>
                    <i class="ti ti-chevron-down d-none d-sm-inline"></i>
                  </a>
                  <div class="dropdown-menu dropdown-menu-end p-0 menu-usuario">
                    <div class="d-flex gap-3 align-items-center border-bottom px-3 py-3">
                      <div class="avatar avatar-md rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center flex-shrink-0"><i class="ti ti-user"></i></div>
                      <div class="text-truncate">
                        <h4 class="mb-0 small text-truncate">' . Texto($_SESSION['NombreUsuario']) . '</h4>
                        <p class="mb-0 small text-secondary">' . Texto($_SESSION['NombreRol']) . '</p>
                      </div>
                    </div>
                    <div class="p-3 d-flex flex-column gap-2 small">
                      <a href="../Personal/account.php" class="text-decoration-none"><i class="ti ti-settings"></i> Mi cuenta</a>
                      <form action="../Inicio/login.php" method="POST" class="m-0">';
        CampoCsrf();
        echo '
                        <button type="submit" name="btnCerrarSesion" class="btn btn-link link-danger p-0 small text-decoration-none">
                          <i class="ti ti-logout"></i> Cerrar sesión
                        </button>
                      </form>
                    </div>
                  </div>
                </li>';
    }
    else {
        echo '
                <li><a href="../Inicio/login.php" class="btn btn-outline-primary btn-sm">Iniciar sesión</a></li>
                <li><a href="../Inicio/register.php" class="btn btn-primary btn-sm">Registrarse</a></li>';
    }

    echo '
              </ul>
            </div>
          </nav>
    ';
}

// Arma una opción del menú lateral y marca la página en la que estamos
function EnlaceMenu($destino, $icono, $texto, $nuevaPestana = false)
{
    $actual = basename(dirname($_SERVER['SCRIPT_NAME'])) . '/' . basename($_SERVER['SCRIPT_NAME']);
    $enlace = basename(dirname($destino)) . '/' . basename($destino);
    $activo = (!$nuevaPestana && $actual == $enlace) ? ' active' : '';
    $extra = $nuevaPestana ? ' target="_blank" rel="noopener"><i class="ti ' . $icono . '"></i><span class="nav-text">' . $texto . '</span><i class="ti ti-external-link ms-auto small opacity-50"></i></a></li>' : '><i class="ti ' . $icono . '"></i><span class="nav-text">' . $texto . '</span></a></li>';
    return '<li><a class="nav-link' . $activo . '" href="' . $destino . '"' . $extra;
}

// Menú lateral: las opciones cambian según el rol
function MostrarSidebar()
{
    if (UsaTienda()) {
        return;
    }

    echo '
        <aside id="sidebar" class="sidebar">
            <div class="logo-area">
                <a href="' . PaginaInicioRol() . '" class="admin-logo text-decoration-none"><span class="logo-text">LIFTY<b>.</b></span></a>
            </div>
            <ul class="nav flex-column">
                <li class="px-4 py-2"><small class="nav-text">Menú</small></li>';

    if (EsAdministrador()) {
        echo EnlaceMenu('../Inicio/home.php', 'ti-home', 'Inicio');
        echo EnlaceMenu('../Inventario/inventory.php', 'ti-building-warehouse', 'Inventario');
        echo EnlaceMenu('../Inventario/catalogs.php', 'ti-tags', 'Categorías y marcas');
        echo EnlaceMenu('../Pedidos/orders.php', 'ti-shopping-cart', 'Pedidos');
        echo EnlaceMenu('../Personal/users.php', 'ti-users', 'Usuarios');
        echo EnlaceMenu('../Reportes/reports.php', 'ti-chart-bar', 'Reportes');
        echo EnlaceMenu('../Catalogo/home.php', 'ti-building-store', 'Ver tienda', true);
    }
    else {
        echo EnlaceMenu('../Catalogo/catalog.php', 'ti-building-store', 'Catálogo');
        if (EsCliente()) {
            echo EnlaceMenu('../Pedidos/cart.php', 'ti-shopping-cart', 'Mi carrito');
            echo EnlaceMenu('../Pedidos/orders.php', 'ti-receipt', 'Mis pedidos');
        }
    }

    echo '<li class="px-4 pt-4 pb-2"><small class="nav-text">Cuenta</small></li>';

    if (EstaAutenticado()) {
        echo EnlaceMenu('../Personal/account.php', 'ti-user', 'Mi cuenta');
    }
    else {
        echo EnlaceMenu('../Inicio/login.php', 'ti-login', 'Iniciar sesión');
        echo EnlaceMenu('../Inicio/register.php', 'ti-user-plus', 'Registrarse');
    }

    echo '
            </ul>
        </aside>
    ';
}

function MostrarFooter()
{
    if (UsaTienda()) {
        MostrarFooterTienda();
        return;
    }

    echo '
        <div class="row">
            <div class="col-12">
                <footer class="text-center py-2 mt-6 text-secondary">
                    <p class="mb-0">Copyright &copy; 2026 Lifty. Suplementos deportivos.</p>
                </footer>
            </div>
        </div>
    ';
}

// Carga los JavaScript según si se ve la tienda o el panel
function IncludeJS()
{
    echo '
        <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.21.0/dist/jquery.validate.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script src="../assets/js/validacion.js"></script>
        <script src="../assets/js/general.js"></script>' . (UsaTienda() ? '' : '
        <script src="../' . Version('assets/js/tablas.js') . '"></script>') . '
        <script type="module" src="../assets/libs/plantilla/js/main.js"></script>' . (UsaTienda() ? '
        <script src="../' . Version('assets/js/tienda.js') . '"></script>' : '') . '
    ';
}
