<?php
include_once __DIR__ . '/ConfigModel.php';

function ConsultarComprasModel()
{
    try{
        $context = Conectar();

        $sql = "CALL spConsultarCompras()";
        $response = $context -> query($sql);

        $data = [];
        while($row = $response -> fetch_assoc())
        {
            $data[] = $row;
        }

        Cerrar($context);
        return $data;
    }
    catch (Exception $exc) {
        RegistrarError($exc, "ConsultarComprasModel");
        return null;
    }
}

function ConsultarComprasPendientesModel()
{
    try{
        $context = Conectar();

        $sql = "CALL spConsultarComprasPendientes()";
        $response = $context -> query($sql);

        $data = [];
        while($row = $response -> fetch_assoc())
        {
            $data[] = $row;
        }

        Cerrar($context);
        return $data;
    }
    catch (Exception $exc) {
        RegistrarError($exc, "ConsultarComprasPendientesModel");
        return null;
    }
}

function ConsultarCompraModel($idCompra)
{
    try{
        $context = Conectar();

        $sql = "CALL spConsultarCompra('$idCompra')";
        $response = $context -> query($sql);

        $data = null;
        while($row = $response -> fetch_assoc())
        {
            $data = $row;
        }

        Cerrar($context);
        return $data;
    }
    catch (Exception $exc) {
        RegistrarError($exc, "ConsultarCompraModel");
        return null;
    }
}

function RegistrarAbonoModel($idCompra, $monto)
{
    try{
        $context = Conectar();

        $sql = "CALL spRegistrarAbono('$idCompra','$monto')";
        $response = $context -> query($sql);

        $registrado = (bool) $response -> fetch_row()[0];

        Cerrar($context);
        return $registrado;
    }
    catch (Exception $exc) {
        RegistrarError($exc, "RegistrarAbonoModel");
        return false;
    }
}
