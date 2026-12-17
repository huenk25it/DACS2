param(
    [string] $Php = 'php',
    [string] $DriverDirectory,
    [ValidateRange(1024, 65535)] [int] $Port = 8000
)

$ErrorActionPreference = 'Stop'
$project = Split-Path -Parent $PSScriptRoot
$arguments = @()
if (!(& $Php -m | Select-String '^zip$')) {
    $arguments += '-d', 'extension=zip'
}
if ($DriverDirectory) {
    $drivers = (Resolve-Path -LiteralPath $DriverDirectory).Path.Replace('\', '/')
    foreach ($file in 'php_pdo_sqlsrv.dll', 'php_sqlsrv.dll') {
        if (!(Test-Path -LiteralPath "$drivers/$file" -PathType Leaf)) {
            throw "Missing SQL Server driver $file in $drivers."
        }
        $arguments += '-d', "extension=$drivers/$file"
    }
}

Push-Location -LiteralPath $project
try {
    & $Php @arguments -S "127.0.0.1:$Port" -t public
    exit $LASTEXITCODE
} finally {
    Pop-Location
}
