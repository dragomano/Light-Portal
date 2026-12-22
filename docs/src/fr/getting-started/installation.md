---
description: Liste des exigences pour l'installation du portail, ainsi que des solutions aux éventuels problèmes
order: 1
---

# Installation

Il n'y a pas de subtilités ici. Light Portal peut être installé comme toute autre modification de SMF - via le gestionnaire de paquets.

## Exigences

- [SMF 2.1.x](https://download.simplemachines.org)
- Navigateur moderne avec JavaScript activé
- Internet (le portail et de nombreux plugins chargent des scripts et des styles à partir du CDN)
- PHP 8.2 ou version ultérieure
- L'extension PHP `intl` pour localiser correctement certaines chaînes de langage
- Extensions PHP `dom` et `simplexml` pour exporter/importer des pages et des blocs
- Extension PHP `zip` pour exporter/importer des plugins
- MySQL 5.7+ / MariaDB 10.5+ / PostgreSQL 12+

:::info Note

Il suffit de télécharger le package contenant les fichiers du portail depuis le [catalogue officiel](https://custom.simplemachines.org/mods/index.php?mod=4244) et de le télécharger via le gestionnaire de packages de votre forum.

:::

## Testing

Vous pouvez essayer les [fichiers Docker](https://github.com/dragomano/Light-Portal/tree/master/_docker) ou votre environnement LAMP/WAMP/MAMP préféré.

### Docker

Depuis la racine du dépôt, ouvrez `_docker` et copiez `.env.example` vers `.env` avant le premier démarrage.

```sh
cd _docker
cp .env.example .env
```

Sous PowerShell, utilisez `Copy-Item .env.example .env`.

Modifiez `.env` en renseignant `PHP_VERSION` et `SMF_VERSION`. Vérifiez la configuration et lancez les conteneurs depuis `_docker`.

```sh
docker compose --env-file .env config --quiet
docker compose --env-file .env up -d --build
```

Compose ne charge pas `.env.example` automatiquement. Si une version manque ou est vide, la validation s’arrête avec un message qui renvoie à `.env`. Sans ce contrôle, une `PHP_VERSION` vide remplacerait la valeur par défaut du Dockerfile et produirait le nom d’image invalide `php:-fpm`.

Si le téléchargement de SMF renvoie HTTP 403, par exemple lors d’un contrôle Cloudflare, téléchargez dans le navigateur le ZIP d’installation complet et les ZIP de langues depuis le [site officiel de téléchargement de SMF](https://download.simplemachines.org). Placez-les dans `_docker/dockerfiles/downloads` sous ces noms pour `SMF_VERSION=2.1.8`.

- `smf_2-1-8_install.zip`
- `smf_2-1-8_language-<your_language>.zip` (facultatif, par exemple `smf_2-1-8_language-russian.zip` ou `smf_2-1-8_language-spanish_es.zip`)

Pour une autre version, faites correspondre les noms à `.env` en remplaçant les points par des tirets. Relancez la même commande Compose. La construction utilise les archives locales, télécharge le paquet d’installation s’il manque, suit les redirections et signale les erreurs HTTP. Chaque ZIP est vérifié avant extraction. Utilisez le paquet d’installation complet. L’archive source de GitHub a une structure différente et demande une configuration supplémentaire.

Les packs de langue proviennent uniquement de `_docker/dockerfiles/downloads`. Chaque fichier `smf_<version>_language-<language>.zip` présent dans ce dossier est installé, ce qui évite de modifier le Dockerfile pour utiliser une autre langue. En l’absence d’archive de langue, seul le paquet d’installation est utilisé et SMF conserve ses fichiers anglais intégrés.

`_docker/dockerfiles/dump.sql` sert de modèle pour initialiser la base. Lors de la construction depuis `_docker/dockerfiles/mariadb/Dockerfile`, le script `_docker/dockerfiles/mariadb/render-smf-dump.sh` met à jour `smfVersion`, les fichiers d’information d’administration et le journal d’installation à partir de `SMF_VERSION` dans `.env`. Le modèle reste intact et aucun accès en écriture à `/docker-entrypoint-initdb.d` n’est requis au démarrage. MariaDB importe le dump uniquement à la création du volume. Après avoir changé `SMF_VERSION`, recréez le volume avec `docker compose --env-file .env down -v` puis `up -d --build`. Cela supprime les données de la base.

#### HTTPS sans avertissement du navigateur

L’image nginx contient un certificat autosigné. Exécutez le script de configuration une fois. Il utilise [mkcert](https://github.com/FiloSottile/mkcert) pour ajouter une autorité locale au magasin de confiance du système et écrit le certificat dans `_docker/dockerfiles/nginx/certs`, ignoré par Git.

```sh
sh _docker/setup-https.sh
```

Sous Windows, exécutez `.\_docker\setup-https.ps1`. Installez mkcert si le script signale son absence. Reconstruisez ensuite l’image nginx pour y copier le certificat.

```sh
cd _docker
docker compose --env-file .env up -d --build
```

Le certificat couvre `localhost`, `127.0.0.1` et `::1`. `https://localhost` s’ouvre sans avertissement. À l’expiration, relancez le script et reconstruisez l’image. Firefox utilise son propre magasin. Si l’avertissement persiste sous Windows ou macOS, définissez `security.enterprise_roots.enabled` à `true` dans `about:config`.
