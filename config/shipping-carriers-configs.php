<?php
return [
    'jt' => [
        'base_url' => env('JT_EXPRESS_BASE_URL', 'https://demoopenapi.jtjms-sa.com/webopenplatformapi/api/'), // https://openapi.jtjms-sa.com/webopenplatformapi/api/
        'apiAccount' => env('JT_EXPRESS_API_ACCOUNT', '292508153084379141'), // 478830340652142646
        'customerCode' => env('JT_EXPRESS_CUSTOMER_CODE', 'J0086024173'), // J0086002171
        'password' => env('JT_EXPRESS_CUSTOMER_PASSWORD', 'Aa123456'), // Raza1234
        'privateKey' => env('JT_EXPRESS_PRIVATE_KEY', 'a0a1047cce70493c9d5d29704f05d0d9'), // 520916dbf55e4df594240c0448284612
        'create_awb_url' => 'order/addOrder',
        'tracking_url' => 'logistics/trace',
        'label_url' => 'order/printOrder'

    ],
    'barq' => [
        'credentials' => [
            "email" => env('BARQ_EMAIL', 'karimedrees@storagestation.net'),
            "password" => env('BARQ_PASSWORD', '2014093a'),
        ],
        'base_url' => env('BARQ_BASE_URL', 'https://staging.barqfleet.com/'),
    ],

    'smsa' => [
        'api_key_val' => env('SMSA_API_KEY_PROD'),
        'WSDL_PASSKEY' => env('SMSA_WSDL_PASSKEY'),
    ],
    'third_mile' => [
        'credentials' => [
            'username' => env('SHIPOX_USERNAME', 'mhmd_saad@3rdmile.net'),
            'password' => env('SHIPOX_PASSWORD', 'BolesaAdmin123'),
            'remember_me' => true
        ]
    ],

];
