@echo off
rem Abre opencode usando la raiz real del proyecto: C:\laragon\www\facturafacil
cd /d "%~dp0"
opencode -c%*
