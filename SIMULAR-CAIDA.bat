@echo off
setlocal EnableExtensions
title Simular la caida de un microservicio

rem ============================================================
rem  Apaga o enciende un microservicio SIN cerrar Apache.
rem  Crea o borra el archivo writable\apagado.flag del servicio:
rem  mientras exista, el servicio responde 503 (no disponible).
rem  Sirve para demostrar como reacciona la pagina cuando falla
rem  uno de los servicios.
rem ============================================================

set "BASE=C:\xampp\htdocs"

:menu
cls
echo.
echo  ====== SIMULAR LA CAIDA DE UN MICROSERVICIO ======
echo.
call :estado pasajeros
call :estado viajes
call :estado pagos
echo.
echo   1) Apagar / encender  PASAJEROS
echo   2) Apagar / encender  VIAJES
echo   3) Apagar / encender  PAGOS
echo   4) Encender todos
echo   5) Salir
echo.
choice /C 12345 /N /M "  Elige una opcion: "
if errorlevel 5 goto :fin
if errorlevel 4 (
    del "%BASE%\ms-pasajeros\writable\apagado.flag" 2>nul
    del "%BASE%\ms-viajes\writable\apagado.flag" 2>nul
    del "%BASE%\ms-pagos\writable\apagado.flag" 2>nul
    goto :menu
)
if errorlevel 3 ( call :alternar pagos & goto :menu )
if errorlevel 2 ( call :alternar viajes & goto :menu )
if errorlevel 1 ( call :alternar pasajeros & goto :menu )
goto :menu

:estado
if exist "%BASE%\ms-%~1\writable\apagado.flag" (
    echo   ms-%~1 : [ APAGADO ]   ^(responde 503^)
) else (
    echo   ms-%~1 : [ ENCENDIDO ]
)
goto :eof

:alternar
if not exist "%BASE%\ms-%~1\writable" (
    echo  No se encontro ms-%~1 en %BASE%. Ejecuta primero INSTALAR.bat
    pause
    goto :eof
)
if exist "%BASE%\ms-%~1\writable\apagado.flag" (
    del "%BASE%\ms-%~1\writable\apagado.flag"
) else (
    type nul > "%BASE%\ms-%~1\writable\apagado.flag"
)
goto :eof

:fin
endlocal
