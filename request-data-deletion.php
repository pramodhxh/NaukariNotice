<?php
$staticPageTitle='NN Chess Arena – User Data Deletion Request';
$staticPageIcon='🗑️';
$staticPageDescription='How users can request deletion of their NN Chess Arena account and data associated with Facebook Login';
$staticPageSections=[
    [
        'heading'=>'Request deletion of your NN Chess Arena data',
        'paragraphs'=>[
            'NN Chess Arena is operated by Naukari Notice. If you signed in to NN Chess Arena using Facebook Login, you may request deletion of your account and the personal data associated with that login.',
            'We only use account information needed to identify your player profile and provide the game experience.'
        ],
        'bullets'=>[]
    ],
    [
        'heading'=>'How to request deletion',
        'paragraphs'=>[
            'Send a data deletion request through our Contact Us page or email us using the contact email published on Naukari Notice. Please mention “NN Chess Arena Data Deletion Request” and provide enough information for us to identify the account you want deleted.'
        ],
        'bullets'=>[
            'Your NN Chess Arena display name, if known.',
            'The email address connected to your Facebook Login, if available.',
            'A clear statement that you want your NN Chess Arena account and associated personal data deleted.'
        ]
    ],
    [
        'heading'=>'What we will delete',
        'paragraphs'=>[
            'After we verify the request, we will delete or anonymise personal information associated with the NN Chess Arena account where legally and technically possible.'
        ],
        'bullets'=>[
            'Facebook-linked account identifiers stored for login.',
            'Player profile information associated with the account.',
            'Private or account-specific data that is not required to be retained for security, fraud prevention, legal, or regulatory reasons.'
        ]
    ],
    [
        'heading'=>'Processing time',
        'paragraphs'=>[
            'We aim to process verified deletion requests within 30 days. If additional information is required to identify or verify the account, we may contact you before completing the request.'
        ],
        'bullets'=>[]
    ],
    [
        'heading'=>'Facebook removal option',
        'paragraphs'=>[
            'You may also remove NN Chess Arena from the Apps and Websites section of your Facebook settings. Removing the app from Facebook stops future Facebook Login access, but you should still use this page to request deletion of data already stored by NN Chess Arena.'
        ],
        'bullets'=>[]
    ],
    [
        'heading'=>'Contact',
        'paragraphs'=>[
            'For a data deletion request or privacy question, use the Naukari Notice Contact Us page. Clearly mention NN Chess Arena so we can route your request correctly.'
        ],
        'bullets'=>[]
    ]
];

include __DIR__ . '/includes/static-page-template.php';
