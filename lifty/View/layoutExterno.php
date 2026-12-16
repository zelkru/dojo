<?php

// Carga los estilos de las pantallas de acceso y registro
function IncludeCSS($titulo = 'Lifty - Suplementos deportivos')
{
    echo '
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>' . htmlspecialchars($titulo) . '</title>
            <link rel="icon" type="image/svg+xml" href="../assets/img/favicon.svg">

            <link rel="preconnect" href="https://fonts.googleapis.com">
            <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
            <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Big+Shoulders+Display:wght@700;800;900&family=Manrope:wght@400;500;600;700;800&display=swap">
            <link rel="stylesheet" href="../assets/libs/plantilla/css/main.css">
            <link rel="stylesheet" href="../assets/css/lifty.css?v=' . filemtime(__DIR__ . '/assets/css/lifty.css') . '">
            <link rel="stylesheet" href="../assets/css/acceso.css?v=' . filemtime(__DIR__ . '/assets/css/acceso.css') . '">
        </head>
    ';
}

function MostrarLogo()
{
    echo '<a href="../Catalogo/catalog.php" class="auth-logo">LIFTY<span>.</span></a>';
}

// Dibuja las franjas de palabras que se mueven de fondo en las pantallas de acceso
function MostrarArteAuth()
{
    $filas = [
        ['Rinde más', 'Recupera mejor', 'Repite'],
        ['Proteína', 'Creatina', 'Pre entreno', 'Aminoácidos'],
        ['Fuerza', 'Disciplina', 'Constancia', 'Energía'],
        ['Suplementos', 'Ropa deportiva', 'Snacks', 'Accesorios'],
        ['Entrena', 'Recupera', 'Repite', 'Supera'],
        ['Resistencia', 'Masa', 'Potencia', 'Ritmo'],
        ['Hidrátate', 'Descansa', 'Progresa', 'Rinde'],
    ];
    $estilos = ['solido', 'contorno', 'ember', 'contorno', 'solido', 'ember', 'contorno'];

    echo '<div class="auth-filas" aria-hidden="true">';
    // Por cada fila repite sus palabras para llenar todo el ancho, con velocidad y estilo distintos
    foreach ($filas as $posicion => $palabras) {
        $contenido = '';
        for ($repeticion = 0; $repeticion < 4; $repeticion++) {
            foreach ($palabras as $palabra) {
                $contenido .= '<span>' . htmlspecialchars($palabra) . '</span><b>/</b>';
            }
        }
        echo '<div class="auth-fila ' . $estilos[$posicion] . ($posicion % 2 ? ' inv' : '') . '" style="--v:' . (34 + $posicion * 6) . 's"><div class="pista">' . $contenido . '</div></div>';
    }
    echo '</div>';
}

// Carga jQuery y las validaciones de los formularios de acceso
function IncludeJS()
{
    echo '
        <script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.21.0/dist/jquery.validate.min.js"></script>
        <script src="../assets/js/validacion.js"></script>
        <script src="../assets/js/general.js"></script>
        <script type="module" src="../assets/libs/plantilla/js/main.js"></script>
    ';
}
