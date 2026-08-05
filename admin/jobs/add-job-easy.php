<?php
include '../../includes/auth.php';
include '../../includes/db.php';
require_once '../../includes/job-type.php';

$pageTitle = 'Add Job — Easy Editor';
$requestedJobType = normalizeJobType($_GET['job_type'] ?? 'government');
include '../includes/header.php';
include '../includes/sidebar.php';
?>

<style>
.easy-job-wrap{max-width:1180px;margin:0 auto 40px}.easy-job-hero{background:linear-gradient(135deg,#0f2b5b,#5b2acb);color:#fff;border-radius:18px;padding:24px 28px;margin-bottom:20px;box-shadow:0 16px 38px rgba(15,43,91,.18)}.easy-job-hero h2{margin:0 0 6px;font-weight:800}.easy-job-hero p{margin:0;opacity:.9}.easy-card{border:1px solid #e4e8f0;border-radius:16px;background:#fff;margin-bottom:18px;box-shadow:0 8px 26px rgba(15,43,91,.06);overflow:hidden}.easy-card-head{display:flex;align-items:center;gap:10px;padding:16px 20px;border-bottom:1px solid #edf0f5;font-weight:800;color:#17223b}.easy-step{display:inline-flex;width:28px;height:28px;border-radius:50%;align-items:center;justify-content:center;background:#612bd1;color:#fff;font-size:14px}.easy-card-body{padding:20px}.easy-grid{display:grid;grid-template-columns:repeat(12,1fr);gap:16px}.easy-col-12{grid-column:span 12}.easy-col-8{grid-column:span 8}.easy-col-6{grid-column:span 6}.easy-col-4{grid-column:span 4}.easy-col-3{grid-column:span 3}.easy-label{font-weight:700;margin-bottom:7px;display:block;color:#24324a}.easy-help{font-size:12px;color:#6d7788;margin-top:5px}.easy-input,.easy-select,.easy-textarea{width:100%;border:1px solid #d8deea;border-radius:10px;padding:11px 12px;background:#fff;transition:.2s}.easy-input:focus,.easy-select:focus,.easy-textarea:focus{border-color:#6635d6;box-shadow:0 0 0 3px rgba(102,53,214,.1);outline:none}.easy-textarea{min-height:110px;resize:vertical}.editor-toolbar{display:flex;gap:6px;flex-wrap:wrap;padding:10px;border:1px solid #dfe4ed;border-bottom:0;border-radius:12px 12px 0 0;background:#f8f9fc}.editor-toolbar button{border:1px solid #dce2ec;background:#fff;border-radius:7px;padding:7px 10px;font-weight:700}.editor-surface{min-height:360px;border:1px solid #dfe4ed;border-radius:0 0 12px 12px;padding:18px;outline:none;line-height:1.7}.editor-surface:focus{border-color:#6635d6;box-shadow:0 0 0 3px rgba(102,53,214,.08)}.quick-box{background:#f7f4ff;border:1px solid #e3d9ff;border-radius:12px;padding:14px 16px;margin-bottom:18px;color:#4a2a87}.easy-accordion summary{cursor:pointer;font-weight:800;padding:16px 20px;list-style:none}.easy-accordion summary::-webkit-details-marker{display:none}.easy-accordion[open] summary{border-bottom:1px solid #edf0f5}.link-row{display:grid;grid-template-columns:1fr 2fr;gap:12px;margin-bottom:12px}.sticky-actions{position:sticky;bottom:0;z-index:5;background:rgba(255,255,255,.96);backdrop-filter:blur(10px);border:1px solid #e0e5ef;border-radius:14px;padding:13px 16px;display:flex;justify-content:space-between;gap:12px;box-shadow:0 -10px 28px rgba(15,43,91,.09)}.btn-easy-primary{background:linear-gradient(135deg,#5c2bd1,#7a3fe0);color:#fff;border:0;border-radius:10px;padding:11px 22px;font-weight:800}.btn-easy-secondary{background:#eef1f6;color:#25314a;border:0;border-radius:10px;padding:11px 18px;font-weight:700}.required{color:#dc3545}@media(max-width:900px){.easy-col-8,.easy-col-6,.easy-col-4,.easy-col-3{grid-column:span 12}.link-row{grid-template-columns:1fr}.sticky-actions{position:static;flex-direction:column}.sticky-actions button{width:100%}}
</style>

<div class="easy-job-wrap">
  <div class="easy-job-hero">
    <h2><i class="bi bi-file-earmark-plus"></i> Add New Job — Easy Editor</h2>
    <p>Paste the complete job article once, add quick details and publish. Existing Add Job remains unchanged.</p>
  </div>

  <div class="quick-box"><strong>Fast workflow:</strong> Enter title → paste complete article → fill quick listing details → add links → publish.</div>

  <form method="post" action="add-job.php" enctype="multipart/form-data" id="easyJobForm">
    <input type="hidden" name="submit_action" id="submitAction" value="publish">
    <input type="hidden" name="description" id="descriptionField">

    <section class="easy-card">
      <div class="easy-card-head"><span class="easy-step">1</span> Basic Information</div>
      <div class="easy-card-body easy-grid">
        <div class="easy-col-3"><label class="easy-label">Job Type <span class="required">*</span></label><select class="easy-select" name="job_type"><option value="government" <?= $requestedJobType==='government'?'selected':'' ?>>Government Job</option><option value="private" <?= $requestedJobType==='private'?'selected':'' ?>>Private Job</option></select></div>
        <div class="easy-col-6"><label class="easy-label">Job Title <span class="required">*</span></label><input class="easy-input" name="title" id="jobTitle" required placeholder="Example: SSC CGL Recruitment 2026 – Apply Online for 14582 Posts"></div>
        <div class="easy-col-3"><label class="easy-label">Slug Preview</label><input class="easy-input" id="slugPreview" readonly placeholder="generated-automatically"></div>
        <div class="easy-col-12"><label class="easy-label">Short Summary</label><textarea class="easy-textarea" name="short_description" maxlength="500" placeholder="Write a concise 2–3 line summary for listing cards and the page introduction."></textarea></div>
      </div>
    </section>

    <section class="easy-card">
      <div class="easy-card-head"><span class="easy-step">2</span> Complete Job Post</div>
      <div class="easy-card-body">
        <div class="editor-toolbar" role="toolbar" aria-label="Article formatting toolbar">
          <button type="button" data-cmd="bold">B</button><button type="button" data-cmd="italic"><em>I</em></button><button type="button" data-cmd="underline"><u>U</u></button>
          <button type="button" data-block="h2">H2</button><button type="button" data-block="h3">H3</button>
          <button type="button" data-cmd="insertUnorderedList">• List</button><button type="button" data-cmd="insertOrderedList">1. List</button>
          <button type="button" id="insertLink">🔗 Link</button><button type="button" id="clearFormat">Clear</button>
        </div>
        <div id="articleEditor" class="editor-surface" contenteditable="true" data-placeholder="Paste the complete formatted job post here…"></div>
        <div class="easy-help">Headings, paragraphs, bullets and pasted links are supported. Content is saved in the existing job description field.</div>
      </div>
    </section>

    <section class="easy-card">
      <div class="easy-card-head"><span class="easy-step">3</span> Quick Listing Details</div>
      <div class="easy-card-body easy-grid">
        <div class="easy-col-4"><label class="easy-label">Department / Organisation</label><input class="easy-input" name="department" placeholder="Staff Selection Commission"></div>
        <div class="easy-col-4"><label class="easy-label">Total Vacancies</label><input class="easy-input" name="vacancies" inputmode="numeric" placeholder="14582"></div>
        <div class="easy-col-4"><label class="easy-label">Qualification</label><input class="easy-input" name="qualification" placeholder="Bachelor's Degree"></div>
        <div class="easy-col-4"><label class="easy-label">Location</label><input class="easy-input" name="location" placeholder="All India"></div>
        <div class="easy-col-4"><label class="easy-label">Last Date</label><input class="easy-input" name="last_date" placeholder="04 July 2026"></div>
        <div class="easy-col-4"><label class="easy-label">Salary</label><input class="easy-input" name="salary" placeholder="₹35,400 – ₹1,12,400"></div>
      </div>
    </section>

    <section class="easy-card">
      <div class="easy-card-head"><span class="easy-step">4</span> Important Links</div>
      <div class="easy-card-body">
        <div class="link-row"><input class="easy-input" value="Apply Online" readonly><input class="easy-input" type="url" name="apply_link" placeholder="https://..."></div>
        <div class="link-row"><input class="easy-input" value="Download Notification" readonly><input class="easy-input" type="url" name="notification_link" placeholder="https://..."></div>
        <div class="link-row"><input class="easy-input" value="Official Website" readonly><input class="easy-input" type="url" name="official_website" placeholder="https://..."></div>
      </div>
    </section>

    <details class="easy-card easy-accordion">
      <summary>Optional: Important Dates, Fees, Eligibility & Vacancy Details</summary>
      <div class="easy-card-body easy-grid">
        <div class="easy-col-6"><label class="easy-label">Important Dates</label><textarea class="easy-textarea" name="important_dates_content" placeholder="Notification Date: ...&#10;Application Start: ...&#10;Last Date: ..."></textarea></div>
        <div class="easy-col-6"><label class="easy-label">Application Fees</label><textarea class="easy-textarea" name="application_fee" placeholder="General/OBC/EWS: ₹...&#10;SC/ST/Female: ₹..."></textarea></div>
        <div class="easy-col-6"><label class="easy-label">Age Limit & Eligibility</label><textarea class="easy-textarea" name="age_limit" placeholder="Minimum Age: ...&#10;Maximum Age: ...&#10;Relaxation: ..."></textarea></div>
        <div class="easy-col-6"><label class="easy-label">Vacancy Details / Table HTML</label><textarea class="easy-textarea" name="vacancy_details" placeholder="Paste vacancy table or vacancy details here."></textarea><div class="easy-help">The existing advanced Vacancy Builder remains available in the original Add Job editor during this first phase.</div></div>
      </div>
    </details>

    <details class="easy-card easy-accordion">
      <summary>Optional: Additional Sections</summary>
      <div class="easy-card-body easy-grid">
        <div class="easy-col-6"><label class="easy-label">Selection Process</label><textarea class="easy-textarea" name="selection_process"></textarea></div>
        <div class="easy-col-6"><label class="easy-label">How to Apply</label><textarea class="easy-textarea" name="how_to_apply"></textarea></div>
        <div class="easy-col-12"><label class="easy-label">Important Instructions</label><textarea class="easy-textarea" name="important_instructions"></textarea></div>
      </div>
    </details>

    <div class="sticky-actions">
      <button type="button" class="btn-easy-secondary" id="saveDraft"><i class="bi bi-save"></i> Save as Draft</button>
      <div><a href="add-job.php" class="btn-easy-secondary text-decoration-none me-2">Open Advanced Editor</a><button type="submit" class="btn-easy-primary"><i class="bi bi-send"></i> Publish Job</button></div>
    </div>
  </form>
</div>

<script>
(function(){
 const title=document.getElementById('jobTitle'),slug=document.getElementById('slugPreview'),editor=document.getElementById('articleEditor'),hidden=document.getElementById('descriptionField'),form=document.getElementById('easyJobForm');
 function makeSlug(v){return v.toLowerCase().normalize('NFKD').replace(/[^a-z0-9]+/g,'-').replace(/^-+|-+$/g,'').slice(0,180)}
 title.addEventListener('input',()=>slug.value=makeSlug(title.value));
 document.querySelectorAll('[data-cmd]').forEach(btn=>btn.addEventListener('click',()=>{editor.focus();document.execCommand(btn.dataset.cmd,false,null)}));
 document.querySelectorAll('[data-block]').forEach(btn=>btn.addEventListener('click',()=>{editor.focus();document.execCommand('formatBlock',false,btn.dataset.block)}));
 document.getElementById('insertLink').addEventListener('click',()=>{const url=prompt('Paste link URL');if(url){editor.focus();document.execCommand('createLink',false,url)}});
 document.getElementById('clearFormat').addEventListener('click',()=>{editor.focus();document.execCommand('removeFormat',false,null)});
 function sync(){hidden.value=editor.innerHTML.trim()}
 form.addEventListener('submit',sync);
 document.getElementById('saveDraft').addEventListener('click',()=>{document.getElementById('submitAction').value='draft';sync();form.submit()});
})();
</script>

<?php include '../includes/footer.php'; ?>