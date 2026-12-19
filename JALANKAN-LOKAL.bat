@echo off
setlocal
cd /d "%~dp0"
set "PHP=C:\xampp\php\php.exe"
if not exist "%PHP%" set "PHP=php.exe"
if not exist vendor\autoload.php goto setup
if not exist .env goto setup
if not exist database\database.sqlite goto setup
set "APP_ENV=local"
set "APP_DEBUG=false"
set "DB_CONNECTION=sqlite"
set "DB_DATABASE=%CD%\database\database.sqlite"
set "APP_URL=http://127.0.0.1:8008"
echo Kelurahan Pesanggrahan - prototipe lokal. Buka http://127.0.0.1:8008
echo Hentikan dengan Ctrl+C. Gunakan data uji saja.
cd public
if exist "C:\xampp\php\ext\php_opcache.dll" (
    "%PHP%" -d zend_extension=opcache -d opcache.enable_cli=1 -d opcache.revalidate_freq=0 -S 127.0.0.1:8008 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
) else (
    "%PHP%" -S 127.0.0.1:8008 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
)
if errorlevel 1 pause
exit /b
:setup
echo Instalasi belum lengkap. Lihat README.md.
pause
