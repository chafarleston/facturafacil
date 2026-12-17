---
name: ub-mode
description: >
  OBLIGATORIA por defecto en FacturaFácil: úsala siempre en toda tarea de
  análisis, corrección, refactorización, implementación o documentación de
  cambios, sin necesidad de que el usuario ejecute /ub-mode. También se puede
  invocar explícitamente con /ub-mode. Complementa a GitNexus: GitNexus
  determina el impacto y esta skill define cómo hacer el cambio con el menor
  alcance posible, preservando compatibilidad.
---

# ub-mode

> **Modo obligatorio por defecto en FacturaFácil.** Esta skill se aplica siempre
> que se analice, corrija, refactorice, implemente o documente un cambio en el
> proyecto, aunque el usuario no escriba `/ub-mode`. Es un complemento de
> GitNexus, no un reemplazo.

## Precedencia

1. Instrucciones del proyecto: `AGENTS.md`, `CLAUDE.md` y convenciones locales.
2. GitNexus: `impact`, `context`, `query` y `detect-changes`.
3. Esta skill.
4. Buenas prácticas generales.

Si hay conflicto, gana la regla del proyecto.

## GitNexus primero

Antes de editar un símbolo o flujo:

- Si el índice está desactualizado: `node .gitnexus/run.cjs analyze`.
- Revisar impacto: `node .gitnexus/run.cjs impact <simbolo> --repo facturafacil --direction upstream`.
- Revisar contexto: `node .gitnexus/run.cjs context <simbolo> --repo facturafacil`.
- Antes del commit: `node .gitnexus/run.cjs detect-changes --repo facturafacil`.

Si GitNexus no está disponible o no indexa el archivo:

- avisarlo explícitamente;
- usar búsqueda manual;
- no simular que se ejecutó GitNexus.

No editar `.gitnexus/` ni versionar el índice.

## First Make it Work

- Un cambio pequeño que resuelva el problema antes que uno grande.
- Entender la forma de los datos antes de escribir lógica.
- Si dos escritores concurrentes pueden afectar el mismo estado, usar transacción y bloqueo.
- Hacer idempotentes las operaciones que puedan repetirse por doble clic o reintento.
- Si el trabajo no es obvio, construir primero la herramienta o el script que lo haga repetible.
- No agregar complejidad antes de quitar la que ya sobra.

## Then Make it Right

- Reproducir el problema antes de corregirlo.
- Corregir la causa, no ocultar el error.
- Probar el comportamiento visible para el usuario, no solo la implementación.
- Si una prueba honesta es impráctica, no escribir una prueba falsa; documentar la verificación manual.
- Refactorizar solo con una red de seguridad: prueba, comparación o revisión de impacto.

## Follow Practice

- Mantener los comentarios en español, breves y descriptivos.
- No eliminar funciones ni flujos existentes para “simplificar” sin autorización.
- Conservar compatibilidad con datos y flujos históricos.
- No mezclar cambios no relacionados en el mismo commit.
- Revisar el alcance con GitNexus antes de commitear.
- Usar `commit_auto.bat` solo con las rutas previstas y `-NoPush`; el push lo decide el usuario.
- Si una herramienta mencionada por la skill original (`crapper`, `dryer`, `mutator`) no está disponible, hacer la revisión manual y decirlo.

## Flujo recomendado

1. Leer el código y las reglas del proyecto.
2. Ejecutar GitNexus `impact`/`context`.
3. Definir el cambio mínimo y verificable.
4. Implementar.
5. Probar: PHP, MySQL, E2E o verificación manual según corresponda.
6. Ejecutar `detect-changes`.
7. Commit automático sin push.
