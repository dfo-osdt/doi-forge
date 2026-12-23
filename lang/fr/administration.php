<?php

declare(strict_types=1);

return [
    'account-review' => [
        'filename' => 'examen-des-comptes-:date.csv',
        'name' => 'Nom',
        'email' => 'Adresse courriel',
        'administrator' => 'Administrateur',
        'deactivated' => 'Désactivé',
        'last-signed-in' => 'Dernière connexion',
        'added' => 'Ajouté à DOI Forge',
        'added-by' => 'Ajouté par',
        'yes' => 'Oui',
        'no' => 'Non',
        'roles' => [
            'submitter' => 'Déposant',
            'editor' => 'Rédacteur',
            'approver' => 'Approbateur',
        ],
    ],

    'directory' => [
        'unavailable' => "Impossible de chercher dans l'annuaire pour l'instant. Réessayez plus tard.",
        'not-found' => "Cette personne ne figure plus dans l'annuaire.",
        'email-held' => "L'adresse courriel de cette personne appartient à un autre utilisateur : elle ne peut pas être ajoutée.",
    ],

    'repositories' => [
        'refusals' => [
            'not_found' => "DataCite n'a aucun dépôt avec cet identifiant. Vérifiez l'identifiant dans DataCite Fabrica.",
            'inactive' => "DataCite indique que ce dépôt est inactif. Demandez d'abord à votre organisation du consortium DataCite de le réactiver.",
            'unsupported_type' => "Il s'agit d'un catalogue IGSN ou d'un registre RAiD. DOI Forge n'ajoute que des dépôts et des périodiques.",
            'unrecognized_type' => "DataCite indique pour ce dépôt un type que DOI Forge ne reconnaît pas. DOI Forge n'ajoute que des dépôts et des périodiques.",
            'no_prefix' => "DataCite n'indique aucun préfixe pour ce dépôt. Demandez d'abord à votre organisation du consortium DataCite de lui en attribuer un.",
        ],
        'unavailable' => "DataCite est inaccessible pour l'instant : rien n'a été enregistré. Réessayez plus tard.",
        'prefix-not-listed' => "DataCite n'indique pas ce préfixe pour :repository. Choisissez l'un de ses préfixes.",
        'prefix-taken' => 'Un autre dépôt de DOI Forge utilise déjà ce préfixe.',
        'password-rejected' => "DataCite n'a pas accepté ce mot de passe pour :repository.",
        'password-unchecked' => "DataCite est inaccessible pour vérifier le mot de passe : rien n'a été enregistré. Réessayez plus tard.",
        'password-unchecked-kept' => 'DataCite est inaccessible pour vérifier le mot de passe : le mot de passe actuel est conservé. Réessayez plus tard.',
    ],
];
