<?php

use Knuckles\Scribe\Config\AuthIn;
use Knuckles\Scribe\Config\Defaults;
use Knuckles\Scribe\Extracting\Strategies;
use Knuckles\Scribe\ScribeServiceProvider;

use function Knuckles\Scribe\Config\configureStrategy;

// Documentation Scribe de l'API REST de gestion de la catéchèse.
// Voir https://scribe.knuckles.wtf/laravel/reference/config pour toutes les options.
//
// Scribe est une dépendance de développement. En production, `composer install --no-dev`
// retire le paquet, mais Laravel charge quand même tous les fichiers de `config/`
// (`package:discover`, `config:cache`, `route:cache`). La documentation HTML/OpenAPI/Postman
// reste servie depuis `public/docs`.

if (! class_exists(ScribeServiceProvider::class)) {
    return [];
}

$appUrl = env('APP_URL') ?: 'https://catechese-api.onrender.com';

return [
    'title' => 'API de gestion de la catéchèse',

    'description' => 'API REST pour la gestion paroissiale de la catéchèse : authentification, comptes, sites, niveaux, années, classes, affectations, catéchumènes, inscriptions, séances, messes, présences, évaluations, notes, notifications, synchronisation hors-ligne, résultats, délibérations, clôture, attestations, bulletins, historiques, tableaux de bord et exports.',

    'intro_text' => <<<'INTRO'
Cette documentation décrit l'API REST utilisée par l'application de gestion de la catéchèse.

Toutes les routes métier sont préfixées par `/api`. Sauf `POST /api/auth/login`, chaque appel doit envoyer le jeton Sanctum dans l'en-tête `Authorization: Bearer {token}`.

Après la première connexion, si `must_change_password` vaut `true`, vous devez appeler `POST /api/auth/change-password` avant d'accéder aux autres ressources.

Les exemples de code à droite (ou dans le menu sur mobile) peuvent être basculés entre Bash et JavaScript. Le bouton « Try It Out » envoie de vraies requêtes vers l'URL de base configurée.
INTRO,

    'base_url' => $appUrl,

    'routes' => [
        [
            'match' => [
                'prefixes' => ['api/*'],
                'domains' => ['*'],
            ],
            'include' => [],
            'exclude' => [],
        ],
    ],

    // Documentation HTML statique dans public/docs : compatible avec
    // `composer install --no-dev` et le service Nginx de production sur Render.
    'type' => 'static',

    'theme' => 'default',

    'static' => [
        'output_path' => 'public/docs',
    ],

    'laravel' => [
        'add_routes' => false,
        'docs_url' => '/docs',
        'assets_directory' => null,
        'middleware' => [],
    ],

    'external' => [
        'html_attributes' => [],
    ],

    'try_it_out' => [
        'enabled' => true,
        'base_url' => $appUrl,
        'use_csrf' => false,
        'csrf_url' => '/sanctum/csrf-cookie',
    ],

    'auth' => [
        'enabled' => true,
        'default' => true,
        'in' => AuthIn::BEARER->value,
        'name' => 'Authorization',
        'use_value' => env('SCRIBE_AUTH_KEY'),
        'placeholder' => '{TOKEN_SANCTUM}',
        'extra_info' => <<<'AUTH'
            L'API utilise Laravel Sanctum avec un jeton Bearer.

            1. Appelez `POST /api/auth/login` avec un identifiant (`identifier`, `username` ou `email`) et un mot de passe.
            2. Récupérez la valeur `token` dans la réponse JSON.
            3. Envoyez-la ensuite dans chaque requête protégée : `Authorization: Bearer {token}`.

            Le jeton est révoqué à la déconnexion (`POST /api/auth/logout`), lors d'une réinitialisation de mot de passe ou lors de la désactivation du compte.
            AUTH,
    ],

    'example_languages' => [
        'bash',
        'javascript',
    ],

    'postman' => [
        'enabled' => true,
        'overrides' => [
            'info.version' => '1.0.0',
        ],
    ],

    'openapi' => [
        'enabled' => true,
        'version' => '3.0.3',
        'overrides' => [
            'info.version' => '1.0.0',
        ],
        'generators' => [],
    ],

    'groups' => [
        'default' => 'Autres endpoints',
        'order' => [
            'Authentification',
            'Utilisateurs',
            'Sites',
            'Niveaux',
            'Années de catéchèse',
            'Classes',
            'Affectations',
            'Catéchumènes',
            'Inscriptions',
            'Séances',
            'Messes',
            'Présences',
            'Évaluations',
            'Notes',
            'Notifications',
            'Synchronisation',
            'Résultats',
            'Délibérations',
            'Clôture',
            'Attestations',
            'Historique',
            'Rapports',
            'Tableaux de bord',
            'Journal d\'audit',
        ],
    ],

    'logo' => false,

    'last_updated' => 'Dernière mise à jour : {date:d/m/Y}',

    'examples' => [
        'faker_seed' => 1234,
        'models_source' => ['factoryCreate', 'factoryMake', 'databaseFirst'],
    ],

    'strategies' => [
        'metadata' => [
            ...Defaults::METADATA_STRATEGIES,
        ],
        'headers' => [
            ...Defaults::HEADERS_STRATEGIES,
            Strategies\StaticData::withSettings(data: [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ]),
        ],
        'urlParameters' => [
            ...Defaults::URL_PARAMETERS_STRATEGIES,
        ],
        'queryParameters' => [
            ...Defaults::QUERY_PARAMETERS_STRATEGIES,
        ],
        'bodyParameters' => [
            ...Defaults::BODY_PARAMETERS_STRATEGIES,
        ],
        'responses' => configureStrategy(
            Defaults::RESPONSES_STRATEGIES,
            Strategies\Responses\ResponseCalls::withSettings(
                only: [],
                config: [
                    'app.debug' => false,
                ]
            )
        ),
        'responseFields' => [
            ...Defaults::RESPONSE_FIELDS_STRATEGIES,
        ],
    ],

    'database_connections_to_transact' => [config('database.default')],

    'fractal' => [
        'serializer' => null,
    ],
];
