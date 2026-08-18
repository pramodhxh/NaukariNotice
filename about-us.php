<?php
$staticPageTitle='About Us';
$staticPageIcon='🏛️';
$staticPageDescription='Learn about Naukari Notice, how we verify recruitment information, and the standards we follow before publishing updates.';
$staticPageSections=[
    [
        'heading'=>'Who We Are',
        'paragraphs'=>[
            'Naukari Notice is an independent information portal focused on government jobs, private job updates, results, admit cards, answer keys, syllabi, admissions, scholarships, public schemes, career guidance, technology news and exam-practice resources.',
            'Our purpose is to make important recruitment and education information easier to understand without replacing the official notification or the recruiting authority.'
        ],
        'bullets'=>[]
    ],
    [
        'heading'=>'What We Publish',
        'paragraphs'=>[
            'We publish structured summaries of official recruitment notices and related updates so candidates can quickly understand key dates, eligibility, vacancies, application fees, selection process and official links.'
        ],
        'bullets'=>[
            'Government and private job updates',
            'Results, admit cards, answer keys and syllabus updates',
            'Admissions, scholarships and public schemes',
            'Previous-year-paper and practice mock tests',
            'Career, technology and employment-related editorial content'
        ]
    ],
    [
        'heading'=>'How We Verify Information',
        'paragraphs'=>[
            'For recruitment-related content, we prioritise the recruiting organisation, official department website, official notification PDF, authorised application portal and official examination authority as primary sources.',
            'Before publishing or materially updating a post, we aim to verify the organisation name, post title, important dates, vacancy count, eligibility, fee, age criteria, selection process and official links against those sources. Where a detail is unclear or not available in the official source, we avoid presenting an assumption as confirmed information.'
        ],
        'bullets'=>[]
    ],
    [
        'heading'=>'Corrections and Updates',
        'paragraphs'=>[
            'Recruitment information can change after publication. When an authority issues a corrigendum, revised schedule, admit card, answer key, result or other official update, we may update the relevant page while preserving the context candidates need.',
            'If a reader reports a possible error, we review it against the relevant official source before making a correction. Correction requests can be sent through our Contact Us page.'
        ],
        'bullets'=>[]
    ],
    [
        'heading'=>'Independence and Transparency',
        'paragraphs'=>[
            'Naukari Notice is not a government website and is not affiliated with, endorsed by, or operated by any government department, recruitment board or examination authority.',
            'Application decisions, eligibility decisions, fees, examination schedules and recruitment results are controlled only by the relevant official authority. Candidates should always read the official notification before applying.'
        ],
        'bullets'=>[]
    ],
    [
        'heading'=>'Our Commitment to Readers',
        'paragraphs'=>[
            'We aim to provide useful context instead of simply reproducing notices. Our long-term focus is clarity, source transparency, practical guidance and reliable updates that help candidates make informed decisions.'
        ],
        'bullets'=>[
            'Clear links to official sources wherever available',
            'No guarantee of selection, appointment or examination outcome',
            'No collection of recruitment application fees on behalf of authorities',
            'Prompt review of verified factual corrections'
        ]
    ]
];

include __DIR__ . '/includes/static-page-template.php';
