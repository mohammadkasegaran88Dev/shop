<?php
// config/payment.php
return [
    'default' => env('PAYMENT_GATEWAY', 'zarinpal'),

    'zarinpal' => [
        'merchant_id' => env('ZARINPAL_MERCHANT_ID'),
        'sandbox' => env('ZARINPAL_SANDBOX', true),
    ],
];
