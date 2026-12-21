# Calidad de código PHP (equivalente a `crapper`, `dryer` y `mutator`)

Las herramientas de Uncle Bob (`crapper`, `dryer`, `mutator`) no analizan PHP. En FacturaFácil se configuraron equivalentes PHP:

| Idea de ub-mode | Herramienta PHP | Configuración | Comando |
| --- | --- | --- | --- |
| Complejidad / CRAP | PHPStan + Larastan | `phpstan.neon`, `phpstan-baseline.neon` | `composer quality:stan` |
| Complejidad y código sin uso | PHPMD | `phpmd.xml`, `phpmd.baseline.xml` | `composer quality:complexity` |
| Duplicación | jscpd | `.jscpd.json`, `.jscpd-baseline.json` | `composer quality:duplicates` o `npm run quality:duplicates` |
| Estilo | Laravel Pint | configuración por defecto de Laravel | `composer quality:style` |
| Mutation testing | Infection | `infection.json5` | `composer quality:mutation` |
| Cobertura | PHPUnit | `phpunit.xml` | `composer quality:coverage` |

## Uso diario

- `composer quality` ejecuta las tres puertas rápidas: PHPStan, PHPMD y jscpd.
- Las líneas base (`phpstan-baseline.neon`, `phpmd.baseline.xml`, `.jscpd-baseline.json`) registran la deuda existente para que los cambios nuevos fallen.
	- `composer quality:stan` falla ante errores nuevos de PHPStan (se excluyó `app/CoreFacturalo/Services/Cpe/ConsultCdrService.php`, legado con un trait de namespace antiguo).
	- `composer quality:complexity` falla ante violaciones nuevas de PHPMD.
	- `composer quality:duplicates` avisa de clones nuevos de código (jscpd).
- `composer quality:style` formatea con Pint solo los archivos modificados en git (`pint --dirty`); no reformatea el legado completo. Para revisar sin modificar: `vendor/bin/pint --test --dirty`.
- Para actualizar una línea base cuando se limpia deuda: `vendor/bin/phpstan analyse --generate-baseline --memory-limit=1G`, `vendor/bin/phpmd analyze app --format=text --ruleset=phpmd.xml --generate-baseline --no-progress` o `npx jscpd --config .jscpd.json --baseline .jscpd-baseline.json --update-baseline --reporters silent`.

## Mutation testing y cobertura

Infection y `phpunit --coverage-text` necesitan un driver de cobertura en PHP (Xdebug con `xdebug.mode=coverage`, PCOV o phpdbg). En el PHP CLI actual de Laragon (`php-8.4.5`) no hay driver instalado, por lo que ambos comandos están configurados pero no pueden ejecutarse todavía.

Al habilitar el driver:

```bash
# Cobertura de la suite actual
composer quality:coverage

# Mutación de un archivo concreto (empezar por lo que se está tocando)
php vendor/bin/infection --configuration=infection.json5 app/Services/VirtualMenuImageService.php
```

Los reportes de Infection se guardan en `storage/logs/quality/` (ignorado por git).
