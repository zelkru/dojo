<?php

function Conectar()
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    // Valores por defecto para XAMPP; en Docker se definen en docker-compose.yml
    $servidor  = getenv('DB_HOST') ?: '127.0.0.1';
    $puerto    = (int) (getenv('DB_PORT') ?: 3307);
    $usuario   = getenv('DB_USER') ?: 'root';
    $clave     = getenv('DB_PASS') ?: '';
    $baseDatos = getenv('DB_NAME') ?: 'bnpl';

    $context = new mysqli($servidor, $usuario, $clave, $baseDatos, $puerto);
    $context -> set_charset('utf8mb4');
    return $context;
}

function Cerrar($context)
{
    $context -> close();
}

function RegistrarError($exc, $accion)
{
    error_log($accion . ': ' . $exc -> getMessage());
}
