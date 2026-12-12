# AGENTS.md

## Purpose

This file describes the local conventions for agents and contributors working in `Sources/LightPortal`.

## Project Notes

- The codebase is PHP-first and organized by domain folders such as `Actions`, `Areas`, `Assets`, `Enums`, `Hooks`, `Models`, `Plugins`, `Repositories`, `UI`, and `Utils`.
- `Plugins/` contains built-in Light Portal plugins and plugin-specific support code.
- `Enums/` uses PHP enums extensively. Prefer `BackedEnum` when enum cases are stored, serialized, compared to strings, or used in routes / DB values.

## Enum Conventions

- Prefer `enum X: string` or `enum X: int` when cases represent stable scalar identifiers.
- Use `->value` for persisted or external-facing values.
- Use `HasValues` only when the enum needs a convenience `::values()` helper.
- Do not introduce a helper trait just to emulate `->value`; backed enums already provide it.
- Be careful with enums whose case name is part of runtime behavior, such as hook dispatch based on method names.

## Editing Guidelines

- Keep changes narrow and consistent with existing architecture.
- Avoid changing public behavior unless the task explicitly requires it.
- Do not revert unrelated user changes.
- Prefer small, mechanical refactors over broad rewrites.
- When updating enums, migrate their call sites in the same change to avoid mixed `->name()` / `->value` usage.
- If editing any PHP file inside `LightPortal/Plugins/*/` that has a header docblock line in the form `@version <date>`, update that date in the header docblock.

## Validation

- For PHP-only edits, run `php -l` on touched files when practical.
- Prefer fast local verification before suggesting larger follow-up refactors.
