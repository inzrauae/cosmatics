<?php

/*
| Default store settings. Everything here can be changed later from
| Admin → Settings (values saved there override these defaults).
*/
return [
    'defaults' => [
        'name' => 'AuraGlow Cosmetics By Dasi',
        'domain' => 'auraglow.lk',
        'whatsapp' => '94770000000',
        'phone' => '+94 77 000 0000',
        'email' => 'hello@auraglow.lk',
        'hours' => 'Mon – Sat, 9.00 am – 7.00 pm',
        'onlineHours' => ['days' => [1, 2, 3, 4, 5, 6], 'open' => 9, 'close' => 19],
        'location' => 'Colombo, Sri Lanka',
        'currency' => 'LKR',
        'shippingFee' => 400,
        'freeShippingOver' => 10000,
        'deliveryDays' => '2–4 working days',
        'bank' => [
            'bank' => 'Your Bank Name',
            'branch' => 'Branch',
            'accountName' => 'AuraGlow Cosmetics',
            'accountNo' => '0000 0000 0000',
        ],
        'social' => ['instagram' => '#', 'facebook' => '#', 'tiktok' => '#'],
        'instagramHandle' => '@auraglow.lk',
        'business' => [
            'founder' => 'Dasi',
            'founderPhoto' => '',
            'since' => '',
            'brNumber' => '',
            'address' => '',
        ],
        'stats' => [
            'happyCustomers' => null,
            'ordersDelivered' => null,
            'districtsServed' => 25,
            'averageRating' => null,
        ],
        'confirmWithinHours' => 24,
        'minShelfLifeMonths' => 6,
        'dispatchCutoff' => '2.00 pm',
        // Address that receives "new order" / "new message" emails. Empty = use 'email' above.
        'notifyEmail' => '',
    ],

    'districts' => ['Ampara', 'Anuradhapura', 'Badulla', 'Batticaloa', 'Colombo', 'Galle', 'Gampaha', 'Hambantota',
        'Jaffna', 'Kalutara', 'Kandy', 'Kegalle', 'Kilinochchi', 'Kurunegala', 'Mannar', 'Matale', 'Matara',
        'Monaragala', 'Mullaitivu', 'Nuwara Eliya', 'Polonnaruwa', 'Puttalam', 'Ratnapura', 'Trincomalee', 'Vavuniya'],

    'payment_methods' => ['Cash on Delivery', 'Bank Transfer'],

    // Order workflow. The first five are shown as the customer-facing timeline on track.html.
    'statuses' => [
        'placed' => 'Order placed',
        'confirmed' => 'Confirmed',
        'packed' => 'Packed',
        'shipped' => 'With courier',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ],

    // Secret used by the one-time web installer (/install?key=...). Leave empty to disable it.
    'install_key' => env('INSTALL_KEY', ''),

    // First admin account, created by the seeder if it doesn't exist yet.
    'admin_email' => env('ADMIN_EMAIL'),
    'admin_password' => env('ADMIN_PASSWORD'),
];
