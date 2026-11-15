<?php
// Registro, inicio de sesión y contraseñas
include_once __DIR__ . '/ConfigModel.php';

// Crea la cuenta de un cliente; devuelve -1 si el correo ya existe (error 1062)
function RegistroModel($nombre, $apellido1, $apellido2, $correoElectronico, $telefono, $contrasennaHash)
{
    try {
        $context = Conectar();

        $fila = ProcedimientoFila($context, 'spRegistrarUsuario',
            [$nombre, $apellido1, $apellido2, $correoElectronico, $telefono, $contrasennaHash]);

        Cerrar($context);
        return $fila ? (int) $fila['Consecutivo'] : 0;
    }
    catch (Exception $exc) {
        if ($exc -> getCode() == 1062) {
            return -1;
        }
        RegistrarError($exc, 'RegistroModel');
        return 0;
    }
}

// Busca la cuenta activa por correo para validar el inicio de sesión
function InicioSesionModel($correoElectronico)
{
    try {
        $context = Conectar();

        $data = ProcedimientoFila($context, 'spIniciarSesionUsuario', [$correoElectronico]);

        Cerrar($context);
        return $data;
    }
    catch (Exception $exc) {
        RegistrarError($exc, 'InicioSesionModel');
        return null;
    }
}

// Busca el correo para la recuperación de acceso
function ConsultarCorreoModel($correoElectronico)
{
    try {
        $context = Conectar();

        $data = ProcedimientoFila($context, 'spConsultarCorreo', [$correoElectronico]);

        Cerrar($context);
        return $data;
    }
    catch (Exception $exc) {
        RegistrarError($exc, 'ConsultarCorreoModel');
        return null;
    }
}

// Devuelve la contraseña cifrada del usuario
function ConsultarContrasennaModel($consecutivo)
{
    try {
        $context = Conectar();

        $fila = ProcedimientoFila($context, 'spConsultarContrasenna', [(int) $consecutivo]);

        Cerrar($context);
        return $fila ? $fila['Contrasenna'] : null;
    }
    catch (Exception $exc) {
        RegistrarError($exc, 'ConsultarContrasennaModel');
        return null;
    }
}

// Guarda una contraseña nueva ya cifrada
function ActualizarContrasennaModel($consecutivo, $contrasennaHash)
{
    try {
        $context = Conectar();

        $actualizado = ProcedimientoBooleano($context, 'spActualizarContrasenna', [(int) $consecutivo, $contrasennaHash]);

        Cerrar($context);
        return $actualizado;
    }
    catch (Exception $exc) {
        RegistrarError($exc, 'ActualizarContrasennaModel');
        return false;
    }
}
