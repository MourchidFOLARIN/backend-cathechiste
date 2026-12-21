# API de gestion de la catéchèse paroissiale

Backend Laravel 13 / PHP 8.4 de la plateforme de suivi de la catéchèse (paroisse + 3 stations). L’API REST est déployée sur Render : [https://catechese-api.onrender.com](https://catechese-api.onrender.com).

Le front PWA est un dépôt séparé. Ce dépôt couvre les lots backend 1 à 5.

## Périmètre livré

| Lot | Contenu |
| --- | --- |
| 1 | Authentification Sanctum, rôles, sites, niveaux, années, classes, inscriptions |
| 2 | Séances, messes, présences, évaluations, notes, notifications, synchronisation hors-ligne |
| 3 | Calcul des résultats, délibération, contrôle de complétude, clôture, promotion, attestations |
| 4 | Bulletins, historiques, tableaux de bord, exports PDF / Excel, documentation Scribe |
| 5 | Seeders idempotents, hook `RUN_SEEDERS`, test de recette des critères §12, guide d’exploitation et de sauvegarde |

## Documentation

- Exploitation, installation, Render et sauvegarde : [`docs/EXPLOITATION.md`](docs/EXPLOITATION.md)
- Documentation API interactive : [`/docs`](https://catechese-api.onrender.com/docs)
- Spécification OpenAPI : [`/docs/openapi.yaml`](https://catechese-api.onrender.com/docs/openapi.yaml)
- Collection Postman : [`/docs/collection.json`](https://catechese-api.onrender.com/docs/collection.json)

## Démarrage local

Prérequis : PHP 8.4 avec `sqlite3`, `pgsql` et `zip`, plus Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Les comptes pilotes initiaux sont `admin`, `cure` et `directeur`. Leur mot de passe de premier seed est configurable via `PILOT_DEFAULT_PASSWORD`. Voir [`docs/EXPLOITATION.md`](docs/EXPLOITATION.md).

## Tests

```bash
composer test
```

Le test `tests/Feature/EndToEndAcceptanceTest.php` rejoue le cycle annuel complet via les endpoints HTTP et vérifie les six critères d’acceptation du cahier des charges.

## Production

Le service Docker Render exécute les migrations si `RUN_MIGRATIONS=true`. Les seeders initiaux ne s’exécutent que si `RUN_SEEDERS=true` (défaut `false`) et restent idempotents en cas de relance.

La procédure de sauvegarde PostgreSQL (`pg_dump`) et de restauration (`pg_restore` / `psql`) est décrite dans [`docs/EXPLOITATION.md`](docs/EXPLOITATION.md).
