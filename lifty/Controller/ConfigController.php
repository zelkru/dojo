<?php
// Funciones que usan todos los controladores
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

include_once __DIR__ . '/../Model/ConfigModel.php';
include_once __DIR__ . '/../Model/PersonalModel.php';

// Inicia la sesión y evita que JavaScript lea la cookie
if (session_status() == PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

// ---------- Reglas del negocio ----------

const PORCENTAJE_IVA = 0.13;
const COSTO_ENVIO = 2500;
const UMBRAL_STOCK_BAJO = 5;
const ROL_CLIENTE = 1;
const ROL_ADMINISTRADOR = 2;

// ---------- Mensajes y formato ----------

function AsignarMensaje($texto, $tipo = 'success')
{
    $_SESSION['Mensaje'] = ['Texto' => $texto, 'Tipo' => $tipo];
}

function MostrarMensaje()
{
    if (isset($_SESSION['Mensaje'])) {
        $mensaje = $_SESSION['Mensaje'];
        unset($_SESSION['Mensaje']);

        $iconos = ['success' => 'ti-circle-check', 'danger' => 'ti-alert-circle', 'warning' => 'ti-alert-triangle', 'info' => 'ti-info-circle'];
        $icono = $iconos[$mensaje['Tipo']] ?? 'ti-info-circle';

        echo '<div class="alert alert-' . $mensaje['Tipo'] . ' d-flex align-items-center gap-2" role="alert">'
           . '<i class="ti ' . $icono . ' fs-5"></i><div>' . Texto($mensaje['Texto']) . '</div></div>';
    }
}

// Llena las listas de Activo e Inactivo desde la base
function OpcionesEstado()
{
    foreach (ConsultarEstadosModel(0) as $estado) {
        echo '<option value="' . ($estado['Consecutivo'] == 1 ? 1 : 0) . '">' . Texto($estado['Nombre']) . '</option>';
    }
}

function Redirigir($url)
{
    header('Location: ' . $url);
    exit();
}

// Limpia el texto antes de mostrarlo, para que no se pueda meter código
function Texto($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function Dinero($valor)
{
    return '₡' . number_format((float) $valor, 0, ',', '.');
}

// ---------- Lectura de formularios ----------

function LeerTexto($clave)
{
    return isset($_POST[$clave]) ? trim((string) $_POST[$clave]) : '';
}

function LeerEntero($clave)
{
    return isset($_POST[$clave]) ? (int) $_POST[$clave] : 0;
}

// ---------- Sesión y permisos ----------

function EstaAutenticado()
{
    return isset($_SESSION['ConsecutivoUsuario']);
}

function EsAdministrador()
{
    return EstaAutenticado() && $_SESSION['ConsecutivoRol'] == ROL_ADMINISTRADOR;
}

function EsCliente()
{
    return EstaAutenticado() && $_SESSION['ConsecutivoRol'] == ROL_CLIENTE;
}

function PaginaInicioRol()
{
    return EsAdministrador() ? '../Inicio/home.php' : '../Catalogo/home.php';
}

function ValidarSesion()
{
    if (!EstaAutenticado()) {
        Redirigir('../Inicio/login.php');
    }
}

function ValidarAdmin()
{
    ValidarSesion();
    if (!EsAdministrador()) {
        AsignarMensaje('No tiene permiso para ver esa página.', 'warning');
        Redirigir(PaginaInicioRol());
    }
}

function ValidarCliente()
{
    ValidarSesion();
    if (!EsCliente()) {
        AsignarMensaje('Esta sección es solo para clientes.', 'warning');
        Redirigir(PaginaInicioRol());
    }
}

// Bloquea la acción si no es administrador
function ValidarAccionAdmin()
{
    if (!EsAdministrador()) {
        AsignarMensaje('No tiene permiso para esta acción.', 'danger');
        Redirigir('../Inicio/login.php');
    }
}

// Revisa si al usuario lo inactivaron o le cambiaron el rol
function SincronizarSesion()
{
    $usuario = ConsultarUsuarioModel($_SESSION['ConsecutivoUsuario']);

    if (!$usuario) {
        return;
    }

    if ($usuario['Estado'] != 1) {
        $_SESSION = [];
        session_regenerate_id(true);
        AsignarMensaje('Su cuenta fue inactivada. Contacte al administrador.', 'warning');
        return;
    }

    $_SESSION['ConsecutivoRol'] = (int) $usuario['ConsecutivoRol'];
    $_SESSION['NombreRol'] = $usuario['NombreRol'];
}

if (EstaAutenticado()) {
    SincronizarSesion();
}

// ---------- Protección CSRF ----------

// Pone en el formulario un código escondido de seguridad
function CampoCsrf()
{
    if (empty($_SESSION['TokenCsrf'])) {
        $_SESSION['TokenCsrf'] = bin2hex(random_bytes(32));
    }
    echo '<input type="hidden" name="tokenCsrf" value="' . $_SESSION['TokenCsrf'] . '">';
}

// Descarta el formulario si no trae ese código
if ($_SERVER['REQUEST_METHOD'] === 'POST' && EstaAutenticado()) {
    $tokenRecibido = $_POST['tokenCsrf'] ?? '';
    $tokenSesion = $_SESSION['TokenCsrf'] ?? '';

    if ($tokenSesion === '' || !hash_equals($tokenSesion, $tokenRecibido)) {
        $_POST = [];
        AsignarMensaje('La sesión del formulario expiró. Intente de nuevo.', 'warning');
    }
}

// ---------- Contraseña temporal y correo ----------

function GenerarContrasennaTemporal()
{
    $caracteres = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
    $longitud = 8;
    $resultado = '';

    for ($posicion = 0; $posicion < $longitud; $posicion++) {
        $resultado .= $caracteres[random_int(0, strlen($caracteres) - 1)];
    }

    // Asegura que lleve letras y números
    return preg_match('/[A-Za-z]/', $resultado) && preg_match('/\d/', $resultado) ? $resultado : GenerarContrasennaTemporal();
}

function ArmarPlantilla($archivo, $valores)
{
    $plantilla = file_get_contents(__DIR__ . '/../View/Template/' . $archivo);

    foreach ($valores as $clave => $valor) {
        $plantilla = str_replace('{{' . $clave . '}}', Texto($valor), $plantilla);
    }

    return $plantilla;
}

// Envía el correo. Si no hay servidor configurado, solo queda anotado en el log
function EnviarCorreoElectronico($asunto, $contenido, $destinatario)
{
    $servidor = getenv('MAIL_HOST') ?: '';
    $usuario = getenv('MAIL_USER') ?: '';
    $contrasenna = getenv('MAIL_PASS') ?: '';

    if ($servidor == '') {
        error_log('[Lifty correo simulado] Para: ' . $destinatario . ' | Asunto: ' . $asunto . ' | ' . trim(strip_tags($contenido)));
        return true;
    }

    $cifrado = strtolower(getenv('MAIL_SECURE') ?: 'tls');
    $remitente = getenv('MAIL_FROM') ?: $usuario;

    try {
        require_once __DIR__ . '/PHPMailer/src/Exception.php';
        require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
        require_once __DIR__ . '/PHPMailer/src/SMTP.php';

        $mail = new PHPMailer(true);
        $mail -> CharSet = 'UTF-8';
        $mail -> isSMTP();
        $mail -> Timeout = 10;
        $mail -> Host = $servidor;
        $mail -> Port = (int) (getenv('MAIL_PORT') ?: 587);
        $mail -> SMTPAuth = $usuario != '';
        $mail -> Username = $usuario;
        $mail -> Password = $contrasenna;
        $mail -> SMTPSecure = $cifrado == 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : ($cifrado == 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : '');
        $mail -> SMTPAutoTLS = $cifrado == 'tls';

        $mail -> setFrom($remitente, getenv('MAIL_FROM_NAME') ?: 'Lifty');
        $mail -> addAddress($destinatario);
        $mail -> isHTML(true);
        $mail -> Subject = $asunto;
        $mail -> Body = $contenido;

        $mail -> send();
        return true;
    }
    catch (Exception $exc) {
        RegistrarError($exc, 'EnviarCorreoElectronico');
        return false;
    }
}
