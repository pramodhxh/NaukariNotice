(function () {
    'use strict';

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>'"]/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;' }[char];
        });
    }

    function textFrom(element, fallback) {
        return element && element.textContent ? element.textContent.trim() : fallback;
    }

    function buildMarksheet() {
        var marksheet = document.querySelector('.mt-result');
        if (!marksheet || marksheet.dataset.v3Ready === '1') return;
        marksheet.dataset.v3Ready = '1';
        marksheet.classList.add('nn-marksheet-v3');

        var oldHead = marksheet.querySelector('.mt-marksheet-head');
        var institute = oldHead ? textFrom(oldHead.querySelector('.small'), 'Naukari Notice') : 'Naukari Notice';
        var testTitle = oldHead ? textFrom(oldHead.querySelector('h1'), 'Mock Test Result') : 'Mock Test Result';
        var referenceText = oldHead ? textFrom(oldHead.querySelector('.mt-reference'), '') : '';
        var reference = referenceText.replace(/^Result Reference:\s*/i, '') || 'Pending';

        var candidateItems = Array.prototype.slice.call(marksheet.querySelectorAll('.mt-candidate-item'));
        var candidate = candidateItems[0] ? textFrom(candidateItems[0].querySelector('strong'), 'Candidate') : 'Candidate';
        var className = candidateItems[1] ? textFrom(candidateItems[1].querySelector('strong'), '—') : '—';
        var timeTaken = candidateItems[2] ? textFrom(candidateItems[2].querySelector('strong'), '00:00:00') : '00:00:00';
        var status = candidateItems[3] ? textFrom(candidateItems[3].querySelector('strong'), '') : '';

        var scoreCards = Array.prototype.slice.call(marksheet.querySelectorAll('.mt-score'));
        var scoreText = scoreCards[0] ? scoreCards[0].textContent.trim().replace(/\s+/g, ' ') : '0 / 0';
        var correct = scoreCards[1] ? textFrom(scoreCards[1].querySelector('strong'), '0') : '0';
        var incorrect = scoreCards[2] ? textFrom(scoreCards[2].querySelector('strong'), '0') : '0';
        var unanswered = scoreCards[3] ? textFrom(scoreCards[3].querySelector('strong'), '0') : '0';
        var percentageText = scoreCards[4] ? textFrom(scoreCards[4].querySelector('strong'), '0%') : '0%';
        var percentage = Math.max(0, Math.min(100, parseFloat(percentageText) || 0));
        var totalQuestions = (parseInt(correct, 10) || 0) + (parseInt(incorrect, 10) || 0) + (parseInt(unanswered, 10) || 0);
        var accuracyBase = (parseInt(correct, 10) || 0) + (parseInt(incorrect, 10) || 0);
        var accuracy = accuracyBase ? ((parseInt(correct, 10) || 0) / accuracyBase * 100) : 0;
        var passed = status.toUpperCase().indexOf('PASS') !== -1;
        var resultLabel = percentage >= 85 ? 'OUTSTANDING' : passed ? 'PASSED' : percentage >= 30 ? 'NEEDS IMPROVEMENT' : 'MORE PRACTICE REQUIRED';
        var resultIcon = percentage >= 85 ? 'bi-trophy-fill' : passed ? 'bi-check-circle-fill' : 'bi-arrow-repeat';
        var remark = percentage >= 85 ? 'Excellent command of the subject.' : percentage >= 70 ? 'Very good performance with strong accuracy.' : percentage >= 50 ? 'Good effort. Review incorrect answers to improve further.' : percentage >= 30 ? 'The fundamentals are developing. Focused revision is recommended.' : 'Revise core concepts and practise regularly before the next attempt.';
        var generatedDate = new Date();
        var generated = generatedDate.toLocaleString('en-IN', { day: '2-digit', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' });
        var testDate = generatedDate.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });

        var brand = document.createElement('header');
        brand.className = 'nn-v3-brand';
        brand.innerHTML = '<div class="nn-v3-brand-main"><div class="nn-v3-logo">NN</div><div><div class="nn-v3-name">Naukari<span>Notice</span></div><div class="nn-v3-subtitle">ONLINE EXAMINATION SYSTEM</div></div></div><div class="nn-v3-certificate"><i class="bi bi-patch-check-fill"></i><span>CERTIFICATE OF PERFORMANCE</span></div>';

        var hero = document.createElement('section');
        hero.className = 'nn-v3-hero';
        hero.innerHTML = '<div class="nn-v3-institute-kicker"><i class="bi bi-building"></i> INSTITUTE / ORGANISATION</div><div class="nn-v3-institute">' + escapeHtml(institute) + '</div><div class="nn-v3-rule"></div><h1>' + escapeHtml(testTitle) + '</h1><div class="nn-v3-reference">Verification ID: <strong>' + escapeHtml(reference) + '</strong></div>';

        var candidateSection = document.createElement('section');
        candidateSection.className = 'nn-v3-section';
        candidateSection.innerHTML = '<div class="nn-v3-section-title"><i class="bi bi-person-vcard-fill"></i> Candidate & Test Details</div><div class="nn-v3-details">' +
            '<div><small>Candidate Name</small><strong>' + escapeHtml(candidate) + '</strong></div>' +
            '<div><small>Class</small><strong>' + escapeHtml(className || '—') + '</strong></div>' +
            '<div><small>Test Date</small><strong>' + escapeHtml(testDate) + '</strong></div>' +
            '<div><small>Time Taken</small><strong>' + escapeHtml(timeTaken) + '</strong></div>' +
            '<div><small>Total Questions</small><strong>' + totalQuestions + '</strong></div>' +
            '<div><small>Result Status</small><strong class="' + (passed ? 'nn-v3-pass' : 'nn-v3-fail') + '">' + escapeHtml(resultLabel) + '</strong></div>' +
            '</div>';

        var summary = document.createElement('section');
        summary.className = 'nn-v3-section nn-v3-performance';
        summary.innerHTML = '<div class="nn-v3-section-title"><i class="bi bi-bar-chart-fill"></i> Performance Summary</div>' +
            '<div class="nn-v3-score-row">' +
                '<div class="nn-v3-main-score"><small>FINAL SCORE</small><strong>' + escapeHtml(scoreText) + '</strong><span>' + escapeHtml(percentageText) + '</span></div>' +
                '<div class="nn-v3-result-badge ' + (passed ? 'is-pass' : 'is-fail') + '"><i class="bi ' + resultIcon + '"></i><small>RESULT</small><strong>' + escapeHtml(resultLabel) + '</strong></div>' +
            '</div>' +
            '<div class="nn-v3-meter"><span style="width:' + percentage + '%"></span></div>' +
            '<div class="nn-v3-meter-labels"><span>0%</span><strong>' + escapeHtml(percentageText) + '</strong><span>100%</span></div>' +
            '<div class="nn-v3-stat-grid">' +
                '<div class="correct"><i class="bi bi-check-lg"></i><small>Correct</small><strong>' + escapeHtml(correct) + '</strong></div>' +
                '<div class="wrong"><i class="bi bi-x-lg"></i><small>Incorrect</small><strong>' + escapeHtml(incorrect) + '</strong></div>' +
                '<div class="blank"><i class="bi bi-dash-circle"></i><small>Unanswered</small><strong>' + escapeHtml(unanswered) + '</strong></div>' +
                '<div class="accuracy"><i class="bi bi-bullseye"></i><small>Accuracy</small><strong>' + accuracy.toFixed(1) + '%</strong></div>' +
            '</div>';

        var analysis = document.createElement('section');
        analysis.className = 'nn-v3-analysis';
        var correctPct = totalQuestions ? (parseInt(correct, 10) || 0) / totalQuestions * 100 : 0;
        var wrongPct = totalQuestions ? (parseInt(incorrect, 10) || 0) / totalQuestions * 100 : 0;
        var blankPct = totalQuestions ? (parseInt(unanswered, 10) || 0) / totalQuestions * 100 : 0;
        analysis.innerHTML = '<div><div class="nn-v3-section-title"><i class="bi bi-graph-up-arrow"></i> Question Analysis</div>' +
            '<div class="nn-v3-analysis-row"><span>Correct</span><div><i class="correct" style="width:' + correctPct + '%"></i></div><strong>' + escapeHtml(correct) + '</strong></div>' +
            '<div class="nn-v3-analysis-row"><span>Incorrect</span><div><i class="wrong" style="width:' + wrongPct + '%"></i></div><strong>' + escapeHtml(incorrect) + '</strong></div>' +
            '<div class="nn-v3-analysis-row"><span>Skipped</span><div><i class="blank" style="width:' + blankPct + '%"></i></div><strong>' + escapeHtml(unanswered) + '</strong></div></div>' +
            '<div class="nn-v3-remark"><i class="bi bi-award-fill"></i><small>PERFORMANCE REMARK</small><h3>' + escapeHtml(resultLabel) + '</h3><p>' + escapeHtml(remark) + '</p></div>';

        var verification = document.createElement('section');
        verification.className = 'nn-v3-verification';
        verification.innerHTML = '<div class="nn-v3-seal"><i class="bi bi-shield-check"></i><strong>OFFICIAL DIGITAL MARKSHEET</strong><span>Generated by NaukariNotice</span></div><div class="nn-v3-verify-data"><small>Verification ID</small><strong>' + escapeHtml(reference) + '</strong><small>Generated On</small><strong>' + escapeHtml(generated) + '</strong></div><div class="nn-v3-qr-placeholder"><i class="bi bi-qr-code"></i><span>Verification Ready</span></div>';

        var footer = document.createElement('footer');
        footer.className = 'nn-v3-footer';
        footer.innerHTML = '<div><strong>NaukariNotice.in</strong><span>Trusted online examination and career information platform</span></div><p>This electronically generated marksheet does not require a physical signature.</p>';

        var oldCandidate = marksheet.querySelector('.mt-candidate-grid');
        var oldScores = marksheet.querySelector('.mt-score-grid');
        if (oldHead) oldHead.remove();
        if (oldCandidate) oldCandidate.remove();
        if (oldScores) oldScores.remove();

        marksheet.insertBefore(brand, marksheet.firstChild);
        marksheet.insertBefore(hero, brand.nextSibling);
        marksheet.insertBefore(candidateSection, hero.nextSibling);
        marksheet.insertBefore(summary, candidateSection.nextSibling);
        marksheet.insertBefore(analysis, summary.nextSibling);

        var actions = marksheet.querySelector('.d-flex.flex-wrap.gap-2.mb-3');
        if (actions) {
            actions.classList.add('nn-v3-actions');
            marksheet.insertBefore(verification, actions);
        } else {
            marksheet.appendChild(verification);
        }
        marksheet.appendChild(footer);
    }

    function addStyles() {
        if (document.getElementById('nn-marksheet-v3-style')) return;
        var style = document.createElement('style');
        style.id = 'nn-marksheet-v3-style';
        style.textContent = `
.nn-marksheet-v3{position:relative;overflow:hidden;max-width:980px;margin:0 auto 32px;padding:0!important;border:1px solid #d7e0ec!important;border-radius:24px!important;background:#fff!important;box-shadow:0 24px 70px rgba(15,23,42,.16)!important;color:#172033}
.nn-marksheet-v3:before{content:"NAUKARI NOTICE";position:absolute;z-index:0;left:50%;top:54%;transform:translate(-50%,-50%) rotate(-28deg);font-size:5.2rem;font-weight:900;letter-spacing:.05em;color:rgba(30,64,175,.035);white-space:nowrap;pointer-events:none}
.nn-marksheet-v3>*{position:relative;z-index:1}.nn-v3-brand{display:flex;align-items:center;justify-content:space-between;gap:20px;padding:21px 28px;border-bottom:4px solid #e9b949;background:linear-gradient(135deg,#071326,#102448);color:#fff}.nn-v3-brand-main{display:flex;align-items:center;gap:13px}.nn-v3-logo{display:grid;width:54px;height:54px;place-items:center;border-radius:15px;background:#fff;color:#172033;font-size:1.3rem;font-weight:900;box-shadow:inset 0 0 0 2px #d8e0ea}.nn-v3-name{font-size:1.5rem;font-weight:900;line-height:1}.nn-v3-name span{color:#ef233c}.nn-v3-subtitle{margin-top:6px;color:#bdc9da;font-size:.66rem;font-weight:700;letter-spacing:.18em}.nn-v3-certificate{display:flex;align-items:center;gap:8px;color:#f7ce63;font-size:.75rem;font-weight:800;letter-spacing:.12em;text-align:right}.nn-v3-certificate i{font-size:1.35rem}
.nn-v3-hero{text-align:center;padding:29px 22px 26px;background:linear-gradient(135deg,#183e82,#225cc8 55%,#05a8bd);color:#fff}.nn-v3-institute-kicker{font-size:.69rem;font-weight:700;letter-spacing:.17em;opacity:.82}.nn-v3-institute{margin-top:7px;color:#ffd85d;font-size:clamp(2rem,5vw,3.35rem);font-weight:900;line-height:1.08;text-transform:uppercase;text-shadow:0 3px 12px rgba(0,0,0,.22)}.nn-v3-rule{width:min(440px,75%);height:1px;margin:15px auto;background:linear-gradient(90deg,transparent,rgba(255,255,255,.88),transparent)}.nn-v3-hero h1{margin:0;font-size:clamp(1.25rem,3vw,2rem);font-weight:800}.nn-v3-reference{margin-top:9px;font-size:.76rem;opacity:.9}
.nn-v3-section{padding:22px 28px 5px}.nn-v3-section-title{display:flex;align-items:center;gap:8px;margin-bottom:14px;color:#172554;font-size:1rem;font-weight:850}.nn-v3-section-title i{color:#c98400}.nn-v3-details{display:grid;grid-template-columns:repeat(3,1fr);gap:11px}.nn-v3-details>div{padding:13px 15px;border:1px solid #dce5f0;border-radius:13px;background:#f8fbff}.nn-v3-details small,.nn-v3-stat-grid small{display:block;color:#66758a;font-size:.68rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase}.nn-v3-details strong{display:block;margin-top:4px;font-size:.93rem;word-break:break-word}.nn-v3-pass{color:#16813c!important}.nn-v3-fail{color:#c33b2f!important}
.nn-v3-performance{padding-top:24px}.nn-v3-score-row{display:grid;grid-template-columns:1.5fr 1fr;gap:12px}.nn-v3-main-score,.nn-v3-result-badge{display:flex;align-items:center;justify-content:center;min-height:112px;border-radius:17px}.nn-v3-main-score{flex-direction:column;border:1px solid #cddaf0;background:linear-gradient(145deg,#edf4ff,#fff)}.nn-v3-main-score small{color:#60708a;font-size:.68rem;font-weight:800;letter-spacing:.12em}.nn-v3-main-score strong{font-size:2rem;color:#123a78}.nn-v3-main-score span{color:#555;font-weight:700}.nn-v3-result-badge{gap:12px;padding:16px;color:#fff;text-align:left}.nn-v3-result-badge.is-pass{background:linear-gradient(135deg,#12833c,#21a75a)}.nn-v3-result-badge.is-fail{background:linear-gradient(135deg,#b62d3b,#e04b3f)}.nn-v3-result-badge i{font-size:2.1rem}.nn-v3-result-badge small{display:block;font-size:.63rem;letter-spacing:.12em;opacity:.8}.nn-v3-result-badge strong{display:block;font-size:1rem}.nn-v3-meter{height:14px;margin-top:18px;overflow:hidden;border-radius:999px;background:#e0e7f0}.nn-v3-meter span{display:block;height:100%;border-radius:999px;background:linear-gradient(90deg,#7c3aed,#2563eb,#06b6d4)}.nn-v3-meter-labels{display:flex;justify-content:space-between;margin-top:5px;color:#6b778a;font-size:.68rem}.nn-v3-meter-labels strong{color:#1d4ed8}.nn-v3-stat-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-top:16px}.nn-v3-stat-grid>div{position:relative;padding:14px 9px;text-align:center;border:1px solid #dae3ee;border-radius:14px;background:#fff}.nn-v3-stat-grid i{display:block;margin-bottom:4px;font-size:1.15rem}.nn-v3-stat-grid strong{display:block;font-size:1.3rem}.nn-v3-stat-grid .correct{border-top:4px solid #16a34a}.nn-v3-stat-grid .correct i{color:#16a34a}.nn-v3-stat-grid .wrong{border-top:4px solid #dc2626}.nn-v3-stat-grid .wrong i{color:#dc2626}.nn-v3-stat-grid .blank{border-top:4px solid #64748b}.nn-v3-stat-grid .blank i{color:#64748b}.nn-v3-stat-grid .accuracy{border-top:4px solid #7c3aed}.nn-v3-stat-grid .accuracy i{color:#7c3aed}
.nn-v3-analysis{display:grid;grid-template-columns:1.25fr .85fr;gap:16px;margin:22px 28px;padding:18px;border:1px solid #dce5f0;border-radius:17px;background:#fbfdff}.nn-v3-analysis-row{display:grid;grid-template-columns:70px 1fr 28px;gap:10px;align-items:center;margin:10px 0;font-size:.76rem}.nn-v3-analysis-row>div{height:9px;overflow:hidden;border-radius:999px;background:#e5eaf1}.nn-v3-analysis-row i{display:block;height:100%;border-radius:999px}.nn-v3-analysis-row i.correct{background:#22a65a}.nn-v3-analysis-row i.wrong{background:#dc3d45}.nn-v3-analysis-row i.blank{background:#7b8798}.nn-v3-remark{padding:18px;border:1px solid #f2d389;border-radius:15px;background:linear-gradient(145deg,#fffdf3,#fff8df)}.nn-v3-remark>i{color:#d89500;font-size:1.7rem}.nn-v3-remark small{display:block;margin-top:5px;color:#8a6513;font-size:.62rem;font-weight:800;letter-spacing:.12em}.nn-v3-remark h3{margin:5px 0;color:#8f3d13;font-size:1.08rem}.nn-v3-remark p{margin:0;color:#526070;font-size:.8rem;line-height:1.55}
.nn-v3-verification{display:grid;grid-template-columns:1.1fr 1fr auto;gap:18px;align-items:center;margin:0 28px 20px;padding:18px;border:1px dashed #8ea3bd;border-radius:16px;background:#f6f9fc}.nn-v3-seal{display:flex;flex-direction:column}.nn-v3-seal i{color:#176ab6;font-size:1.65rem}.nn-v3-seal strong{margin-top:4px;color:#17375e;font-size:.75rem;letter-spacing:.07em}.nn-v3-seal span{color:#6a7787;font-size:.7rem}.nn-v3-verify-data{display:grid;grid-template-columns:auto 1fr;gap:3px 9px}.nn-v3-verify-data small{color:#6b7787;font-size:.66rem}.nn-v3-verify-data strong{font-size:.72rem;word-break:break-word}.nn-v3-qr-placeholder{display:flex;flex-direction:column;align-items:center;color:#17375e}.nn-v3-qr-placeholder i{font-size:2.5rem}.nn-v3-qr-placeholder span{font-size:.58rem}.nn-v3-actions{padding:0 28px 19px;margin-bottom:0!important}.nn-v3-footer{display:flex;align-items:end;justify-content:space-between;gap:18px;padding:16px 28px;background:#091429;color:#fff}.nn-v3-footer div{display:flex;flex-direction:column}.nn-v3-footer span,.nn-v3-footer p{margin:0;color:#bdc8d8;font-size:.66rem}.nn-v3-footer strong{font-size:.85rem}.nn-marksheet-v3 #answerReview{padding-bottom:20px}.nn-marksheet-v3 .mt-review-item{margin-left:28px;margin-right:28px}
@media(max-width:767px){.nn-marksheet-v3{border-radius:17px!important}.nn-v3-brand{padding:14px 15px}.nn-v3-logo{width:43px;height:43px}.nn-v3-name{font-size:1.1rem}.nn-v3-certificate{display:none}.nn-v3-hero{padding:22px 14px}.nn-v3-institute{font-size:1.9rem}.nn-v3-section{padding:17px 14px 4px}.nn-v3-details{grid-template-columns:repeat(2,1fr);gap:8px}.nn-v3-details>div{padding:10px}.nn-v3-score-row{grid-template-columns:1fr}.nn-v3-stat-grid{grid-template-columns:repeat(2,1fr)}.nn-v3-analysis{grid-template-columns:1fr;margin:17px 14px;padding:14px}.nn-v3-verification{grid-template-columns:1fr auto;margin:0 14px 16px;padding:14px}.nn-v3-verify-data{grid-column:1/-1}.nn-v3-actions{padding:0 14px 16px}.nn-v3-footer{flex-direction:column;align-items:flex-start;padding:13px 14px}.nn-marksheet-v3 .mt-review-item{margin-left:14px;margin-right:14px}}
@media print{@page{size:A4 portrait;margin:8mm}html,body{background:#fff!important}.nn-marksheet-v3{max-width:none!important;margin:0!important;border:1px solid #b8c4d3!important;border-radius:0!important;box-shadow:none!important}.nn-marksheet-v3:before{font-size:4.5rem}.nn-v3-actions,#answerReview,.navbar,.main-navbar,.nn-footer-v3,.nn-mobile-bottom-nav,.mobile-bottom-nav{display:none!important}.nn-v3-brand,.nn-v3-hero,.nn-v3-footer,.nn-v3-result-badge,.nn-v3-meter span{-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important}.mt-page>.container{max-width:none!important;padding:0!important}.mt-page{padding:0!important}.nn-v3-brand{padding:13px 20px}.nn-v3-hero{padding:18px 18px}.nn-v3-institute{font-size:2rem}.nn-v3-section{padding:14px 20px 2px}.nn-v3-analysis{margin:14px 20px;padding:13px}.nn-v3-verification{margin:0 20px 13px;padding:12px}.nn-v3-footer{padding:11px 20px}}
`;
        document.head.appendChild(style);
    }

    addStyles();
    buildMarksheet();
})();
