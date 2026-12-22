---
title: Preguntas frecuentes
description: Preguntas frecuentes — Light Portal
---

# Preguntas frecuentes

Aquí tienes respuestas a las preguntas más comunes sobre Light Portal.

## Preguntas generales

### ¿Qué versiones de SMF son compatibles?

Consulta [Instalación](./getting-started/installation.md).

### ¿Dónde descargo Light Portal?

Consulta [Instalación](./getting-started/installation.md).

---

## Instalación y configuración

### ¿Cómo instalo Light Portal?

Consulta [Instalación](./getting-started/installation.md).

### ¿Cómo convierto el portal en la página principal?

Consulta [Configuración del portal](./getting-started/configuration.md#settings-for-the-front-page-and-articles).

### ¿Puedo usar Light Portal junto a otro portal?

Puedes probar a ejecutar los dos portales juntos.

1. Instala Light Portal manteniendo el portal anterior.
2. Ve a **Configuración → Varios** y asigna a `action` y `page` valores distintos de los del otro portal.

---

## Páginas

### ¿Cómo creo una página?

Consulta [Añadir una página](./pages/create-new.md).

### ¿Cómo configuro el SEO de las páginas?

Consulta [Pestaña SEO](./pages/create-new.md#seo-tab).

### ¿Qué son las categorías y las etiquetas?

Consulta [Glosario](./glossary.md).

Crea categorías en **Portal → Categorías** y etiquetas en **Portal → Etiquetas**.

---

## Bloques

### ¿Cómo añado un bloque?

Consulta [Añadir un bloque](./blocks/create-new.md).

### ¿Cómo cambio el orden de los bloques?

Arrastra los bloques en el área de gestión hasta la posición deseada.

### ¿Puedo usar JavaScript en los bloques?

Sí, usa un bloque HTML.

:::warning Advertencia

Los scripts externos pueden ralentizar la carga o introducir vulnerabilidades.

:::

---

## Complementos

### ¿Qué son los complementos?

Amplían Light Portal con nuevos tipos de bloque, integraciones con otras modificaciones y funciones adicionales.

Consulta [Gestionar complementos](./plugins/manage.md).

### ¿Cómo instalo un complemento adicional?

Consulta [Instalar complementos adicionales](./plugins/manage.md#installing-additional-plugins).

---

## Diseño y temas

### ¿Cómo cambio la apariencia del portal?

Light Portal usa el mismo tema que el foro. Puedes personalizar el diseño de la página principal.

1. Crea `portal_custom.css` en `Themes/default/css`.
2. Crea un diseño de página principal en `Themes/default/portal_layouts`.

Consulta [Crear diseños personalizados](./how-to/create-layout.md).

---

## Solución de problemas

### No aparece una página

Comprueba lo siguiente.

1. Estado de la página (activa o desactivada)
2. URL y slug correctos
3. Visibilidad en la pestaña de acceso y ubicación

### No aparece un bloque

Comprueba lo siguiente.

1. Si está activo
2. A qué panel está asignado
3. Visibilidad en la pestaña de acceso y ubicación del bloque

### Errores después de actualizar

1. Comprueba que Light Portal y los complementos instalados [se actualizaron juntos](./getting-started/updating.md).
2. Borra la caché del foro y la del navegador.

### ¿Dónde están los registros de errores?

Light Portal utiliza los registros estándar de SMF. Puedes activar el modo de depuración en la configuración del portal.

---

## Desarrollo

### ¿Cómo creo mi propio complemento?

Consulta [Añadir un complemento](./plugins/create-new.md).

### ¿Dónde se documentan los hooks?

Consulta [Hooks del portal](./plugins/all-hooks.md).

---

## ¿Necesitas ayuda?

Si no encuentras la respuesta, sigue estos pasos.

1. Busca una solución en el [foro de soporte](https://www.simplemachines.org/community/index.php?topic=572393.0).
2. Crea un tema nuevo en el que describas el problema.
3. Adjunta capturas de pantalla y registros de errores.

También puedes dejar un comentario en esta página.
