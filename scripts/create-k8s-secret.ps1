param(
    [string]$Namespace = "ultramanwash",
    [string]$SecretName = "mysql-secret"
)

$ErrorActionPreference = "Stop"

Write-Host "Membuat Kubernetes Secret untuk MySQL UltramanWash" -ForegroundColor Cyan

$appSecure = Read-Host "Masukkan password MySQL user carwash" -AsSecureString
$rootSecure = Read-Host "Masukkan password MySQL root" -AsSecureString

function Convert-SecureStringToPlainText([Security.SecureString]$SecureValue) {
    $ptr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($SecureValue)
    try {
        return [Runtime.InteropServices.Marshal]::PtrToStringBSTR($ptr)
    }
    finally {
        [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($ptr)
    }
}

$appPassword = Convert-SecureStringToPlainText $appSecure
$rootPassword = Convert-SecureStringToPlainText $rootSecure

try {
    kubectl create secret generic $SecretName `
        --namespace $Namespace `
        --from-literal=MYSQL_DATABASE=carwash_db `
        --from-literal=MYSQL_USER=carwash `
        --from-literal=MYSQL_PASSWORD=$appPassword `
        --from-literal=MYSQL_ROOT_PASSWORD=$rootPassword `
        --dry-run=client -o yaml | kubectl apply -f -

    if ($LASTEXITCODE -ne 0) {
        throw "Gagal membuat Secret. Periksa context dan namespace Kubernetes."
    }

    Write-Host "Secret '$SecretName' sudah diterapkan di namespace '$Namespace'." -ForegroundColor Green
}
finally {
    $appPassword = $null
    $rootPassword = $null
    $appSecure.Dispose()
    $rootSecure.Dispose()
}
