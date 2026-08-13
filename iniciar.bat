@echo off
setlocal ENABLEDELAYEDEXPANSION

REM ================================
REM Configuración
REM ================================
set "PUERTO=8080"

REM Carpeta raíz del proyecto (donde está este BAT)
set "RAIZ=%~dp0"

REM AHORA la raíz del servidor será TODA la carpeta Encuentro_V2
set "DOCROOT=%RAIZ%"

REM ================================
REM Buscar PHP
REM ================================
REM 1) Primero intentamos php\php.exe dentro del proyecto
set "PHP_EXE=%RAIZ%php\php.exe"

if not exist "%PHP_EXE%" (
    echo [INFO] No se encontro PHP portable en "%PHP_EXE%".
    echo [INFO] Intentando usar PHP instalado en el sistema...

    REM 2) Intentamos usar PHP del PATH del sistema (si existe)
    for /f "delims=" %%i in ('where php 2^>nul') do (
        set "PHP_EXE=%%i"
        goto :PHP_ENCONTRADO
    )

    echo.
    echo [ERROR] No se encontro php.exe.
    echo Coloca una carpeta "php" con php.exe dentro del proyecto
    echo o instala PHP y agregalo a las variables de entorno.
    echo.
    pause
    exit /b 1
)

:PHP_ENCONTRADO

echo ================================
echo Usando PHP: "%PHP_EXE%"
echo Carpeta raiz del servidor: "%DOCROOT%"
echo Puerto: %PUERTO%
echo ================================
echo.

REM ================================
REM Iniciar servidor PHP embebido
REM ================================
echo Iniciando servidor PHP en http://127.0.0.1:%PUERTO%/ ...

start "Servidor PHP" "%PHP_EXE%" -S 127.0.0.1:%PUERTO% -t "%DOCROOT%"

REM Esperamos unos segundos a que levante el servidor
timeout /t 3 /nobreak >nul

REM IMPORTANTEEEE:
REM Abrimos directamente el index que está en /public
start "" "http://127.0.0.1:%PUERTO%/public/"

echo.
echo Si cierras la ventana "Servidor PHP", el sistema se detiene.
echo Este cuadro lo puedes cerrar sin problema.
echo.
endlocal
exit /b 0
