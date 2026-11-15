<?php
// Datos del panel y de los reportes
include_once __DIR__ . '/ConfigModel.php';

// Cifras generales: ventas, pedidos, productos, stock y clientes
function ConsultarResumenModel()
{
    try {
        $context = Conectar();
        $data = ProcedimientoFila($context, 'spConsultarResumen');
        Cerrar($context);
        return $data;
    }
    catch (Exception $exc) {
        RegistrarError($exc, 'ConsultarResumenModel');
        return null;
    }
}

// Cantidad y monto de pedidos por estado
function ReportePedidosPorEstadoModel()
{
    try {
        $context = Conectar();
        $data = Procedimiento($context, 'spReportePedidosPorEstado');
        Cerrar($context);
        return $data;
    }
    catch (Exception $exc) {
        RegistrarError($exc, 'ReportePedidosPorEstadoModel');
        return [];
    }
}

// Presentaciones activas con stock igual o menor al umbral
function ReporteStockBajoModel($umbral)
{
    try {
        $context = Conectar();
        $data = Procedimiento($context, 'spReporteStockBajo', [(int) $umbral]);
        Cerrar($context);
        return $data;
    }
    catch (Exception $exc) {
        RegistrarError($exc, 'ReporteStockBajoModel');
        return [];
    }
}
