<?php
include_once __DIR__ . '/../Model/CompraModel.php';

if(session_status() == PHP_SESSION_NONE) {
    session_start();
}

function ConsultarCompras()
{
    return ConsultarComprasModel();
}

function ConsultarComprasPendientes()
{
    return ConsultarComprasPendientesModel();
}

// El mensaje se elimina al leerlo para mostrarlo una sola vez
function ConsultarMensajeExito()
{
    $mensaje = $_SESSION['mensajeExito'] ?? null;
    unset($_SESSION['mensajeExito']);
    return $mensaje;
}

if(isset($_POST['action']) && $_POST['action'] == 'ConsultarSaldo')
{
    $idCompra = (int) ($_POST['idCompra'] ?? 0);
    $response = ConsultarCompraModel($idCompra);

    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}

if(isset($_POST['btnAbonar']))
{
    $idCompra = (int) ($_POST['cboCompra'] ?? 0);
    $abono = trim($_POST['txtAbono'] ?? '');

    // Validación en el servidor, ya que la del navegador puede omitirse
    if($idCompra <= 0 || !preg_match('/^\d+(\.\d{1,2})?$/', $abono) || (float) $abono <= 0)
    {
        $_POST["mensaje"] = "Seleccione una compra e ingrese un abono mayor a 0";
    }
    else
    {
        $response = RegistrarAbonoModel($idCompra, $abono);

        if($response) {
            $_SESSION['mensajeExito'] = "El abono se ha registrado correctamente";
            header("Location: consulta.php");
            exit();
        }

        $_POST["mensaje"] = "El abono no se ha podido registrar, verifique que no sea mayor al saldo anterior";
    }
}
