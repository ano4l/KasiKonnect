param(
  [string]$ProjectRef = "zmvpuylbcxefrdjxxbvh",
  [switch]$SkipSecrets,
  [switch]$SkipFunction,
  [switch]$SkipVerify
)

$ErrorActionPreference = "Stop"

$repoRoot = Resolve-Path (Join-Path $PSScriptRoot "..\..")
$appRoot = Resolve-Path (Join-Path $PSScriptRoot "..")
$supabaseRoot = Join-Path $appRoot "supabase"
$tempSecrets = Join-Path $supabaseRoot ".deploy-secrets.env"

function Get-ToolPath($name) {
  $localCmd = Join-Path $repoRoot "node_modules\.bin\$name.cmd"
  if (Test-Path $localCmd) { return $localCmd }

  $cmd = Get-Command "$name.cmd" -ErrorAction SilentlyContinue
  if ($cmd) { return $cmd.Source }

  $exe = Get-Command "$name.exe" -ErrorAction SilentlyContinue
  if ($exe) { return $exe.Source }

  $plain = Get-Command $name -ErrorAction SilentlyContinue
  if ($plain) { return $plain.Source }

  throw "$name is required. Run `cmd /c npm install`, or install it from https://supabase.com/docs/guides/cli."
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

function Import-EnvFile([string]$path) {
  if (-not (Test-Path $path)) { return }

  foreach ($line in [System.IO.File]::ReadAllLines($path)) {
    $trimmed = $line.Trim()
    if (-not $trimmed -or $trimmed.StartsWith("#")) { continue }

    $index = $trimmed.IndexOf("=")
    if ($index -lt 1) { continue }

    $key = $trimmed.Substring(0, $index).Trim()
    $value = $trimmed.Substring($index + 1).Trim()
    if (-not $key -or -not [string]::IsNullOrWhiteSpace([Environment]::GetEnvironmentVariable($key))) {
      continue
    }

    if (($value.StartsWith('"') -and $value.EndsWith('"')) -or ($value.StartsWith("'") -and $value.EndsWith("'"))) {
      $value = $value.Substring(1, $value.Length - 2)
    }

    [Environment]::SetEnvironmentVariable($key, $value, "Process")
  }
}

function Write-SecretLine($writer, $name, $value) {
  $escaped = $value.Replace("`r", "").Replace("`n", "")
  $writer.WriteLine("$name=$escaped")
}

function Test-SupabaseLoginAvailable() {
  if (First-EnvValue @("SUPABASE_ACCESS_TOKEN")) { return $true }

  $configDir = First-EnvValue @("SUPABASE_CONFIG_DIR")
  if (-not $configDir) {
    $homeDir = First-EnvValue @("USERPROFILE", "HOME")
    if ($homeDir) {
      $configDir = Join-Path $homeDir ".supabase"
    }
  }

  if (-not $configDir) { return $false }
  return (Test-Path (Join-Path $configDir "access-token"))
}

function Get-EdgeFunctionSecrets() {
  $values = @{
    SUPABASE_URL = First-EnvValue @("SUPABASE_URL", "NEXT_PUBLIC_SUPABASE_URL")
    SUPABASE_ANON_KEY = First-EnvValue @("SUPABASE_ANON_KEY", "NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY", "NEXT_PUBLIC_SUPABASE_ANON_KEY")
    SUPABASE_SERVICE_ROLE_KEY = First-EnvValue @("SUPABASE_SERVICE_ROLE_KEY")
    RESEND_API_KEY = First-EnvValue @("RESEND_API_KEY")
    ORDER_EMAIL_FROM = First-EnvValue @("ORDER_EMAIL_FROM")
  }

  $missing = @()
  if (-not $values.SUPABASE_URL) { $missing += "SUPABASE_URL or NEXT_PUBLIC_SUPABASE_URL" }
  if (-not $values.SUPABASE_ANON_KEY) { $missing += "SUPABASE_ANON_KEY or NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY" }
  if (-not $values.SUPABASE_SERVICE_ROLE_KEY) { $missing += "SUPABASE_SERVICE_ROLE_KEY" }
  if (-not $values.RESEND_API_KEY) { $missing += "RESEND_API_KEY" }
  if (-not $values.ORDER_EMAIL_FROM) { $missing += "ORDER_EMAIL_FROM" }

  if ($missing.Count) {
    throw "Missing Edge Function secret values before deployment: $($missing -join ', '). Set them in the shell, add them to a local uncommitted env file, or rerun with -SkipSecrets."
  }

  return $values
}

Import-EnvFile (Join-Path $repoRoot ".env.local")
Import-EnvFile (Join-Path $repoRoot ".env")
Import-EnvFile (Join-Path $appRoot ".env.local")
Import-EnvFile (Join-Path $appRoot ".env")

$supabase = Get-ToolPath "supabase"
$edgeSecrets = $null

if (-not (Test-SupabaseLoginAvailable)) {
  throw "Supabase CLI is not authenticated. Run `cmd /c npx supabase login`, or set `$env:SUPABASE_ACCESS_TOKEN before running deploy:supabase."
}

if (-not $SkipFunction -and -not $SkipSecrets) {
  $edgeSecrets = Get-EdgeFunctionSecrets
}

Push-Location $appRoot
try {
  Invoke-Tool "Linking Supabase project $ProjectRef..." $supabase @("link", "--project-ref", $ProjectRef)

  Invoke-Tool "Pushing database migrations..." $supabase @("db", "push")

  if (-not $SkipFunction) {
    if (-not $SkipSecrets) {
      $writer = [System.IO.File]::CreateText($tempSecrets)
      try {
        Write-SecretLine $writer "SUPABASE_URL" $edgeSecrets.SUPABASE_URL
        Write-SecretLine $writer "SUPABASE_ANON_KEY" $edgeSecrets.SUPABASE_ANON_KEY
        Write-SecretLine $writer "SUPABASE_SERVICE_ROLE_KEY" $edgeSecrets.SUPABASE_SERVICE_ROLE_KEY
        Write-SecretLine $writer "RESEND_API_KEY" $edgeSecrets.RESEND_API_KEY
        Write-SecretLine $writer "ORDER_EMAIL_FROM" $edgeSecrets.ORDER_EMAIL_FROM
      } finally {
        $writer.Dispose()
      }
      Invoke-Tool "Setting Edge Function secrets..." $supabase @("secrets", "set", "--env-file", $tempSecrets)
    }

    Invoke-Tool "Deploying send-order-email Edge Function..." $supabase @("functions", "deploy", "send-order-email")
  }

  if (-not $SkipVerify) {
    Write-Host "Running live verification..."
    Push-Location $repoRoot
    try {
      cmd /c npm run verify:live
      if ($LASTEXITCODE -ne 0) {
        throw "Live verification failed."
      }
    } finally {
      Pop-Location
    }
  }
} finally {
  Pop-Location
  if (Test-Path $tempSecrets) {
    Remove-Item -LiteralPath $tempSecrets -Force
  }
}
