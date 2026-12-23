<?php

declare(strict_types=1);

/*
| The account review CSV an Administrator files as evidence of the six-month account
| review. Its columns match the Users index, except that it has one for each Repository.
*/

return [
    'account-review' => [
        'filename' => 'account-review-:date.csv',
        'name' => 'Name',
        'email' => 'Email address',
        'administrator' => 'Administrator',
        'deactivated' => 'Deactivated',
        'last-signed-in' => 'Last signed in',
        'added' => 'Added to DOI Forge',
        'added-by' => 'Added by',
        'yes' => 'Yes',
        'no' => 'No',
        'roles' => [
            'submitter' => 'Submitter',
            'editor' => 'Editor',
            'approver' => 'Approver',
        ],
    ],

    /*
    | Adding a person from the institution's directory.
    */
    'directory' => [
        'unavailable' => "The directory can't be searched right now. Try again later.",
        'not-found' => "This person isn't in the directory any more.",
        'email-held' => "This person's email address belongs to another User, so they can't be added.",
    ],

    /*
    | Adding a Repository from DataCite.
    */
    'repositories' => [
        'refusals' => [
            'not_found' => 'DataCite has no Repository with this ID. Check the ID in DataCite Fabrica.',
            'inactive' => 'DataCite lists this Repository as inactive. Ask your DataCite Consortium Organization to reactivate it first.',
            'unsupported_type' => 'This is an IGSN catalogue or a RAiD registry. DOI Forge only adds Repositories and periodicals.',
            'unrecognized_type' => "DataCite lists this Repository with a type DOI Forge doesn't recognize. DOI Forge only adds Repositories and periodicals.",
            'no_prefix' => 'DataCite lists no Prefix for this Repository. Ask your DataCite Consortium Organization to assign one first.',
        ],
        'unavailable' => "DataCite can't be reached right now, so nothing was saved. Try again later.",
        'prefix-not-listed' => "DataCite doesn't list this Prefix for :repository. Pick one of its Prefixes.",
        'prefix-taken' => 'Another Repository in DOI Forge already uses this Prefix.',
        'password-rejected' => "DataCite didn't accept this password for :repository.",
        'password-unchecked' => "DataCite can't be reached to check the password, so nothing was saved. Try again later.",
        'password-unchecked-kept' => "DataCite can't be reached to check the password, so the current one stays in place. Try again later.",
    ],
];
