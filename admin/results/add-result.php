<?php
$contentEditorConfig = [
    'content_type' => 'result',
    'page_title' => 'Add Result',
    'page_subtitle' => 'Publish a detailed independent result page without changing the existing job-result workflow.',
    'title_label' => 'Result Title',
    'download_label' => 'Result Server 1 Link',
    'download_button_default' => 'Download Result',
    'success_label' => 'Result',
    'manage_url' => 'manage-results.php',
    'legacy_table' => 'results',
    'legacy_link_column' => 'result_link'
];

require __DIR__ . '/../admit-cards/_manual-content-editor.php';
