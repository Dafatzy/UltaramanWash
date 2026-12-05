param(
    [string]$Namespace = "ultramanwash",
    [string]$OutputDirectory = ".\backups"
)

$ErrorActionPreference = "Stop"

$pod = kubectl get pods -n $Namespace -l app=mysql -o jsonpath="{.items[0].metadata.name}"
if ([string]::IsNullOrWhiteSpace($pod)) {
    throw "Pod MySQL tidak ditemukan di namespace '$Namespace'. Pastikan StatefulSet sudah berjalan."
}

New-Item -ItemType Directory -Force -Path $OutputDirectory | Out-Null
$timestamp = Get-Date -Format "yyyyMMdd-HHmmss"
$file = Join-Path $OutputDirectory "carwash_db-$timestamp.sql"

Write-Host "Membuat backup database dari Pod $pod ..." -ForegroundColor Cyan
# Password dibaca dari environment container, bukan ditulis ke command/script.
kubectl exec -n $Namespace $pod -- sh -c 'exec mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction --routines --triggers --databases "$MYSQL_DATABASE"' | Set-Content -Path $file -Encoding utf8

if ($LASTEXITCODE -ne 0 -or -not (Test-Path $file) -or (Get-Item $file).Length -eq 0) {
    Remove-Item $file -ErrorAction SilentlyContinue
    throw "Backup gagal atau file hasil backup kosong."
}

Write-Host "Backup tersimpan: $file" -ForegroundColor Green
Write-Host "Simpan file backup di lokasi aman dan jangan commit ke Git." -ForegroundColor Yellow
