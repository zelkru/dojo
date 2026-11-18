<?php
// Carrito de compras, confirmación de la compra y pago simulado
include_once __DIR__ . '/../Model/PedidosModel.php';
include_once __DIR__ . '/../Model/InventarioModel.php';
include_once __DIR__ . '/../Model/PersonalModel.php';
include_once __DIR__ . '/ConfigController.php';

// ---------- Consultas ----------

// Arma el carrito guardado en la sesión, con precios actuales, IVA y envío
function ConsultarCarrito()
{
    $lineas = [];
    $subtotal = 0;

    foreach (($_SESSION['Carrito'] ?? []) as $variante => $cantidad) {
        $datos = ConsultarVarianteModel($variante);

        if (!$datos || $datos['Estado'] != 1 || $datos['EstadoProducto'] != 1) {
            unset($_SESSION['Carrito'][$variante]);
            continue;
        }

        $datos['Cantidad'] = min((int) $cantidad, max((int) $datos['Stock'], 0));
        $datos['Importe'] = $datos['Cantidad'] * $datos['Precio'];
        $subtotal += $datos['Importe'];
        $lineas[] = $datos;
    }

    $impuesto = round($subtotal * PORCENTAJE_IVA, 2);
    $envio = $subtotal > 0 ? COSTO_ENVIO : 0;

    return ['Lineas' => $lineas, 'Subtotal' => $subtotal, 'Impuesto' => $impuesto, 'Envio' => $envio, 'Total' => $subtotal + $impuesto + $envio];
}

function ConsultarMetodosPagoActivos()
{
    return ConsultarMetodosPagoModel(1);
}

function ConsultarDireccionesCliente()
{
    return ConsultarDireccionesModel($_SESSION['ConsecutivoUsuario']);
}

function EsMetodoSinpe($nombreMetodo)
{
    return stripos($nombreMetodo, 'SINPE') !== false;
}

function ConsultarMetodoPagoActivo($consecutivo)
{
    foreach (ConsultarMetodosPagoActivos() as $metodo) {
        if ($metodo['Consecutivo'] == $consecutivo) {
            return $metodo;
        }
    }
    return null;
}

// ---------- Pago simulado ----------

function ValidarPagoSimulado($nombreMetodo)
{
    if (EsMetodoSinpe($nombreMetodo)) {
        return preg_match('/^[0-9]{8}$/', LeerTexto('txtTelefonoSinpe')) ? '' : 'Ingrese el número de teléfono SINPE Móvil (8 dígitos).';
    }

    $numero = preg_replace('/\s+/', '', LeerTexto('txtNumeroTarjeta'));

    if (!preg_match('/^[0-9]{13,19}$/', $numero)) {
        return 'El número de tarjeta debe tener entre 13 y 19 dígitos.';
    }
    if (LeerTexto('txtTitularTarjeta') == '') {
        return 'Ingrese el nombre del titular de la tarjeta.';
    }
    if (!preg_match('/^(0[1-9]|1[0-2])\/([0-9]{2})$/', LeerTexto('txtVencimiento'), $vencimiento)) {
        return 'El vencimiento debe tener el formato MM/AA.';
    }
    if ((int) ('20' . $vencimiento[2] . $vencimiento[1]) < (int) date('Ym')) {
        return 'La tarjeta está vencida.';
    }
    if (!preg_match('/^[0-9]{3,4}$/', LeerTexto('txtCvv'))) {
        return 'El código de seguridad debe tener 3 o 4 dígitos.';
    }

    return '';
}

function EnviarCorreoPago($consecutivoPedido, $total)
{
    $plantilla = ArmarPlantilla('PedidoPagado.html', [
        'Nombre' => $_SESSION['NombreUsuario'], 'Pedido' => $consecutivoPedido, 'Total' => Dinero($total)
    ]);
    EnviarCorreoElectronico('Pago confirmado del pedido #' . $consecutivoPedido, $plantilla, $_SESSION['CorreoElectronico']);
}

// Aviso para el cliente cuando una presentación ya no alcanza
function MensajeSinExistencias($variante)
{
    $datos = ConsultarVarianteModel($variante);
    $nombre = $datos ? $datos['NombreProducto'] . ' (' . $datos['Presentacion'] . ')' : 'Uno de los productos';
    $disponibles = $datos && $datos['Estado'] == 1 && $datos['EstadoProducto'] == 1 ? (int) $datos['Stock'] : 0;

    return $disponibles > 0
        ? 'Solo quedan ' . $disponibles . ' unidades de ' . $nombre . '. Ajuste la cantidad.'
        : 'Producto agotado: ' . $nombre . '. Quítelo del carrito para continuar.';
}

// ---------- Carrito ----------

// Responde sin recargar si viene de la pantalla del producto
function ResponderCarrito($mensaje, $tipo, $retorno)
{
    if (LeerTexto('ajax') == '1') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['mensaje' => $mensaje, 'tipo' => $tipo, 'retorno' => $retorno,
                          'cantidad' => count($_SESSION['Carrito'] ?? [])]);
        exit();
    }

    AsignarMensaje($mensaje, $tipo);
    Redirigir($retorno);
}

if (isset($_POST['btnAgregarCarrito'])) {
    $variante = LeerEntero('txtVariante');
    $cantidad = LeerEntero('txtCantidad');
    $retorno = '../Catalogo/product.php?id=' . LeerEntero('txtProducto');

    if (!EstaAutenticado()) {
        ResponderCarrito('Inicie sesión o regístrese para agregar productos al carrito.', 'info', '../Inicio/login.php');
    }

    $datos = ConsultarVarianteModel($variante);
    $enCarrito = $_SESSION['Carrito'][$variante] ?? 0;

    if (!EsCliente()) {
        ResponderCarrito('Solo los clientes pueden comprar.', 'warning', $retorno);
    }
    else if (!$datos || $datos['Estado'] != 1 || $datos['EstadoProducto'] != 1 || $cantidad < 1) {
        ResponderCarrito('Seleccione una presentación disponible y una cantidad válida.', 'danger', $retorno);
    }
    else if ($datos['Stock'] < 1) {
        ResponderCarrito('Producto agotado.', 'warning', $retorno);
    }
    else if ($enCarrito + $cantidad > $datos['Stock']) {
        ResponderCarrito('No hay suficiente stock. Disponibles: ' . $datos['Stock'] . ($enCarrito > 0 ? ' (ya tiene ' . $enCarrito . ' en el carrito).' : '.'), 'warning', $retorno);
    }
    else {
        $_SESSION['Carrito'][$variante] = $enCarrito + $cantidad;
        ResponderCarrito('Se agregó al carrito: ' . $datos['NombreProducto'] . ' (' . $datos['Presentacion'] . ').', 'success', '../Pedidos/cart.php');
    }
}

if (isset($_POST['btnActualizarCarrito'])) {
    $variante = LeerEntero('txtVariante');
    $cantidad = LeerEntero('txtCantidad');
    $datos = ConsultarVarianteModel($variante);

    if (!isset($_SESSION['Carrito'][$variante])) {
        AsignarMensaje('Ese producto no está en el carrito.', 'warning');
    }
    else if ($cantidad < 1) {
        unset($_SESSION['Carrito'][$variante]);
        AsignarMensaje('Se quitó el producto del carrito.');
    }
    else if (!$datos || $cantidad > $datos['Stock']) {
        AsignarMensaje('No hay suficiente stock. Disponibles: ' . ($datos ? $datos['Stock'] : 0) . '.', 'warning');
    }
    else {
        $_SESSION['Carrito'][$variante] = $cantidad;
        AsignarMensaje('Carrito actualizado.');
    }

    Redirigir('cart.php');
}

if (isset($_POST['btnQuitarCarrito'])) {
    unset($_SESSION['Carrito'][LeerEntero('txtVariante')]);
    AsignarMensaje('Se quitó el producto del carrito.');
    Redirigir('cart.php');
}

// ---------- Compra ----------

// Confirma la compra: el pedido solo se crea, ya pagado, si hay existencias de todo
if (isset($_POST['btnConfirmarCompra'])) {
    ValidarCliente();

    $carrito = ConsultarCarrito();
    $direccion = LeerEntero('txtDireccion');
    $metodo = ConsultarMetodoPagoActivo(LeerEntero('txtMetodoPago'));
    $direccionValida = false;

    foreach (ConsultarDireccionesCliente() as $direccionCliente) {
        if ($direccionCliente['Consecutivo'] == $direccion) {
            $direccionValida = true;
        }
    }

    $errorPago = $metodo ? ValidarPagoSimulado($metodo['Nombre']) : 'Seleccione un método de pago.';
    $sinStock = 0;

    foreach ($carrito['Lineas'] as $linea) {
        if ($linea['Cantidad'] != $_SESSION['Carrito'][$linea['Consecutivo']]) {
            $sinStock = $linea['Consecutivo'];
        }
    }

    if (count($carrito['Lineas']) == 0) {
        AsignarMensaje('Su carrito está vacío.', 'warning');
        Redirigir('cart.php');
    }
    else if ($sinStock) {
        AsignarMensaje(MensajeSinExistencias($sinStock), 'warning');
        Redirigir('cart.php');
    }
    else if (!$direccionValida) {
        AsignarMensaje('Seleccione una dirección de entrega.', 'danger');
        Redirigir('cart.php');
    }
    else if ($errorPago != '') {
        AsignarMensaje($errorPago, 'danger');
        Redirigir('cart.php');
    }

    $lineas = [];
    foreach ($carrito['Lineas'] as $linea) {
        $lineas[] = ['Variante' => $linea['Consecutivo'], 'Cantidad' => $linea['Cantidad'], 'Precio' => $linea['Precio']];
    }

    $consecutivoPedido = RegistrarPedidoModel($_SESSION['ConsecutivoUsuario'], $direccion, $metodo['Consecutivo'],
        $carrito['Subtotal'], $carrito['Impuesto'], $carrito['Envio'], $carrito['Total'], $lineas);

    if ($consecutivoPedido == 0) {
        AsignarMensaje('No se pudo crear el pedido. Intente de nuevo.', 'danger');
        Redirigir('cart.php');
    }
    else if ($consecutivoPedido < 0) {
        AsignarMensaje(MensajeSinExistencias(-$consecutivoPedido) . ' No se realizó ningún cobro.', 'warning');
        Redirigir('cart.php');
    }

    unset($_SESSION['Carrito']);
    EnviarCorreoPago($consecutivoPedido, $carrito['Total']);
    AsignarMensaje('¡Pago aprobado! Su pedido #' . $consecutivoPedido . ' quedó registrado como Pagado.');
    Redirigir('order.php?id=' . $consecutivoPedido);
}
