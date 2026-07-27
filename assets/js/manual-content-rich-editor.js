(function () {
    'use strict';

    function escapeHtml(value) {
        return String(value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function exec(editor, command, value) {
        editor.focus();
        try {
            document.execCommand(command, false, value || null);
        } catch (error) {
            console.warn('Rich editor command failed:', command, error);
        }
    }

    function sync(row) {
        const editor = row.querySelector('.mc-rich-editor');
        const source = row.querySelector('.mc-rich-source');
        const hidden = row.querySelector('.mc-rich-content');
        const wrap = row.querySelector('.mc-rich-editor-wrap');
        if (!editor || !source || !hidden) return;

        hidden.value = wrap && wrap.classList.contains('source-mode')
            ? source.value
            : editor.innerHTML;
    }

    function setSourceMode(row, enabled) {
        const wrap = row.querySelector('.mc-rich-editor-wrap');
        const editor = row.querySelector('.mc-rich-editor');
        const source = row.querySelector('.mc-rich-source');
        if (!wrap || !editor || !source) return;

        if (enabled) {
            source.value = editor.innerHTML;
            wrap.classList.add('source-mode');
        } else {
            editor.innerHTML = source.value;
            wrap.classList.remove('source-mode');
        }
        sync(row);
    }

    function insertTable(row) {
        const editor = row.querySelector('.mc-rich-editor');
        if (!editor) return;

        const rows = Math.max(1, Math.min(20, parseInt(prompt('Number of rows:', '3'), 10) || 3));
        const cols = Math.max(1, Math.min(10, parseInt(prompt('Number of columns:', '2'), 10) || 2));
        const header = confirm('Make the first row a table heading?');
        let html = '<table class="table table-bordered"><tbody>';

        for (let r = 0; r < rows; r += 1) {
            html += '<tr>';
            for (let c = 0; c < cols; c += 1) {
                html += (r === 0 && header ? '<th>Heading</th>' : '<td>Content</td>');
            }
            html += '</tr>';
        }

        html += '</tbody></table><p></p>';
        exec(editor, 'insertHTML', html);
        sync(row);
    }

    function addStyles() {
        if (document.getElementById('mc-rich-editor-styles')) return;

        const style = document.createElement('style');
        style.id = 'mc-rich-editor-styles';
        style.textContent = `
            .mc-rich-editor-wrap{border:1px solid #cfd8e3;border-radius:8px;background:#fff;overflow:hidden}
            .mc-rich-toolbar{display:flex;flex-wrap:wrap;gap:5px;padding:8px;background:#f1f4f8;border-bottom:1px solid #cfd8e3}
            .mc-rich-toolbar .btn{min-width:36px;font-weight:700;padding:4px 8px}
            .mc-rich-toolbar .btn.active{background:#173ea5;color:#fff;border-color:#173ea5}
            .mc-rich-editor{min-height:190px;padding:12px 14px;outline:none;line-height:1.55;overflow:auto}
            .mc-rich-editor:focus{box-shadow:inset 0 0 0 2px rgba(37,99,235,.15)}
            .mc-rich-editor table{width:100%;border-collapse:collapse;margin:10px 0}
            .mc-rich-editor table th,.mc-rich-editor table td{border:1px solid #777;padding:7px 9px;vertical-align:top}
            .mc-rich-editor table th{font-weight:700;background:#f1f1f1}
            .mc-rich-source{display:none;width:100%;min-height:190px;border:0;border-radius:0;padding:12px 14px;font-family:Consolas,Monaco,monospace;font-size:13px;line-height:1.5;resize:vertical}
            .mc-rich-editor-wrap.source-mode .mc-rich-editor{display:none}
            .mc-rich-editor-wrap.source-mode .mc-rich-source{display:block}
            .mc-rich-help{font-size:12px;color:#6c757d;margin-top:6px}
        `;
        document.head.appendChild(style);
    }

    function upgradeRow(row) {
        if (!row || row.dataset.mcRichReady === '1') return;

        const textarea = row.querySelector('textarea[name="custom_section_content[]"]');
        if (!textarea) return;

        row.dataset.mcRichReady = '1';
        const initial = textarea.value || '';
        const wrap = document.createElement('div');
        wrap.className = 'mc-rich-editor-wrap mt-2';
        wrap.innerHTML = `
            <div class="mc-rich-toolbar">
                <button type="button" class="btn btn-outline-secondary" data-cmd="bold" title="Bold"><strong>B</strong></button>
                <button type="button" class="btn btn-outline-secondary" data-cmd="italic" title="Italic"><em>I</em></button>
                <button type="button" class="btn btn-outline-secondary" data-cmd="underline" title="Underline"><u>U</u></button>
                <button type="button" class="btn btn-outline-secondary" data-cmd="formatBlock" data-value="<h3>" title="Heading">H</button>
                <button type="button" class="btn btn-outline-secondary" data-cmd="insertUnorderedList" title="Bullets">• List</button>
                <button type="button" class="btn btn-outline-secondary" data-cmd="insertOrderedList" title="Numbered list">1. List</button>
                <button type="button" class="btn btn-outline-secondary" data-action="link" title="Insert link">🔗</button>
                <button type="button" class="btn btn-outline-secondary" data-action="table" title="Insert table">▦ Table</button>
                <button type="button" class="btn btn-outline-secondary" data-cmd="removeFormat" title="Clear formatting">Clear</button>
                <button type="button" class="btn btn-outline-dark mc-source-toggle" data-action="source" title="Edit HTML source">HTML</button>
            </div>
            <div class="mc-rich-editor" contenteditable="true" spellcheck="true"></div>
            <textarea class="mc-rich-source" spellcheck="false"></textarea>
            <textarea class="mc-rich-content" name="custom_section_content[]" hidden></textarea>
        `;

        const editor = wrap.querySelector('.mc-rich-editor');
        const source = wrap.querySelector('.mc-rich-source');
        editor.innerHTML = initial;
        source.value = initial;
        textarea.replaceWith(wrap);
        sync(row);
    }

    function init() {
        const container = document.getElementById('customSectionsContainer');
        if (!container) return;

        addStyles();
        container.querySelectorAll('.custom-section-row').forEach(upgradeRow);

        const observer = new MutationObserver(function (mutations) {
            mutations.forEach(function (mutation) {
                mutation.addedNodes.forEach(function (node) {
                    if (!(node instanceof HTMLElement)) return;
                    if (node.matches('.custom-section-row')) upgradeRow(node);
                    node.querySelectorAll?.('.custom-section-row').forEach(upgradeRow);
                });
            });
        });
        observer.observe(container, { childList: true, subtree: true });

        container.addEventListener('click', function (event) {
            const button = event.target.closest('button');
            if (!button) return;
            const row = button.closest('.custom-section-row');
            if (!row) return;

            const editor = row.querySelector('.mc-rich-editor');
            if (!editor) return;

            if (button.dataset.cmd) {
                exec(editor, button.dataset.cmd, button.dataset.value || null);
                sync(row);
                return;
            }

            if (button.dataset.action === 'link') {
                const url = prompt('Enter URL:', 'https://');
                if (url) exec(editor, 'createLink', url);
                sync(row);
                return;
            }

            if (button.dataset.action === 'table') {
                insertTable(row);
                return;
            }

            if (button.dataset.action === 'source') {
                const wrap = row.querySelector('.mc-rich-editor-wrap');
                setSourceMode(row, !wrap.classList.contains('source-mode'));
            }
        });

        container.addEventListener('input', function (event) {
            const row = event.target.closest('.custom-section-row');
            if (row) sync(row);
        });
        container.addEventListener('keyup', function (event) {
            const row = event.target.closest('.custom-section-row');
            if (row) sync(row);
        });
        container.addEventListener('change', function (event) {
            const row = event.target.closest('.custom-section-row');
            if (row) sync(row);
        });

        document.getElementById('manualContentForm')?.addEventListener('submit', function () {
            container.querySelectorAll('.custom-section-row').forEach(sync);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
