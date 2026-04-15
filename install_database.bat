-- 快速安装脚本 - Windows 批处理版本
@echo off
echo ========================================
echo Auto Class Separation System
echo Database Migration Installer
echo ========================================
echo.

set /p MYSQL_USER="Enter MySQL username (default: root): " || set MYSQL_USER=root
set /p MYSQL_PASS="Enter MySQL password: "

echo.
echo Installing database tables...
echo.

mysql -u %MYSQL_USER% -p%MYSQL_PASS% auto_class_separation < migration_add_change_requests.sql

if %ERRORLEVEL% EQU 0 (
    echo.
    echo ========================================
    echo Installation completed successfully!
    echo ========================================
    echo.
    echo Next steps:
    echo 1. Open browser and visit: http://localhost/Auto class separation system2/verify_migration.php
    echo 2. Login as staff and test the new features
    echo.
) else (
    echo.
    echo ========================================
    echo Installation failed!
    echo ========================================
    echo Please check:
    echo 1. MySQL is running
    echo 2. Database 'auto_class_separation' exists
    echo 3. MySQL credentials are correct
    echo.
)

pause
