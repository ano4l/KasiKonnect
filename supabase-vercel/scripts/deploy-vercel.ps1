param(
  [string]$Project = "",
  [string]$Scope = "",
  [string]$Token = "",
  [switch]$Preview,
  [switch]$SkipVerify
)

$ErrorActionPreference = "Stop"

$repoRoot = Resolve-Path (Join-Path $PSScriptRoot "..\..")
$vercelProjectFile = Join-Path $repoRoot ".vercel\project.json"

function Load-EnvFile($path) {
  if (-not (Test-Path $path)) { return }

  foreach ($line in Get-Content $path) {
    $trimmed = $line.Trim()
    if (-not $trimmed -or $trimmed.StartsWith("#")) { continue }

    $index = $trimmed.IndexOf("=")
    if ($index -lt 1) { continue }

    $name = $trimmed.Substring(0, $index).Trim()
    $value = $trimmed.Substring($index + 1).Trim()
    if (($value.StartsWith('"') -and $value.EndsWith('"')) -or ($value.StartsWith("'") -and $value.EndsWith("'"))) {
      $value = $value.Substring(1, $value.Length - 2)
    }

    if (-not [Environment]::GetEnvironmentVariable($name)) {
      [Environment]::SetEnvironmentVariable($name, $value, "Process")
    }
  }
}

function Get-ToolPath($name) {
  $cmd = Get-Command "$name.cmd" -ErrorAction SilentlyContinue
  if ($cmd) { return $cmd.Source }

  $exe = Get-Command "$name.exe" -ErrorAction SilentlyContinue
  if ($exe) { return $exe.Source }

  $plain = Get-Command $name -ErrorAction SilentlyContinue
  if ($plain) { return $plain.Source }

  throw "$name is required. Install it first, then rerun this script."
}

function Invoke-Tool($label, $tool, [string[]]$arguments) {
  Write-Host $label
  & $tool @arguments
  if ($LASTEXITCODE -ne 0) {
    throw "$label failed with exit code $LASTEXITCODE."
  }
}

function First-EnvValue([string[]]$names) {
  foreach ($name in $names) {
    $value = [Environment]::GetEnvironmentVariable($name)
    if (-not [string]::IsNullOrWhiteSpace($value)) {
      return $value
    }
  }
  return ""
}

Push-Location $repoRoot
try {
  Load-EnvFile (Join-Path $repoRoot ".env.local")
  Load-EnvFile (Join-Path $repoRoot ".env")

  $npm = Get-ToolPath "npm"
  $vercel = Get-ToolPath "vercel"

  if (-not $Project -and -not (Test-Path $vercelProjectFile)) {
    throw "This checkout is not linked to Vercel. Run `cmd /c vercel link --yes` first, or rerun with -Project <project-name-or-id> and optionally -Scope <team-or-user>."
  }

  $required = @(
    "NEXT_PUBLIC_SUPABASE_URL",
    "NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY"
  )
  $missing = @()
  foreach ($name in $required) {
    if (-not (First-EnvValue @($name))) { $missing += $name }
  }
  if ($missing.Count) {
    throw "Missing Vercel build variables: $($missing -join ', '). Add them to .env.local, the shell, or the Vercel project."
  }

  if (-not $SkipVerify) {
    Invoke-Tool "Running strict local verification before Vercel deployment..." $npm @("run", "verify:strict-browser")
  }

  $deployArgs = @("deploy", ".", "--yes", "--no-color")
  if (-not $Preview) { $deployArgs += "--prod" }
  if ($Project) { $deployArgs += @("--project", $Project) }
  if ($Scope) { $deployArgs += @("--scope", $Scope) }
  if ($Token) { $deployArgs += @("--token", $Token) }

  $buildEnvNames = @(
    "NEXT_PUBLIC_SUPABASE_URL",
    "NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY",
    "SUPABASE_URL",
    "SUPABASE_ANON_KEY",
    "APP_BASE_URL",
    "SUPABASE_OAUTH_PROVIDERS",
    "SNAPSCAN_MERCHANT_ID",
    "SNAPSCAN_PAYMENT_URL",
    "EFT_BANK_NAME",
    "EFT_ACCOUNT_NUMBER",
    "EFT_ACCOUNT_HOLDER",
    "EFT_REFERENCE_PREFIX"
  )

  foreach ($name in $buildEnvNames) {
    $value = [Environment]::GetEnvironmentVariable($name)
    if (-not [string]::IsNullOrWhiteSpace($value)) {
      $deployArgs += @("--build-env", "$name=$value")
    }
  }

  Invoke-Tool "Deploying to Vercel..." $vercel $deployArgs
} finally {
  Pop-Location
}
