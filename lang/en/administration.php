<?php

declare(strict_types=1);

/*
| The account review CSV an Administrator files as evidence of the six-month account
| review (design.md §11.5, AC-02). Its columns match the Users index.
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
    ],

    /*
    | Adding a person from the institution's directory (design.md §11.2).
    */
    'directory' => [
        'unavailable' => "The directory can't be searched right now. Try again later.",
        'not-found' => "This person isn't in the directory any more.",
        'email-held' => "This person's email address belongs to another User, so they can't be added.",
    ],
];
