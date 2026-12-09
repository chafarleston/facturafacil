@echo off
setlocal

rem Arranca el microservicio de facturacion electronica de Costa Rica.
rem El paquete vive en facturaelectronica-cr\ y requiere Node.js 18+.

cd /d "%~dp0facturaelectronica-cr"

if not exist "node_modules" (
    echo Instalando dependencias del modulo de facturacion CR...
    call npm install
)

if not exist ".env" (
    echo AVISO: no existe "facturaelectronica-cr\.env".
    echo Copie ".env.example" a ".env" y configure CR_USERNAME, CR_PASSWORD, CR_P12_PATH y CR_P12_PIN.
)

echo Iniciando microservicio de facturacion electronica CR en el puerto 9200...
call npm start

endlocal
