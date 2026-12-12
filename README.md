# Light Portal

[![SMF 2.1](https://img.shields.io/badge/SMF-2.1-ed6033.svg?style=flat)](https://github.com/SimpleMachines/SMF2.1)
[![SMF 3.0 Alpha](https://img.shields.io/badge/SMF-3.0_Alpha-ed2533.svg?style=flat)](https://github.com/SimpleMachines/SMF/tree/release-3.0)
![License](https://img.shields.io/github/license/dragomano/light-portal)
![Hooks only: Yes](https://img.shields.io/badge/Hooks%20only-YES-blue)
![PHP](https://img.shields.io/badge/PHP-^8.2-blue.svg?style=flat)
[![Crowdin](https://badges.crowdin.net/light-portal/localized.svg)](https://crowdin.com/project/light-portal)
[![Demo](https://img.shields.io/badge/Demo-Forum-brightgreen.svg)](https://demo.dragomano.ru)
[![Docs](https://img.shields.io/badge/Docs-Site-orange.svg)](https://dragomano.github.io/Light-Portal/)

- **Tested on:** PHP 8.3.37 / MariaDB 11.8.10 / PostgreSQL 18.0
- **Translations:** Russian, Polish, Spanish, French, Turkish, Ukrainian, German, Italian, Portuguese, Greek, Czech, Danish, Dutch, Norwegian, Swedish, Arabic, Slovenian

## Description ([обзор на русском](https://dragomano.ru/mods/light-portal))

This modification will transform your forum into a portal that includes:

- A customizable front page
- Separate pages with keywords
- Blocks within 12-column flexbox grid

The portal supports BBCode, HTML, PHP, as well as Markdown content within pages and custom blocks.

### Features

- Blocks and pages with multilingual titles
- Support for FontAwesome icons and any other similar packs
- Use of Flexbox for block layout
- Available panels: header, left and right sidebars, center (top and bottom), footer
- Front page article system: portal pages, forum topics, or boards
- Nested comments for pages
- Open Graph markup for pages and comments
- Block management in Admin: drag-n-drop functionality for blocks, including priority updates
- Support for plugins
- Built-in ad manager (AdsBlock plugin)
- Import and export functionality for pages, blocks, and plugins
- Support for standalone mode

## Docker

You can try this with Docker.

Run to start:

```sh
cd _docker
docker compose up -d
```

Run to stop:

```sh
cd _docker
docker compose down
```

See `_docker/.env.example` file for details.

## Supported by

- [Crowdin](https://crowdin.com/project/light-portal) is completely free of charge for open-source projects

Light Portal is completely free to use. It is distributed in the hope that it will be useful but WITHOUT ANY WARRANTY.

It was made for your convenience, and if you like the project, please support the developer or give a star ⭐️ to this project.

## About plugins

Some plugins have their own licenses.
