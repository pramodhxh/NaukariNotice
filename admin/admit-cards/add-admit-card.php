<?php
$contentEditorConfig = [
    'content_type' => 'admit_card',
    'page_title' => 'Add Admit Card',
    'page_subtitle' => 'Publish a detailed independent admit-card page without changing the job workflow.',
    'title_label' => 'Admit Card Title',
    'download_label' => 'Admit Card Link',
    'download_button_default' => 'Download Admit Card',
    'success_label' => 'Admit Card',
    'manage_url' => 'manage-admit-cards.php',
    'legacy_table' => 'admit_cards',
    'legacy_link_column' => 'download_link'
];
require __DIR__ . '/_manual-content-editor.php';
