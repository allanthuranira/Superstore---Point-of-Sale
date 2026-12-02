<?php
// Central configuration. You normally never need to touch this file -
// almost everything (store name, currency, units, metrics shown) is editable in the UI.
return [
    'app_name'   => 'SuperStore Manager',
    'db_path'    => __DIR__ . '/data/store.sqlite',
    'timezone'   => 'Africa/Nairobi',   // change to your timezone
    'items_per_page' => 50,
];
