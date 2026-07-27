<?php
$types = [
    'admit_card' => [
        'label' => 'Admit Card',
        'page_title' => 'Add Admit Card',
        'page_subtitle' => 'Publish a detailed independent Admit Card page.',
        'title_label' => 'Admit Card Title',
        'download_label' => 'Admit Card Link',
        'download_button_default' => 'Download Admit Card',
        'success_label' => 'Admit Card',
        'legacy_table' => 'admit_cards',
        'legacy_link_column' => 'download_link',
    ],
    'result' => [
        'label' => 'Result',
        'page_title' => 'Add Result',
        'page_subtitle' => 'Publish a detailed independent Result page with up to three server links.',
        'title_label' => 'Result Title',
        'download_label' => 'Result Server 1 Link',
        'download_button_default' => 'Download Result',
        'success_label' => 'Result',
        'legacy_table' => 'results',
        'legacy_link_column' => 'result_link',
    ],
    'syllabus' => [
        'label' => 'Syllabus',
        'page_title' => 'Add Syllabus',
        'page_subtitle' => 'Publish syllabus information, exam pattern, PDF and official links.',
        'title_label' => 'Syllabus Title',
        'download_label' => 'Syllabus Link',
        'download_button_default' => 'Download Syllabus',
        'success_label' => 'Syllabus',
    ],
    'answer_key' => [
        'label' => 'Answer Key',
        'page_title' => 'Add Answer Key',
        'page_subtitle' => 'Publish answer-key information, objection dates and official links.',
        'title_label' => 'Answer Key Title',
        'download_label' => 'Answer Key Link',
        'download_button_default' => 'Download Answer Key',
        'success_label' => 'Answer Key',
    ],
    'admission' => [
        'label' => 'Admission',
        'page_title' => 'Add Admission',
        'page_subtitle' => 'Publish admission details, eligibility, fees, seat matrix and application links.',
        'title_label' => 'Admission Title',
        'download_label' => 'Admission / Prospectus Link',
        'download_button_default' => 'View Admission Details',
        'success_label' => 'Admission',
    ],
    'scholarship' => [
        'label' => 'Scholarship',
        'page_title' => 'Add Scholarship',
        'page_subtitle' => 'Publish scholarship eligibility, benefits, documents and application links.',
        'title_label' => 'Scholarship Title',
        'download_label' => 'Scholarship Link',
        'download_button_default' => 'Apply for Scholarship',
        'success_label' => 'Scholarship',
    ],
    'scheme' => [
        'label' => 'Government Scheme',
        'page_title' => 'Add Government Scheme',
        'page_subtitle' => 'Publish scheme benefits, eligibility, documents and official application links.',
        'title_label' => 'Scheme Title',
        'download_label' => 'Scheme Link',
        'download_button_default' => 'View Scheme',
        'success_label' => 'Government Scheme',
    ],
    'important_link' => [
        'label' => 'Important Link',
        'page_title' => 'Add Important Link',
        'page_subtitle' => 'Publish a detailed resource page with one or more important links.',
        'title_label' => 'Resource Title',
        'download_label' => 'Primary Link',
        'download_button_default' => 'Open Link',
        'success_label' => 'Important Link',
    ],
];

$selectedType = (string)($_POST['content_type'] ?? $_GET['type'] ?? '');

if (!isset($types[$selectedType])) {
    include '../../includes/auth.php';
    include '../includes/header.php';
    include '../includes/sidebar.php';
    ?>
    <style>
    .uce-card{border:1px solid #dde4ee;border-radius:14px;background:#fff;padding:20px;box-shadow:0 7px 24px rgba(22,34,52,.075);height:100%}
    .uce-card h4{font-weight:800;color:#172033}.uce-card p{color:#687386;min-height:48px}
    </style>
    <div class="container-fluid">
        <h2 class="mb-1" style="font-weight:800;color:#172033">Add Content</h2>
        <p class="text-muted mb-4">Choose the manual content type you want to publish.</p>
        <div class="row g-3">
        <?php foreach ($types as $key => $config): ?>
            <div class="col-md-6 col-xl-4">
                <div class="uce-card">
                    <h4><?php echo htmlspecialchars($config['label']); ?></h4>
                    <p><?php echo htmlspecialchars($config['page_subtitle']); ?></p>
                    <a class="btn btn-primary" href="?type=<?php echo urlencode($key); ?>">Create <?php echo htmlspecialchars($config['label']); ?></a>
                </div>
            </div>
        <?php endforeach; ?>
        </div>
    </div>
    <?php include '../includes/footer.php';
    exit;
}

$contentEditorConfig = $types[$selectedType];
$contentEditorConfig['content_type'] = $selectedType;
$contentEditorConfig['manage_url'] = 'manage-content.php';
$contentEditorConfig['show_type_switcher'] = true;

require __DIR__ . '/../admit-cards/_manual-content-editor.php';
?>
<script src="../../assets/js/manual-content-rich-editor.js?v=1.0"></script>
