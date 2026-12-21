<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Règles de calcul par défaut
    |--------------------------------------------------------------------------
    |
    | Ces valeurs s'appliquent tant que le Directeur n'a pas configuré l'année.
    | Elles sont figées au lancement (RG-02) et copiées dans chaque inscription.
    |
    | Absence justifiée : excluded (hors taux), present (compte comme présence)
    | ou absent (compte comme absence).
    | Absence à une évaluation : excluded (devoir hors moyenne) ou zero (note 0).
    |
    */

    'defaults' => [
        'min_average' => 10,
        'min_attendance_rate' => 75,
        'session_weight' => 50,
        'mass_weight' => 50,
        'default_coefficient' => 1,
        'excused_absence_rule' => 'excluded',
        'evaluation_absence_rule' => 'excluded',
    ],

    'parish_name' => env('PARISH_NAME', 'Paroisse'),

    /*
    |--------------------------------------------------------------------------
    | Mot de passe initial des comptes pilotes
    |--------------------------------------------------------------------------
    |
    | Utilisé uniquement à la création des comptes admin, cure et directeur.
    | Un mot de passe déjà modifié n'est jamais écrasé si le seeder est relancé.
    |
    */

    'pilot_default_password' => env('PILOT_DEFAULT_PASSWORD', 'password'),

];
