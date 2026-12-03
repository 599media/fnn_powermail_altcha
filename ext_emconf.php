<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'Altcha Captcha for Powermail',
    'description' => 'Accessible and GDPR compliant proof-of-work (pow) captcha for powermail, no external service required',
    'version' => '14.0.0',
    'category' => 'service',
    'author' => '599media Dev-Team',
    'author_email' => 'info@599media.de',
    'author_company' => '599media GmbH',
    'constraints' => [
        'depends' => [
            'typo3' => '14.3.0-14.3.99',
            'php' => '8.2.0-8.4.99',
            'powermail' => '14.0.0-14.99.99'
        ]
    ],
    'state' => 'stable',
    'autoload' => [
        'classmap' => [
            'Classes'
        ],
        'psr-4' => [
            'Fnn\\FnnPowermailAltcha\\' => 'Classes'
        ]
    ]
];
