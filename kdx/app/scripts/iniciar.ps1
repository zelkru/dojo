# Lo ejecuta iniciar.cmd (doble clic). Inicia TechnoCR contra una base Oracle en la nube.
# Sin preguntas: usa el wallet que este en esta carpeta, la conexion _tp y la clave de demostracion.
# Todo se puede cambiar en el archivo .env (en la carpeta app) o con parametros.
param(
    [string] $Wallet,
    [string] $Alias,
    [string] $Clave,
    [int] $Puerto = 0
)
$ErrorActionPreference = 'Stop'
$App = Split-Path -Parent $PSScriptRoot   # carpeta app (este script vive en app\scripts)
Set-Location -LiteralPath $App

try {
    # .env opcional: DB_WALLET, DB_ALIAS, DB_PASSWORD, PORT
    $cfg = @{}
    if (Test-Path '.env') {
        foreach ($linea in Get-Content '.env') {
            if ($linea -match '^\s*([A-Z_]+)\s*=\s*(.*?)\s*$' -and -not $linea.TrimStart().StartsWith('#')) { $cfg[$Matches[1]] = $Matches[2].Trim('"') }
        }
    }
    if (-not $Wallet) { $Wallet = $cfg['DB_WALLET'] }
    if (-not $Alias) { $Alias = $cfg['DB_ALIAS'] }
    if (-not $PSBoundParameters.ContainsKey('Clave')) { $Clave = $cfg['DB_PASSWORD'] }
    if (-not $Clave) { $Clave = 'Techno#2026C' }   # TECHNO_APP del script 01 (solo demostracion)
    if (-not $Puerto) { $Puerto = if ($cfg['PORT']) { [int]$cfg['PORT'] } else { 8080 } }

    # 1. Java 25
    $salida = (cmd /c "java -version 2>&1") -join ' '
    if ($salida -notmatch 'version "(\d+)') { throw 'No se encontro Java. Instale Java 25 (https://adoptium.net) y vuelva a abrir este archivo.' }
    if ([int]$Matches[1] -lt 25) { throw "Se necesita Java 25 o superior y este equipo tiene Java $($Matches[1]). Instale Java 25 (https://adoptium.net)." }

    # 2. Wallet: el indicado, o el que este en esta carpeta (o en la de arriba)
    if (-not $Wallet) {
        $Wallet = @(Get-ChildItem -LiteralPath $App, (Split-Path $App) -ErrorAction SilentlyContinue |
            Where-Object { $_.Name -like '*wallet*' -and ($_.Extension -eq '.zip' -or $_.PSIsContainer) } |
            Select-Object -First 1 -ExpandProperty FullName)[0]
    }
    if (-not $Wallet) {
        Write-Host 'No encontre el wallet de Oracle. Copie el .zip del wallet en esta carpeta (app) y abra este archivo otra vez,'
        Write-Host 'o arrastre aqui el .zip (o su carpeta) y presione Enter.'
        $Wallet = Read-Host 'Wallet'
    }
    $Wallet = $Wallet.Trim().Trim('"')
    if (-not (Test-Path -LiteralPath $Wallet)) { throw "No existe: $Wallet" }
    if ($Wallet -like '*.zip') {
        $destino = Join-Path $env:TEMP 'technocr-wallet'
        if (Test-Path $destino) { Remove-Item $destino -Recurse -Force }
        Expand-Archive -LiteralPath $Wallet -DestinationPath $destino -Force
        $Wallet = $destino
    }
    $tns = Get-ChildItem -LiteralPath $Wallet -Filter tnsnames.ora -Recurse | Select-Object -First 1
    if (-not $tns) { throw "En '$Wallet' no hay tnsnames.ora: no parece un wallet de Oracle." }
    $Wallet = $tns.DirectoryName

    # 3. Conexion: la terminada en _tp (transacciones), si no se indica otra
    if (-not $Alias) {
        $nombres = @(Select-String -Path $tns.FullName -Pattern '^\s*([A-Za-z0-9_\-]+)\s*=' | ForEach-Object { $_.Matches[0].Groups[1].Value })
        $Alias = @($nombres | Where-Object { $_ -like '*_tp' } | Select-Object -First 1) + $nombres | Where-Object { $_ } | Select-Object -First 1
        if (-not $Alias) { throw 'No se encontro ninguna conexion en tnsnames.ora.' }
    }
    Write-Host "Wallet: $Wallet"
    Write-Host "Conexion: $Alias"

    # 4. Aplicacion empaquetada (si no esta, se compila una vez)
    $jar = @('technocr.jar', 'target\technocr.jar') | Where-Object { Test-Path $_ } | Select-Object -First 1
    if (-not $jar) {
        Write-Host 'Compilando la aplicacion (solo la primera vez, necesita internet)...'
        & .\mvnw.cmd -q -DskipTests package
        if ($LASTEXITCODE -ne 0) { throw 'No se pudo compilar la aplicacion.' }
        $jar = 'target\technocr.jar'
    }

    $env:DB_URL = "jdbc:oracle:thin:@${Alias}?TNS_ADMIN=$($Wallet.Replace('\','/'))"
    $env:DB_USER = 'TECHNO_APP'
    $env:DB_PASSWORD = $Clave
    $env:PORT = $Puerto
    Write-Host ''
    Write-Host 'Iniciando TechnoCR... (el navegador se abre solo cuando este lista)'
    $java = Start-Process -FilePath 'java' -ArgumentList @('-jar', "`"$jar`"") -NoNewWindow -PassThru

    for ($i = 0; $i -lt 120 -and -not $java.HasExited; $i++) {
        Start-Sleep -Milliseconds 750
        try {
            $c = New-Object Net.Sockets.TcpClient
            $c.Connect('127.0.0.1', $Puerto); $c.Close()
            Start-Process "http://127.0.0.1:$Puerto"
            Write-Host ''
            Write-Host "Lista en http://127.0.0.1:$Puerto  (usuarios de prueba en docs\LEEME.md)." -ForegroundColor Green
            Write-Host 'Si al ingresar dice "no hay conexion con la base de datos": revise que los scripts 01 a 04 esten ejecutados y la clave de TECHNO_APP (.env).'
            Write-Host 'Para terminar, cierre esta ventana.'
            break
        } catch { }
    }
    $java.WaitForExit()
}
catch {
    Write-Host ''
    Write-Host $_.Exception.Message -ForegroundColor Red
}
finally {
    Remove-Item Env:DB_PASSWORD -ErrorAction SilentlyContinue
}
