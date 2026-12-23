<?php

declare(strict_types=1);

return [
    'rebootScssPath' => '/assets/scss/reboot.scss',
    'rebootCssPath' => temp_path() . '/reboot.css',

    // Pages of visitors without a session go out without its cookie,
    // public for guest_max_age seconds (for a CDN)
    'drop_guest_cookie' => env('INITDRY_DROP_GUEST_COOKIE', false),
    'guest_max_age' => env('INITDRY_GUEST_MAX_AGE', 600),
];
