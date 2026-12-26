<?php

return [
    'dean' => env('COLLEGE_DEAN_EMAIL'),
    'support' => env('COLLEGE_SUPPORT_ENABLED', in_array(env('APP_ENV'), ['local', 'testing', 'browser'], true)),
];
