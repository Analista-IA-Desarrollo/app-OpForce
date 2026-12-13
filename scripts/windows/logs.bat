@echo off
title OpForce - Logs
cd /d "%~dp0..\.."
echo Mostrando logs (Ctrl+C para salir)...
docker compose logs -f --tail 100
