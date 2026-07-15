<?php
include '../includes/auth.php'; include '../includes/db.php'; require_once '../includes/admin-functions.php';
function countSql(mysqli $c,string $sql): int { $r=$c->query($sql); return $r?(int)$r->fetch_row()[0]:0; }
$stats=[
['Total Jobs',countSql($conn,"SELECT COUNT(*) FROM jobs WHERE deleted_at IS NULL"),'bi-briefcase'],
['Published',countSql($conn,"SELECT COUNT(*) FROM jobs WHERE deleted_at IS NULL AND publication_status='published'"),'bi-broadcast'],
['Drafts',countSql($conn,"SELECT COUNT(*) FROM jobs WHERE deleted_at IS NULL AND publication_status='draft'"),'bi-file-earmark'],
['Trash',countSql($conn,"SELECT COUNT(*) FROM jobs WHERE deleted_at IS NOT NULL"),'bi-trash'],
['Admit Cards',countSql($conn,"SELECT COUNT(*) FROM jobs WHERE deleted_at IS NULL AND publication_status='published' AND admit_card_link<>''"),'bi-ticket'],
['Results',countSql($conn,"SELECT COUNT(*) FROM jobs WHERE deleted_at IS NULL AND publication_status='published' AND (result_link_1<>'' OR result_link_2<>'' OR result_link_3<>'' OR result_pdf<>'')"),'bi-bar-chart'],
['Answer Keys',countSql($conn,"SELECT COUNT(*) FROM jobs WHERE deleted_at IS NULL AND publication_status='published' AND (answer_key_link<>'' OR answer_key_pdf<>'')"),'bi-check2-square'],
['Syllabus',countSql($conn,"SELECT COUNT(*) FROM jobs WHERE deleted_at IS NULL AND publication_status='published' AND (syllabus_link<>'' OR syllabus_pdf<>'')"),'bi-book'],
['Media Files',countSql($conn,"SELECT COUNT(*) FROM media_files"),'bi-images'],
['Visitors',countSql($conn,"SELECT COUNT(*) FROM visitors"),'bi-people']];
$recent=$conn->query("SELECT id,title,department,publication_status,updated_at FROM jobs WHERE deleted_at IS NULL ORDER BY updated_at DESC LIMIT 8");
$logs=$conn->query("SELECT action,module,description,created_at FROM admin_activity_logs ORDER BY id DESC LIMIT 8");
$pageTitle='Dashboard'; include 'includes/header.php'; include 'includes/sidebar.php'; ?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h2 class="mb-1">Dashboard</h2><div class="text-muted">Content and publishing overview</div></div><a class="btn btn-success" href="<?= SITE_URL ?>/admin/jobs/add-job.php"><i class="bi bi-plus-lg"></i> Add Job</a></div>
<div class="row g-3 mb-4"><?php foreach($stats as $s): ?><div class="col-6 col-md-4 col-xl-3"><div class="card stat-card h-100"><div class="card-body d-flex align-items-center gap-3"><div class="stat-icon"><i class="bi <?= $s[2] ?>"></i></div><div><div class="fs-3 fw-bold"><?= $s[1] ?></div><div class="text-muted small"><?= htmlspecialchars($s[0]) ?></div></div></div></div></div><?php endforeach; ?></div>
<div class="row g-4"><div class="col-xl-8"><div class="card"><div class="card-header bg-white fw-bold">Recently Updated Jobs</div><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Title</th><th>Department</th><th>Status</th><th>Updated</th></tr></thead><tbody><?php while($j=$recent->fetch_assoc()): ?><tr><td><a href="jobs/edit-job.php?id=<?= $j['id'] ?>"><?= htmlspecialchars($j['title']) ?></a></td><td><?= htmlspecialchars($j['department']??'') ?></td><td><span class="badge <?= $j['publication_status']==='published'?'bg-success':'bg-secondary' ?>"><?= ucfirst($j['publication_status']) ?></span></td><td><?= htmlspecialchars($j['updated_at']) ?></td></tr><?php endwhile; ?></tbody></table></div></div></div><div class="col-xl-4"><div class="card"><div class="card-header bg-white fw-bold">Recent Activity</div><div class="list-group list-group-flush"><?php while($l=$logs->fetch_assoc()): ?><div class="list-group-item"><div class="fw-semibold"><?= htmlspecialchars($l['action']) ?></div><div class="small text-muted"><?= htmlspecialchars($l['module'].' · '.$l['created_at']) ?></div><div class="small"><?= htmlspecialchars($l['description']) ?></div></div><?php endwhile; ?></div></div></div></div>
<?php include 'includes/footer.php'; ?>