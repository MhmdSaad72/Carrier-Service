<?php
return [
    'country_code' => env('COUNTRY_CODE', 'SA'),
    'available_countries' => [

        'SA' => [
            'min_length' => 9,
            'max_length' => 15,
            'prefixes' => ['00966' => '', '966' => '', '05' => '5'],
            'start_point' => 5,
            'letter_code' => '+966',
            'number_code' => '00966'
        ],

        'EG' => [
            'min_length' => 10,
            'max_length' => 14,
            'prefixes' => ['0020' => '', '20' => '', '01' => '1'],
            'start_point' => 1,
            'letter_code' => '+20',
            'number_code' => '0020'
        ],

        /**
         * Kuwait:
         * @example With Country Code:
         *  +965 55512345 (Valid international format)
         *  00965 55512345 (Valid international format)
         * @example Without Country Code:
         *  055512345 (Valid local number, starting with 0)
         *  5512345 (Valid local number, typically used for calls within Kuwait)
         */

        'KW' => [
            'min_length' => 8,              // Minimum phone number length in Kuwait
            'max_length' => 13,              // Maximum phone number length in Kuwait
            'prefixes' => [                 // Valid phone prefixes in Kuwait
                '00965' => '',              // International dialing code for Kuwait
                '965' => '',                // International prefix for Kuwait
                '0' => '0'                  // Local prefix for Kuwait (all local numbers start with 0)
            ],
            'start_point' => 0,             // The phone number should start with 0 for local numbers
            'letter_code' => '+965',        // Country code for Kuwait (used in international format)
            'number_code' => '00965'        // Number code for Kuwait (used in international dialing)
        ],

        /**
         * UAE:
         * @example With Country Code:
         *  +971 501234567 (Valid international format)
         *  00971 501234567 (Valid international format)
         * @example Without Country Code:
         *  0501234567 (Valid local number, starting with 05)
         *  501234567 (Valid local number, typically used for calls within UAE)
         */
        'AE' => [
            'min_length' => 9,              // Minimum phone number length in UAE
            'max_length' => 14,              // Maximum phone number length in UAE
            'prefixes' => [                 // Valid phone prefixes in UAE
                '00971' => '',              // International dialing code for UAE
                '971' => '',                // International prefix for UAE
                '05' => '5'                 // Local prefix for UAE, translates to number starting with 5
            ],
            'start_point' => 5,             // The phone number should start with 5 for local numbers
            'letter_code' => '+971',        // Country code for UAE (used in international format)
            'number_code' => '00971'        // Number code for UAE (used in international dialing)
        ],


        /**
         * @example With Country Code:
         ** +97336412345 (Valid international format)
         ** 0097336412345 (Valid international format)
         * @example Without Country Code:
         ** 36412345 (Valid local number, starting with 3)
         ** 6412345 (Valid local number, typically used for calls within Bahrain)
         **/

        'BH' => [
            'min_length' => 8,              // Minimum phone number length in Bahrain
            'max_length' => 13,              // Maximum phone number length in Bahrain
            'prefixes' => [                 // Valid phone prefixes in Bahrain
                '00973' => '',              // International dialing code for Bahrain
                '973' => '',                // International prefix for Bahrain
                '3' => '3'                  // Local prefix for Bahrain, translates to number starting with 3
            ],
            'start_point' => 3,             // The phone number should start with 3 for local numbers
            'letter_code' => '+973',        // Country code for Bahrain (used in international format)
            'number_code' => '00973'        // Number code for Bahrain (used in international dialing)
        ],

        /**
         * Oman:
         * @example With Country Code:
         *  +968 95 412 345 (Valid international format)
         *  00968 95 412 345 (Valid international format)
         * @example Without Country Code:
         *  95412345 (Valid local number, starting with 9)
         *  5412345 (Valid local number, typically used for calls within Oman)
         */
        'OM' => [
            'min_length' => 8,              // Minimum phone number length in Oman
            'max_length' => 13,              // Maximum phone number length in Oman
            'prefixes' => [                 // Valid phone prefixes in Oman
                '00968' => '',              // International dialing code for Oman
                '968' => '',                // International prefix for Oman
                '9' => '9'                  // Local prefix for Oman, translates to number starting with 9
            ],
            'start_point' => 9,             // The phone number should start with 9 for local numbers
            'letter_code' => '+968',        // Country code for Oman (used in international format)
            'number_code' => '00968'        // Number code for Oman (used in international dialing)
        ]
    ]
];
