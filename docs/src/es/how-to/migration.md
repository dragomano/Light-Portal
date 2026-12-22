---
description: Guía para migrar a Light Portal desde otros portales de SMF
---

# Migrar a Light Portal

Cambiar de portal es un paso importante. Esta guía explica cómo trasladar contenido de otros portales de SMF a Light Portal.

## Preparación

### Copia de seguridad

Antes de migrar, haz una copia de seguridad completa.

- Base de datos del foro
- Archivos del foro (`Themes` y `Sources`)

:::warning Advertencia

Prueba la migración en un servidor local o en un sitio de pruebas antes de ejecutarla en el foro en producción.

:::

### Revisar el contenido actual

Prepara una lista de los elementos que vas a migrar.

- Bloques
- Páginas
- Categorías

:::info Nota

TinyPortal y EhPortal admiten la importación de bloques personalizados en BBCode, HTML y PHP. El importador de ezPortal admite bloques HTML y PHP e importa las páginas como HTML. Recrea los bloques no compatibles en Light Portal.

:::

### Quitar el portal anterior

Conserva en la base de datos las tablas del portal anterior. Se usan para importar.

## Migrar desde TinyPortal

1. Instala y activa el complemento TinyPortalMigration.
2. Abre **Bloques**, **Páginas** o **Categorías** y elige **Importar desde TinyPortal**.

## Migrar desde EhPortal (SimplePortal)

1. Instala y activa el complemento EhPortalMigration.
2. Abre **Bloques**, **Páginas** o **Categorías** y elige **Importar desde EhPortal**.

## Migrar desde ezPortal

1. Instala y activa el complemento EzPortalMigration.
2. Ve a **Bloques** o **Páginas** y elige **Importar desde ezPortal**.

## Ayuda adicional

Si tienes dificultades durante la migración, sigue estos pasos.

1. Busca una solución en el [foro de soporte](https://www.simplemachines.org/community/index.php?topic=572393.0).
2. Crea un tema nuevo en el que describas el problema.
3. Adjunta capturas de pantalla y registros de errores.

También puedes dejar un comentario en esta página.
