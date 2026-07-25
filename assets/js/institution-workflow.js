document.addEventListener('DOMContentLoaded',()=>{
  const path=location.pathname;
  if(!path.endsWith('/admin/institution-mock-tests.php')) return;

  const base=(document.querySelector('a[href*="/admin/dashboard.php"]')?.href||location.origin).replace(/\/admin\/dashboard\.php.*$/,'');
  const cards=[...document.querySelectorAll('.accordion-item')];

  cards.forEach(card=>{
    const actions=card.querySelector('.institute-actions');
    const addStudent=actions?.querySelector('a[href*="institute_id="]');
    if(!actions||!addStudent||actions.querySelector('.create-institute-test')) return;
    const url=new URL(addStudent.href,location.origin);
    const instituteId=url.searchParams.get('institute_id');
    if(!instituteId) return;

    const create=document.createElement('a');
    create.className='btn btn-sm btn-success create-institute-test';
    create.href=`${base}/admin/institute-test-builder.php?institute_id=${encodeURIComponent(instituteId)}`;
    create.innerHTML='<i class="bi bi-plus-square"></i> Create Mock Test';
    addStudent.insertAdjacentElement('afterend',create);
  });

  const headings=[...document.querySelectorAll('h3.h4')];
  const registeredHeading=headings.find(h=>h.textContent.includes('Registered Institutes'));
  if(registeredHeading){
    registeredHeading.textContent='Registered Institutes';
    const p=registeredHeading.parentElement?.querySelector('p');
    if(p)p.textContent='Open an institute to manage students, then create its mock test with questions, correct answers and explanations.';
  }

  const addStudentHeading=headings.find(h=>h.textContent.includes('Add or Update Student'));
  const addStudentSection=addStudentHeading?.closest('.mb-4');
  const page=document.querySelector('.admin-content > .container-fluid');
  if(addStudentSection&&page){
    addStudentHeading.textContent='Add or Update Student';
    page.appendChild(addStudentSection);
  }

  const configureTitle=[...document.querySelectorAll('.exam-section-title strong')].find(el=>el.textContent.trim()==='Configure Private Test');
  const configureCard=configureTitle?.closest('.col-xl-6');
  if(configureCard){
    configureCard.innerHTML='<div class="card exam-panel h-100"><div class="card-header"><div class="exam-section-title"><i class="bi bi-diagram-3"></i><div><strong>Simple Workflow</strong><div class="text-muted small">Everything starts from the institute card.</div></div></div></div><div class="card-body"><ol class="mb-0 ps-3"><li class="mb-2">Register the institute.</li><li class="mb-2">Add its students.</li><li class="mb-2">Click <strong>Create Mock Test</strong>.</li><li class="mb-2">Enter test details, questions, options, correct answers and explanations on one page.</li><li>Save as draft or publish.</li></ol></div></div>';
  }
});
