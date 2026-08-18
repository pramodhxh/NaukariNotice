<?php
$staticPageTitle='Editorial Policy';
$staticPageIcon='✅';
$staticPageDescription='Our standards for sourcing, verification, corrections, transparency and responsible publishing on Naukari Notice.';
$staticPageSections=[
    [
        'heading'=>'Primary Source Policy',
        'paragraphs'=>[
            'Recruitment and examination information should be based primarily on first-party sources such as official notifications, department websites, recruitment boards, examination authorities and authorised application portals.',
            'Third-party reports may help us discover an update, but important eligibility, date, fee, vacancy and application information should be checked against an official source before it is presented as verified.'
        ],
        'bullets'=>[]
    ],
    [
        'heading'=>'Verification Before Publication',
        'paragraphs'=>[
            'Before publishing a job or examination update, we aim to verify the identity of the recruiting authority, advertisement or notification details, important dates, vacancy information, qualification, age criteria, fee, selection process and official links.',
            'Where an official notice is ambiguous, incomplete or unavailable, we aim to label the uncertainty instead of filling the gap with an assumption.'
        ],
        'bullets'=>[]
    ],
    [
        'heading'=>'Original Presentation and Reader Value',
        'paragraphs'=>[
            'Our editorial goal is not to reproduce an official notification word-for-word. We organise the information into practical sections and add reader-focused context such as eligibility summaries, application steps, selection-process explanations, important cautions and direct official-source navigation.',
            'Editorial and technology articles are expected to explain why a development matters to students, job seekers or professionals rather than merely restating widely available headlines.'
        ],
        'bullets'=>[]
    ],
    [
        'heading'=>'Corrections',
        'paragraphs'=>[
            'Verified factual errors are corrected after checking the relevant official or primary source. Material changes may also be made when an authority publishes a corrigendum, revised date, result, admit card, answer key or other update.',
            'Readers can report a suspected error through our Contact Us page and should include the affected page URL and supporting official source whenever possible.'
        ],
        'bullets'=>[]
    ],
    [
        'heading'=>'Links and Application Safety',
        'paragraphs'=>[
            'Where possible, application, notification and official-website links point to the relevant authority or authorised portal. Candidates should verify the destination and read the official notification before submitting personal information or paying any fee.',
            'Naukari Notice does not determine candidate eligibility, accept recruitment applications on behalf of authorities, or guarantee selection.'
        ],
        'bullets'=>[]
    ],
    [
        'heading'=>'Independence and Advertising',
        'paragraphs'=>[
            'Advertising, sponsorship or other commercial relationships do not determine which recruitment updates we cover or change the factual requirements stated by an official authority.',
            'Sponsored or promotional material, when used, should be distinguishable from normal editorial information.'
        ],
        'bullets'=>[]
    ],
    [
        'heading'=>'Use of Automation and Editorial Review',
        'paragraphs'=>[
            'Software and automated tools may assist with formatting, data organisation, language support or workflow efficiency. They do not replace the need to check important recruitment facts against the underlying source.',
            'Information that can materially affect a candidate, including dates, eligibility, fees and application links, should be reviewed against the relevant official material before publication whenever that material is available.'
        ],
        'bullets'=>[]
    ]
];

include __DIR__ . '/includes/static-page-template.php';
