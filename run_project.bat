@echo off
title The Crust Hub - Server Runner
echo --------------------------------------------------
echo   THE CRUST HUB - BAKERY MANAGEMENT SYSTEM
echo --------------------------------------------------
echo Starting Local PHP Server...
start "" "c:\xampp\php\php.exe" -S localhost:8000
timeout /t 2
echo Opening Admin Panel and Storefront...
start chrome "http://localhost:8000/admin.php"
start chrome "http://localhost:8000"
echo.
echo SUCCESS: Server is running at http://localhost:8000
echo IMPORTANT: Do NOT close this window while using the site.
echo --------------------------------------------------
pause
