<?php
// Conexión a MySQL y funciones comunes de todos los modelos

// Carga las variables del archivo .env, si existe
function CargarEntorno()
{
    $archivo = __DIR__ . '/../.env';

    if (!is_readable($archivo)) {
        return;
    }

    foreach (file($archivo, FILE_IGNORE_NEW_LINES) as $linea) {
        $linea = trim($linea);

        if ($linea == '' || $linea[0] == '#' || strpos($linea, '=') === false) {
            continue;
        }

        list($clave, $valor) = explode('=', $linea, 2);
        $clave = trim($clave);

        if (getenv($clave) === false) {
            putenv($clave . '=' . trim($valor, " 	\"'"));
        }
    }
}

CargarEntorno();

// Abre la conexión; sin .env usa 127.0.0.1:3307, root sin contraseña y lifty_bd
function Conectar()
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $servidor = getenv('DB_HOST') ?: '127.0.0.1';
    $puerto   = (int) (getenv('DB_PORT') ?: 3307);
    $usuario  = getenv('DB_USER') ?: 'root';
    $clave    = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
    $baseDatos = getenv('DB_NAME') ?: 'lifty_bd';

    $context = new mysqli($servidor, $usuario, $clave, $baseDatos, $puerto);
    $context -> set_charset('utf8mb4');
    $context -> query("SET collation_connection = 'utf8mb4_general_ci'");
    return $context;
}

// Cierra la conexión
function Cerrar($context)
{
    $context -> close();
}

// Escapa un valor antes de incluirlo en la consulta
function ParametroSql($context, $valor)
{
    if ($valor === null) {
        return 'NULL';
    }
    if (is_int($valor) || is_float($valor)) {
        return (string) $valor;
    }
    return "'" . $context -> real_escape_string((string) $valor) . "'";
}

// Ejecuta un procedimiento almacenado y devuelve las filas
function Procedimiento($context, $nombre, $parametros = [])
{
    $lista = [];
    foreach ($parametros as $valor) {
        $lista[] = ParametroSql($context, $valor);
    }

    $sql = "CALL $nombre(" . implode(',', $lista) . ")";
    $response = $context -> query($sql);

    $data = [];
    if ($response instanceof mysqli_result) {
        while ($row = $response -> fetch_assoc()) {
            $data[] = $row;
        }
        $response -> free();
    }

    while ($context -> more_results() && $context -> next_result()) {
        $extra = $context -> use_result();
        if ($extra instanceof mysqli_result) {
            $extra -> free();
        }
    }

    return $data;
}

// Devuelve solo la primera fila, o null si no hay resultados
function ProcedimientoFila($context, $nombre, $parametros = [])
{
    $data = Procedimiento($context, $nombre, $parametros);
    return count($data) > 0 ? $data[0] : null;
}

// Para procedimientos que responden si la operación se hizo
function ProcedimientoBooleano($context, $nombre, $parametros = [])
{
    $fila = ProcedimientoFila($context, $nombre, $parametros);
    return $fila !== null && (bool) reset($fila);
}

// Guarda el error en la tabla terror junto con el usuario conectado
function RegistrarError($exc, $accion)
{
    try {
        $context = Conectar();

        $idUsuario = isset($_SESSION['ConsecutivoUsuario']) ? (int) $_SESSION['ConsecutivoUsuario'] : 0;
        Procedimiento($context, 'spRegistrarError', [$exc -> getMessage(), $accion, $idUsuario]);

        Cerrar($context);
    }
    catch (Exception $excepcion) {
        error_log('Lifty: no se pudo registrar el error de ' . $accion . ': ' . $exc -> getMessage());
    }
}

// Estados para las listas: con 0 Activo/Inactivo, con 1 los de pedido
function ConsultarEstadosModel($dePedido)
{
    try {
        $context = Conectar();
        $data = Procedimiento($context, 'spConsultarEstados', [(int) $dePedido]);
        Cerrar($context);
        return $data;
    }
    catch (Exception $exc) {
        RegistrarError($exc, 'ConsultarEstadosModel');
        return [];
    }
}
