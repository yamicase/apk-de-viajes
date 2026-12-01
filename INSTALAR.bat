@echo off
setlocal EnableExtensions
title Instalar Tarea 2 - Venta de pasajes (microservicios) - CodeIgniter 4 + MySQL

rem ============================================================
rem  TAREA 2 - Venta de pasajes de bus (MICROSERVICIOS)
rem  Instala 4 proyectos: ms-pasajeros, ms-viajes, ms-pagos (servicios)
rem  y ms-web (la pagina que los usa). Cada uno con su base de datos.
rem  Copia a XAMPP, activa intl, inicia Apache y MySQL, importa las
rem  4 bases de datos, comprueba que cada servicio responde y abre
rem  la aplicacion.
rem  Uso: doble clic. Debe estar junto a las 4 carpetas ms-*.
rem  Requisito: tener XAMPP instalado en C:\xampp
rem ============================================================

set "XAMPP=C:\xampp"
set "URL=http://127.0.0.1/ms-web/public/"
set "REEMPLAZAR=S"

echo.
echo  === Tarea 2: Venta de pasajes de bus (microservicios) ===
echo.

rem --- 1. Verificaciones ---------------------------------------
if not exist "%XAMPP%\xampp-control.exe" (
    echo  [ERROR] No se encontro XAMPP en %XAMPP%
    echo          Instala XAMPP primero desde https://www.apachefriends.org
    goto :fin
)
for %%P in (ms-pasajeros ms-viajes ms-pagos ms-web) do (
    if not exist "%~dp0%%P\app" (
        echo  [ERROR] Falta la carpeta "%%P" junto a este .bat
        goto :fin
    )
)
echo  [OK] XAMPP encontrado en %XAMPP%

rem --- 2. Copiar los 4 proyectos -------------------------------
set "EXISTE=0"
for %%P in (ms-pasajeros ms-viajes ms-pagos ms-web) do (
    if exist "%XAMPP%\htdocs\%%P" set "EXISTE=1"
)
if "%EXISTE%"=="1" (
    echo.
    echo  Ya existen proyectos ms-* en %XAMPP%\htdocs
    choice /C SN /M "  Reemplazarlos? (se guarda una copia de los anteriores)"
    if errorlevel 2 set "REEMPLAZAR=N"
)
for %%P in (ms-pasajeros ms-viajes ms-pagos ms-web) do call :copiar %%P
if defined FALLO goto :fin

rem --- 3. Activar extension intl en php.ini --------------------
findstr /R /C:"^;extension=intl" "%XAMPP%\php\php.ini" >nul
if %errorlevel%==0 (
    copy /Y "%XAMPP%\php\php.ini" "%XAMPP%\php\php.ini.bak" >nul
    powershell -NoProfile -Command "$f='%XAMPP%\php\php.ini'; (Get-Content $f) -replace '^;extension=intl','extension=intl' | Set-Content $f"
    echo  [OK] Extension intl activada ^(respaldo en php.ini.bak^)
    tasklist /FI "IMAGENAME eq httpd.exe" | "%SystemRoot%\System32\find.exe" /I "httpd.exe" >nul && (
        echo  Reiniciando Apache para aplicar intl...
        taskkill /F /IM httpd.exe >nul 2>&1
        "%SystemRoot%\System32\timeout.exe" /t 2 /nobreak >nul
    )
) else (
    echo  [OK] Extension intl ya estaba activa
)

rem --- 4. Iniciar MySQL y Apache -------------------------------
tasklist /FI "IMAGENAME eq mysqld.exe" | "%SystemRoot%\System32\find.exe" /I "mysqld.exe" >nul
if errorlevel 1 (
    echo  Iniciando MySQL...
    start "MySQL" /MIN "%XAMPP%\mysql\bin\mysqld.exe" --defaults-file="%XAMPP%\mysql\bin\my.ini" --standalone
) else (
    echo  [OK] MySQL ya estaba en ejecucion
)
tasklist /FI "IMAGENAME eq httpd.exe" | "%SystemRoot%\System32\find.exe" /I "httpd.exe" >nul
if errorlevel 1 (
    echo  Iniciando Apache...
    start "Apache" /MIN "%XAMPP%\apache\bin\httpd.exe"
) else (
    echo  [OK] Apache ya estaba en ejecucion
)

set /a INTENTOS=0
:esperar
"%XAMPP%\mysql\bin\mysqladmin.exe" -u root ping >nul 2>&1
if %errorlevel%==0 goto :mysql_listo
set /a INTENTOS+=1
if %INTENTOS% GEQ 30 (
    echo  [ERROR] MySQL no respondio. Abre el panel de XAMPP y revisa el puerto 3306.
    goto :fin
)
"%SystemRoot%\System32\timeout.exe" /t 1 /nobreak >nul
goto :esperar
:mysql_listo
echo  [OK] MySQL listo

rem --- 5. Importar las 4 bases de datos ------------------------
call :importar ms-pasajeros pasajeros bus_pasajeros
call :importar ms-viajes viajes bus_viajes
call :importar ms-pagos pagos bus_pagos
call :importar ms-web web bus_web
if defined FALLO goto :fin

rem --- 6. Comprobar que cada servicio responde -----------------
"%SystemRoot%\System32\timeout.exe" /t 2 /nobreak >nul
for %%P in (ms-pasajeros ms-viajes ms-pagos ms-web) do call :verificar %%P
if defined FALLO goto :fin

start "" "%URL%"
echo.
echo  ============================================================
echo   LISTO.  Aplicacion web:  %URL%
echo.
echo   Servicios (responden JSON):
echo     http://127.0.0.1/ms-pasajeros/public/
echo     http://127.0.0.1/ms-viajes/public/
echo     http://127.0.0.1/ms-pagos/public/
echo   phpMyAdmin: http://127.0.0.1/phpmyadmin
echo.
echo   DNI de prueba:  99999999 = no registrado
echo                   70000001 = Ana, sin pasajes
echo                   70000002 = Carlos, con pasajes
echo                   70000003 = Lucia, solo un pasaje anulado
echo   Tarjeta de prueba: cualquiera de 16 digitos
echo                      (si termina en 0 el banco la rechaza)
echo.
echo   Para simular que un servicio se cae: SIMULAR-CAIDA.bat
echo   No cierres las ventanas minimizadas de MySQL y Apache.
echo  ============================================================

:fin
echo.
pause
endlocal
exit /b

rem ---------------- subrutinas ----------------
:copiar
set "O=%~dp0%~1"
set "D=%XAMPP%\htdocs\%~1"
if exist "%D%" (
    if "%REEMPLAZAR%"=="N" (
        echo  [--] %~1: se deja el que ya estaba.
        goto :eof
    )
    ren "%D%" "%~1_respaldo_%RANDOM%" 2>nul
    if errorlevel 1 echo  [!!] %~1: carpeta en uso, se sobrescriben los archivos.
)
robocopy "%O%" "%D%" /E /NFL /NDL /NJH /NJS /NP >nul
if errorlevel 8 (
    echo  [ERROR] Fallo la copia de %~1
    set "FALLO=1"
    goto :eof
)
echo  [OK] %~1 copiado
goto :eof

:importar
"%XAMPP%\mysql\bin\mysql.exe" -u root --default-character-set=utf8mb4 < "%XAMPP%\htdocs\%~1\%~2.sql"
if errorlevel 1 (
    echo  [ERROR] No se pudo importar %~2.sql
    set "FALLO=1"
    goto :eof
)
echo  [OK] Base de datos %~3 importada
goto :eof

:verificar
set "CODIGO=0"
for /f %%C in ('curl -s -o nul -m 8 -w "%%{http_code}" "http://127.0.0.1/%~1/public/"') do set "CODIGO=%%C"
if "%CODIGO%"=="200" (
    echo  [OK] %~1 responde
) else (
    echo  [ERROR] %~1 no responde ^(codigo %CODIGO%^). Revisa que Apache este activo.
    set "FALLO=1"
)
goto :eof
