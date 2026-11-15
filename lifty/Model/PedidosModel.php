<?php
// Registro, pago, consulta y estado de los pedidos
include_once __DIR__ . '/ConfigModel.php';

// Guarda el pedido y sus líneas en una transacción: o se guarda todo o nada
function RegistrarPedidoModel($consecutivoUsuario, $consecutivoDireccion, $consecutivoMetodoPago, $subtotal, $impuesto, $costoEnvio, $total, $lineas)
{
    $context = null;

    try {
        $context = Conectar();
        $context -> begin_transaction();

        // Siempre en el mismo orden, para que dos compras simultáneas no se bloqueen entre sí
        usort($lineas, function ($a, $b) { return $a['Variante'] - $b['Variante']; });

        foreach ($lineas as $linea) {
            if (!ProcedimientoBooleano($context, 'spDescontarStock', [(int) $linea['Variante'], (int) $linea['Cantidad']])) {
                $context -> rollback();
                Cerrar($context);
                return -(int) $linea['Variante'];
            }
        }

        $fila = ProcedimientoFila($context, 'spRegistrarPedido',
            [(int) $consecutivoUsuario, (int) $consecutivoDireccion, (int) $consecutivoMetodoPago,
             (float) $subtotal, (float) $impuesto, (float) $costoEnvio, (float) $total]);

        $consecutivoPedido = $fila ? (int) $fila['Consecutivo'] : 0;

        foreach ($lineas as $linea) {
            Procedimiento($context, 'spRegistrarDetallePedido',
                [$consecutivoPedido, (int) $linea['Variante'], (int) $linea['Cantidad'], (float) $linea['Precio']]);
        }

        $context -> commit();
        Cerrar($context);
        return $consecutivoPedido;
    }
    catch (Exception $exc) {
        if ($context) {
            try { $context -> rollback(); Cerrar($context); } catch (Exception $excepcion) { }
        }
        RegistrarError($exc, 'RegistrarPedidoModel');
        return 0;
    }
}

// Pedidos de un cliente; con 0 devuelve los de todos
function ConsultarPedidosModel($consecutivoUsuario)
{
    try {
        $context = Conectar();
        $data = Procedimiento($context, 'spConsultarPedidos', [(int) $consecutivoUsuario]);
        Cerrar($context);
        return $data;
    }
    catch (Exception $exc) {
        RegistrarError($exc, 'ConsultarPedidosModel');
        return [];
    }
}

// Datos generales de un pedido con su dirección
function ConsultarPedidoModel($consecutivo)
{
    try {
        $context = Conectar();
        $data = ProcedimientoFila($context, 'spConsultarPedido', [(int) $consecutivo]);
        Cerrar($context);
        return $data;
    }
    catch (Exception $exc) {
        RegistrarError($exc, 'ConsultarPedidoModel');
        return null;
    }
}

// Productos incluidos en un pedido
function ConsultarDetallePedidoModel($consecutivoPedido)
{
    try {
        $context = Conectar();
        $data = Procedimiento($context, 'spConsultarDetallePedido', [(int) $consecutivoPedido]);
        Cerrar($context);
        return $data;
    }
    catch (Exception $exc) {
        RegistrarError($exc, 'ConsultarDetallePedidoModel');
        return [];
    }
}

// Cambia el estado; al cancelar se devuelve el stock
function ActualizarEstadoPedidoModel($consecutivo, $estadoPedido)
{
    try {
        $context = Conectar();
        $actualizado = ProcedimientoBooleano($context, 'spActualizarEstadoPedido', [(int) $consecutivo, $estadoPedido]);
        Cerrar($context);
        return $actualizado;
    }
    catch (Exception $exc) {
        RegistrarError($exc, 'ActualizarEstadoPedidoModel');
        return false;
    }
}
