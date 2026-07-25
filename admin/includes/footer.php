<?php
/*
 * Notify IndexNow only after a successful published POST has completed.
 * This runs after the database work and never interrupts the admin workflow.
 */
if (
    ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' &&
    ($publicationStatus ?? '') === 'published' &&
    ($messageType ?? 'success') !== 'danger' &&
    !empty($slug) &&
    defined('SITE_URL')
) {
    require_once dirname(__DIR__, 2) . '/includes/search-engine-notify.php';

    $publicPath = '';
    if (!empty($contentType)) {
        $manualRoutes = [
            'result' => 'result', 'admit_card' => 'admit-card', 'answer_key' => 'answer-key',
            'syllabus' => 'syllabus', 'admission' => 'admission', 'scholarship' => 'scholarship',
            'scheme' => 'scheme', 'important_link' => 'important-link',
        ];
        $route = $manualRoutes[(string) $contentType] ?? '';
        if ($route !== '') $publicPath = '/' . $route . '/' . rawurlencode((string) $slug);
    } else {
        $publicPath = '/job/' . rawurlencode((string) $slug);
    }
    if ($publicPath !== '') nnNotifyIndexNow([rtrim((string) SITE_URL, '/') . $publicPath]);
}
?>
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<?php if (str_contains(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '', '/admin/jobs/import-notification.php')): ?>
<script>
(() => {
'use strict';
const normalizeLines = text => String(text || '').replace(/\r\n?/g,'\n').split(/\n+/)
 .map(line=>line.replace(/\s+/g,' ').trim().replace(/^[\-|•●▪\s]+|[\-|•●▪\s]+$/g,''))
 .filter(line=>line&&line.length<=600).filter((line,index,all)=>all.indexOf(line)===index);
const keywordLines=(lines,keywords,after=1,limit=18)=>{const found=[];lines.forEach((line,index)=>{if(found.length>=limit)return;const lower=line.toLowerCase();if(!keywords.some(k=>lower.includes(k)))return;for(let i=index;i<=Math.min(lines.length-1,index+after)&&found.length<limit;i++){if(!found.includes(lines[i]))found.push(lines[i]);}});return found;};
const firstMatch=(lines,patterns)=>{for(const line of lines){for(const pattern of patterns){const m=line.match(pattern);if(m)return String(m[1]||m[0]).trim();}}return '';};
const parsePdfTextLocally=payload=>{const lines=normalizeLines(payload.extracted_text);if(lines.length<5)throw new Error('Not enough readable text was found. This may be a scanned/image-only PDF.');
const dates=keywordLines(lines,['last date','closing date','application begin','start date','exam date','fee payment','correction','admit card'],1,18);
const fees=keywordLines(lines,['application fee','examination fee','processing fee','general/obc','sc/st','fee payable'],2,16);
const age=keywordLines(lines,['age limit','minimum age','maximum age','age relaxation','upper age'],2,18);
const eligibility=keywordLines(lines,['qualification','educational qualification','eligibility','degree','diploma','class 10','class 12','graduation'],2,18);
const howTo=keywordLines(lines,['how to apply','mode of application','apply online','application process','steps to apply'],3,18);
const selection=keywordLines(lines,['selection process','selection procedure','written examination','interview','skill test','merit list'],2,14);
const instructions=keywordLines(lines,['important instruction','documents required','candidates are advised','before applying'],2,12);
const salary=keywordLines(lines,['pay scale','salary','remuneration','level in pay matrix'],1,8);
let title='';for(const line of lines.slice(0,80)){if(line.length>=12&&line.length<=190&&/\b(recruitment|vacancy|notification|advertisement|online form|engagement|appointment|bharti)\b/i.test(line)){title=line;break;}}if(!title)title=lines.slice(0,80).find(line=>line.length>=18&&line.length<=150&&/[A-Za-z]/.test(line))||'';
const departmentKeywords=['ministry','department','commission','board','corporation','university','railway','bank','authority','court','police','army','navy','government of'];
const department=lines.slice(0,60).find(line=>line.length>=5&&line.length<=160&&departmentKeywords.some(k=>line.toLowerCase().includes(k)))||'';
const vacancies=firstMatch(lines,[/(?:total\s+(?:posts?|vacancies)|number\s+of\s+vacancies)\s*[:\-]?\s*(\d{1,7})/i,/(\d{1,7})\s+(?:posts?|vacancies)/i]);
const startDate=firstMatch(dates,[/application\s+(?:begin|start)[^0-9]*(\d{1,2}[\/\-.]\d{1,2}[\/\-.]\d{2,4})/i]);
const lastDate=firstMatch(dates,[/(?:last|closing)\s+date[^0-9]*(\d{1,2}[\/\-.]\d{1,2}[\/\-.]\d{2,4})/i]);
const examDate=firstMatch(dates,[/exam(?:ination)?\s+date[^0-9]*(\d{1,2}[\/\-.]\d{1,2}[\/\-.]\d{2,4})/i]);
const fields={title,department,short_info:`${department?department+' has released ':''}${title?title+'. ':''}Candidates should verify all details from the official notification before applying.`.trim(),qualification:eligibility.join('\n'),vacancies,location:'',salary:salary.join('\n'),important_dates_content:dates.join('\n'),application_fee:fees.join('\n'),age_limit:[...new Set([...age,...eligibility])].join('\n'),how_to_apply:howTo.join('\n'),selection_process:selection.join('\n'),important_instructions:instructions.join('\n'),start_date:startDate,last_date:lastDate,exam_date:examDate,official_website:'',apply_link:'',notification_link:'',vacancy_rows:[]};
const filled=Object.entries(fields).filter(([k,v])=>k!=='vacancy_rows'&&String(v||'').trim()!=='').length;return{success:true,fields,parser:'browser-pdfjs-local-rule-parser',source_name:payload.source_name||'',confidence:Math.min(100,20+filled*6),message:'Local PDF extraction completed. Review every field before publishing.'};};
const originalFetch=window.fetch.bind(window);window.fetch=async(input,init={})=>{const target=typeof input==='string'?input:String(input?.url||'');if(target.includes('ai-import-notification.php')&&typeof init.body==='string'){try{const payload=JSON.parse(init.body);if(typeof payload.extracted_text==='string'&&payload.extracted_text.trim()!==''){return new Response(JSON.stringify(parsePdfTextLocally(payload)),{status:200,headers:{'Content-Type':'application/json; charset=UTF-8'}});}}catch(error){return new Response(JSON.stringify({success:false,message:error.message||'Local PDF parsing failed.'}),{status:422,headers:{'Content-Type':'application/json; charset=UTF-8'}});}}return originalFetch(input,init);};
const originalResponseJson=Response.prototype.json;Response.prototype.json=async function(){const backup=this.clone();try{return await originalResponseJson.call(this);}catch(error){const text=await backup.text();if(text.trim()==='')throw new Error('The parser server returned an empty response. Please try a direct HTML notification URL or upload the PDF instead.');throw new Error('The parser returned an invalid response: '+text.trim().slice(0,240));}};
})();
</script>
<?php endif; ?>

<?php if (str_contains(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '', '/admin/institution-mock-tests.php')): ?>
<style>
body{background:linear-gradient(135deg,#f8f5ff 0%,#f4f9ff 46%,#fff8f3 100%)}
.admin-content>.container-fluid>.exam-page-head{padding:20px 22px;border:0;border-radius:20px;background:linear-gradient(135deg,#6f2dbd 0%,#4361ee 55%,#00a6a6 100%);box-shadow:0 14px 34px rgba(67,97,238,.22)}
.admin-content>.container-fluid>.exam-page-head h2,.admin-content>.container-fluid>.exam-page-head p{color:#fff!important}
.admin-content>.container-fluid>.exam-page-head .btn{color:#fff;border-color:rgba(255,255,255,.65);background:rgba(255,255,255,.12)}
.admin-content>.container-fluid>.exam-page-head .btn:hover{color:#253046;background:#fff}
.exam-stat-card{position:relative;overflow:hidden;border:0!important;box-shadow:0 10px 26px rgba(15,23,42,.09)!important;transition:transform .2s ease,box-shadow .2s ease}
.exam-stat-card:hover{transform:translateY(-3px);box-shadow:0 15px 34px rgba(15,23,42,.14)!important}
.row.g-3.mb-4>.col-6:nth-child(1) .exam-stat-card{background:linear-gradient(135deg,#fff1f7,#ffe4ef)}
.row.g-3.mb-4>.col-6:nth-child(2) .exam-stat-card{background:linear-gradient(135deg,#eef8ff,#dff2ff)}
.row.g-3.mb-4>.col-6:nth-child(3) .exam-stat-card{background:linear-gradient(135deg,#f1fff8,#dcf8e8)}
.row.g-3.mb-4>.col-6:nth-child(4) .exam-stat-card{background:linear-gradient(135deg,#fff9e9,#fff0c2)}
.row.g-3.mb-4>.col-6:nth-child(1) .exam-stat-icon{background:#c9184a;color:#fff}
.row.g-3.mb-4>.col-6:nth-child(2) .exam-stat-icon{background:#0077b6;color:#fff}
.row.g-3.mb-4>.col-6:nth-child(3) .exam-stat-icon{background:#168a5b;color:#fff}
.row.g-3.mb-4>.col-6:nth-child(4) .exam-stat-icon{background:#e58f00;color:#fff}
.admin-content h3.h4{display:inline-flex;align-items:center;gap:10px;margin-bottom:6px!important;padding:9px 14px;border-radius:12px;background:linear-gradient(90deg,#7b1239,#a61e4d);color:#fff;box-shadow:0 6px 16px rgba(123,18,57,.18)}
.admin-content h3.h4::before{content:'✦';font-size:14px}
.institute-accordion .accordion-item{border:0!important;border-left:7px solid #7b2cbf!important;border-radius:18px!important;box-shadow:0 10px 25px rgba(74,78,105,.12)!important;transition:transform .2s ease,box-shadow .2s ease}
.institute-accordion .accordion-item:nth-child(4n+2){border-left-color:#0077b6!important}.institute-accordion .accordion-item:nth-child(4n+3){border-left-color:#2a9d8f!important}.institute-accordion .accordion-item:nth-child(4n){border-left-color:#e76f51!important}
.institute-accordion .accordion-item:hover{transform:translateY(-2px);box-shadow:0 14px 34px rgba(74,78,105,.17)!important}
.institute-accordion .accordion-item>.d-flex{background:linear-gradient(100deg,#ffffff 0%,#f8f4ff 100%)!important}.institute-accordion .accordion-item:nth-child(4n+2)>.d-flex{background:linear-gradient(100deg,#ffffff 0%,#eef8ff 100%)!important}.institute-accordion .accordion-item:nth-child(4n+3)>.d-flex{background:linear-gradient(100deg,#ffffff 0%,#edfff9 100%)!important}.institute-accordion .accordion-item:nth-child(4n)>.d-flex{background:linear-gradient(100deg,#ffffff 0%,#fff4ef 100%)!important}
.institute-accordion .accordion-button .fs-5{color:#33265b;font-weight:800!important;letter-spacing:.1px}.institute-accordion .accordion-button .text-muted{display:inline-flex!important;align-items:center;gap:6px;margin-top:7px!important;padding:4px 9px;border-radius:999px;background:rgba(123,18,57,.08);color:#6d3650!important;font-weight:650}
.institute-actions .btn{border-radius:10px;font-weight:700;box-shadow:0 4px 10px rgba(15,23,42,.08)}.institute-actions .btn-primary{background:linear-gradient(135deg,#6f2dbd,#4361ee);border:0}.institute-actions .btn-success{background:linear-gradient(135deg,#168a5b,#2a9d8f);border:0}
.exam-panel{border:0!important;border-top:5px solid #4361ee!important;border-radius:18px!important;box-shadow:0 12px 30px rgba(15,23,42,.1)!important}.exam-panel .card-header{background:linear-gradient(90deg,#f7f2ff,#eef4ff)!important}.exam-section-title strong{color:#3d246c;font-size:1.05rem}.accordion-body .border-bottom strong{color:#5f2478}
.exam-modal .modal-content{border:0;border-radius:20px;overflow:hidden;box-shadow:0 24px 70px rgba(15,23,42,.25)}.exam-modal .modal-header{color:#fff;background:linear-gradient(135deg,#6f2dbd,#4361ee)}.exam-modal .modal-header .btn-close{filter:invert(1)}.exam-modal .modal-body{padding:0}.exam-modal .exam-panel{margin:0!important;border:0!important;box-shadow:none!important}.exam-modal .exam-panel .card-header{display:none}.exam-modal #institute-form{width:100%;margin:0}.exam-modal #institute-form>.card-body{padding:1.35rem}
@media(max-width:767.98px){.admin-content>.container-fluid>.exam-page-head{padding:17px}.admin-content h3.h4{font-size:1rem}.institute-accordion .accordion-item{border-left-width:5px!important}}
</style>
<script>
(() => {
'use strict';
const params=new URLSearchParams(window.location.search);
const pageUrl=window.location.pathname;
const instituteForm=document.getElementById('institute-form');
const studentForm=document.getElementById('student-form');

const buildModal=(id,title,node)=>{
 const modal=document.createElement('div');modal.className='modal fade exam-modal';modal.id=id;modal.tabIndex=-1;
 modal.innerHTML=`<div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">${title}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"></div></div></div>`;
 modal.querySelector('.modal-body').appendChild(node);document.body.appendChild(modal);return modal;
};

const addInstituteLink=document.querySelector('a[href="#institute-form"]');
if(addInstituteLink)addInstituteLink.href=pageUrl+'?add_institute=1';

if(instituteForm){
 const instituteColumn=instituteForm.matches('.col-xl-6')?instituteForm:instituteForm.closest('.col-xl-6');
 const instituteRow=instituteColumn?.closest('.row.g-4');
 const sibling=instituteColumn&&instituteRow?[...instituteRow.children].find(el=>el!==instituteColumn):null;
 const showInstitute=params.has('add_institute')||params.has('edit_institute');
 if(showInstitute){
   const modalNode=instituteForm.matches('.col-xl-6')?(instituteForm.querySelector('.exam-panel')||instituteForm):instituteForm;
   const modal=buildModal('instituteModal',params.has('edit_institute')?'Edit Institute':'Register New Institute',modalNode);
   if(instituteColumn&&instituteColumn!==modalNode)instituteColumn.remove();
   if(sibling)sibling.className='col-12';
   new bootstrap.Modal(modal).show();
   modal.addEventListener('hidden.bs.modal',()=>{window.location.href=pageUrl});
 }else{
   instituteColumn?.remove();if(sibling)sibling.className='col-12';
 }
}

if(studentForm){
 const wrapper=studentForm.closest('.mb-4')||studentForm.parentElement;
 const showStudent=params.has('institute_id')||params.has('edit_student');
 if(showStudent){
   const modal=buildModal('studentModal',params.has('edit_student')?'Edit Student':'Add Student',studentForm);
   if(wrapper&&!wrapper.contains(studentForm))wrapper.remove();
   new bootstrap.Modal(modal).show();
   modal.addEventListener('hidden.bs.modal',()=>{window.location.href=pageUrl});
 }else wrapper?.remove();
}
})();
</script>
<?php endif; ?>

<script>
(() => {
'use strict';
const sidebar=document.getElementById('adminSidebar'),toggle=document.getElementById('sidebarToggle'),backdrop=document.getElementById('sidebarBackdrop');
function closeSidebar(){sidebar?.classList.remove('show');backdrop?.classList.remove('show');}
toggle?.addEventListener('click',()=>{sidebar?.classList.toggle('show');backdrop?.classList.toggle('show');});backdrop?.addEventListener('click',closeSidebar);window.addEventListener('resize',()=>{if(window.innerWidth>=992)closeSidebar();});document.querySelectorAll('.admin-sidebar a').forEach(link=>link.addEventListener('click',()=>{if(window.innerWidth<992)closeSidebar();}));
const manualContentForm=document.getElementById('manualContentForm');if(manualContentForm){const placeholders={download_link:'Paste the primary download or details URL',result_link_2:'Optional alternate result server URL',result_link_3:'Optional alternate result server URL',download_button_text:'Example: Download Result, View Details',apply_link:'Paste the official online application URL',official_website:'Paste the department or organisation website URL',notification_link:'Paste the direct official notification URL','custom_link_title[]':'Example: Correction Form','custom_link_text[]':'Example: Click Here','custom_link_url[]':'Paste the complete URL, including https://'};const applyLinkPlaceholders=root=>root.querySelectorAll('input[name]').forEach(input=>{const p=placeholders[input.name];if(p&&!input.hasAttribute('placeholder'))input.setAttribute('placeholder',p);});applyLinkPlaceholders(manualContentForm);new MutationObserver(ms=>ms.forEach(m=>m.addedNodes.forEach(node=>{if(node.nodeType===Node.ELEMENT_NODE)applyLinkPlaceholders(node);}))).observe(manualContentForm,{childList:true,subtree:true});}
const jobForm=document.getElementById('jobEditorForm');if(jobForm){const rawImport=localStorage.getItem('nn_ai_job_import');if(rawImport){try{const imported=JSON.parse(rawImport),ageMs=Date.now()-Number(imported.created_at||0);if(ageMs>=0&&ageMs<30*60*1000&&imported.fields){const fields=imported.fields,fillEmptyOnly=imported.fill_empty_only!==false,fieldMap={job_type:imported.job_type||'government',title:fields.title,department:fields.department,short_info:fields.short_info,qualification:fields.qualification,vacancies:fields.vacancies,location:fields.location,salary:fields.salary,important_dates_content:fields.important_dates_content,application_fee:fields.application_fee,age_limit:fields.age_limit,how_to_apply:fields.how_to_apply,selection_process:fields.selection_process,important_instructions:fields.important_instructions,start_date:fields.start_date,last_date:fields.last_date,exam_date:fields.exam_date,official_website:fields.official_website,apply_link:fields.apply_link,notification_link:fields.notification_link||imported.source_url};let filled=0;Object.entries(fieldMap).forEach(([name,value])=>{if(value===undefined||value===null||String(value).trim()==='')return;const input=jobForm.querySelector(`[name="${CSS.escape(name)}"]`);if(!input)return;if(fillEmptyOnly&&String(input.value||'').trim()!=='')return;input.value=String(value);input.dispatchEvent(new Event('input',{bubbles:true}));input.dispatchEvent(new Event('change',{bubbles:true}));filled++;});const notice=document.createElement('div');notice.className='alert alert-success alert-dismissible fade show';notice.innerHTML=`<strong>Notification import applied:</strong> ${filled} fields were filled. Verify every value before saving or publishing.<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>`;jobForm.parentNode.insertBefore(notice,jobForm);localStorage.removeItem('nn_ai_job_import');window.scrollTo({top:0,behavior:'smooth'});}else localStorage.removeItem('nn_ai_job_import');}catch(error){console.error('Job import could not be applied.',error);localStorage.removeItem('nn_ai_job_import');}}}
})();
</script>
</body>
</html>