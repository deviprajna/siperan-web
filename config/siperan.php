<?php

return [
    'timezone' => 'Asia/Jakarta',

    'operating_hours' => [
        'start' => '07:00',
        'end'   => '17:00',
    ],

    'min_days_before' => 2,

    'max_duration_hours' => 4,

    'pending_expiry_days' => 3,

    'letter' => [
        'directory' => 'letters',
        'mimes'     => ['pdf', 'jpg', 'jpeg', 'png'],
        'max_kb'    => 5120,
    ],

    'blocking_statuses' => ['approved'],
    'pending_statuses'  => ['pending'],
];