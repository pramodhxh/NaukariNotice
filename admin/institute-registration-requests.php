<?php
include '../includes/auth.php';
include '../includes/db.php';
require_once '../includes/institute-registration.php';

nnEnsureInstituteRegistrationTable($conn);
$pageTitle = 'Institute Registration Requests';

function irrPost(string $key, string $default = ''): string
{
    return trim((string)($_POST[$key] ?? $default));
}
function irrBind(mysqli_stmt $stmt, string $types, array $params): void
{
    if ($types !== '' && $params) $stmt->bind_param($types, ...$params);
}
function irrInstituteCode(mysqli $conn, int $requestId): string
{
    $base = 'NNI' . str_pad((string)$requestId, 5, '0', STR_PAD_LEFT);
    $candidate = $base;
    $suffix = 1;
    while (true) {
        $stmt = $conn->prepare('SELECT id FROM mock_test_institutes WHERE code=? LIMIT 1');
        $stmt->bind_param('s', $candidate);
        $stmt->execute();
        if (!$stmt->get_result()->fetch_assoc()) return $candidate;
        $candidate = $base . '-' . $suffix++;
    }
}

if (empty($_SESSION['institute_request_admin_csrf'])) {
    $_SESSION['institute_request_admin_csrf'] = bin2hex(random_bytes(24));
}

$message = '';
$messageType = 'success';
$allowedStatuses = ['pending','under_review','more_info','approved','rejected','account_created'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $csrf = (string)($_POST['csrf_token'] ?? '');
        if (!hash_equals((string)$_SESSION['institute_request_admin_csrf'], $csrf)) {
            throw new RuntimeException('Your session expired. Refresh the page and try again.');
        }
        $action = irrPost('action');
        $requestId = max(0, (int)irrPost('request_id', '0'));
        if ($requestId < 1) throw new RuntimeException('Invalid registration request.');

        if ($action === 'update_request') {
            $status = irrPost('status');
            $adminNotes = irrPost('admin_notes');
            if (!in_array($status, $allowedStatuses, true)) throw new RuntimeException('Invalid request status.');
            $stmt = $conn->prepare('UPDATE institute_registration_requests SET status=?,admin_notes=?,reviewed_at=NOW() WHERE id=?');
            $stmt->bind_param('ssi', $status, $adminNotes, $requestId);
            $stmt->execute();
            $message = 'Registration request updated successfully.';
        }

        if ($action === 'create_institute') {
            $conn->begin_transaction();
            $stmt = $conn->prepare('SELECT * FROM institute_registration_requests WHERE id=? FOR UPDATE');
            $stmt->bind_param('i', $requestId);
            $stmt->execute();
            $request = $stmt->get_result()->fetch_assoc();
            if (!$request) throw new RuntimeException('Registration request not found.');
            if ((int)($request['approved_institute_id'] ?? 0) > 0 || $request['status'] === 'account_created') {
                throw new RuntimeException('An institute account has already been created from this request.');
            }

            $code = irrInstituteCode($conn, $requestId);
            $name = trim((string)$request['institute_name']);
            $address = trim((string)$request['address']);
            $contact = trim((string)$request['contact_person']);
            $email = trim((string)$request['email']);
            $mobile = trim((string)$request['mobile']);
            $insert = $conn->prepare('INSERT INTO mock_test_institutes(name,code,address,contact_person,email,mobile,status) VALUES(?,?,?,?,?,?,1)');
            $insert->bind_param('ssssss', $name, $code, $address, $contact, $email, $mobile);
            $insert->execute();
            $instituteId = (int)$conn->insert_id;

            $notes = irrPost('admin_notes', (string)($request['admin_notes'] ?? ''));
            $update = $conn->prepare("UPDATE institute_registration_requests SET status='account_created',approved_institute_id=?,admin_notes=?,reviewed_at=NOW() WHERE id=?");
            $update->bind_param('isi', $instituteId, $notes, $requestId);
            $update->execute();
            $conn->commit();
            $message = 'Institute account created successfully with code ' . $code . '.';
        }
    } catch (Throwable $e) {
        if ($conn->errno || $conn->sqlstate) @ $conn->rollback();
        $message = $e->getMessage();
        $messageType = 'danger';
    }
}

$statusFilter = (string)($_GET['status'] ?? 'all');
if ($statusFilter !== 'all' && !in_array($statusFilter, $allowedStatuses, true)) $statusFilter = 'all';
$search = trim((string)($_GET['q'] ?? ''));
$viewId = max(0, (int)($_GET['view'] ?? 0));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 40;
$offset = ($page - 1) * $perPage;

$counts = array_fill_keys($allowedStatuses, 0);
try {
    $countResult = $conn->query('SELECT status,COUNT(*) total FROM institute_registration_requests GROUP BY status');
    while ($countResult && $row = $countResult->fetch_assoc()) $counts[$row['status']] = (int)$row['total'];
} catch (Throwable $ignored) {}

$where = ['1=1'];
$params = [];
$types = '';
if ($statusFilter !== 'all') {
    $where[] = 'status=?';
    $params[] = $statusFilter;
    $types .= 's';
}
if ($search !== '') {
    $where[] = '(request_code LIKE ? OR institute_name LIKE ? OR contact_person LIKE ? OR mobile LIKE ? OR email LIKE ? OR subjects LIKE ?)';
    $like = '%' . $search . '%';
    for ($i=0; $i<6; $i++) { $params[] = $like; $types .= 's'; }
}
$whereSql = implode(' AND ', $where);

$totalRows = 0;
$rows = [];
try {
    $countStmt = $conn->prepare("SELECT COUNT(*) total FROM institute_registration_requests WHERE $whereSql");
    irrBind($countStmt, $types, $params);
    $countStmt->execute();
    $totalRows = (int)($countStmt->get_result()->fetch_assoc()['total'] ?? 0);

    $listStmt = $conn->prepare("SELECT id,request_code,institute_name,institute_type,contact_person,mobile,email,student_count,subjects,status,approved_institute_id,created_at FROM institute_registration_requests WHERE $whereSql ORDER BY created_at DESC,id DESC LIMIT ? OFFSET ?");
    $listParams = $params; $listParams[] = $perPage; $listParams[] = $offset;
    irrBind($listStmt, $types . 'ii', $listParams);
    $listStmt->execute();
    $rows = $listStmt->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (Throwable $e) {
    $message = $e->getMessage();
    $messageType = 'danger';
}
$totalPages = max(1, (int)ceil($totalRows / $perPage));

$detail = null;
if ($viewId > 0) {
    try {
        $stmt = $conn->prepare('SELECT r.*,i.name AS approved_institute_name,i.code AS approved_institute_code FROM institute_registration_requests r LEFT JOIN mock_test_institutes i ON i.id=r.approved_institute_id WHERE r.id=? LIMIT 1');
        $stmt->bind_param('i', $viewId);
        $stmt->execute();
        $detail = $stmt->get_result()->fetch_assoc();
    } catch (Throwable $e) {
        $message = $e->getMessage();
        $messageType = 'danger';
    }
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>
<style>
.irr-hero{padding:24px;border-radius:20px;color:#fff;background:linear-gradient(135deg,#51218f,#4254cf 58%,#0795a1);box-shadow:0 14px 36px rgba(66,84,207,.2)}.irr-card{border:0;border-radius:18px;box-shadow:0 9px 28px rgba(15,23,42,.07)}.irr-metric{display:block;padding:15px;border:1px solid #e3e8ef;border-radius:15px;background:#fff;text-decoration:none;color:#172033;transition:.2s}.irr-metric:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(15,23,42,.08)}.irr-metric.active{border-color:#4f46e5;background:#eef2ff}.irr-metric strong{font-size:1.35rem}.irr-contact{font-size:.78rem;color:#667085}.irr-subject{max-width:280px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.irr-detail-label{font-size:.68rem;color:#718096;text-transform:uppercase;letter-spacing:.06em;font-weight:750}.irr-detail-value{font-weight:650;color:#182235;overflow-wrap:anywhere}.irr-section{border:1px solid #e3e8ef;border-radius:16px;padding:18px;background:#fff}.irr-section h3{font-size:1rem;font-weight:800;color:#34235f}.irr-notes{min-height:130px}.irr-status-select{min-height:48px;border-radius:11px}@media(max-width:767px){.irr-hero{padding:19px}.irr-card{border-radius:15px}}
</style>
<div class="container-fluid">
    <div class="irr-hero d-flex flex-column flex-lg-row justify-content-between gap-3 align-items-lg-center mb-4"><div><h2 class="mb-1"><i class="bi bi-building-add me-2"></i>Institute Registration Requests</h2><p class="mb-0 opacity-75">Review public requests, record formalities and convert approved requests into private-test institutes.</p></div><div class="d-flex gap-2 flex-wrap"><a class="btn btn-light" target="_blank" href="<?=nnInstituteRegistrationH(SITE_URL)?>/register-institute.php"><i class="bi bi-box-arrow-up-right me-1"></i>Open Registration Form</a><a class="btn btn-outline-light" href="<?=nnInstituteRegistrationH(SITE_URL)?>/admin/institution-mock-tests.php">Institutes &amp; Tests</a></div></div>

    <?php if ($message !== ''): ?><div class="alert alert-<?=nnInstituteRegistrationH($messageType)?> alert-dismissible fade show"><?=nnInstituteRegistrationH($message)?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

    <div class="row g-3 mb-4">
        <?php foreach (['pending','under_review','more_info','approved','rejected','account_created'] as $status): ?><div class="col-6 col-md-4 col-xl-2"><a class="irr-metric <?=$statusFilter===$status?'active':''?>" href="?status=<?=nnInstituteRegistrationH($status)?>"><small class="text-muted"><?=nnInstituteRegistrationH(nnInstituteRegistrationStatusLabel($status))?></small><strong class="d-block mt-1"><?=number_format($counts[$status] ?? 0)?></strong></a></div><?php endforeach; ?>
    </div>

    <?php if ($detail): ?>
        <section class="card irr-card mb-4"><div class="card-header bg-white d-flex flex-wrap justify-content-between gap-2 align-items-center"><div><h3 class="h5 mb-1"><?=nnInstituteRegistrationH($detail['institute_name'])?></h3><span class="badge bg-<?=nnInstituteRegistrationH(nnInstituteRegistrationStatusClass($detail['status']))?>"><?=nnInstituteRegistrationH(nnInstituteRegistrationStatusLabel($detail['status']))?></span> <span class="text-muted small ms-2"><?=nnInstituteRegistrationH($detail['request_code'])?></span></div><a class="btn btn-sm btn-outline-secondary" href="<?=nnInstituteRegistrationH(SITE_URL)?>/admin/institute-registration-requests.php?status=<?=nnInstituteRegistrationH($statusFilter)?>">Close Details</a></div>
        <div class="card-body"><div class="row g-3">
            <div class="col-xl-8"><div class="d-grid gap-3">
                <section class="irr-section"><h3><i class="bi bi-buildings me-2"></i>Institute Information</h3><div class="row g-3"><div class="col-md-6"><div class="irr-detail-label">Institute Type</div><div class="irr-detail-value"><?=nnInstituteRegistrationH($detail['institute_type'])?></div></div><div class="col-md-6"><div class="irr-detail-label">Website</div><div class="irr-detail-value"><?php if ($detail['website']): ?><a target="_blank" rel="noopener" href="<?=nnInstituteRegistrationH($detail['website'])?>"><?=nnInstituteRegistrationH($detail['website'])?></a><?php else: ?>—<?php endif; ?></div></div><div class="col-12"><div class="irr-detail-label">Address</div><div class="irr-detail-value"><?=nl2br(nnInstituteRegistrationH($detail['address']))?><br><?=nnInstituteRegistrationH($detail['district'])?>, <?=nnInstituteRegistrationH($detail['state'])?> <?=nnInstituteRegistrationH($detail['pincode'])?></div></div></div></section>
                <section class="irr-section"><h3><i class="bi bi-person-vcard me-2"></i>Authorised Contact</h3><div class="row g-3"><div class="col-md-4"><div class="irr-detail-label">Contact Person</div><div class="irr-detail-value"><?=nnInstituteRegistrationH($detail['contact_person'])?><?= $detail['designation'] ? '<br><small class="text-muted">'.nnInstituteRegistrationH($detail['designation']).'</small>' : '' ?></div></div><div class="col-md-4"><div class="irr-detail-label">Mobile / Alternate</div><div class="irr-detail-value"><?=nnInstituteRegistrationH($detail['mobile'])?><?= $detail['alternate_mobile'] ? '<br>'.nnInstituteRegistrationH($detail['alternate_mobile']) : '' ?></div></div><div class="col-md-4"><div class="irr-detail-label">Email / WhatsApp</div><div class="irr-detail-value"><?=nnInstituteRegistrationH($detail['email'])?><?= $detail['whatsapp'] ? '<br>'.nnInstituteRegistrationH($detail['whatsapp']) : '' ?></div></div></div></section>
                <section class="irr-section"><h3><i class="bi bi-journal-check me-2"></i>Test Requirement</h3><div class="row g-3"><div class="col-md-4"><div class="irr-detail-label">Students</div><div class="irr-detail-value"><?=number_format((int)$detail['student_count'])?></div></div><div class="col-md-4"><div class="irr-detail-label">Expected Tests</div><div class="irr-detail-value"><?=number_format((int)$detail['expected_tests'])?></div></div><div class="col-md-4"><div class="irr-detail-label">Language / Start Date</div><div class="irr-detail-value"><?=nnInstituteRegistrationH($detail['preferred_language'])?><br><?=nnInstituteRegistrationH($detail['expected_start_date'] ?: 'Not specified')?></div></div><div class="col-12"><div class="irr-detail-label">Subjects</div><div class="irr-detail-value"><?=nl2br(nnInstituteRegistrationH($detail['subjects']))?></div></div><div class="col-12"><div class="irr-detail-label">Question Paper Details</div><div class="irr-detail-value"><?=nl2br(nnInstituteRegistrationH($detail['question_paper_details']))?></div></div><?php if ($detail['additional_requirements']): ?><div class="col-12"><div class="irr-detail-label">Additional Requirements</div><div class="irr-detail-value"><?=nl2br(nnInstituteRegistrationH($detail['additional_requirements']))?></div></div><?php endif; ?></div></section>
                <section class="irr-section"><h3><i class="bi bi-shield-check me-2"></i>Declarations</h3><div class="d-flex flex-wrap gap-2"><span class="badge bg-<?=$detail['formalities_accepted']?'success':'danger'?>">Formalities</span><span class="badge bg-<?=$detail['information_confirmed']?'success':'danger'?>">Information Confirmed</span><span class="badge bg-<?=$detail['authorised_confirmed']?'success':'danger'?>">Authorised</span><span class="badge bg-<?=$detail['contact_consent']?'success':'danger'?>">Contact Consent</span><span class="badge bg-<?=$detail['terms_accepted']?'success':'danger'?>">Terms Accepted</span></div><div class="small text-muted mt-3">Submitted <?=nnInstituteRegistrationH($detail['created_at'])?> · IP <?=nnInstituteRegistrationH($detail['created_ip'] ?: '—')?></div></section>
            </div></div>
            <div class="col-xl-4"><form method="post" class="card border-0 bg-light sticky-xl-top" style="top:85px"><div class="card-body"><input type="hidden" name="csrf_token" value="<?=nnInstituteRegistrationH($_SESSION['institute_request_admin_csrf'])?>"><input type="hidden" name="request_id" value="<?=(int)$detail['id']?>"><h3 class="h6 fw-bold">Review &amp; Action</h3><label class="form-label fw-semibold mt-2">Status</label><select class="form-select irr-status-select" name="status"><?php foreach ($allowedStatuses as $status): ?><option value="<?=nnInstituteRegistrationH($status)?>" <?=$detail['status']===$status?'selected':''?>><?=nnInstituteRegistrationH(nnInstituteRegistrationStatusLabel($status))?></option><?php endforeach; ?></select><label class="form-label fw-semibold mt-3">Internal Admin Notes</label><textarea class="form-control irr-notes" name="admin_notes"><?=nnInstituteRegistrationH($detail['admin_notes'])?></textarea><button class="btn btn-primary w-100 mt-3" name="action" value="update_request"><i class="bi bi-save me-1"></i>Save Review</button><?php if ((int)($detail['approved_institute_id'] ?? 0) < 1): ?><button class="btn btn-success w-100 mt-2" name="action" value="create_institute" onclick="return confirm('Create an active institute account from this request?')"><i class="bi bi-building-check me-1"></i>Approve &amp; Create Institute</button><?php else: ?><div class="alert alert-success mt-3 mb-0"><strong>Institute created</strong><br><?=nnInstituteRegistrationH($detail['approved_institute_name'])?> · <?=nnInstituteRegistrationH($detail['approved_institute_code'])?><br><a class="alert-link" href="<?=nnInstituteRegistrationH(SITE_URL)?>/admin/institution-mock-tests.php?edit_institute=<?=(int)$detail['approved_institute_id']?>">Open institute</a></div><?php endif; ?></div></form></div>
        </div></div></section>
    <?php endif; ?>

    <form method="get" class="card irr-card mb-4"><div class="card-body"><div class="row g-3 align-items-end"><div class="col-md-3"><label class="form-label fw-semibold">Status</label><select class="form-select" name="status"><option value="all">All requests</option><?php foreach ($allowedStatuses as $status): ?><option value="<?=nnInstituteRegistrationH($status)?>" <?=$statusFilter===$status?'selected':''?>><?=nnInstituteRegistrationH(nnInstituteRegistrationStatusLabel($status))?></option><?php endforeach; ?></select></div><div class="col-md-7"><label class="form-label fw-semibold">Search</label><input class="form-control" name="q" value="<?=nnInstituteRegistrationH($search)?>" placeholder="Request ID, institute, contact, mobile, email or subject"></div><div class="col-md-2"><button class="btn btn-primary w-100">Apply Filter</button></div></div></div></form>

    <section class="card irr-card"><div class="card-header bg-white"><h3 class="h5 mb-0">Registration Requests</h3><small class="text-muted"><?=number_format($totalRows)?> matching request(s)</small></div><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Request</th><th>Institute</th><th>Contact</th><th>Students / Subject</th><th>Status</th><th>Submitted</th><th>Action</th></tr></thead><tbody>
        <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-5">No registration requests match the selected filters.</td></tr><?php endif; ?>
        <?php foreach ($rows as $row): ?><tr><td class="text-nowrap"><strong><?=nnInstituteRegistrationH($row['request_code'])?></strong><div class="small text-muted"><?=nnInstituteRegistrationH($row['institute_type'])?></div></td><td style="min-width:210px"><strong><?=nnInstituteRegistrationH($row['institute_name'])?></strong><div class="small text-muted"><?=nnInstituteRegistrationH($row['contact_person'])?></div></td><td style="min-width:190px"><div><?=nnInstituteRegistrationH($row['mobile'])?></div><div class="irr-contact"><?=nnInstituteRegistrationH($row['email'])?></div></td><td><strong><?=number_format((int)$row['student_count'])?></strong><div class="irr-subject small text-muted" title="<?=nnInstituteRegistrationH($row['subjects'])?>"><?=nnInstituteRegistrationH($row['subjects'])?></div></td><td><span class="badge bg-<?=nnInstituteRegistrationH(nnInstituteRegistrationStatusClass($row['status']))?>"><?=nnInstituteRegistrationH(nnInstituteRegistrationStatusLabel($row['status']))?></span></td><td class="text-nowrap"><?=nnInstituteRegistrationH($row['created_at'])?></td><td><a class="btn btn-sm btn-primary" href="?view=<?=(int)$row['id']?>&status=<?=nnInstituteRegistrationH($statusFilter)?>&q=<?=urlencode($search)?>"><i class="bi bi-eye me-1"></i>Review</a></td></tr><?php endforeach; ?>
    </tbody></table></div><?php if ($totalPages > 1): ?><div class="card-footer bg-white"><nav><ul class="pagination mb-0 flex-wrap"><?php for ($p=max(1,$page-2); $p<=min($totalPages,$page+2); $p++): ?><li class="page-item <?=$p===$page?'active':''?>"><a class="page-link" href="?status=<?=urlencode($statusFilter)?>&q=<?=urlencode($search)?>&page=<?=$p?>"><?=$p?></a></li><?php endfor; ?></ul></nav></div><?php endif; ?></section>
</div>
<?php include 'includes/footer.php'; ?>
