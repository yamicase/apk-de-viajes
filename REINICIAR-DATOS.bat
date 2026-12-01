@echo off
setlocal EnableExtensions
title Reiniciar datos - Tarea 2 (microservicios)

rem ============================================================
rem  Deja las 4 bases de datos como al instalar: borra todo lo
rem  que se haya registrado o comprado, vuelve a cargar los datos
rem  de prueba y enciende los servicios que hayas apagado con
rem  SIMULAR-CAIDA.bat.
rem  No reinstala los proyectos.
rem  Requisito: MySQL encendido (XAMPP).
rem ============================================================

set "XAMPP=C:\xampp"
set "FALLO="

echo.
echo  === Reiniciar datos de la Tarea 2 ===
echo.

"%XAMPP%\mysql\bin\mysqladmin.exe" -u root ping >nul 2>&1
if errorlevel 1 (
    echo  [ERROR] MySQL no esta encendido. Inicialo desde el panel de XAMPP
    echo          o ejecuta INSTALAR.bat, y vuelve a intentar.
    goto :fin
)

call :importar ms-pasajeros pasajeros bus_pasajeros
call :importar ms-viajes viajes bus_viajes
call :importar ms-pagos pagos bus_pagos
call :importar ms-web web bus_web
if defined FALLO goto :fin

rem Encender los servicios que estuvieran "caidos"
del "%XAMPP%\htdocs\ms-pasajeros\writable\apagado.flag" 2>nul
del "%XAMPP%\htdocs\ms-viajes\writable\apagado.flag" 2>nul
del "%XAMPP%\htdocs\ms-pagos\writable\apagado.flag" 2>nul
echo  [OK] Servicios encendidos

echo.
echo  Datos de prueba restaurados:
echo         99999999 = no registrado
echo         70000001 = Ana, sin pasajes
echo         70000002 = Carlos, con pasajes
echo         70000003 = Lucia, solo un pasaje anulado
echo.
echo  Aplicacion: http://127.0.0.1/ms-web/public/

:fin
echo.
pause
endlocal
exit /b

:importar
set "SQL=%~dp0%~1\%~2.sql"
if not exist "%SQL%" set "SQL=%XAMPP%\htdocs\%~1\%~2.sql"
if not exist "%SQL%" (
    echo  [ERROR] No se encontro %~2.sql. Ejecuta primero INSTALAR.bat
    set "FALLO=1"
    goto :eof
)
"%XAMPP%\mysql\bin\mysql.exe" -u root --default-character-set=utf8mb4 < "%SQL%"
if errorlevel 1 (
    echo  [ERROR] No se pudo importar %~2.sql
    set "FALLO=1"
    goto :eof
)
echo  [OK] Base %~3 reiniciada
goto :eof
