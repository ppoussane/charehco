<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Site administrator
    |--------------------------------------------------------------------------
    |
    | The admin account is created (or promoted) by the AdminSeeder. Set
    | ADMIN_PASSWORD in .env before seeding; it is only used when the
    | account is first created.
    |
    */

    'admin_email' => env('ADMIN_EMAIL', 'ppoussane@gmail.com'),

    'admin_password' => env('ADMIN_PASSWORD'),

    /*
    |--------------------------------------------------------------------------
    | Private site
    |--------------------------------------------------------------------------
    |
    | While SITE_PRIVATE is true, only the admin sees the site. Everyone else
    | gets the sign-in page and nothing more (no sign-ups), and anyone else
    | who signs in is signed out again. Set it to false to open the site.
    |
    */

    'private' => (bool) env('SITE_PRIVATE', false),

    /*
    |--------------------------------------------------------------------------
    | Contact details
    |--------------------------------------------------------------------------
    |
    | Shown on the Contact page until the admin first saves Admin → Site texts;
    | from then on the details saved there are used. Leave a value empty to
    | hide that line. Contact form messages are emailed to the admin and kept
    | in Admin → Messages.
    |
    */

    'contact' => [
        'email' => env('CONTACT_EMAIL'),
        'phone' => env('CONTACT_PHONE'),
        'address' => env('CONTACT_ADDRESS'),
        'address_fa' => env('CONTACT_ADDRESS_FA'),
        'instagram' => env('CONTACT_INSTAGRAM'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Languages
    |--------------------------------------------------------------------------
    |
    | Visitors switch language with the EN / فا switch. The choice is kept in
    | the session and a cookie. "dir" sets the page direction.
    |
    */

    'locales' => [
        'en' => ['name' => 'English', 'short' => 'EN', 'dir' => 'ltr'],
        'fa' => ['name' => 'فارسی', 'short' => 'فا', 'dir' => 'rtl'],
    ],

];
