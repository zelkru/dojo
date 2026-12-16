<?php
// Componentes de la tienda pública: tarjetas de producto, encabezado y pie de página

// Sirve para imágenes guardadas en el proyecto o con dirección de internet
function ImagenUrl($imagen)
{
    if ($imagen == '') {
        return '';
    }
    if (preg_match('#^(https?:)?//#', $imagen) || $imagen[0] == '/') {
        return $imagen;
    }
    return '../assets/img/productos/' . rawurlencode($imagen);
}

// Tarjeta que se usa para mostrar cada producto en la tienda
function TarjetaProducto($producto)
{
    $agotado = $producto['StockTotal'] <= 0 ? '<span class="agotado">Agotado</span>' : '';
    return '
        <a href="product.php?id=' . $producto['Consecutivo'] . '" class="pcard rv">
            <span class="etiqueta">' . Texto($producto['NombreCategoria']) . '</span>' . $agotado . '
            <div class="escena">' . ArteProducto($producto['Imagen'], $producto['NombreCategoria'], $producto['NombreMarca'], $producto['Nombre']) . '</div>
            <div class="cuerpo">
                <div class="marca">' . Texto($producto['NombreMarca']) . '</div>
                <div class="nombre">' . Texto($producto['Nombre']) . '</div>
                <div class="pie">
                    <div class="precio"><small>Desde</small>' . Dinero($producto['PrecioDesde']) . '</div>
                    <span class="agregar"><i class="ti ti-plus"></i> Agregar</span>
                </div>
            </div>
        </a>';
}

// Muestra la foto del producto; si no tiene, pone su nombre y marca
function ArteProducto($imagen, $categoria, $marca, $nombre)
{
    if ($imagen != '') {
        return '<img src="' . Texto(ImagenUrl($imagen)) . '" alt="' . Texto($nombre) . '" loading="lazy">';
    }

    $palabra = mb_strtoupper(strtok($nombre, ' '));
    return '<div class="sinfoto" role="img" aria-label="' . Texto($nombre) . '"><span>' . Texto($palabra) . '</span><small>' . Texto(mb_strtoupper($marca)) . '</small></div>';
}

// Separa el título para que las palabras salgan una por una
function Palabras($texto, $claseUltima = '', $clasePrimera = '')
{
    $palabras = preg_split('/\s+/', trim($texto));
    $html = '';
    foreach ($palabras as $posicion => $palabra) {
        $clase = ($posicion == count($palabras) - 1 ? $claseUltima : '') . ($posicion == 0 ? ' ' . $clasePrimera : '');
        $html .= '<span class="pal ' . $clase . '"><span style="--d:' . (150 + $posicion * 110) . 'ms">' . Texto($palabra) . '</span></span> ';
    }
    return $html;
}

// Escoge el ícono según el nombre de la categoría
function IconoCategoria($nombre)
{
    $iconos = ['suplement' => 'ti-pill', 'ropa' => 'ti-shirt', 'snack' => 'ti-cookie', 'bebida' => 'ti-bottle', 'accesorio' => 'ti-barbell'];
    // Busca cuál palabra aparece en el nombre; si ninguna, usa un ícono general
    foreach ($iconos as $clave => $iconoClase) {
        if (stripos($nombre, $clave) !== false) {
            return $iconoClase;
        }
    }
    return 'ti-tag';
}

// Menú de la tienda, con las categorías que vienen de la base de datos
function MostrarHeaderTienda()
{
    $cantidad = EsCliente() ? count($_SESSION['Carrito'] ?? []) : 0;
    $enCatalogo = basename($_SERVER['SCRIPT_NAME']) == 'catalog.php';
    $categoriaActual = (int) ($_GET['categoria'] ?? 0);

    $enlaces = '';
    // Arma un enlace por categoría (máximo cinco) y marca la que se está viendo
    foreach (array_slice(ConsultarFiltrosCategorias(), 0, 5) as $categoriaMenu) {
        $icono = IconoCategoria($categoriaMenu['Nombre']);
        $activo = ($enCatalogo && $categoriaActual == $categoriaMenu['Consecutivo']) ? ' active' : '';
        $enlaces .= '<li class="nav-item"><a class="nav-link' . $activo . '" href="../Catalogo/catalog.php?categoria=' . $categoriaMenu['Consecutivo'] . '"><i class="ti ' . $icono . '"></i>' . Texto($categoriaMenu['Nombre']) . '</a></li>';
    }

    echo '
        <nav class="navbar navbar-expand-xl tienda-nav">
          <div class="tienda-nav-in">
            <a href="../Catalogo/home.php" class="tienda-logo">LIFTY</a>
            <button class="navbar-toggler border-0 ms-auto" type="button" data-bs-toggle="collapse" data-bs-target="#menuTienda" aria-controls="menuTienda" aria-expanded="false" aria-label="Menú">
              <span class="tienda-burger"><i></i><i></i><i></i></span>
            </button>
            <div class="collapse navbar-collapse" id="menuTienda">
              <ul class="navbar-nav">' . $enlaces . '</ul>
              <ul class="navbar-nav ms-xl-auto align-items-xl-center gap-xl-1">';

    if (EsCliente()) {
        echo '<li class="nav-item"><a href="../Pedidos/cart.php" class="nav-link" aria-label="Carrito"><i class="ti ti-shopping-cart fs-5"></i><span class="d-xl-none">Carrito</span>' .
             ($cantidad > 0 ? '<span class="tienda-contador">' . $cantidad . '</span>' : '') . '</a></li>';
    }

    if (EstaAutenticado()) {
        echo '
                <li class="nav-item dropdown">
                  <a href="#" class="nav-link dropdown-toggle" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="tienda-avatar"><i class="ti ti-user"></i></span>
                    <span>' . Texto($_SESSION['NombreUsuario']) . '</span>
                    <i class="ti ti-chevron-down small ms-xl-0 ms-auto"></i>
                  </a>
                  <div class="dropdown-menu dropdown-menu-end tienda-menu-usuario">
                    <div class="px-3 pt-2 pb-2 small text-secondary">' . Texto($_SESSION['NombreRol']) . '</div>'
                    . (EsAdministrador() ? '<a href="../Inicio/home.php" class="dropdown-item"><i class="ti ti-layout-dashboard"></i> Panel de administración</a>' : '')
                    . (EsCliente() ? '<a href="../Pedidos/orders.php" class="dropdown-item"><i class="ti ti-receipt"></i> Mis pedidos</a>' : '') . '
                    <a href="../Personal/account.php" class="dropdown-item"><i class="ti ti-settings"></i> Mi cuenta</a>
                    <div class="dropdown-divider"></div>
                    <form action="../Inicio/login.php" method="POST" class="m-0">';
        CampoCsrf();
        echo '
                      <button type="submit" name="btnCerrarSesion" class="dropdown-item text-danger"><i class="ti ti-logout"></i> Cerrar sesión</button>
                    </form>
                  </div>
                </li>';
    }
    else {
        echo '
                <li class="nav-item"><a href="../Inicio/login.php" class="tienda-btn tienda-btn-linea"><i class="ti ti-user"></i> Iniciar sesión</a></li>
                <li class="nav-item"><a href="../Inicio/register.php" class="tienda-btn tienda-btn-lleno">Registrarse</a></li>';
    }

    echo '
              </ul>
            </div>
          </div>
        </nav>
    ';
}

// Pie de página de la tienda, con enlaces según quién haya iniciado sesión
function MostrarFooterTienda()
{
    $categorias = '';
    foreach (array_slice(ConsultarFiltrosCategorias(), 0, 5) as $categoriaMenu) {
        $categorias .= '<a href="../Catalogo/catalog.php?categoria=' . $categoriaMenu['Consecutivo'] . '">' . Texto($categoriaMenu['Nombre']) . '</a>';
    }

    echo '
    <footer class="tienda-footer">
        <div class="tienda-footer-top">
            <div class="tienda-footer-col">
                <div class="titulo">Lifty</div>
                <p>Suplementos, ropa deportiva y snacks para entrenar. Proyecto académico con pagos simulados.</p>
            </div>
            <div class="tienda-footer-col">
                <div class="titulo">Tienda</div>
                ' . $categorias . '
            </div>
            <div class="tienda-footer-col">
                <div class="titulo">Cuenta</div>
                ' . (EstaAutenticado() ? '<a href="../Personal/account.php">Mi cuenta</a>' : '<a href="../Inicio/login.php">Iniciar sesión</a><a href="../Inicio/register.php">Crear cuenta</a>') . '
                ' . (EsCliente() ? '<a href="../Pedidos/orders.php">Mis pedidos</a>' : '') . '
            </div>
        </div>
        <div class="tienda-footer-copy"><span>&copy; 2026 Lifty. Todos los derechos reservados.</span><span></span></div>
    </footer>';
}
