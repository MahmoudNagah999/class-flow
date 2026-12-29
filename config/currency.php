<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Currency
    |--------------------------------------------------------------------------
    |
    | All monetary amounts in the application are stored and displayed in
    | Egyptian pounds. Changing the code here updates every display that
    | formats money across both Filament panels.
    |
    */

    'code' => 'EGP',

    /*
    |--------------------------------------------------------------------------
    | Currency Symbols
    |--------------------------------------------------------------------------
    |
    | The symbol shown to the user for each supported panel locale.
    |
    */

    'symbols' => [
        'ar' => 'ج.م',
        'en' => 'EGP',
    ],

    'decimals' => 2,
];
