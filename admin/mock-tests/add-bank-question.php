<?php
include '../../includes/auth.php';
include '../../includes/db.php';

$pageTitle = 'Add Question to Bank';
$message = '';
$messageType = 'danger';

$ready = ($r = $conn->query("SHOW TABLES LIKE 'mock_question_bank'")) && $r->num_rows > 0;
if (!$ready) {
    include '../includes/header.php';
    include '../includes/sidebar.php';
    echo '<div class="alert alert-warning">Import <code>migrations/20260723_create_mock_question_bank.sql</code> first.</div>';
    include '../includes/footer.php';
    exit;
}

$values = [
    'exam_tag' => '', 'subject' => '', 'topic' => '', 'difficulty' => 'medium',
    'question_en' => '', 'question_hi' => '',
    'option_a_en' => '', 'option_a_hi' => '',
    'option_b_en' => '', 'option_b_hi' => '',
    'option_c_en' => '', 'option_c_hi' => '',
    'option_d_en' => '', 'option_d_hi' => '',
    'correct_option' => 'A',
    'explanation_en' => '', 'explanation_hi' => '',
    'marks' => '1', 'negative_marks' => '0.25',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $key => $default) {
        $values[$key] = trim((string)($_POST[$key] ?? $default));
    }
    $values['difficulty'] = in_array($values['difficulty'], ['easy', 'medium', 'hard'], true) ? $values['difficulty'] : 'medium';
    $values['correct_option'] = strtoupper($values['correct_option']);

    $required = [
        'exam_tag', 'subject', 'question_en', 'question_hi',
        'option_a_en', 'option_a_hi', 'option_b_en', 'option_b_hi',
        'option_c_en', 'option_c_hi', 'option_d_en', 'option_d_hi'
    ];
    $missing = array_filter($required, fn($key) => $values[$key] === '');

    if ($missing) {
        $message = 'Please fill all required English and Hindi fields.';
    } elseif (!in_array($values['correct_option'], ['A', 'B', 'C', 'D'], true)) {
        $message = 'Correct option must be A, B, C or D.';
    } else {
        $marks = max(0, (float)$values['marks']);
        $negative = max(0, (float)$values['negative_marks']);

        $dup = $conn->prepare('SELECT id FROM mock_question_bank WHERE question_en=? AND question_hi=? LIMIT 1');
        $dup->bind_param('ss', $values['question_en'], $values['question_hi']);
        $dup->execute();
        if ($dup->get_result()->fetch_assoc()) {
            $message = 'This bilingual question already exists in the Question Bank.';
        } else {
            $conn->begin_transaction();
            try {
                $q = $conn->prepare('INSERT INTO mock_question_bank(exam_tag,subject,topic,difficulty,question_en,question_hi,explanation_en,explanation_hi,marks,negative_marks) VALUES(?,?,?,?,?,?,?,?,?,?)');
                $q->bind_param(
                    'ssssssssdd',
                    $values['exam_tag'], $values['subject'], $values['topic'], $values['difficulty'],
                    $values['question_en'], $values['question_hi'], $values['explanation_en'], $values['explanation_hi'],
                    $marks, $negative
                );
                $q->execute();
                $questionId = (int)$conn->insert_id;

                $option = $conn->prepare('INSERT INTO mock_question_bank_options(question_id,option_key,option_en,option_hi,is_correct) VALUES(?,?,?,?,?)');
                foreach (['A', 'B', 'C', 'D'] as $letter) {
                    $key = strtolower($letter);
                    $isCorrect = $values['correct_option'] === $letter ? 1 : 0;
                    $optionEn = $values['option_' . $key . '_en'];
                    $optionHi = $values['option_' . $key . '_hi'];
                    $option->bind_param('isssi', $questionId, $letter, $optionEn, $optionHi, $isCorrect);
                    $option->execute();
                }

                $conn->commit();
                header('Location: question-bank.php?added=1');
                exit;
            } catch (Throwable $e) {
                $conn->rollback();
                $message = 'Question could not be saved: ' . $e->getMessage();
            }
        }
    }
}

$examSuggestions = $conn->query("SELECT DISTINCT exam_tag FROM mock_question_bank WHERE exam_tag<>'' ORDER BY exam_tag");
$subjectSuggestions = $conn->query("SELECT DISTINCT subject FROM mock_question_bank WHERE subject<>'' ORDER BY subject");
$topicSuggestions = $conn->query("SELECT DISTINCT topic FROM mock_question_bank WHERE topic IS NOT NULL AND topic<>'' ORDER BY topic");

include '../includes/header.php';
include '../includes/sidebar.php';
?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="mb-1">Add Question Manually</h2>
            <p class="text-muted mb-0">Create one reusable English and Hindi question in the Question Bank.</p>
        </div>
        <a class="btn btn-outline-secondary" href="question-bank.php">Back to Question Bank</a>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?= htmlspecialchars($messageType) ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form method="post">
        <div class="card mb-3">
            <div class="card-header fw-bold">Classification and Marking</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label">Exam Tag *</label><input class="form-control" name="exam_tag" list="examList" value="<?= htmlspecialchars($values['exam_tag']) ?>" required></div>
                    <div class="col-md-4"><label class="form-label">Subject *</label><input class="form-control" name="subject" list="subjectList" value="<?= htmlspecialchars($values['subject']) ?>" required></div>
                    <div class="col-md-4"><label class="form-label">Topic</label><input class="form-control" name="topic" list="topicList" value="<?= htmlspecialchars($values['topic']) ?>"></div>
                    <div class="col-md-4"><label class="form-label">Difficulty</label><select class="form-select" name="difficulty"><option value="easy" <?= $values['difficulty']==='easy'?'selected':'' ?>>Easy</option><option value="medium" <?= $values['difficulty']==='medium'?'selected':'' ?>>Medium</option><option value="hard" <?= $values['difficulty']==='hard'?'selected':'' ?>>Hard</option></select></div>
                    <div class="col-md-4"><label class="form-label">Marks</label><input class="form-control" type="number" step="0.01" min="0" name="marks" value="<?= htmlspecialchars($values['marks']) ?>"></div>
                    <div class="col-md-4"><label class="form-label">Negative Marks</label><input class="form-control" type="number" step="0.01" min="0" name="negative_marks" value="<?= htmlspecialchars($values['negative_marks']) ?>"></div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header fw-bold">Question</div>
            <div class="card-body"><div class="row g-3"><div class="col-md-6"><label class="form-label">Question (English) *</label><textarea class="form-control" rows="4" name="question_en" required><?= htmlspecialchars($values['question_en']) ?></textarea></div><div class="col-md-6"><label class="form-label">Question (Hindi) *</label><textarea class="form-control" rows="4" name="question_hi" required><?= htmlspecialchars($values['question_hi']) ?></textarea></div></div></div>
        </div>

        <div class="card mb-3">
            <div class="card-header fw-bold">Options</div>
            <div class="card-body">
                <?php foreach (['A','B','C','D'] as $letter): $key=strtolower($letter); ?>
                    <div class="row g-3 align-items-end mb-3">
                        <div class="col-md-1"><label class="form-label">Option</label><div class="form-control text-center fw-bold bg-light"><?= $letter ?></div></div>
                        <div class="col-md-5"><label class="form-label">English *</label><input class="form-control" name="option_<?= $key ?>_en" value="<?= htmlspecialchars($values['option_'.$key.'_en']) ?>" required></div>
                        <div class="col-md-5"><label class="form-label">Hindi *</label><input class="form-control" name="option_<?= $key ?>_hi" value="<?= htmlspecialchars($values['option_'.$key.'_hi']) ?>" required></div>
                        <div class="col-md-1 text-center"><div class="form-check"><input class="form-check-input" type="radio" name="correct_option" value="<?= $letter ?>" <?= $values['correct_option']===$letter?'checked':'' ?> required><label class="form-check-label small">Correct</label></div></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header fw-bold">Answer Explanation</div>
            <div class="card-body"><div class="row g-3"><div class="col-md-6"><label class="form-label">Explanation (English)</label><textarea class="form-control" rows="4" name="explanation_en"><?= htmlspecialchars($values['explanation_en']) ?></textarea></div><div class="col-md-6"><label class="form-label">Explanation (Hindi)</label><textarea class="form-control" rows="4" name="explanation_hi"><?= htmlspecialchars($values['explanation_hi']) ?></textarea></div></div></div>
        </div>

        <div class="d-flex gap-2"><button class="btn btn-success btn-lg">Save to Question Bank</button><a class="btn btn-outline-secondary btn-lg" href="question-bank.php">Cancel</a></div>
    </form>

    <datalist id="examList"><?php while($x=$examSuggestions->fetch_assoc()):?><option value="<?= htmlspecialchars($x['exam_tag']) ?>"><?php endwhile;?></datalist>
    <datalist id="subjectList"><?php while($x=$subjectSuggestions->fetch_assoc()):?><option value="<?= htmlspecialchars($x['subject']) ?>"><?php endwhile;?></datalist>
    <datalist id="topicList"><?php while($x=$topicSuggestions->fetch_assoc()):?><option value="<?= htmlspecialchars($x['topic']) ?>"><?php endwhile;?></datalist>
</div>
<?php include '../includes/footer.php'; ?>