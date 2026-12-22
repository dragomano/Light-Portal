---
description: Un breve resumen de la configuración del portal disponible
order: 3
outline: [ 2, 3 ]
---

# Configuración del portal

Use el acceso rápido a través del elemento en el menú principal del foro o la sección correspondiente en el panel de administración para abrir la configuración del portal.

No describiremos en detalle cada una de las configuraciones disponibles, sólo mencionaremos las más importantes.

## Configuración general

Aquí puedes personalizar la página principal del portal, activar el modo independiente y definir los permisos de acceso.

### Ajustes de la página principal y los artículos {#settings-for-the-front-page-and-articles}

Para cambiar el contenido de la página principal, selecciona el modo correspondiente en el ajuste de página principal del portal.

- Desactivado
- Página especificada (solo se mostrará la página seleccionada)
- Todas las páginas de las categorías seleccionadas
- Páginas seleccionadas
- Todos los temas de foros seleccionados
- Temas seleccionados
- Foros seleccionados

### Modo independiente

En este modo puedes definir tu propia página de inicio y quitar del menú principal los elementos que no necesites, como la lista de usuarios o el calendario. Consulta `portal.php` en la raíz del foro para ver un ejemplo.

### Permisos

Define quién puede acceder a los bloques y las páginas del portal y qué puede hacer con ellos.

## Páginas y bloques

En esta sección, puede cambiar la configuración general de las páginas y los bloques utilizados tanto al crearlos como al mostrarlos.

## Paneles

En esta sección, puede cambiar algunas de las configuraciones para los paneles del portal existentes y personalizar la dirección de los bloques en estos paneles.

![Paneles del portal](panels.png)

## Varios

En esta sección, puede cambiar varias configuraciones auxiliares del portal, que pueden ser útiles para los desarrolladores de plantillas y complementos.

### Modo de compatibilidad

- Cambia el parámetro `action` para usar Light Portal junto con otras modificaciones similares. La página principal se abrirá en la dirección indicada.
- Igual que con `action`, cambia el parámetro `page` para que las páginas del portal se abran en URL diferentes.

### Mantenimiento

- Optimización semanal de las tablas del portal: active esta opción para que una vez a la semana se eliminen las filas con valores vacíos en las tablas del portal de la base de datos y se optimicen las tablas.
