<?php

return [
    'name' => 'Payreceivable',
    'type_prefix' => ['payable' => 'PAY', 'receivable' => 'RCP'],
    'type_trs_prefix' => [
        'payable' => [
            'D' => 'PTD',
            'C' => 'PTC',
        ],
        'receivable' => [
            'D' => 'RTD',
            'C' => 'RTC',
        ],
    ],
    'code_length' => 14,
];
