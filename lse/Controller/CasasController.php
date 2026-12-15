<?php
include_once $_SERVER['DOCUMENT_ROOT'] . '/lse/Model/CasasModel.php';

function ConsultarCasas()
{
    return ConsultarCasasModel();
}

function ConsultarCasasDisponibles()
{
    return ConsultarCasasDisponiblesModel();
}

// Petición AJAX de la vista de alquiler
if(isset($_POST['action']) && $_POST['action'] == 'consultarPrecioCasa')
{
    $idCasa = $_POST['idCasa'];
    $response = ConsultarPrecioCasaModel($idCasa);
    echo json_encode($response);
}

if(isset($_POST["btnAlquilar"]))
{
    $idCasa = $_POST["IdCasa"];
    $usuarioAlquiler = trim($_POST["UsuarioAlquiler"]);

    if(!is_numeric($idCasa))
    {
        $_POST["mensaje"] = "Debe seleccionar una casa";
    }
    else if($usuarioAlquiler == "" || mb_strlen($usuarioAlquiler) > 30)
    {
        $_POST["mensaje"] = "Debe ingresar el usuario del alquiler (máximo 30 caracteres y no solo espacios)";
    }
    else
    {
        $response = AlquilarCasaModel($idCasa, $usuarioAlquiler);

        if($response == "ALQUILADA")
        {
            header("Location: ../../View/Casas/consultaCasas.php?alquiler=exitoso");
            exit();
        }

        if($response == "CASA_RESERVADA")
        {
            $_POST["mensaje"] = "La casa seleccionada ya fue alquilada, seleccione otra casa";
        }
        else
        {
            $_POST["mensaje"] = "No se pudo registrar el alquiler, intente nuevamente";
        }
    }
}
