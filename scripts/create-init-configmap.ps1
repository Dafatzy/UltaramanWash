param(
    [string]$Namespace = "ultramanwash",
    [string]$SqlFile = ".\database\init.sql",
    [string]$ConfigMapName = "mysql-init-sql"
)

$ErrorActionPreference = "Stop"

if (-not (Test-Path $SqlFile)) {
    throw "File SQL tidak ditemukan: $SqlFile. Jalankan script dari root proyek carwashpro."
}

kubectl create configmap $ConfigMapName `
    --namespace $Namespace `
    --from-file=init.sql=$SqlFile `
    --dry-run=client -o yaml | kubectl apply -f -

if ($LASTEXITCODE -ne 0) {
    throw "Gagal membuat ConfigMap '$ConfigMapName'."
}

Write-Host "ConfigMap '$ConfigMapName' berhasil diterapkan." -ForegroundColor Green
