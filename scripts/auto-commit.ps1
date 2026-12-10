[CmdletBinding()]
param(
    [string]$Message = '',

    [Parameter(Mandatory = $true)]
    [string[]]$Paths,

    [switch]$DryRun,

    [switch]$SkipGitNexus,

    [switch]$NoPush
)

$ErrorActionPreference = 'Continue'
$root = Split-Path -Parent $PSScriptRoot
$rootPrefix = [IO.Path]::GetFullPath($root).TrimEnd('\') + '\'
$blockedPattern = '(^|/)(\.env($|\.)|vendor|node_modules|storage|backups|public/build|\.gitnexus|\.claude)(/|$)'

function Fail([string]$message) {
    throw $message
}

function Get-AutoCommitMessage([string[]]$Files, [string]$CustomMessage = '') {
    $fileList = @($Files | Where-Object { $_ -ne '' })
    $hasDocs = @($fileList | Where-Object { $_ -match '\.md$' }).Count -gt 0
    $hasScripts = @($fileList | Where-Object { $_ -match '^(scripts/|commit_auto\.bat$)' }).Count -gt 0
    $hasTests = @($fileList | Where-Object { $_ -match '^tests/' }).Count -gt 0
    $hasMigrations = @($fileList | Where-Object { $_ -match '^database/migrations/' }).Count -gt 0
    $hasApp = @($fileList | Where-Object { $_ -match '^(app/|resources/|routes/|config/|database/seeders/)' }).Count -gt 0
    $hasWeb = @($fileList | Where-Object { $_ -match '^resources/views/website/' }).Count -gt 0
    $hasTemplates = @($fileList | Where-Object { $_ -match '^resources/views/website/templates/' }).Count -gt 0
    $hasLayoutShell = @($fileList | Where-Object { $_ -match 'layout-shell' }).Count -gt 0
    $hasPhosphor = @($fileList | Where-Object { $_ -match '^public/phosphor/' }).Count -gt 0
    $hasProviderCredit = @($fileList | Where-Object { $_ -match 'provider-credit' }).Count -gt 0
    $hasHeadAssets = @($fileList | Where-Object { $_ -match 'head-assets' }).Count -gt 0
    $hasWebsiteSettings = @($fileList | Where-Object { $_ -match '^resources/views/website/settings\.blade\.php$' }).Count -gt 0
    $hasWebsiteController = @($fileList | Where-Object { $_ -match '^app/Http/Controllers/WebsiteController\.php$' }).Count -gt 0
    $hasWebsiteConfig = @($fileList | Where-Object { $_ -match '^(app/Services/WebBrandingService\.php|config/services\.php)$' }).Count -gt 0

    $autoSubject = if ($hasWeb -or $hasPhosphor -or $hasWebsiteController -or $hasWebsiteConfig) {
        if ($hasProviderCredit) {
            'feat(web): agregar crédito del proveedor en el pie'
        } elseif ($hasPhosphor -and ($hasTemplates -or $hasLayoutShell)) {
            'feat(web): layouts combinables e iconos Phosphor'
        } elseif ($hasPhosphor) {
            'feat(web): agregar iconos Phosphor (duotone)'
        } elseif ($hasLayoutShell) {
            'fix(web): ajustar layout y responsive'
        } elseif ($hasHeadAssets) {
            'fix(web): ajustar responsive y assets'
        } elseif ($hasWebsiteController -or $hasWebsiteConfig -or $hasWebsiteSettings) {
            'feat(web): actualizar configuración de la página web'
        } elseif ($hasTemplates) {
            'feat(web): actualizar plantillas de la página web'
        } else {
            'feat(web): actualizar página web'
        }
    } elseif ($hasDocs -and $hasScripts -and -not $hasApp -and -not $hasTests -and -not $hasMigrations) {
        'docs: actualizar documentación y automatización'
    } elseif ($hasDocs -and -not $hasApp -and -not $hasTests -and -not $hasMigrations) {
        'docs: actualizar documentación'
    } elseif ($hasTests -and -not $hasApp -and -not $hasMigrations) {
        'test: actualizar pruebas'
    } elseif ($hasMigrations -and -not $hasApp) {
        'feat(db): agregar o actualizar migraciones'
    } elseif ($hasScripts -and -not $hasApp -and -not $hasTests -and -not $hasMigrations) {
        'chore: actualizar automatización de commits'
    } elseif ($hasApp) {
        'feat: actualizar módulos del sistema'
    } else {
        'chore: actualizar archivos del proyecto'
    }

    $subject = if (-not [string]::IsNullOrWhiteSpace($CustomMessage)) {
        $CustomMessage.Trim()
    } else {
        $autoSubject
    }

    $descriptions = @()
    if ($hasTemplates) { $descriptions += '- Se actualizan las plantillas de la página web.' }
    if ($hasLayoutShell) { $descriptions += '- Se ajustan los layouts combinables y su comportamiento responsive.' }
    if ($hasPhosphor) { $descriptions += '- Se agregan iconos Phosphor (duotone) y se reemplazan los de Font Awesome.' }
    if ($hasProviderCredit) { $descriptions += '- Se agrega el crédito del proveedor en el pie de página.' }
    if ($hasHeadAssets) { $descriptions += '- Se ajustan assets y el comportamiento responsive.' }
    if ($hasWebsiteController -or $hasWebsiteConfig -or $hasWebsiteSettings) { $descriptions += '- Se actualiza la configuración/branding de la página web.' }
    if ($hasMigrations) { $descriptions += '- Se agregan o actualizan migraciones de base de datos.' }
    if ($hasTests) { $descriptions += '- Se actualizan las pruebas.' }
    if ($hasDocs) { $descriptions += '- Se actualiza la documentación.' }
    if ($hasScripts) { $descriptions += '- Se actualiza la automatización de commits.' }
    if ($descriptions.Count -eq 0) { $descriptions += '- Se actualizan los archivos indicados.' }

    $detail = ($fileList | Select-Object -First 12 | ForEach-Object { "- $_" }) -join [Environment]::NewLine
    $summary = 'Descripción de cambios:' + [Environment]::NewLine + ($descriptions -join [Environment]::NewLine) + [Environment]::NewLine + [Environment]::NewLine

    return $subject + [Environment]::NewLine + [Environment]::NewLine + $summary + 'Archivos:' + [Environment]::NewLine + $detail
}

Push-Location $root
try {
    if (-not (Test-Path -LiteralPath (Join-Path $root '.git'))) {
        Fail 'No se encontró un repositorio Git.'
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

    & git diff --check 2>$null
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
        Write-Host 'Mensaje de commit previsto:' -ForegroundColor Cyan
        Write-Host (Get-AutoCommitMessage $normalizedPaths $Message)
        Write-Host 'Simulación completada. No se modificó el índice ni se creó commit.' -ForegroundColor Yellow
        return
    }

    & git add -- @normalizedPaths 2>$null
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

    $finalMessage = Get-AutoCommitMessage $stagedFiles $Message

    Write-Host 'Mensaje de commit:' -ForegroundColor Cyan
    Write-Host $finalMessage

    $messageFile = Join-Path $env:TEMP ('auto-commit-' + [guid]::NewGuid().ToString() + '.txt')

    try {
        [IO.File]::WriteAllText($messageFile, $finalMessage, [Text.UTF8Encoding]::new($false))
        & git commit -F $messageFile 2>$null
        if ($LASTEXITCODE -ne 0) {
            Fail 'Git rechazó el commit.'
        }
    } finally {
        Remove-Item -LiteralPath $messageFile -Force -ErrorAction SilentlyContinue
    }

    Write-Host 'Commit creado correctamente.' -ForegroundColor Green

    if (-not $NoPush) {
        $branch = (& git rev-parse --abbrev-ref HEAD).Trim()
        if ([string]::IsNullOrWhiteSpace($branch)) {
            Fail 'No se pudo determinar la rama actual para hacer push.'
        }

        & git rev-parse --abbrev-ref --symbolic-full-name '@{u}' 2>$null | Out-Null
        if ($LASTEXITCODE -eq 0) {
            Write-Host "Haciendo push de $branch..." -ForegroundColor Cyan
            & git push
        } else {
            Write-Host "Configurando upstream y haciendo push de $branch..." -ForegroundColor Cyan
            & git push -u origin $branch
        }

        if ($LASTEXITCODE -ne 0) {
            Fail 'Git rechazó el push.'
        }

        Write-Host 'Push completado correctamente.' -ForegroundColor Green
    }

    & git status --short
} finally {
    Pop-Location
}
