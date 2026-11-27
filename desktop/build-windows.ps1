param(
    [Parameter(Mandatory = $true)]
    [string]$PhpZip,
    [string]$Output = 'dist/GestaoEstoque-Windows-x64.zip'
)

$ErrorActionPreference = 'Stop'
$source = Split-Path -Parent $PSScriptRoot
$phpArchive = (Resolve-Path -LiteralPath $PhpZip).Path
$outputFile = $ExecutionContext.SessionState.Path.GetUnresolvedProviderPathFromPSPath($Output)
$staging = Join-Path ([System.IO.Path]::GetTempPath()) ('gestao-estoque-' + [guid]::NewGuid())
$bundle = Join-Path $staging 'GestaoEstoque'
$app = Join-Path $bundle 'app'
$runtime = Join-Path $bundle 'php'

try {
    New-Item -ItemType Directory -Path $app, $runtime | Out-Null
    Expand-Archive -LiteralPath $phpArchive -DestinationPath $runtime
    if (!(Test-Path (Join-Path $runtime 'php.exe'))) {
        throw 'Use o ZIP oficial do PHP 8.4 x64 NTS.'
    }
    $ini = Join-Path $runtime 'php.ini'
    $extensionDir = Join-Path $runtime 'ext'
    # Keep the packaged configuration relocatable.
    Copy-Item (Join-Path $PSScriptRoot 'windows-php.ini') $ini
    $caBundle = Join-Path $runtime 'cacert.pem'
    Invoke-WebRequest -UseBasicParsing -Uri 'https://curl.se/ca/cacert.pem' -OutFile $caBundle

    Push-Location $source
    try {
        & npm.cmd ci
        if ($LASTEXITCODE -ne 0) { throw 'Falha em npm ci.' }
        & npm.cmd run build
        if ($LASTEXITCODE -ne 0) { throw 'Falha ao compilar os arquivos web.' }
    } finally {
        Pop-Location
    }

    foreach ($path in @('app', 'bootstrap', 'config', 'resources', 'routes', 'artisan', 'composer.json', 'composer.lock')) {
        Copy-Item -LiteralPath (Join-Path $source $path) -Destination $app -Recurse
    }
    New-Item -ItemType Directory -Path (Join-Path $app 'database') | Out-Null
    Copy-Item -LiteralPath (Join-Path $source 'database\migrations') -Destination (Join-Path $app 'database') -Recurse
    Remove-Item (Join-Path $app 'bootstrap\cache\*.php') -Force -ErrorAction SilentlyContinue

    New-Item -ItemType Directory -Path (Join-Path $app 'public'), (Join-Path $app 'desktop') | Out-Null
    foreach ($path in @('index.php', 'favicon.ico', 'build')) {
        Copy-Item -LiteralPath (Join-Path $source "public\$path") -Destination (Join-Path $app 'public') -Recurse
    }
    foreach ($path in @('local.env', 'router.php', 'start.php')) {
        Copy-Item -LiteralPath (Join-Path $PSScriptRoot $path) -Destination (Join-Path $app 'desktop')
    }
    Copy-Item (Join-Path $source 'README.md') (Join-Path $bundle 'LEIA-ME.md')

    Push-Location $app
    $previousPath = $env:Path
    try {
        $env:Path = "$runtime;$previousPath"
        # Composer runs against the included PHP. The override also applies to its child PHP processes.
        $buildIni = Join-Path $staging 'php.ini'
        $buildConfig = (Get-Content -Raw $ini).Replace('extension_dir="ext"', ('extension_dir="' + $extensionDir + '"'))
        $buildConfig += "`nopenssl.cafile=`"$caBundle`"`ncurl.cainfo=`"$caBundle`"`n"
        [System.IO.File]::WriteAllText($buildIni, $buildConfig, [System.Text.UTF8Encoding]::new($false))
        $previousPhpIni = $env:PHPRC
        $env:PHPRC = $buildIni
        try {
            & composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts --no-plugins
            if ($LASTEXITCODE -ne 0) { throw 'Falha ao instalar as dependências PHP.' }
        } finally {
            $env:PHPRC = $previousPhpIni
        }
    } finally {
        $env:Path = $previousPath
        Pop-Location
    }

    $launcher = Join-Path $bundle 'GestaoEstoque.exe'
    Add-Type -Path (Join-Path $PSScriptRoot 'GestaoEstoque.cs') -OutputAssembly $launcher -OutputType ConsoleApplication
    New-Item -ItemType Directory -Path (Split-Path -Parent $outputFile) -Force | Out-Null
    Compress-Archive -LiteralPath $bundle -DestinationPath $outputFile -Force
    Write-Host "Pacote criado em $outputFile"
} finally {
    Remove-Item -LiteralPath $staging -Recurse -Force
}
