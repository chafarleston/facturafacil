[CmdletBinding()]
param(
    [Parameter(Mandatory = $true)]
    [string]$Message,

    [Parameter(Mandatory = $true)]
    [string[]]$Paths,

    [switch]$DryRun,

    [switch]$SkipGitNexus
)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$rootPrefix = [IO.Path]::GetFullPath($root).TrimEnd('\') + '\'
$blockedPattern = '(^|/)(\.env($|\.)|vendor|node_modules|storage|backups|public/build|\.gitnexus|\.claude)(/|$)'

function Fail([string]$message) {
    throw $message
}

Push-Location $root
try {
    if (-not (Test-Path -LiteralPath (Join-Path $root '.git'))) {
        Fail 'No se encontró un repositorio Git.'
    }

    if ([string]::IsNullOrWhiteSpace($Message)) {
        Fail 'El mensaje de commit es obligatorio.'
    }

    $normalizedPaths = @()
    $pathList = @()

    foreach ($rawPath in $Paths) {
        $pathList += ($rawPath -split ',') | ForEach-Object { $_.Trim() } | Where-Object { $_ -ne '' }
    }

    foreach ($rawPath in $pathList) {
        $fullPath = [IO.Path]::GetFullPath((Join-Path $root $rawPath))

        if (-not $fullPath.StartsWith($rootPrefix, [StringComparison]::OrdinalIgnoreCase)) {
            Fail "Ruta fuera del proyecto: $rawPath"
        }

        $relativePath = $fullPath.Substring($rootPrefix.Length).Replace('\', '/')

        if ([string]::IsNullOrWhiteSpace($relativePath)) {
            Fail 'No se puede commitear la raíz completa del proyecto.'
        }

        if ($relativePath -match $blockedPattern) {
            Fail "Ruta bloqueada por seguridad: $relativePath"
        }

        if (Test-Path -LiteralPath $fullPath) {
            & git check-ignore -q -- $relativePath
            if ($LASTEXITCODE -eq 0) {
                Fail "La ruta está ignorada por Git: $relativePath"
            }
        }

        $normalizedPaths += $relativePath
    }

    $normalizedPaths = @($normalizedPaths | Select-Object -Unique)

    Write-Host 'Archivos previstos:' -ForegroundColor Cyan
    $normalizedPaths | ForEach-Object { Write-Host "  - $_" }

    & git status --short
    if ($LASTEXITCODE -ne 0) {
        Fail 'No se pudo consultar git status.'
    }

    & git diff --check
    if ($LASTEXITCODE -ne 0) {
        Fail 'git diff --check encontró errores de espacios o conflicto.'
    }

    $alreadyStaged = @(& git diff --cached --name-only)
    if ($LASTEXITCODE -ne 0) {
        Fail 'No se pudo verificar el área preparada existente.'
    }

    $unexpectedStaged = @($alreadyStaged | Where-Object { $normalizedPaths -notcontains $_ })
    if ($unexpectedStaged.Count -gt 0) {
        Fail 'Hay archivos preparados fuera de las rutas indicadas. Revise o limpie el staging antes de continuar.'
    }

    $phpFiles = @($normalizedPaths | Where-Object { $_ -match '\.php$' -and (Test-Path -LiteralPath (Join-Path $root $_)) })

    foreach ($phpFile in $phpFiles) {
        Write-Host "Validando PHP: $phpFile"
        & php -l (Join-Path $root $phpFile)
        if ($LASTEXITCODE -ne 0) {
            Fail "Error de sintaxis PHP: $phpFile"
        }
    }

    if (-not $SkipGitNexus) {
        $gitNexus = Join-Path $root '.gitnexus\run.cjs'
        if (-not (Test-Path -LiteralPath $gitNexus)) {
            Fail 'GitNexus no está disponible. Use -SkipGitNexus solo si ya revisó el alcance.'
        }

        Write-Host 'Revisando alcance con GitNexus...' -ForegroundColor Cyan
        & node $gitNexus detect-changes --repo facturafacil
        if ($LASTEXITCODE -ne 0) {
            Fail 'GitNexus detect-changes falló. No se realizó el commit.'
        }
    }

    if ($DryRun) {
        Write-Host 'Simulación completada. No se modificó el índice ni se creó commit.' -ForegroundColor Yellow
        return
    }

    & git add -- @normalizedPaths
    if ($LASTEXITCODE -ne 0) {
        Fail 'No se pudieron preparar los archivos.'
    }

    $stagedFiles = @(& git diff --cached --name-only)
    if ($LASTEXITCODE -ne 0) {
        Fail 'No se pudo verificar el área preparada.'
    }

    if ($stagedFiles.Count -eq 0) {
        Fail 'No hay cambios preparados para commit.'
    }

    Write-Host 'Archivos preparados:' -ForegroundColor Cyan
    $stagedFiles | ForEach-Object { Write-Host "  - $_" }

    & git commit -m $Message
    if ($LASTEXITCODE -ne 0) {
        Fail 'Git rechazó el commit.'
    }

    Write-Host 'Commit creado correctamente.' -ForegroundColor Green
    & git status --short
} finally {
    Pop-Location
}
