@echo off
chcp 65001 >nul
title OpForce - Habilitar celular
powershell -NoProfile -Command "Start-Process powershell -Verb RunAs -ArgumentList '-NoProfile -ExecutionPolicy Bypass -File \"%~dp0habilitar-celular.ps1\"'"
