document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    function keepOnlyNativeMarksheet() {
        var nativeSheet = document.querySelector('.nn-exam-sheet');
        if (!nativeSheet) return;

        /* Prevent the retired result renderer from rebuilding the native sheet. */
        nativeSheet.classList.remove('mt-result');
        nativeSheet.dataset.v3Ready = '1';

        var legacyWrapper = nativeSheet.closest('.nn-marksheet-v3');
        if (legacyWrapper && legacyWrapper !== nativeSheet) {
            legacyWrapper.parentNode.insertBefore(nativeSheet, legacyWrapper);
            legacyWrapper.remove();
        }

        document.querySelectorAll('.nn-marksheet-v3').forEach(function (node) {
            if (node !== nativeSheet && !node.contains(nativeSheet)) node.remove();
        });
    }

    keepOnlyNativeMarksheet();
    var resultObserver = new MutationObserver(keepOnlyNativeMarksheet);
    resultObserver.observe(document.documentElement, { childList: true, subtree: true });
    window.setTimeout(function () {
        keepOnlyNativeMarksheet();
        resultObserver.disconnect();
    }, 4000);

    var form = document.getElementById('mockTestForm');
    var instruction = document.getElementById('instructionScreen');
    var timer = document.getElementById('mtTimer');
    if (!form || !instruction || !timer || form.dataset.isolatedReady === '1') return;
    form.dataset.isolatedReady = '1';

    var questions = Array.prototype.slice.call(document.querySelectorAll('.mt-question'));
    var buttons = Array.prototype.slice.call(document.querySelectorAll('.mt-qbtn'));
    var mode = location.pathname.indexOf('/private-test/') !== -1 ? 'private' : 'public';
    var key = 'nnIsolatedExam:' + mode + ':' + location.pathname;
    var current = 0;
    var total = Math.max(60, Number(timer.dataset.seconds) || 60);
    var left = total;
    var running = false;
    var reviewed = {};

    function paint() {
        questions.forEach(function (question, index) {
            question.classList.toggle('d-none', index !== current);
            if (buttons[index]) {
                buttons[index].classList.toggle('active', index === current);
                buttons[index].classList.toggle('answered', !!question.querySelector('input:checked'));
                buttons[index].classList.toggle('review', !!reviewed[question.dataset.questionId]);
            }
            question.querySelectorAll('.mt-option').forEach(function (label) {
                label.classList.toggle('selected', !!label.querySelector('input:checked'));
            });
        });
    }

    function save() {
        if (!running) return;
        var answers = {};
        form.querySelectorAll('input[type="radio"]:checked').forEach(function (input) { answers[input.name] = input.value; });
        try {
            localStorage.setItem(key, JSON.stringify({ answers: answers, reviewed: reviewed, left: left, current: current, savedAt: Date.now() }));
            var status = document.getElementById('autosaveText'); if (status) status.textContent = 'Saved';
        } catch (error) {}
    }

    function restore() {
        try {
            var data = JSON.parse(localStorage.getItem(key) || 'null');
            if (!data || Date.now() - Number(data.savedAt || 0) > 21600000) { localStorage.removeItem(key); return; }
            Object.keys(data.answers || {}).forEach(function (name) {
                var input = form.querySelector('input[name="' + CSS.escape(name) + '"][value="' + CSS.escape(String(data.answers[name])) + '"]');
                if (input) input.checked = true;
            });
            reviewed = data.reviewed || {};
            if (Number(data.left) > 0 && Number(data.left) <= total) left = Number(data.left);
            if (Number.isInteger(data.current)) current = data.current;
        } catch (error) {}
    }

    function show(index) {
        current = Math.max(0, Math.min(questions.length - 1, index));
        paint(); save();
    }

    function tick() {
        if (!running) return;
        timer.textContent = String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0');
        var timeTaken = document.getElementById('timeTaken'); if (timeTaken) timeTaken.value = total - left;
        if (left <= 0) { running = false; form.requestSubmit(); return; }
        left -= 1;
        if (left % 10 === 0) save();
        window.setTimeout(tick, 1000);
    }

    var accept = document.getElementById('acceptRules');
    var start = document.getElementById('startExam');
    if (accept && start) accept.addEventListener('change', function () { start.disabled = !accept.checked; });
    if (start) start.addEventListener('click', function () {
        restore();
        var flag = document.getElementById('examStarted'); if (flag) flag.value = '1';
        instruction.classList.add('d-none'); form.classList.remove('d-none'); running = true; show(current); tick();
    });
    buttons.forEach(function (button) { button.addEventListener('click', function () { show(Number(button.dataset.index)); }); });
    var prev = document.getElementById('prev'); if (prev) prev.addEventListener('click', function () { show(current - 1); });
    var next = document.getElementById('next'); if (next) next.addEventListener('click', function () { show(current + 1); });
    var clear = document.getElementById('clearResponse'); if (clear) clear.addEventListener('click', function () { questions[current].querySelectorAll('input[type="radio"]').forEach(function (input) { input.checked = false; }); paint(); save(); });
    var review = document.getElementById('markReview'); if (review) review.addEventListener('click', function () { var id = questions[current].dataset.questionId; reviewed[id] = !reviewed[id]; paint(); save(); });
    form.querySelectorAll('input[type="radio"]').forEach(function (input) { input.addEventListener('change', function () { paint(); save(); }); });
    form.addEventListener('submit', function (event) {
        var flag = document.getElementById('examStarted');
        if (!flag || flag.value !== '1') { event.preventDefault(); return; }
        var timeTaken = document.getElementById('timeTaken'); if (timeTaken) timeTaken.value = total - left;
        localStorage.removeItem(key);
    });
    window.addEventListener('beforeunload', save);
    paint();
});