@echo off
chcp 65001 >nul
cls
echo ========================================
echo Auto Class Separation System
echo Database Migration Installer
echo ========================================
echo.
echo Installing database tables...
echo.
echo MySQL Username: root
echo MySQL Password: 123456
echo.

mysql -u root -p123456 auto_class_separation < migration_add_change_requests.sql

if %ERRORLEVEL% EQU 0 (
   echo.
   echo ========================================
   echo ✓ Installation completed successfully!
   echo ========================================
   echo.
   echo Next steps:
   echo 1. Open browser and visit:
   echo    http://localhost/Auto%%20class%%20separation%%20system2/verify_migration.php
   echo 2. Login as staff and test the new features
   echo.
) else (
   echo.
   echo ========================================
   echo ✗ Installation failed!
   echo ========================================
   echo Please check:
   echo 1. MySQL is running in XAMPP Control Panel
   echo 2. Database 'auto_class_separation' exists
   echo 3. MySQL password is correct (currently: 123456)
   echo.
)

pause
