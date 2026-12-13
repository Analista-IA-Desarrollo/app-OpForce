@echo off
chcp 65001 >nul
title OpForce - Iniciar
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0iniciar-opforce.ps1"