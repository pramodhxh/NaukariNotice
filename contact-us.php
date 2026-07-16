<?php

$staticPageTitle = 'Contact Us';
$staticPageIcon = '✉️';
$staticPageDescription = 'Contact NaukariNotice for corrections, feedback, copyright concerns, or general enquiries';

if (!defined('CONTACT_EMAIL')) {
    define('CONTACT_EMAIL', 'support@naukarinotice.in');
}

$staticPageSections = [
    [
        'heading' => 'Contact Email',
        'paragraphs' => [
            'Email us at: ' . CONTACT_EMAIL
        ],
        'bullets' => []
    ],
    [
        'heading' => 'What to Include',
        'paragraphs' => [
            'Please include the page URL, job title, a clear description of the issue, and the supporting official source.'
        ],
        'bullets' => [
            'Correction request',
            'Broken application or notification link',
            'Copyright or DMCA concern',
            'General feedback',
            'Business enquiry'
        ]
    ],
    [
        'heading' => 'Response Time',
        'paragraphs' => [
            'We aim to review genuine enquiries within 24 to 48 hours. For urgent recruitment deadlines, always verify the information directly from the official website.'
        ],
        'bullets' => []
    ]
];

include __DIR__ . '/includes/static-page-template.php';
