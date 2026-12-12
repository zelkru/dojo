<?php

function Conectar()
{
    // Los valores por defecto son para XAMPP. Docker los cambia con variables de entorno.
    $servidor = getenv('DB_HOST') ?: '127.0.0.1:3307';
    $contrasenna = getenv('DB_PASSWORD') ?: '';

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $context = new mysqli($servidor, "root", $contrasenna, "casa");
    $context -> set_charset("utf8mb4");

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
