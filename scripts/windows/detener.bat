@echo off
title OpForce - Detener
cd /d "%~dp0..\.."
docker compose down
echo Contenedores detenidos. Los datos de la base se conservan.
pause
