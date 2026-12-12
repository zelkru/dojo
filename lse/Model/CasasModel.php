<?php
include_once $_SERVER['DOCUMENT_ROOT'] . '/lse/Model/ConfigModel.php';

function ConsultarCasasModel()
{
    try{
        $context = Conectar();

        $sql = "CALL spConsultarCasas()";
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
        RegistrarError($exc, "ConsultarCasasModel");
        return null;
    }
}

function ConsultarCasasDisponiblesModel()
{
    try{
        $context = Conectar();

        $sql = "CALL spConsultarCasasDisponibles()";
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
        RegistrarError($exc, "ConsultarCasasDisponiblesModel");
        return null;
    }
}

function ConsultarPrecioCasaModel($idCasa)
{
    try{
        $context = Conectar();

        $idCasa = $context -> real_escape_string($idCasa);

        $sql = "CALL spConsultarPrecioCasa('$idCasa')";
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
        RegistrarError($exc, "ConsultarPrecioCasaModel");
        return null;
    }
}

function AlquilarCasaModel($idCasa, $usuarioAlquiler)
{
    try{
        $context = Conectar();

        // Evita que un apóstrofo en el nombre rompa la consulta o permita inyectar SQL
        $idCasa = $context -> real_escape_string($idCasa);
        $usuarioAlquiler = $context -> real_escape_string($usuarioAlquiler);

        $sql = "CALL spAlquilarCasa('$idCasa', '$usuarioAlquiler')";
        $response = $context -> query($sql);

        $resultado = $response -> fetch_row()[0];

        Cerrar($context);
        return $resultado;
    }
    catch (Exception $exc) {
        RegistrarError($exc, "AlquilarCasaModel");
        return null;
    }
}
