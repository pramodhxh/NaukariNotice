(function () {
    'use strict';

    function esc(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (ch) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[ch];
        });
    }

    function number(value, digits) {
        var n = Number(value || 0);
        var places = Number.isInteger(digits) ? digits : 0;
        return n.toLocaleString('en-IN', {
            minimumFractionDigits: places,
            maximumFractionDigits: places
        });
    }

    function initials(name) {
        var parts = String(name || 'NN').trim().split(/\s+/).filter(Boolean).slice(0, 2);
        return parts.map(function (part) {
            return part.charAt(0).toUpperCase();
        }).join('') || 'NN';
    }

    function stars(percent) {
        var filled = Math.max(1, Math.min(5, Math.ceil(Number(percent || 0) / 20)));
        return '★'.repeat(filled) + '<span style="color:#cbd1da">' + '★'.repeat(5 - filled) + '</span>';
    }

    function buildRadar(subjects) {
        var list = (subjects || []).slice(0, 5);
        if (!list.length) {
            return '<div class="text-muted text-center py-5">No subject data available.</div>';
        }

        var cx = 150;
        var cy = 122;
        var radius = 82;
        var count = list.length;
        var rings = '';

        for (var ring = 1; ring <= 4; ring++) {
            var points = [];
            for (var i = 0; i < count; i++) {
                var angle = -Math.PI / 2 + (Math.PI * 2 * i / count);
                points.push(
                    (cx + Math.cos(angle) * radius * ring / 4).toFixed(1) + ',' +
                    (cy + Math.sin(angle) * radius * ring / 4).toFixed(1)
                );
            }
            rings += '<polygon points="' + points.join(' ') + '" fill="none" stroke="#d7dfeb" stroke-width="1"/>';
        }

        var axes = '';
        var values = [];
        var labels = '';

        list.forEach(function (subject, i) {
            var angle = -Math.PI / 2 + (Math.PI * 2 * i / count);
            var outerX = cx + Math.cos(angle) * radius;
            var outerY = cy + Math.sin(angle) * radius;
            axes += '<line x1="' + cx + '" y1="' + cy + '" x2="' + outerX.toFixed(1) + '" y2="' + outerY.toFixed(1) + '" stroke="#d7dfeb"/>';

            var accuracy = Math.max(0, Math.min(100, Number(subject.accuracy || 0)));
            var valueRadius = radius * accuracy / 100;
            values.push(
                (cx + Math.cos(angle) * valueRadius).toFixed(1) + ',' +
                (cy + Math.sin(angle) * valueRadius).toFixed(1)
            );

            var labelRadius = radius + 28;
            var lx = cx + Math.cos(angle) * labelRadius;
            var ly = cy + Math.sin(angle) * labelRadius;
            var anchor = Math.cos(angle) > 0.25 ? 'start' : (Math.cos(angle) < -0.25 ? 'end' : 'middle');
            var label = String(subject.subject || 'General');
            if (label.length > 18) label = label.slice(0, 17) + '…';
            labels += '<text x="' + lx.toFixed(1) + '" y="' + ly.toFixed(1) + '" text-anchor="' + anchor + '" dominant-baseline="middle" font-size="9" fill="#1b2e4b">' + esc(label) + '</text>';
        });

        return '<svg class="ppm-radar" viewBox="0 0 300 255" role="img" aria-label="Subject performance radar chart">' +
            rings + axes +
            '<polygon points="' + values.join(' ') + '" fill="rgba(37,99,235,.28)" stroke="#2563eb" stroke-width="2.5"/>' +
            values.map(function (point) {
                var p = point.split(',');
                return '<circle cx="' + p[0] + '" cy="' + p[1] + '" r="3.5" fill="#2563eb"/>';
            }).join('') + labels + '</svg>';
    }

    function subjectRows(subjects, meta) {
        var rows = (subjects || []).map(function (s) {
            return '<tr><td><strong>' + esc(s.subject) + '</strong></td><td>' + esc(s.total) + '</td><td class="ppm-good">' + esc(s.correct) + '</td><td class="ppm-bad">' + esc(s.incorrect) + '</td><td>' + number(s.score, 2) + ' / ' + number(s.maximum, 2) + '</td><td class="ppm-good">' + number(s.accuracy, 1) + '%</td></tr>';
        }).join('');

        if (!rows) {
            return '<tr><td colspan="6" class="text-center text-muted">No subject data available.</td></tr>';
        }

        rows += '<tr><td><strong>TOTAL</strong></td><td>' + esc(meta.questions) + '</td><td class="ppm-good">' + esc(meta.correct) + '</td><td class="ppm-bad">' + esc(meta.wrong) + '</td><td>' + number(meta.score, 2) + ' / ' + number(meta.maximumScore, 2) + '</td><td class="ppm-good">' + number(meta.accuracy, 1) + '%</td></tr>';
        return rows;
    }

    function listItems(items, emptyText) {
        if (!items || !items.length) return '<li>' + esc(emptyText) + '</li>';
        return items.map(function (item) {
            return '<li><strong>' + esc(item.subject) + '</strong> (' + number(item.accuracy, 1) + '%)</li>';
        }).join('');
    }

    function removeLegacyDuplicates(sheet) {
        sheet.classList.remove('mt-result');
        sheet.dataset.v3Ready = '1';
        document.querySelectorAll('.nn-marksheet-v3').forEach(function (node) {
            if (node !== sheet && !node.contains(sheet)) node.remove();
        });
    }

    function printableStylesheets() {
        return Array.prototype.slice.call(document.querySelectorAll('link[rel="stylesheet"]'))
            .filter(function (link) {
                var href = link.href || '';
                return href.indexOf('private-premium-marksheet.css') !== -1 ||
                    href.indexOf('bootstrap-icons') !== -1 ||
                    href.indexOf('fonts.googleapis') !== -1;
            })
            .map(function (link) {
                return '<link rel="stylesheet" href="' + esc(link.href) + '">';
            })
            .join('');
    }

    function printPremiumMarksheet(sheet, title) {
        if (!sheet) return;

        var printWindow = window.open('', '_blank', 'width=1200,height=900');
        if (!printWindow) {
            alert('Please allow pop-ups for NaukariNotice and try printing again.');
            return;
        }
        try { printWindow.opener = null; } catch (ignored) {}

        var clone = sheet.cloneNode(true);
        clone.removeAttribute('id');
        clone.querySelectorAll('.ppm-actions,.ppm-review-host,#answerReview').forEach(function (node) {
            node.remove();
        });

        var inlinePrintCss = [
            '@page{size:A4 portrait;margin:5mm}',
            'html,body{margin:0!important;padding:0!important;width:100%!important;min-width:0!important;background:#fff!important;overflow:visible!important;-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important}',
            '*,*::before,*::after{-webkit-print-color-adjust:exact!important;print-color-adjust:exact!important;box-sizing:border-box}',
            '#ppmPrintViewport{position:relative;margin:0 auto;overflow:hidden;background:#fff}',
            '.ppm-sheet{position:absolute!important;left:0!important;top:0!important;width:980px!important;max-width:980px!important;margin:0!important;overflow:visible!important;box-shadow:none!important;border-radius:20px!important}',
            '.ppm-sheet:before{display:block!important}',
            '.ppm-top{display:grid!important;grid-template-columns:auto minmax(0,1fr) auto!important}',
            '.ppm-meta{display:grid!important;grid-template-columns:repeat(6,1fr)!important}',
            '.ppm-main-card{display:grid!important;grid-template-columns:1.15fr 1fr .8fr!important}',
            '.ppm-rank-panel{grid-column:auto!important}',
            '.ppm-kpis{display:grid!important;grid-template-columns:repeat(6,1fr)!important}',
            '.ppm-analysis{display:grid!important;grid-template-columns:1.2fr .9fr!important;break-before:auto!important;page-break-before:auto!important}',
            '.ppm-insights{display:grid!important;grid-template-columns:1fr 1fr 1fr .82fr!important}',
            '.ppm-main-card,.ppm-kpis,.ppm-analysis,.ppm-insights,.ppm-footer,.ppm-panel,.ppm-box,.ppm-insight{break-inside:auto!important;page-break-inside:auto!important}',
            '.ppm-computer-note{padding-bottom:12px!important}',
            '@media print{#ppmPrintViewport{margin:0 auto!important}.ppm-sheet{box-shadow:none!important}.ppm-actions,.ppm-review-host,#answerReview{display:none!important}}'
        ].join('');

        var safeTitle = esc(title || 'Private Mock Test Marksheet');
        printWindow.document.open();
        printWindow.document.write('<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' + safeTitle + '</title>' + printableStylesheets() + '<style>' + inlinePrintCss + '</style></head><body><div id="ppmPrintViewport">' + clone.outerHTML + '</div><script>(function(){function fit(){var frame=document.getElementById("ppmPrintViewport"),sheet=frame&&frame.querySelector(".ppm-sheet");if(!frame||!sheet)return;sheet.style.transform="none";var width=Math.max(sheet.scrollWidth,sheet.offsetWidth,980);var height=Math.max(sheet.scrollHeight,sheet.offsetHeight);var availableWidth=756;var availableHeight=1082;var scale=Math.min(availableWidth/width,availableHeight/height,1);sheet.style.transformOrigin="top left";sheet.style.transform="scale("+scale+")";frame.style.width=(width*scale)+"px";frame.style.height=(height*scale)+"px";setTimeout(function(){window.focus();window.print()},250)}window.addEventListener("load",function(){if(document.fonts&&document.fonts.ready){document.fonts.ready.then(function(){setTimeout(fit,100)})}else{setTimeout(fit,350)}});window.addEventListener("afterprint",function(){setTimeout(function(){window.close()},200)})})();<\/script></body></html>');
        printWindow.document.close();
    }

    function render() {
        var dataNode = document.getElementById('privatePremiumMarksheetData');
        if (!dataNode) return;

        var meta;
        try {
            meta = JSON.parse(dataNode.textContent || 'null');
        } catch (e) {
            return;
        }
        if (!meta) return;

        var sheet = document.querySelector('.nn-exam-sheet');
        if (!sheet || sheet.dataset.premiumReady === '1') return;
        sheet.dataset.premiumReady = '1';
        removeLegacyDuplicates(sheet);

        var review = sheet.querySelector('#answerReview');
        if (review) review.remove();
        sheet.className = 'nn-exam-sheet ppm-sheet';

        var candidateContact = [meta.mobile, meta.email].filter(Boolean).join(' · ');
        var percentileNote = meta.totalAttempts > 1
            ? 'You performed better than approximately ' + number(meta.percentile, 1) + '% of submitted attempts.'
            : 'This is currently the first completed attempt for this test.';

        sheet.innerHTML = '' +
            '<header class="ppm-top">' +
                '<div class="ppm-crest">NN</div>' +
                '<div class="ppm-brand"><h1>NAUKARI <span>NOTICE</span></h1><p>India’s Government Job Portal · Private examination for ' + esc(meta.institute) + '</p></div>' +
                '<div class="ppm-title-badge">PRIVATE MOCK TEST<small>MARKSHEET / अंकपत्र</small></div>' +
            '</header>' +
            '<section class="ppm-meta">' +
                '<div class="ppm-meta-item"><small>Test Type</small><strong>Private Mock Test</strong></div>' +
                '<div class="ppm-meta-item"><small>Test Name</small><strong>' + esc(meta.title) + '</strong></div>' +
                '<div class="ppm-meta-item"><small>Total Questions</small><strong>' + esc(meta.questions) + '</strong></div>' +
                '<div class="ppm-meta-item"><small>Total Marks</small><strong>' + number(meta.maximumScore, 2) + '</strong></div>' +
                '<div class="ppm-meta-item"><small>Test Date</small><strong>' + esc(meta.testDate) + '</strong></div>' +
                '<div class="ppm-meta-item"><small>Duration</small><strong>' + esc(meta.durationMinutes) + ' Minutes</strong></div>' +
            '</section>' +
            '<section class="ppm-main-card">' +
                '<article class="ppm-panel"><div class="ppm-panel-title">CANDIDATE DETAILS</div><div class="ppm-candidate">' +
                    '<div class="ppm-avatar">' + esc(initials(meta.candidate)) + '</div><div><h2>' + esc(meta.candidate) + '</h2>' +
                    '<div class="ppm-detail"><span>Student ID</span><strong>' + esc(meta.studentCode) + '</strong></div>' +
                    '<div class="ppm-detail"><span>Class</span><strong>' + esc(meta.className || '—') + '</strong></div>' +
                    '<div class="ppm-detail"><span>Institute</span><strong>' + esc(meta.institute) + '</strong></div>' +
                    '<div class="ppm-detail"><span>Contact</span><strong>' + esc(candidateContact || '—') + '</strong></div></div>' +
                    '<div class="ppm-performance-ribbon">' + esc(meta.performanceBand) + ' PERFORMANCE<span class="ppm-stars">' + stars(meta.percentage) + '</span></div>' +
                '</div></article>' +
                '<article class="ppm-panel ppm-score-panel"><div class="ppm-panel-title">YOUR SCORE / आपका स्कोर</div><div class="ppm-score-ring" style="--score:' + Math.max(0, Math.min(100, Number(meta.percentage || 0))) + '"><div><b>' + number(meta.percentage, 1) + '%</b><span>' + number(meta.score, 2) + ' / ' + number(meta.maximumScore, 2) + '</span></div></div><div class="ppm-band">' + esc(meta.performanceBand) + '</div><div class="ppm-score-stars">' + stars(meta.percentage) + '</div></article>' +
                '<article class="ppm-panel ppm-rank-panel"><div class="ppm-panel-title">RANK &amp; PERCENTILE</div><div class="ppm-trophy"><i class="bi bi-trophy-fill"></i></div><small>RANK / रैंक</small><strong>' + esc(meta.rank) + ' / ' + esc(meta.totalAttempts) + '</strong><div class="ppm-percentile"><small>PERCENTILE / प्रतिशतक</small><b>' + number(meta.percentile, 2) + '%</b></div></article>' +
            '</section>' +
            '<section class="ppm-kpis">' +
                '<div class="ppm-kpi correct"><i class="bi bi-check-circle-fill"></i><small>CORRECT ANSWERS<br>सही उत्तर</small><strong>' + esc(meta.correct) + '</strong></div>' +
                '<div class="ppm-kpi wrong"><i class="bi bi-x-circle-fill"></i><small>INCORRECT ANSWERS<br>गलत उत्तर</small><strong>' + esc(meta.wrong) + '</strong></div>' +
                '<div class="ppm-kpi blank"><i class="bi bi-question-circle-fill"></i><small>UNATTEMPTED<br>अनुत्तरित</small><strong>' + esc(meta.blank) + '</strong></div>' +
                '<div class="ppm-kpi accuracy"><i class="bi bi-bullseye"></i><small>ACCURACY<br>सटीकता</small><strong>' + number(meta.accuracy, 2) + '%</strong></div>' +
                '<div class="ppm-kpi score"><i class="bi bi-award-fill"></i><small>SCORE OBTAINED<br>प्राप्तांक</small><strong>' + number(meta.score, 2) + ' / ' + number(meta.maximumScore, 2) + '</strong></div>' +
                '<div class="ppm-kpi time"><i class="bi bi-clock-fill"></i><small>TIME TAKEN<br>समय लिया</small><strong>' + esc(meta.timeDisplay) + '</strong></div>' +
            '</section>' +
            '<section class="ppm-analysis">' +
                '<article class="ppm-box"><div class="ppm-box-title">SUBJECT-WISE PERFORMANCE / विषयवार प्रदर्शन</div><div class="ppm-table-wrap"><table class="ppm-table"><thead><tr><th>Subject / विषय</th><th>Total Q.</th><th>Correct</th><th>Incorrect</th><th>Score</th><th>Accuracy</th></tr></thead><tbody>' + subjectRows(meta.subjects, meta) + '</tbody></table></div></article>' +
                '<article class="ppm-box"><div class="ppm-box-title">PERFORMANCE OVERVIEW / प्रदर्शन अवलोकन</div><div class="ppm-radar-wrap">' + buildRadar(meta.subjects) + '<div class="ppm-radar-note"><i class="bi bi-graph-up-arrow"></i><span>' + esc(percentileNote) + '</span></div></div></article>' +
            '</section>' +
            '<section class="ppm-insights">' +
                '<article class="ppm-insight strength"><h3><i class="bi bi-hand-thumbs-up-fill me-1"></i>STRENGTHS / आपकी मजबूती</h3><ul>' + listItems(meta.strengths, 'Complete more subject-tagged questions to identify strengths.') + '</ul></article>' +
                '<article class="ppm-insight improve"><h3><i class="bi bi-graph-up-arrow me-1"></i>AREAS TO IMPROVE / सुधार की आवश्यकता</h3><ul>' + listItems(meta.improvements, 'No weak subject identified from this attempt.') + '</ul></article>' +
                '<article class="ppm-insight notes"><h3><i class="bi bi-star-fill me-1"></i>EXAM NOTES / परीक्षा नोट्स</h3><p class="mb-1" style="font-size:.69rem">' + esc(meta.examNote) + '</p><p class="mb-0 text-muted" style="font-size:.64rem">नियमित अभ्यास करें और कमज़ोर विषयों पर अधिक ध्यान दें।</p></article>' +
                '<article class="ppm-insight ppm-verify"><h3>VERIFIED RESULT</h3><div class="ppm-seal"><i class="bi bi-patch-check-fill"></i></div><small>Verification ID</small><strong>' + esc(meta.reference) + '</strong></article>' +
            '</section>' +
            '<footer class="ppm-footer"><div><p><strong>' + esc(meta.testDate) + '</strong><br>Test Date / परीक्षा तिथि</p></div><div class="ppm-footer-badge">NAUKARI NOTICE<br>VERIFIED</div><div class="ppm-sign">Computer Generated<br><strong>No signature required</strong></div></footer>' +
            '<div class="ppm-actions"><button type="button" class="btn btn-primary" id="ppmPrint"><i class="bi bi-printer-fill me-1"></i>Download / Print Marksheet</button><button type="button" class="btn btn-outline-secondary" id="ppmReviewToggle"><i class="bi bi-card-checklist me-1"></i>Show Detailed Answers</button></div>' +
            '<div class="ppm-review-host is-hidden" id="ppmReviewHost"></div><div class="ppm-computer-note">This is a computer-generated marksheet issued for the completed private mock-test attempt. No physical signature is required.</div>';

        var host = document.getElementById('ppmReviewHost');
        if (review && host) {
            review.classList.add('show');
            review.style.display = 'block';
            host.appendChild(review);
        }

        var printButton = document.getElementById('ppmPrint');
        if (printButton) {
            printButton.addEventListener('click', function () {
                printPremiumMarksheet(sheet, meta.title + ' - ' + meta.candidate);
            });
        }

        var toggle = document.getElementById('ppmReviewToggle');
        if (toggle && host) {
            toggle.addEventListener('click', function () {
                host.classList.toggle('is-hidden');
                toggle.innerHTML = host.classList.contains('is-hidden')
                    ? '<i class="bi bi-card-checklist me-1"></i>Show Detailed Answers'
                    : '<i class="bi bi-x-circle me-1"></i>Hide Detailed Answers';
            });
        }

        window.addEventListener('keydown', function (event) {
            if ((event.ctrlKey || event.metaKey) && String(event.key).toLowerCase() === 'p') {
                event.preventDefault();
                printPremiumMarksheet(sheet, meta.title + ' - ' + meta.candidate);
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', render, {once: true});
    } else {
        render();
    }
})();