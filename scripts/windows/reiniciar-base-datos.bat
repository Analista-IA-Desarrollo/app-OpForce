@echo off
title OpForce - Reiniciar base de datos
cd /d "%~dp0..\.."
echo ATENCION: esto BORRA la base de datos local y la vuelve a cargar desde db-init\01-dump.sql
set /p ok=Escribe SI para continuar: 
if /I not "%ok%"=="SI" exit /b 0
docker compose down -v
docker compose up -d --build
echo Recargando base de datos. Revisa el avance con logs.bat
pause
