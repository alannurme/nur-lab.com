<#
.SYNOPSIS
    Builds the Device Care (Mobile Tracker) Android APK locally and copies it to public/downloads/mobile-tracker.apk.

.DESCRIPTION
    This script runs on your local machine only. It temporarily patches
    mobile-tracker-app/app/src/main/java/com/devicecare/app/TrackerConfig.java
    with the Base URL and Enroll Key you pass, runs Gradle assembleDebug, then
    restores TrackerConfig.java to its original values.

.EXAMPLE
    powershell -NoProfile -ExecutionPolicy Bypass -File build-apk.ps1
    powershell -NoProfile -ExecutionPolicy Bypass -File build-apk.ps1 -BaseUrl "https://nur-lab.com" -EnrollKey "DCARE-2026-K7M4X9"
#>
param(
    [string]$BaseUrl = "https://nur-lab.com",
    [string]$EnrollKey = "DCARE-2026-K7M4X9",
    [string]$OutputApk = "public\downloads\mobile-tracker.apk"
)

$ErrorActionPreference = "Stop"

$Root = Split-Path -Parent $MyInvocation.MyCommand.Path
$AppDir = Join-Path $Root "mobile-tracker-app"
$ConfigPath = Join-Path $AppDir "app\src\main\java\com\devicecare\app\TrackerConfig.java"
$ApkSrc = Join-Path $AppDir "app\build\outputs\apk\debug\app-debug.apk"
$OutPath = if ([System.IO.Path]::IsPathRooted($OutputApk)) { $OutputApk } else { Join-Path $Root $OutputApk }

if (-not (Test-Path $AppDir)) {
    Write-Error "Android project folder not found: $AppDir"
    exit 1
}
if (-not (Test-Path $ConfigPath)) {
    Write-Error "TrackerConfig.java not found: $ConfigPath"
    exit 1
}

$BaseUrl = $BaseUrl.Trim().TrimEnd('/')
if ($BaseUrl -notmatch '^https?://[^\s]+$') {
    Write-Error "BaseUrl must start with http:// or https:// (got: $BaseUrl)"
    exit 1
}
if ($EnrollKey -notmatch '^[A-Za-z0-9._\-]+$') {
    Write-Error "EnrollKey may only contain letters, digits, dot, dash and underscore."
    exit 1
}

# ---- Locate JDK 17 ----
function Find-JavaHome {
    $candidates = @()
    if ($env:JAVA_HOME) { $candidates += $env:JAVA_HOME }
    $candidates += @(
        "C:\Program Files\Microsoft\jdk-17.0.21.102-hotspot",
        "C:\Program Files\Android\Android Studio\jbr"
    )
    $candidates += (Get-ChildItem "C:\Program Files\Microsoft" -Directory -Filter "jdk-17*" -ErrorAction SilentlyContinue | ForEach-Object { $_.FullName })
    $candidates += (Get-ChildItem "C:\Program Files\Java" -Directory -Filter "jdk-17*" -ErrorAction SilentlyContinue | ForEach-Object { $_.FullName })
    $candidates += (Get-ChildItem "C:\Program Files\Eclipse Adoptium" -Directory -Filter "jdk-17*" -ErrorAction SilentlyContinue | ForEach-Object { $_.FullName })
    foreach ($c in $candidates) {
        if ($c -and (Test-Path (Join-Path $c "bin\java.exe"))) { return $c }
    }
    return $null
}

# ---- Locate Android SDK ----
function Find-AndroidSdk {
    $candidates = @()
    if ($env:ANDROID_HOME) { $candidates += $env:ANDROID_HOME }
    if ($env:ANDROID_SDK_ROOT) { $candidates += $env:ANDROID_SDK_ROOT }
    $localProps = Join-Path $AppDir "local.properties"
    if (Test-Path $localProps) {
        foreach ($line in Get-Content $localProps) {
            if ($line -match '^\s*sdk\.dir\s*=\s*(.+)$') {
                $val = $Matches[1].Trim()
                $val = $val -replace '\\\\', '\' -replace '\\:', ':'
                $candidates += $val
            }
        }
    }
    if ($env:LOCALAPPDATA) { $candidates += (Join-Path $env:LOCALAPPDATA "Android\Sdk") }
    foreach ($c in $candidates) {
        if ($c -and (Test-Path $c)) { return $c }
    }
    return $null
}

$javaHome = Find-JavaHome
if (-not $javaHome) {
    Write-Error "JDK 17 not found. Set JAVA_HOME to a JDK 17 installation and run again."
    exit 1
}
$androidSdk = Find-AndroidSdk
if (-not $androidSdk) {
    Write-Error "Android SDK not found. Set ANDROID_HOME or sdk.dir in mobile-tracker-app\local.properties."
    exit 1
}

Write-Host "== Device Care APK local build ==" -ForegroundColor Cyan
Write-Host "Base URL   : $BaseUrl"
Write-Host "Enroll Key : $EnrollKey"
Write-Host "JAVA_HOME  : $javaHome"
Write-Host "ANDROID_SDK: $androidSdk"
Write-Host ""

$utf8NoBom = New-Object System.Text.UTF8Encoding($false)
$originalConfig = [System.IO.File]::ReadAllText($ConfigPath)
$patched = $originalConfig

function Encode-Config([string]$Plain, [int]$Key) {
    $bytes = [System.Text.Encoding]::UTF8.GetBytes($Plain)
    for ($i = 0; $i -lt $bytes.Length; $i++) {
        $bytes[$i] = [byte](($bytes[$i] -bxor $Key) -bxor (($i * 7) -band 0xFF))
    }
    return [Convert]::ToBase64String($bytes)
}

$encUrl = Encode-Config $BaseUrl 0x5A
$encKey = Encode-Config $EnrollKey 0x3C
$patched = [regex]::Replace($patched, '_U\s*=\s*d\("[^"]*",\s*0x5A\)', ('_U = d("' + $encUrl + '", 0x5A)'))
$patched = [regex]::Replace($patched, '_K\s*=\s*d\("[^"]*",\s*0x3C\)', ('_K = d("' + $encKey + '", 0x3C)'))

if ($patched -eq $originalConfig) {
    Write-Warning "TrackerConfig.java values were not changed (they may already match)."
}

$exitCode = 1
try {
    [System.IO.File]::WriteAllText($ConfigPath, $patched, $utf8NoBom)

    $env:JAVA_HOME = $javaHome
    $env:ANDROID_HOME = $androidSdk
    $env:ANDROID_SDK_ROOT = $androidSdk
    $env:Path = (Join-Path $javaHome "bin") + ";" + $env:Path

    Push-Location $AppDir
    try {
        Write-Host "Running: gradlew.bat assembleDebug --no-daemon --console=plain" -ForegroundColor Cyan
        & cmd.exe /c "gradlew.bat assembleDebug --no-daemon --console=plain"
        $exitCode = $LASTEXITCODE
    } finally {
        Pop-Location
    }
} finally {
    # Always restore the original TrackerConfig.java (keeps the repo on the default live values).
    [System.IO.File]::WriteAllText($ConfigPath, $originalConfig, $utf8NoBom)
}

if ($exitCode -ne 0) {
    Write-Host ""
    Write-Error "Gradle build failed with exit code $exitCode. TrackerConfig.java was restored."
    exit $exitCode
}

if (-not (Test-Path $ApkSrc)) {
    Write-Error "Build finished but APK was not found at: $ApkSrc"
    exit 1
}

$outDir = Split-Path -Parent $OutPath
if (-not (Test-Path $outDir)) {
    New-Item -ItemType Directory -Path $outDir -Force | Out-Null
}
Copy-Item -Path $ApkSrc -Destination $OutPath -Force
$size = (Get-Item $OutPath).Length

Write-Host ""
Write-Host "APK built successfully:" -ForegroundColor Green
Write-Host "  Source : $ApkSrc"
Write-Host "  Output : $OutPath ($size bytes)"
Write-Host "TrackerConfig.java was restored to its original values."
exit 0
