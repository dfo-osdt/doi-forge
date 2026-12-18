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
];
