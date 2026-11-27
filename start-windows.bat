@echo off
setlocal
cd /d "%~dp0"
set "PHP=php"
if exist "C:\xampp\php\php.exe" set "PHP=C:\xampp\php\php.exe"
"%PHP%" -v >nul 2>&1 || (echo PHP 8.2+ is required. Install XAMPP or add PHP to PATH. & pause & exit /b 1)
if /i "%~1"=="sqlite" (set "DB_DRIVER=sqlite") else (if not defined DB_DRIVER set "DB_DRIVER=mysql")
if /i "%DB_DRIVER%"=="mysql" echo Start MySQL in XAMPP before continuing.
"%PHP%" scripts\setup.php || (pause & exit /b 1)
echo Open http://localhost:8000 in your browser after the server starts.
echo Press Ctrl+C to stop the server.
"%PHP%" -S localhost:8000 -t public
pause
