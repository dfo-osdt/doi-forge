<?php

/*
| The DataCite environment is chosen once per deployment, never per Repository. Unset,
| it is DataCite's test API, so production has to be configured on purpose.
*/

return [
    'base_url' => env('DATACITE_BASE_URL', 'https://api.test.datacite.org'),
    'mailto' => env('DATACITE_MAILTO'),
];
