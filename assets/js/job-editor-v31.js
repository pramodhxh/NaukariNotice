(() => {
 const title=document.querySelector('[name="title"]'); if(!title)return;
 const box=document.createElement('div'); box.className='alert alert-warning mt-2 d-none'; title.parentElement.appendChild(box);
 let timer; title.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(async()=>{if(title.value.trim().length<4){box.classList.add('d-none');return}const id=new URLSearchParams(location.search).get('id')||0;const r=await fetch('../api/duplicate-check.php?title='+encodeURIComponent(title.value)+'&exclude='+id);const rows=await r.json();if(rows.length){box.innerHTML='<strong>Similar jobs found:</strong><br>'+rows.map(x=>`<a href="edit-job.php?id=${x.id}">${escapeHtml(x.title)}</a> (${x.publication_status})`).join('<br>');box.classList.remove('d-none')}else box.classList.add('d-none')},400)});
 function escapeHtml(s){const d=document.createElement('div');d.textContent=s;return d.innerHTML}
 const form=title.closest('form'); const panel=document.createElement('div');panel.className='card mb-3';panel.innerHTML='<div class="card-header fw-bold">Smart Publishing Checklist</div><div class="card-body"><div id="nnChecklist"></div><div class="progress mt-2"><div id="nnScore" class="progress-bar" style="width:0%">0%</div></div></div>';form.prepend(panel);
 const fields=[['Title','title'],['Slug','slug'],['Qualification','qualification'],['Age Limit','age_limit'],['Important Dates','important_dates'],['Apply Link','apply_link'],['Official Website','official_website']];
 function update(){let ok=0;document.getElementById('nnChecklist').innerHTML=fields.map(([l,n])=>{const e=form.querySelector(`[name="${n}"]`);const yes=!!(e&&e.value.trim());ok+=yes;return `<div>${yes?'✅':'❌'} ${l}</div>`}).join('');const score=Math.round(ok/fields.length*100);const s=document.getElementById('nnScore');s.style.width=score+'%';s.textContent=score+'%'}
 form.addEventListener('input',update);update();
})();
