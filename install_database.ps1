# Auto Class Separation System - Database Migration Installer (PowerShell)
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "Database Migration Installer" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

$mysqlUser = Read-Host "Enter MySQL username (default: root)"
if ([string]::IsNullOrWhiteSpace($mysqlUser)) { $mysqlUser= "root" }
$mysqlPass = Read-Host "Enter MySQL password" -AsSecureString
$plainPassword = [Runtime.InteropServices.Marshal]::PtrToStringAuto(
    [Runtime.InteropServices.Marshal]::SecureStringToBSTR($mysqlPass)
)

Write-Host ""
Write-Host "Installing database tables..." -ForegroundColor Yellow

try {
    $env:MYSQL_PWD = $plainPassword
    $result = mysql -u $mysqlUser auto_class_separation (Get-Content migration_add_change_requests.sql | Out-String) 2>&1
    
    if ($LASTEXITCODE -eq 0) {
        Write-Host ""
        Write-Host "========================================" -ForegroundColor Green
        Write-Host "Installation completed successfully!" -ForegroundColor Green
        Write-Host "========================================" -ForegroundColor Green
        Write-Host ""
        Write-Host "Next steps:" -ForegroundColor Cyan
        Write-Host "1. Open browser and visit: http://localhost/Auto class separation system2/verify_migration.php" -ForegroundColor White
        Write-Host "2. Login as staff and test the new features" -ForegroundColor White
        Write-Host ""
    } else {
        throw "MySQL command failed"
    }
} catch {
    Write-Host ""
    Write-Host "========================================" -ForegroundColor Red
    Write-Host "Installation failed!" -ForegroundColor Red
    Write-Host "========================================" -ForegroundColor Red
    Write-Host ""
    Write-Host "Please check:" -ForegroundColor Yellow
    Write-Host "1. MySQL is running (XAMPP Control Panel)" -ForegroundColor White
    Write-Host "2. Database 'auto_class_separation' exists" -ForegroundColor White
    Write-Host "3. MySQL credentials are correct" -ForegroundColor White
    Write-Host ""
    Write-Host "Error: $_" -ForegroundColor Red
} finally {
    Remove-Item Env:\MYSQL_PWD -ErrorAction SilentlyContinue
}

Write-Host "Press any key to continue..."
$null = $Host.UI.RawUI.ReadKey("NoEcho,IncludeKeyDown")
