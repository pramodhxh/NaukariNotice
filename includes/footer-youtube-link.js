document.addEventListener('DOMContentLoaded', function () {
    var socials = document.querySelector('.nn-footer-v3__socials');
    if (socials && !socials.querySelector('[data-nn-social="youtube"]')) {
        var link = document.createElement('a');
        link.className = 'nn-footer-v3__social nn-footer-v3__social--youtube';
        link.href = 'https://www.youtube.com/@naukarinotice';
        link.target = '_blank';
        link.rel = 'noopener noreferrer';
        link.setAttribute('aria-label', 'YouTube');
        link.setAttribute('data-nn-social', 'youtube');
        link.innerHTML = '<i class="bi bi-youtube"></i><span>YouTube</span>';
        socials.appendChild(link);
    }

    var privateAccessForm = document.querySelector('form.access-form');
    if (privateAccessForm && privateAccessForm.querySelector('input[name="private_test_login"]')) {
        privateAccessForm.action = 'private-test-login.php';
        privateAccessForm.method = 'post';
    }

    // Start each newly opened mock test with its full configured duration.
    // Keep autosaved progress only while the same browser tab remains active,
    // so an old timer from a previous attempt cannot submit a new attempt early.
    var mockForm = document.getElementById('mockTestForm');
    var startExam = document.getElementById('startExam');
    var mockTimer = document.getElementById('mtTimer');
    if (mockForm && startExam && mockTimer) {
        var pathParts = window.location.pathname.split('/').filter(Boolean);
        var testSlug = pathParts[pathParts.length - 1] || new URLSearchParams(window.location.search).get('slug') || 'test';
        var storageKey = 'nnMockTest:' + testSlug;
        var activeKey = 'nnMockActive:' + testSlug;

        try {
            if (sessionStorage.getItem(activeKey) !== '1') {
                localStorage.removeItem(storageKey);
            }
        } catch (ignore) {}

        startExam.addEventListener('click', function () {
            try {
                sessionStorage.setItem(activeKey, '1');
                var saved = JSON.parse(localStorage.getItem(storageKey) || 'null');
                var fullDuration = Math.max(60, Number(mockTimer.dataset.seconds) || 60);
                if (saved && (!Number.isFinite(saved.left) || saved.left <= 0 || saved.left > fullDuration)) {
                    localStorage.removeItem(storageKey);
                }
            } catch (ignore) {}
        }, true);

        mockForm.addEventListener('submit', function () {
            try {
                sessionStorage.removeItem(activeKey);
            } catch (ignore) {}
        }, true);
    }

    var completedMarksheet = document.querySelector('.mt-result');
    if (completedMarksheet) {
        try {
            Object.keys(sessionStorage).forEach(function (key) {
                if (key.indexOf('nnMockActive:') === 0) sessionStorage.removeItem(key);
            });
        } catch (ignore) {}
    }

    if (!document.getElementById('nn-mock-nav-size-fix')) {
        var style = document.createElement('style');
        style.id = 'nn-mock-nav-size-fix';
        style.textContent = [
            '@media (max-width: 991px) {',
            '  .nav-box.mock-mega-root { min-width: 0 !important; }',
            '  .nav-box.mock-mega-root .mock-mega-trigger { padding: inherit !important; gap: 4px !important; font-family: inherit !important; font-size: inherit !important; font-weight: inherit !important; line-height: inherit !important; }',
            '  .nav-box.mock-mega-root .mock-mega-trigger > span { font-size: inherit !important; font-weight: inherit !important; line-height: inherit !important; letter-spacing: normal !important; }',
            '  .nav-box.mock-mega-root .mock-mega-trigger > i:first-child { font-size: inherit !important; }',
            '  .nav-box.mock-mega-root .mock-mega-trigger .bi-chevron-down { font-size: .58em !important; margin-left: 1px; }',
            '}'
        ].join('\n');
        document.head.appendChild(style);
    }

    var marksheet = document.querySelector('.mt-result');
    if (marksheet && !marksheet.classList.contains('nn-premium-marksheet')) {
        marksheet.classList.add('nn-premium-marksheet');

        var oldHead = marksheet.querySelector('.mt-marksheet-head');
        var institute = oldHead ? (oldHead.querySelector('.small') || {}).textContent || 'Naukari Notice' : 'Naukari Notice';
        var testTitle = oldHead ? (oldHead.querySelector('h1') || {}).textContent || 'Mock Test Result' : 'Mock Test Result';
        var reference = oldHead ? (oldHead.querySelector('.mt-reference') || {}).textContent || '' : '';

        var candidateItems = Array.prototype.slice.call(marksheet.querySelectorAll('.mt-candidate-item'));
        var candidate = candidateItems[0] ? candidateItems[0].querySelector('strong').textContent.trim() : 'Candidate';
        var className = candidateItems[1] ? candidateItems[1].querySelector('strong').textContent.trim() : '—';
        var timeTaken = candidateItems[2] ? candidateItems[2].querySelector('strong').textContent.trim() : '00:00:00';
        var status = candidateItems[3] ? candidateItems[3].querySelector('strong').textContent.trim() : '';

        var scoreCards = Array.prototype.slice.call(marksheet.querySelectorAll('.mt-score'));
        var scoreText = scoreCards[0] ? scoreCards[0].textContent.trim().replace(/\s+/g, ' ') : '0 / 0';
        var correct = scoreCards[1] ? scoreCards[1].querySelector('strong').textContent.trim() : '0';
        var incorrect = scoreCards[2] ? scoreCards[2].querySelector('strong').textContent.trim() : '0';
        var unanswered = scoreCards[3] ? scoreCards[3].querySelector('strong').textContent.trim() : '0';
        var percentageText = scoreCards[4] ? scoreCards[4].querySelector('strong').textContent.trim() : '0%';
        var percentage = Math.max(0, Math.min(100, parseFloat(percentageText) || 0));
        var passingText = status.toUpperCase().indexOf('PASS') !== -1 ? 'PASSED' : 'NEEDS PRACTICE';
        var remark = percentage >= 85 ? 'Outstanding Performance' : percentage >= 70 ? 'Very Good Performance' : percentage >= 50 ? 'Good Effort' : percentage >= 40 ? 'Keep Practising' : 'More Practice Recommended';
        var generated = new Date().toLocaleString('en-IN', { day: '2-digit', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' });

        var branding = document.createElement('div');
        branding.className = 'nn-ms-branding';
        branding.innerHTML = '<div class="nn-ms-brand-left"><div class="nn-ms-logo">NN</div><div><strong>Naukari<span>Notice</span></strong><small>ONLINE EXAMINATION SYSTEM</small></div></div><div class="nn-ms-doc-title">CERTIFICATE OF PERFORMANCE</div>';

        var hero = document.createElement('div');
        hero.className = 'nn-ms-hero';
        hero.innerHTML = '<div class="nn-ms-institute-label">INSTITUTE / ORGANISATION</div><div class="nn-ms-institute">' + escapeHtml(institute) + '</div><div class="nn-ms-separator"></div><h1>' + escapeHtml(testTitle) + '</h1><div class="nn-ms-reference">' + escapeHtml(reference) + '</div>';

        var details = document.createElement('div');
        details.className = 'nn-ms-details';
        details.innerHTML = [
            '<div class="nn-ms-detail"><small>Candidate Name</small><strong>' + escapeHtml(candidate) + '</strong></div>',
            '<div class="nn-ms-detail"><small>Class</small><strong>' + escapeHtml(className) + '</strong></div>',
            '<div class="nn-ms-detail"><small>Test Date</small><strong>' + escapeHtml(new Date().toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' })) + '</strong></div>',
            '<div class="nn-ms-detail"><small>Time Taken</small><strong>' + escapeHtml(timeTaken) + '</strong></div>',
            '<div class="nn-ms-detail"><small>Result Status</small><strong class="' + (passingText === 'PASSED' ? 'nn-pass' : 'nn-fail') + '">' + passingText + '</strong></div>',
            '<div class="nn-ms-detail"><small>Result Reference</small><strong>' + escapeHtml(reference.replace(/^Result Reference:\s*/i, '')) + '</strong></div>'
        ].join('');

        var scoreSection = document.createElement('div');
        scoreSection.className = 'nn-ms-score-section';
        scoreSection.innerHTML = '<div class="nn-ms-section-title"><i class="bi bi-bar-chart-fill"></i> Performance Summary</div>' +
            '<div class="nn-ms-score-grid">' +
            '<div class="nn-ms-score primary"><small>Score</small><strong>' + escapeHtml(scoreText) + '</strong></div>' +
            '<div class="nn-ms-score success"><small>Correct</small><strong>' + escapeHtml(correct) + '</strong></div>' +
            '<div class="nn-ms-score danger"><small>Incorrect</small><strong>' + escapeHtml(incorrect) + '</strong></div>' +
            '<div class="nn-ms-score muted"><small>Unanswered</small><strong>' + escapeHtml(unanswered) + '</strong></div>' +
            '<div class="nn-ms-score accent"><small>Percentage</small><strong>' + escapeHtml(percentageText) + '</strong></div>' +
            '</div>' +
            '<div class="nn-ms-meter-wrap"><div class="nn-ms-meter-head"><span>Overall Performance</span><strong>' + escapeHtml(remark) + '</strong></div><div class="nn-ms-meter"><span style="width:' + percentage + '%"></span></div><div class="nn-ms-meter-scale"><span>0%</span><span>' + escapeHtml(percentageText) + '</span><span>100%</span></div></div>';

        var remarks = document.createElement('div');
        remarks.className = 'nn-ms-remarks';
        remarks.innerHTML = '<div><div class="nn-ms-section-title"><i class="bi bi-award-fill"></i> Performance Remark</div><h3>' + escapeHtml(remark) + '</h3><p>' + (percentage >= 70 ? 'The candidate has demonstrated a strong understanding of the test content. Continue regular practice to maintain consistency and improve speed.' : 'The candidate should review incorrect answers, strengthen core concepts and practise regularly to improve accuracy and confidence.') + '</p></div><div class="nn-ms-seal"><i class="bi bi-patch-check-fill"></i><span>Digitally Generated</span><small>NaukariNotice</small></div>';

        var footer = document.createElement('div');
        footer.className = 'nn-ms-footer';
        footer.innerHTML = '<div><strong>NaukariNotice.in</strong><span>This marksheet is electronically generated and does not require a physical signature.</span></div><div><small>Generated on</small><strong>' + escapeHtml(generated) + '</strong></div>';

        marksheet.insertBefore(branding, marksheet.firstChild);
        if (oldHead) oldHead.replaceWith(hero); else marksheet.insertBefore(hero, marksheet.children[1] || null);
        var oldCandidate = marksheet.querySelector('.mt-candidate-grid');
        if (oldCandidate) oldCandidate.replaceWith(details);
        var oldScore = marksheet.querySelector('.mt-score-grid');
        if (oldScore) oldScore.replaceWith(scoreSection);
        var controls = marksheet.querySelector('.d-flex.flex-wrap.gap-2.mb-3');
        if (controls) controls.classList.add('nn-ms-actions');
        if (controls) marksheet.insertBefore(remarks, controls); else marksheet.appendChild(remarks);
        marksheet.appendChild(footer);

        var msStyle = document.createElement('style');
        msStyle.id = 'nn-premium-marksheet-style';
        msStyle.textContent = '.nn-premium-marksheet{position:relative;overflow:hidden;max-width:980px;margin:0 auto 30px;background:#fff;border:1px solid #dbe3ee;border-radius:24px;box-shadow:0 22px 65px rgba(15,23,42,.14);padding:0!important}.nn-premium-marksheet:before{content:"NAUKARI NOTICE";position:absolute;left:50%;top:52%;transform:translate(-50%,-50%) rotate(-28deg);font-size:5rem;font-weight:900;color:rgba(30,64,175,.035);white-space:nowrap;pointer-events:none}.nn-ms-branding{display:flex;align-items:center;justify-content:space-between;gap:20px;padding:20px 28px;background:#091429;color:#fff;border-bottom:4px solid #f3b51b}.nn-ms-brand-left{display:flex;align-items:center;gap:12px}.nn-ms-logo{width:52px;height:52px;display:grid;place-items:center;background:#fff;color:#111827;border-radius:14px;font-weight:900;font-size:1.3rem;box-shadow:inset 0 0 0 2px #e5e7eb}.nn-ms-brand-left strong{display:block;font-size:1.45rem;line-height:1}.nn-ms-brand-left strong span{color:#ef233c}.nn-ms-brand-left small{display:block;margin-top:5px;color:#cbd5e1;font-size:.67rem;letter-spacing:.14em}.nn-ms-doc-title{font-size:.78rem;font-weight:800;letter-spacing:.16em;color:#f8c945;text-align:right}.nn-ms-hero{text-align:center;padding:27px 22px 25px;background:linear-gradient(135deg,#123a78,#2259c7 56%,#13a8c7);color:#fff}.nn-ms-institute-label{font-size:.68rem;letter-spacing:.18em;opacity:.8}.nn-ms-institute{margin-top:5px;color:#ffd54a;font-size:clamp(2rem,5vw,3.3rem);font-weight:900;line-height:1.08;text-transform:uppercase;text-shadow:0 3px 12px rgba(0,0,0,.2)}.nn-ms-separator{width:min(380px,70%);height:1px;margin:14px auto;background:linear-gradient(90deg,transparent,rgba(255,255,255,.8),transparent)}.nn-ms-hero h1{margin:0;font-size:clamp(1.35rem,3vw,2rem);font-weight:800}.nn-ms-reference{margin-top:8px;font-size:.78rem;opacity:.85}.nn-ms-details{position:relative;z-index:1;display:grid;grid-template-columns:repeat(3,1fr);gap:12px;padding:24px 28px 8px}.nn-ms-detail{padding:13px 15px;border:1px solid #dce5f0;border-radius:12px;background:#f9fbfe}.nn-ms-detail small{display:block;color:#64748b;font-size:.69rem;text-transform:uppercase;letter-spacing:.06em}.nn-ms-detail strong{display:block;margin-top:4px;color:#111827;font-size:.93rem;word-break:break-word}.nn-ms-detail .nn-pass{color:#15803d}.nn-ms-detail .nn-fail{color:#c2410c}.nn-ms-score-section{position:relative;z-index:1;padding:20px 28px}.nn-ms-section-title{display:flex;align-items:center;gap:8px;margin-bottom:14px;color:#172554;font-size:1rem;font-weight:800}.nn-ms-section-title i{color:#d99000}.nn-ms-score-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:10px}.nn-ms-score{padding:15px 8px;text-align:center;border:1px solid #dbe4ef;border-radius:14px;background:#fff}.nn-ms-score small{display:block;color:#64748b;font-size:.7rem;text-transform:uppercase}.nn-ms-score strong{display:block;margin-top:4px;font-size:1.25rem;color:#0f172a}.nn-ms-score.primary{border-top:4px solid #2563eb}.nn-ms-score.success{border-top:4px solid #16a34a}.nn-ms-score.danger{border-top:4px solid #dc2626}.nn-ms-score.muted{border-top:4px solid #64748b}.nn-ms-score.accent{border-top:4px solid #7c3aed}.nn-ms-meter-wrap{margin-top:18px;padding:16px 18px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:14px}.nn-ms-meter-head{display:flex;justify-content:space-between;gap:12px;font-size:.82rem}.nn-ms-meter-head strong{color:#1d4ed8}.nn-ms-meter{height:12px;margin:10px 0 7px;border-radius:999px;background:#e2e8f0;overflow:hidden}.nn-ms-meter span{display:block;height:100%;border-radius:999px;background:linear-gradient(90deg,#7c3aed,#2563eb,#06b6d4)}.nn-ms-meter-scale{display:flex;justify-content:space-between;color:#64748b;font-size:.68rem}.nn-ms-remarks{position:relative;z-index:1;display:grid;grid-template-columns:1fr auto;gap:24px;align-items:center;margin:4px 28px 22px;padding:18px 20px;border:1px solid #fde68a;border-radius:16px;background:linear-gradient(135deg,#fffdf2,#fff8dc)}.nn-ms-remarks h3{margin:0 0 5px;color:#92400e;font-size:1.12rem}.nn-ms-remarks p{margin:0;color:#475569;font-size:.84rem;line-height:1.55}.nn-ms-seal{width:115px;height:115px;border:2px dashed #d97706;border-radius:50%;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;color:#92400e}.nn-ms-seal i{font-size:1.65rem}.nn-ms-seal span{font-size:.68rem;font-weight:800}.nn-ms-seal small{font-size:.62rem}.nn-ms-actions{position:relative;z-index:1;padding:0 28px 18px;margin-bottom:0!important}.nn-ms-footer{position:relative;z-index:1;display:flex;justify-content:space-between;gap:20px;align-items:end;padding:16px 28px;background:#0b1730;color:#fff}.nn-ms-footer>div{display:flex;flex-direction:column}.nn-ms-footer span,.nn-ms-footer small{color:#cbd5e1;font-size:.67rem}.nn-ms-footer strong{font-size:.8rem}.nn-premium-marksheet .mt-review-item{margin-left:28px;margin-right:28px}.nn-premium-marksheet #answerReview{padding-bottom:20px}@media(max-width:767px){.nn-premium-marksheet{border-radius:17px}.nn-ms-branding{padding:14px 16px}.nn-ms-logo{width:42px;height:42px}.nn-ms-brand-left strong{font-size:1.1rem}.nn-ms-doc-title{display:none}.nn-ms-hero{padding:21px 14px}.nn-ms-institute{font-size:2rem}.nn-ms-details{grid-template-columns:repeat(2,1fr);padding:17px 14px 5px;gap:8px}.nn-ms-detail{padding:10px}.nn-ms-score-section{padding:16px 14px}.nn-ms-score-grid{grid-template-columns:repeat(2,1fr)}.nn-ms-score:first-child{grid-column:span 2}.nn-ms-remarks{grid-template-columns:1fr;margin:2px 14px 16px;padding:14px}.nn-ms-seal{width:92px;height:92px;margin:auto}.nn-ms-actions{padding:0 14px 16px}.nn-ms-footer{padding:13px 14px;flex-direction:column;align-items:flex-start}.nn-premium-marksheet .mt-review-item{margin-left:14px;margin-right:14px}}@media print{body{background:#fff!important}.nn-premium-marksheet{box-shadow:none!important;border:1px solid #cbd5e1!important;border-radius:0!important;max-width:none!important;margin:0!important}.nn-ms-actions,#answerReview,.navbar,.site-footer,.mobile-bottom-nav{display:none!important}.nn-ms-branding,.nn-ms-footer{-webkit-print-color-adjust:exact;print-color-adjust:exact}.nn-ms-hero,.nn-ms-score.primary,.nn-ms-score.success,.nn-ms-score.danger,.nn-ms-score.muted,.nn-ms-score.accent,.nn-ms-meter span{-webkit-print-color-adjust:exact;print-color-adjust:exact}.mt-page>.container{max-width:none!important;padding:0!important}}';
        document.head.appendChild(msStyle);
    }

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>'"]/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;' }[char];
        });
    }
});