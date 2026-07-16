(function () {
    'use strict';

    const DEFAULT_COLUMNS = 5;
    const MAX_COLUMNS = 30;
    const MAX_ROWS = 100;

    function makeCell(type) {
        return {
            text: '',
            type: type || 'data',
            align: type === 'header' ? 'center' : 'left',
            bold: type === 'header',
            italic: false,
            underline: false,
            contentType: 'text',
            link: '',
            target: '_blank',
            background: type === 'header' ? '#fff3cd' : '#ffffff',
            color: '#212529',
            rowspan: 1,
            colspan: 1,
            hidden: false
        };
    }

    function defaultState() {
        const headings = ['State / Unit', 'Post Name', 'UR', 'OBC', 'Total'];
        return {
            version: 2,
            columns: DEFAULT_COLUMNS,
            columnWidths: Array(DEFAULT_COLUMNS).fill(145),
            rows: [
                {
                    kind: 'header',
                    cells: headings.map(function (heading) {
                        const cell = makeCell('header');
                        cell.text = heading;
                        return cell;
                    })
                },
                {
                    kind: 'data',
                    cells: Array.from({ length: DEFAULT_COLUMNS }, function () {
                        return makeCell('data');
                    })
                }
            ]
        };
    }

    function validHex(value, fallback) {
        return /^#[0-9a-f]{6}$/i.test(String(value || '')) ? String(value) : fallback;
    }

    function sanitizeState(value) {
        if (!value || value.version !== 2 || !Array.isArray(value.rows)) return defaultState();

        let columns = Number.parseInt(value.columns, 10);
        if (!Number.isFinite(columns) || columns < 1) columns = 1;
        columns = Math.min(columns, MAX_COLUMNS);

        const sourceWidths = Array.isArray(value.columnWidths) ? value.columnWidths : [];
        const columnWidths = Array.from({ length: columns }, function (_, index) {
            const width = Number.parseInt(sourceWidths[index], 10);
            return Number.isFinite(width) ? Math.max(80, Math.min(500, width)) : 145;
        });

        const rows = value.rows.slice(0, MAX_ROWS).map(function (row) {
            const kind = row && row.kind === 'header' ? 'header' : 'data';
            const sourceCells = row && Array.isArray(row.cells) ? row.cells : [];
            const cells = [];

            for (let column = 0; column < columns; column += 1) {
                const source = sourceCells[column] || {};
                const cell = makeCell(kind === 'header' ? 'header' : 'data');
                cell.text = String(source.text || '').slice(0, 5000);
                cell.type = source.type === 'header' ? 'header' : 'data';
                cell.align = ['left', 'center', 'right'].includes(source.align) ? source.align : cell.align;
                cell.bold = Boolean(source.bold);
                cell.italic = Boolean(source.italic);
                cell.underline = Boolean(source.underline);
                cell.contentType = ['text', 'bullet', 'numbered'].includes(source.contentType)
                    ? source.contentType
                    : 'text';
                cell.link = String(source.link || '').slice(0, 2000);
                cell.target = source.target === '_self' ? '_self' : '_blank';
                cell.background = validHex(source.background, cell.background);
                cell.color = validHex(source.color, '#212529');
                cell.rowspan = Math.max(1, Math.min(MAX_ROWS, Number.parseInt(source.rowspan, 10) || 1));
                cell.colspan = Math.max(1, Math.min(MAX_COLUMNS, Number.parseInt(source.colspan, 10) || 1));
                cell.hidden = Boolean(source.hidden);
                cells.push(cell);
            }
            return { kind: kind, cells: cells };
        });

        if (!rows.length) return defaultState();
        return { version: 2, columns: columns, columnWidths: columnWidths, rows: rows };
    }

    function escapeHtml(value) {
        return String(value || '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    function columnLabel(index) {
        let label = '';
        let number = index + 1;
        while (number > 0) {
            number -= 1;
            label = String.fromCharCode(65 + (number % 26)) + label;
            number = Math.floor(number / 26);
        }
        return label;
    }

    class VacancyBuilder {
        constructor(root) {
            this.root = root;
            this.input = document.getElementById(root.dataset.input);
            this.canvas = root.querySelector('[data-vb-canvas]');
            this.status = root.querySelector('[data-vb-status]');
            this.previewTarget = document.querySelector('[data-vb-preview]');
            this.selection = new Set();
            this.anchor = null;
            this.isDragging = false;
            this.clipboardRow = null;
            this.state = this.readInitialState();
            this.ensureEnhancedControls();
            this.setupTableImporter();
            this.createContextMenu();
            this.bindEvents();
            this.render();
            this.sync();
        }

        readInitialState() {
            if (!this.input || !this.input.value.trim()) return defaultState();
            try {
                return sanitizeState(JSON.parse(this.input.value));
            } catch (error) {
                console.warn('Invalid Vacancy Builder JSON. A new table was created.', error);
                return defaultState();
            }
        }

        ensureEnhancedControls() {
            const formatbar = this.root.querySelector('.vacancy-builder-formatbar');
            if (!formatbar || formatbar.querySelector('[data-vb-control="background"]')) return;

            const contentTypeLabel = document.createElement('label');
            contentTypeLabel.innerHTML = 'Content <select class="form-select form-select-sm" data-vb-control="content-type"><option value="text">Plain text</option><option value="bullet">Bullet list</option><option value="numbered">Numbered list</option></select>';

            const italicLabel = document.createElement('label');
            italicLabel.className = 'form-check vacancy-builder-check';
            italicLabel.innerHTML = '<input class="form-check-input" type="checkbox" data-vb-control="italic"><span class="form-check-label"><em>Italic</em></span>';

            const underlineLabel = document.createElement('label');
            underlineLabel.className = 'form-check vacancy-builder-check';
            underlineLabel.innerHTML = '<input class="form-check-input" type="checkbox" data-vb-control="underline"><span class="form-check-label"><u>Underline</u></span>';

            const backgroundLabel = document.createElement('label');
            backgroundLabel.innerHTML = 'Cell Color <input type="color" value="#ffffff" data-vb-control="background">';
            const textLabel = document.createElement('label');
            textLabel.innerHTML = 'Text Color <input type="color" value="#212529" data-vb-control="color">';

            const applyButton = formatbar.querySelector('[data-vb-action="apply-format"]');
            [contentTypeLabel, italicLabel, underlineLabel, backgroundLabel, textLabel].forEach(function (control) {
                formatbar.insertBefore(control, applyButton);
            });
        }


        /* NN_TABLE_IMPORTER_V1 */

        setupTableImporter() {
            const toolbar = this.root.querySelector('.vacancy-builder-toolbar');

            if (!toolbar || toolbar.querySelector('[data-vb-action="paste-table"]')) {
                return;
            }

            const pasteButton = document.createElement('button');
            pasteButton.type = 'button';
            pasteButton.className = 'btn btn-info btn-sm';
            pasteButton.dataset.vbAction = 'paste-table';
            pasteButton.textContent = '📋 Paste Table';

            const copyButton = document.createElement('button');
            copyButton.type = 'button';
            copyButton.className = 'btn btn-outline-info btn-sm';
            copyButton.dataset.vbAction = 'copy-table';
            copyButton.textContent = '📤 Copy Table';

            const previewButton = toolbar.querySelector('[data-vb-action="preview"]');

            if (previewButton) {
                toolbar.insertBefore(pasteButton, previewButton);
                toolbar.insertBefore(copyButton, previewButton);
            } else {
                toolbar.appendChild(pasteButton);
                toolbar.appendChild(copyButton);
            }

            this.createTableImporterModal();
        }

        createTableImporterModal() {
            if (this.importModal) return;

            const modal = document.createElement('div');
            modal.className = 'modal fade';
            modal.tabIndex = -1;

            modal.innerHTML = `
                <div class="modal-dialog modal-xl modal-dialog-scrollable">
                    <div class="modal-content">

                        <div class="modal-header">
                            <div>
                                <h5 class="modal-title">📋 Paste Vacancy Table</h5>
                                <div class="small text-muted">
                                    Supports ChatGPT Markdown, Excel, Google Sheets
                                    and tab-separated tables.
                                </div>
                            </div>

                            <button type="button"
                                    class="btn-close"
                                    data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                        </div>

                        <div class="modal-body">

                            <div class="alert alert-info py-2">
                                Copy the complete table and paste it below.
                                Markdown separator rows such as
                                <strong>|---|---|</strong> are removed automatically.
                            </div>

                            <textarea class="form-control font-monospace"
                                      rows="15"
                                      data-vb-import-text
                                      placeholder="Post Name | SC | OBC | Total
Manager | 5 | 2 | 7
Junior Manager | 25 | 20 | 45"></textarea>

                            <div class="row g-3 mt-2">

                                <div class="col-md-4">
                                    <label class="form-label">Import mode</label>

                                    <select class="form-select"
                                            data-vb-import-mode>
                                        <option value="replace">
                                            Replace current table
                                        </option>

                                        <option value="append">
                                            Append to current table
                                        </option>
                                    </select>
                                </div>

                                <div class="col-md-4 d-flex align-items-end">
                                    <div class="form-check mb-2">

                                        <input class="form-check-input"
                                               type="checkbox"
                                               checked
                                               data-vb-import-header>

                                        <label class="form-check-label">
                                            First row is header
                                        </label>

                                    </div>
                                </div>

                                <div class="col-md-4 d-flex align-items-end">
                                    <div class="small text-muted mb-2"
                                         data-vb-import-summary>
                                        Paste a table to detect its size.
                                    </div>
                                </div>

                            </div>

                            <div class="alert alert-danger mt-3 d-none"
                                 data-vb-import-error></div>

                        </div>

                        <div class="modal-footer">

                            <button type="button"
                                    class="btn btn-outline-secondary"
                                    data-bs-dismiss="modal">
                                Cancel
                            </button>

                            <button type="button"
                                    class="btn btn-primary"
                                    data-vb-import-submit>
                                Import Table
                            </button>

                        </div>
                    </div>
                </div>
            `;

            document.body.appendChild(modal);

            this.importModal = modal;

            modal.querySelector('[data-vb-import-text]')
                .addEventListener('input', () => this.updateImportSummary());

            modal.querySelector('[data-vb-import-submit]')
                .addEventListener('click', () => this.importTable());
        }

        parseImportedTable(rawText) {
            const lines = String(rawText || '')
                .replace(/\r\n/g, '\n')
                .replace(/\r/g, '\n')
                .split('\n')
                .map(line => line.trim())
                .filter(Boolean);

            if (!lines.length) return [];

            const useTabs = lines.some(line => line.includes('\t'));
            const usePipes = !useTabs && lines.some(line => line.includes('|'));

            let rows = lines.map(line => {
                if (useTabs) {
                    return line.split('\t').map(cell => cell.trim());
                }

                if (usePipes) {
                    line = line.replace(/^\|/, '').replace(/\|$/, '');

                    return line.split('|').map(cell => cell.trim());
                }

                return line.split(/\s{2,}/).map(cell => cell.trim());
            });

            rows = rows.filter(row => {
                return !row.every(cell => {
                    const cleaned = cell
                        .replace(/\s/g, '')
                        .replace(/^:/, '')
                        .replace(/:$/, '');

                    return /^-{3,}$/.test(cleaned);
                });
            });

            rows = rows.filter(row => row.some(cell => cell !== ''));

            if (!rows.length) return [];

            const columnCount = Math.max(...rows.map(row => row.length));

            if (columnCount > MAX_COLUMNS) {
                throw new Error(
                    'Maximum ' + MAX_COLUMNS + ' columns are allowed.'
                );
            }

            if (rows.length > MAX_ROWS) {
                throw new Error(
                    'Maximum ' + MAX_ROWS + ' rows are allowed.'
                );
            }

            return rows.map(row => {
                const cells = row.slice(0, columnCount);

                while (cells.length < columnCount) {
                    cells.push('');
                }

                return cells;
            });
        }

        openTableImporter() {
            const textarea =
                this.importModal.querySelector('[data-vb-import-text]');

            const error =
                this.importModal.querySelector('[data-vb-import-error]');

            textarea.value = '';
            error.textContent = '';
            error.classList.add('d-none');

            this.updateImportSummary();

            if (typeof bootstrap === 'undefined' || !bootstrap.Modal) {
                alert('Bootstrap modal is unavailable.');
                return;
            }

            bootstrap.Modal
                .getOrCreateInstance(this.importModal)
                .show();

            this.importModal.addEventListener(
                'shown.bs.modal',
                () => textarea.focus(),
                { once: true }
            );
        }

        updateImportSummary() {
            const textarea =
                this.importModal.querySelector('[data-vb-import-text]');

            const summary =
                this.importModal.querySelector('[data-vb-import-summary]');

            const error =
                this.importModal.querySelector('[data-vb-import-error]');

            try {
                const rows = this.parseImportedTable(textarea.value);

                error.textContent = '';
                error.classList.add('d-none');

                summary.textContent = rows.length
                    ? 'Detected: ' + rows.length + ' rows × ' +
                      rows[0].length + ' columns'
                    : 'Paste a table to detect its size.';

            } catch (exception) {
                summary.textContent = 'Invalid table.';
                error.textContent = exception.message;
                error.classList.remove('d-none');
            }
        }

        createImportedRow(values, kind, totalColumns) {
            const cells = [];

            for (let index = 0; index < totalColumns; index += 1) {
                const cell = makeCell(kind === 'header' ? 'header' : 'data');
                cell.text = String(values[index] || '').slice(0, 5000);

                if (kind === 'header') {
                    cell.type = 'header';
                    cell.bold = true;
                    cell.align = 'center';
                    cell.background = '#fff3cd';
                }

                cells.push(cell);
            }

            return {
                kind: kind,
                cells: cells
            };
        }

        importTable() {
            const textarea =
                this.importModal.querySelector('[data-vb-import-text]');

            const mode =
                this.importModal.querySelector('[data-vb-import-mode]').value;

            const firstRowHeader =
                this.importModal.querySelector('[data-vb-import-header]').checked;

            const error =
                this.importModal.querySelector('[data-vb-import-error]');

            let rows;

            try {
                rows = this.parseImportedTable(textarea.value);
            } catch (exception) {
                error.textContent = exception.message;
                error.classList.remove('d-none');
                return;
            }

            if (!rows.length) {
                error.textContent = 'Please paste a valid table.';
                error.classList.remove('d-none');
                return;
            }

            const importedColumns = rows[0].length;

            if (mode === 'replace') {
                this.state = {
                    version: 2,
                    columns: importedColumns,
                    columnWidths: Array(importedColumns).fill(145),
                    rows: rows.map((values, index) => {
                        const kind =
                            firstRowHeader && index === 0
                                ? 'header'
                                : 'data';

                        return this.createImportedRow(
                            values,
                            kind,
                            importedColumns
                        );
                    })
                };
            } else {
                const finalColumns = Math.max(
                    this.state.columns,
                    importedColumns
                );

                while (this.state.columns < finalColumns) {
                    this.state.rows.forEach(row => {
                        row.cells.push(
                            makeCell(
                                row.kind === 'header'
                                    ? 'header'
                                    : 'data'
                            )
                        );
                    });

                    this.state.columnWidths.push(145);
                    this.state.columns += 1;
                }

                rows.forEach((values, index) => {
                    while (values.length < this.state.columns) {
                        values.push('');
                    }

                    const kind =
                        firstRowHeader && index === 0
                            ? 'header'
                            : 'data';

                    this.state.rows.push(
                        this.createImportedRow(
                            values,
                            kind,
                            this.state.columns
                        )
                    );
                });
            }

            this.selection.clear();
            this.anchor = null;
            this.renderAndSync();

            this.status.textContent =
                'Table imported successfully: ' +
                rows.length + ' rows × ' +
                importedColumns + ' columns.';

            bootstrap.Modal
                .getOrCreateInstance(this.importModal)
                .hide();
        }

        copyTable() {
            const output = this.state.rows.map(row => {
                return row.cells
                    .slice(0, this.state.columns)
                    .map(cell => {
                        if (cell.hidden) return '';

                        return String(cell.text || '')
                            .replace(/\t/g, ' ')
                            .replace(/\r?\n/g, ' / ');
                    })
                    .join('\t');
            }).join('\n');

            if (!output.trim()) {
                alert('The vacancy table is empty.');
                return;
            }

            const fallback = () => {
                const box = document.createElement('textarea');
                box.value = output;
                box.style.position = 'fixed';
                box.style.opacity = '0';

                document.body.appendChild(box);
                box.select();

                const copied = document.execCommand('copy');
                box.remove();

                if (copied) {
                    this.status.textContent =
                        'Vacancy table copied successfully.';
                }
            };

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(output)
                    .then(() => {
                        this.status.textContent =
                            'Vacancy table copied successfully.';
                    })
                    .catch(fallback);
            } else {
                fallback();
            }
        }

        createContextMenu() {
            this.contextMenu = document.createElement('div');
            this.contextMenu.className = 'vacancy-context-menu';
            this.contextMenu.innerHTML = [
                ['insert-row-above', 'Insert row above'],
                ['insert-row-below', 'Insert row below'],
                ['insert-column-left', 'Insert column left'],
                ['insert-column-right', 'Insert column right'],
                ['copy-row', 'Copy row'],
                ['paste-row', 'Paste row'],
                ['merge', 'Merge selected cells'],
                ['split', 'Split merged cell'],
                ['clear-cells', 'Clear selected cells'],
                ['delete-row', 'Delete row'],
                ['delete-column', 'Delete column']
            ].map(function (item) {
                return '<button type="button" data-vb-context="' + item[0] + '">' + item[1] + '</button>';
            }).join('');
            document.body.appendChild(this.contextMenu);
        }

        bindEvents() {
            this.root.addEventListener('click', (event) => {
                const actionButton = event.target.closest('[data-vb-action]');
                if (actionButton) {
                    this.runAction(actionButton.dataset.vbAction);
                    return;
                }
            });

            this.root.addEventListener('mousedown', (event) => {
                const cellElement = event.target.closest('[data-vb-cell]');
                if (!cellElement || event.button !== 0) return;
                const key = cellElement.dataset.vbCell;
                const additive = event.ctrlKey || event.metaKey;
                if (!additive && !event.shiftKey) this.selection.clear();
                if (additive && this.selection.has(key)) this.selection.delete(key);
                else this.selection.add(key);
                this.anchor = key;
                this.isDragging = true;
                this.updateSelectionUi();
            });

            this.root.addEventListener('mouseover', (event) => {
                if (!this.isDragging || !this.anchor) return;
                const cellElement = event.target.closest('[data-vb-cell]');
                if (!cellElement) return;
                this.selectRectangle(this.anchor, cellElement.dataset.vbCell);
            });

            document.addEventListener('mouseup', () => { this.isDragging = false; });

            this.root.addEventListener('contextmenu', (event) => {
                const cellElement = event.target.closest('[data-vb-cell]');
                if (!cellElement) return;
                event.preventDefault();
                const key = cellElement.dataset.vbCell;
                if (!this.selection.has(key)) {
                    this.selection = new Set([key]);
                    this.anchor = key;
                    this.updateSelectionUi();
                }
                this.showContextMenu(event.clientX, event.clientY);
            });

            this.contextMenu.addEventListener('click', (event) => {
                const button = event.target.closest('[data-vb-context]');
                if (!button) return;
                this.hideContextMenu();
                this.runContextAction(button.dataset.vbContext);
            });

            document.addEventListener('click', (event) => {
                if (!this.contextMenu.contains(event.target)) this.hideContextMenu();
            });
            window.addEventListener('scroll', () => this.hideContextMenu(), true);

            this.root.addEventListener('input', (event) => {
                const editor = event.target.closest('[data-vb-editor]');
                if (!editor) return;
                const row = Number.parseInt(editor.dataset.row, 10);
                const column = Number.parseInt(editor.dataset.column, 10);
                if (!this.state.rows[row] || !this.state.rows[row].cells[column]) return;
                this.state.rows[row].cells[column].text = editor.innerText.replace(/\r/g, '');
                this.sync();
            });

            this.root.addEventListener('keydown', (event) => {
                if ((event.key === 'Delete' || event.key === 'Backspace') && !event.target.closest('[contenteditable="true"]')) {
                    this.clearSelectedCells();
                }
            });

            this.root.addEventListener('mousedown', (event) => {
                const handle = event.target.closest('[data-vb-resize]');
                if (!handle) return;
                event.preventDefault();
                event.stopPropagation();
                this.startResize(Number.parseInt(handle.dataset.vbResize, 10), event.clientX);
            });

            const form = this.root.closest('form');
            if (form) form.addEventListener('submit', () => this.sync());
        }

        showContextMenu(x, y) {
            this.contextMenu.style.display = 'block';
            const width = 210;
            const height = this.contextMenu.offsetHeight || 350;
            this.contextMenu.style.left = Math.min(x, window.innerWidth - width - 8) + 'px';
            this.contextMenu.style.top = Math.min(y, window.innerHeight - height - 8) + 'px';
        }

        hideContextMenu() {
            this.contextMenu.style.display = 'none';
        }

        runAction(action) {
            const handlers = {
                'add-row': () => this.addRow('data'),
                'add-header-row': () => this.addRow('header'),
                'add-column': () => this.addColumn(),
                'delete-row': () => this.deleteSelectedRow(),
                'delete-column': () => this.deleteSelectedColumn(),
                'merge': () => this.mergeSelected(),
                'split': () => this.splitSelected(),
                'clear-selection': () => this.clearSelection(),
                'apply-format': () => this.applyFormat(),
                'paste-table': () => this.openTableImporter(),
                'copy-table': () => this.copyTable(),
                'preview': () => this.preview()
            };
            if (handlers[action]) handlers[action]();
        }

        runContextAction(action) {
            const handlers = {
                'insert-row-above': () => this.insertRowRelative(-1),
                'insert-row-below': () => this.insertRowRelative(1),
                'insert-column-left': () => this.insertColumnRelative(-1),
                'insert-column-right': () => this.insertColumnRelative(1),
                'copy-row': () => this.copySelectedRow(),
                'paste-row': () => this.pasteRow(),
                'merge': () => this.mergeSelected(),
                'split': () => this.splitSelected(),
                'clear-cells': () => this.clearSelectedCells(),
                'delete-row': () => this.deleteSelectedRow(),
                'delete-column': () => this.deleteSelectedColumn()
            };
            if (handlers[action]) handlers[action]();
        }

        selectRectangle(startKey, endKey) {
            const start = startKey.split(':').map(Number);
            const end = endKey.split(':').map(Number);
            const minRow = Math.min(start[0], end[0]);
            const maxRow = Math.max(start[0], end[0]);
            const minColumn = Math.min(start[1], end[1]);
            const maxColumn = Math.max(start[1], end[1]);
            this.selection.clear();
            for (let row = minRow; row <= maxRow; row += 1) {
                for (let column = minColumn; column <= maxColumn; column += 1) {
                    const cell = this.state.rows[row] && this.state.rows[row].cells[column];
                    if (cell && !cell.hidden) this.selection.add(row + ':' + column);
                }
            }
            this.updateSelectionUi();
        }

        addRow(kind) {
            const row = { kind: kind, cells: Array.from({ length: this.state.columns }, () => makeCell(kind === 'header' ? 'header' : 'data')) };
            if (kind === 'header') {
                let insertAt = 0;
                while (insertAt < this.state.rows.length && this.state.rows[insertAt].kind === 'header') insertAt += 1;
                this.state.rows.splice(insertAt, 0, row);
            } else this.state.rows.push(row);
            this.clearSelection(false);
            this.renderAndSync();
        }

        insertRowRelative(offset) {
            const coordinates = this.selectedCoordinates();
            if (!coordinates.length) return alert('Select a cell first.');
            const sourceRow = coordinates[0].row;
            if (this.hasMergeInRow(sourceRow)) return alert('Split merged cells touching this row first.');
            const kind = this.state.rows[sourceRow].kind;
            const insertAt = offset < 0 ? sourceRow : sourceRow + 1;
            this.state.rows.splice(insertAt, 0, { kind: kind, cells: Array.from({ length: this.state.columns }, () => makeCell(kind === 'header' ? 'header' : 'data')) });
            this.clearSelection(false);
            this.renderAndSync();
        }

        addColumn() {
            this.insertColumnAt(this.state.columns);
        }

        insertColumnRelative(offset) {
            const coordinates = this.selectedCoordinates();
            if (!coordinates.length) return alert('Select a cell first.');
            const sourceColumn = coordinates[0].column;
            if (this.hasMergeInColumn(sourceColumn)) return alert('Split merged cells touching this column first.');
            this.insertColumnAt(offset < 0 ? sourceColumn : sourceColumn + 1);
        }

        insertColumnAt(index) {
            if (this.state.columns >= MAX_COLUMNS) return alert('A vacancy table can contain a maximum of 30 columns.');
            this.state.rows.forEach((row) => row.cells.splice(index, 0, makeCell(row.kind === 'header' ? 'header' : 'data')));
            this.state.columnWidths.splice(index, 0, 145);
            this.state.columns += 1;
            this.clearSelection(false);
            this.renderAndSync();
        }

        selectedCoordinates() {
            return Array.from(this.selection).map(function (key) {
                const parts = key.split(':').map(Number);
                return { row: parts[0], column: parts[1] };
            });
        }

        hasMergeInRow(rowIndex) {
            return this.state.rows.some(function (row, index) {
                return row.cells.some(function (cell) {
                    if (cell.hidden) return false;
                    return cell.rowspan > 1 && rowIndex >= index && rowIndex <= index + cell.rowspan - 1;
                });
            });
        }

        hasMergeInColumn(columnIndex) {
            return this.state.rows.some(function (row) {
                return row.cells.some(function (cell, index) {
                    if (cell.hidden) return false;
                    return cell.colspan > 1 && columnIndex >= index && columnIndex <= index + cell.colspan - 1;
                });
            });
        }

        deleteSelectedRow() {
            const coordinates = this.selectedCoordinates();
            if (!coordinates.length) return alert('Select a cell in the row you want to delete.');
            const rowIndex = coordinates[0].row;
            if (this.state.rows.length <= 1) return alert('At least one row is required.');
            if (this.hasMergeInRow(rowIndex)) return alert('Split merged cells touching this row before deleting it.');
            this.state.rows.splice(rowIndex, 1);
            this.clearSelection(false);
            this.renderAndSync();
        }

        deleteSelectedColumn() {
            const coordinates = this.selectedCoordinates();
            if (!coordinates.length) return alert('Select a cell in the column you want to delete.');
            const columnIndex = coordinates[0].column;
            if (this.state.columns <= 1) return alert('At least one column is required.');
            if (this.hasMergeInColumn(columnIndex)) return alert('Split merged cells touching this column before deleting it.');
            this.state.rows.forEach((row) => row.cells.splice(columnIndex, 1));
            this.state.columnWidths.splice(columnIndex, 1);
            this.state.columns -= 1;
            this.clearSelection(false);
            this.renderAndSync();
        }

        mergeSelected() {
            const coordinates = this.selectedCoordinates();
            if (coordinates.length < 2) return alert('Select at least two adjacent cells to merge.');
            const rows = coordinates.map((item) => item.row);
            const columns = coordinates.map((item) => item.column);
            const minRow = Math.min(...rows), maxRow = Math.max(...rows);
            const minColumn = Math.min(...columns), maxColumn = Math.max(...columns);
            const expected = (maxRow - minRow + 1) * (maxColumn - minColumn + 1);
            if (coordinates.length !== expected) return alert('Select a complete rectangular group of cells.');

            for (let row = minRow; row <= maxRow; row += 1) {
                for (let column = minColumn; column <= maxColumn; column += 1) {
                    const key = row + ':' + column;
                    const cell = this.state.rows[row].cells[column];
                    if (!this.selection.has(key) || cell.hidden || cell.rowspan !== 1 || cell.colspan !== 1) return alert('The selected area contains an existing merge. Split it first.');
                }
            }

            const master = this.state.rows[minRow].cells[minColumn];
            master.rowspan = maxRow - minRow + 1;
            master.colspan = maxColumn - minColumn + 1;
            for (let row = minRow; row <= maxRow; row += 1) {
                for (let column = minColumn; column <= maxColumn; column += 1) {
                    if (row === minRow && column === minColumn) continue;
                    this.state.rows[row].cells[column].hidden = true;
                }
            }
            this.selection = new Set([minRow + ':' + minColumn]);
            this.renderAndSync();
        }

        splitSelected() {
            const coordinates = this.selectedCoordinates();
            if (coordinates.length !== 1) return alert('Select one merged cell to split.');
            const coordinate = coordinates[0];
            const cell = this.state.rows[coordinate.row].cells[coordinate.column];
            if (cell.rowspan === 1 && cell.colspan === 1) return alert('The selected cell is not merged.');
            const lastRow = Math.min(this.state.rows.length - 1, coordinate.row + cell.rowspan - 1);
            const lastColumn = Math.min(this.state.columns - 1, coordinate.column + cell.colspan - 1);
            for (let row = coordinate.row; row <= lastRow; row += 1) {
                for (let column = coordinate.column; column <= lastColumn; column += 1) this.state.rows[row].cells[column].hidden = false;
            }
            cell.rowspan = 1;
            cell.colspan = 1;
            this.renderAndSync();
        }

        clearSelectedCells() {
            const coordinates = this.selectedCoordinates();
            if (!coordinates.length) return;
            coordinates.forEach((coordinate) => {
                const cell = this.state.rows[coordinate.row].cells[coordinate.column];
                if (!cell || cell.hidden) return;
                cell.text = '';
                cell.link = '';
            });
            this.renderAndSync();
        }

        copySelectedRow() {
            const coordinates = this.selectedCoordinates();
            if (!coordinates.length) return alert('Select a cell in the row you want to copy.');
            const row = this.state.rows[coordinates[0].row];
            if (this.hasMergeInRow(coordinates[0].row)) return alert('Split merged cells before copying this row.');
            this.clipboardRow = JSON.parse(JSON.stringify(row));
            this.status.textContent = 'Row copied. Right-click another row and choose Paste row.';
        }

        pasteRow() {
            if (!this.clipboardRow) return alert('Copy a row first.');
            const coordinates = this.selectedCoordinates();
            if (!coordinates.length) return alert('Select the destination row.');
            const rowIndex = coordinates[0].row;
            this.state.rows[rowIndex] = JSON.parse(JSON.stringify(this.clipboardRow));
            this.renderAndSync();
        }

        applyFormat() {
            const coordinates = this.selectedCoordinates();
            if (!coordinates.length) return alert('Select at least one cell first.');
            const type = this.root.querySelector('[data-vb-control="type"]').value;
            const align = this.root.querySelector('[data-vb-control="align"]').value;
            const bold = this.root.querySelector('[data-vb-control="bold"]').checked;
            const italicControl = this.root.querySelector('[data-vb-control="italic"]');
            const underlineControl = this.root.querySelector('[data-vb-control="underline"]');
            const contentTypeControl = this.root.querySelector('[data-vb-control="content-type"]');
            const italic = italicControl ? italicControl.checked : false;
            const underline = underlineControl ? underlineControl.checked : false;
            const contentType = contentTypeControl && ['text', 'bullet', 'numbered'].includes(contentTypeControl.value)
                ? contentTypeControl.value
                : 'text';
            const link = this.root.querySelector('[data-vb-control="link"]').value.trim();
            const target = this.root.querySelector('[data-vb-control="target"]').value;
            const background = this.root.querySelector('[data-vb-control="background"]').value;
            const color = this.root.querySelector('[data-vb-control="color"]').value;

            coordinates.forEach((coordinate) => {
                const cell = this.state.rows[coordinate.row].cells[coordinate.column];
                if (!cell || cell.hidden) return;
                cell.type = type === 'header' ? 'header' : 'data';
                cell.align = ['left', 'center', 'right'].includes(align) ? align : 'left';
                cell.bold = bold;
                cell.italic = italic;
                cell.underline = underline;
                cell.contentType = contentType;
                cell.link = link;
                cell.target = target === '_self' ? '_self' : '_blank';
                cell.background = validHex(background, cell.background);
                cell.color = validHex(color, cell.color);
            });
            this.renderAndSync();
        }

        clearSelection(render) {
            this.selection.clear();
            if (render !== false) this.updateSelectionUi();
        }

        updateSelectionUi() {
            this.canvas.querySelectorAll('[data-vb-cell]').forEach((cell) => cell.classList.toggle('is-selected', this.selection.has(cell.dataset.vbCell)));
            this.status.textContent = this.selection.size
                ? this.selection.size + ' cell(s) selected. Drag to select a range; Ctrl/Cmd-click adds cells; right-click for more actions.'
                : 'Select cells like a spreadsheet. Drag across cells or right-click for row/column actions.';
        }

        startResize(columnIndex, startX) {
            const startingWidth = this.state.columnWidths[columnIndex] || 145;
            const move = (event) => {
                this.state.columnWidths[columnIndex] = Math.max(80, Math.min(500, startingWidth + event.clientX - startX));
                const col = this.canvas.querySelector('col[data-vb-col="' + columnIndex + '"]');
                if (col) col.style.width = this.state.columnWidths[columnIndex] + 'px';
            };
            const up = () => {
                document.removeEventListener('mousemove', move);
                document.removeEventListener('mouseup', up);
                this.sync();
            };
            document.addEventListener('mousemove', move);
            document.addEventListener('mouseup', up);
        }

        render() {
            const table = document.createElement('table');
            table.className = 'vacancy-builder-table';

            const colgroup = document.createElement('colgroup');
            const rowNumberCol = document.createElement('col');
            rowNumberCol.className = 'vb-row-number-col';
            colgroup.appendChild(rowNumberCol);
            this.state.columnWidths.forEach((width, index) => {
                const col = document.createElement('col');
                col.dataset.vbCol = index;
                col.style.width = width + 'px';
                colgroup.appendChild(col);
            });
            table.appendChild(colgroup);

            const thead = document.createElement('thead');
            const lettersRow = document.createElement('tr');
            const corner = document.createElement('th');
            corner.className = 'vb-corner-cell';
            corner.textContent = '#';
            lettersRow.appendChild(corner);
            for (let column = 0; column < this.state.columns; column += 1) {
                const heading = document.createElement('th');
                heading.className = 'vb-column-letter';
                heading.textContent = columnLabel(column);
                const handle = document.createElement('span');
                handle.className = 'vb-resize-handle';
                handle.dataset.vbResize = column;
                heading.appendChild(handle);
                lettersRow.appendChild(heading);
            }
            thead.appendChild(lettersRow);
            table.appendChild(thead);

            const tbody = document.createElement('tbody');
            this.state.rows.forEach((row, rowIndex) => {
                const tr = document.createElement('tr');
                tr.dataset.rowKind = row.kind;
                const rowNumber = document.createElement('th');
                rowNumber.className = 'vb-row-number';
                rowNumber.textContent = rowIndex + 1;
                tr.appendChild(rowNumber);

                row.cells.forEach((cell, columnIndex) => {
                    if (cell.hidden) return;
                    const tag = cell.type === 'header' || row.kind === 'header' ? 'th' : 'td';
                    const element = document.createElement(tag);
                    element.rowSpan = cell.rowspan;
                    element.colSpan = cell.colspan;
                    element.dataset.vbCell = rowIndex + ':' + columnIndex;
                    element.style.textAlign = cell.align;
                    element.style.backgroundColor = cell.background;
                    element.style.color = cell.color;
                    if (cell.bold) element.classList.add('is-bold');
                    if (cell.italic) element.classList.add('is-italic');
                    if (cell.underline) element.classList.add('is-underline');
                    element.dataset.contentType = cell.contentType || 'text';
                    if (cell.link) element.classList.add('has-link');

                    const editor = document.createElement('div');
                    editor.className = 'vacancy-cell-editor';
                    editor.contentEditable = 'true';
                    editor.spellcheck = true;
                    editor.dataset.vbEditor = '1';
                    editor.dataset.row = rowIndex;
                    editor.dataset.column = columnIndex;
                    editor.innerText = cell.text;
                    editor.dataset.placeholder = (cell.contentType === 'bullet' || cell.contentType === 'numbered')
                        ? 'Enter one list item per line'
                        : 'Enter cell text';
                    element.appendChild(editor);
                    tr.appendChild(element);
                });
                tbody.appendChild(tr);
            });
            table.appendChild(tbody);
            this.canvas.replaceChildren(table);
            this.updateSelectionUi();
        }

        sync() {
            if (this.input) this.input.value = JSON.stringify(this.state);
        }

        renderAndSync() {
            this.render();
            this.sync();
        }

        cellContentHtml(cell) {
            const lines = String(cell.text || '').split(/\r?\n/).map(function (line) {
                return line.trim();
            }).filter(Boolean);

            let content;
            if (cell.contentType === 'bullet' || cell.contentType === 'numbered') {
                const tag = cell.contentType === 'numbered' ? 'ol' : 'ul';
                content = '<' + tag + ' class="vacancy-cell-list">' + lines.map(function (line) {
                    return '<li>' + escapeHtml(line) + '</li>';
                }).join('') + '</' + tag + '>';
            } else {
                content = escapeHtml(cell.text).replaceAll('\n', '<br>');
            }

            if (cell.link) {
                content = '<a href="' + escapeHtml(cell.link) + '" target="' + escapeHtml(cell.target) + '" rel="noopener noreferrer">' + content + '</a>';
            }

            return content;
        }

        previewHtml() {
            let html = '<div class="table-responsive"><table class="table table-bordered vacancy-public-table mb-0"><colgroup>';
            this.state.columnWidths.forEach((width) => { html += '<col style="width:' + width + 'px">'; });
            html += '</colgroup>';
            let headOpen = false, bodyOpen = false;
            this.state.rows.forEach((row) => {
                if (row.kind === 'header' && !bodyOpen) {
                    if (!headOpen) { html += '<thead>'; headOpen = true; }
                } else if (!bodyOpen) {
                    if (headOpen) html += '</thead>';
                    html += '<tbody>'; bodyOpen = true;
                }
                html += '<tr>';
                row.cells.forEach((cell) => {
                    if (cell.hidden) return;
                    const tag = cell.type === 'header' || row.kind === 'header' ? 'th' : 'td';
                    let content = this.cellContentHtml(cell);
                    const style = 'text-align:' + cell.align + ';vertical-align:middle;' +
                        'background:' + cell.background + ';color:' + cell.color + ';' +
                        (cell.bold ? 'font-weight:700;' : '') +
                        (cell.italic ? 'font-style:italic;' : '') +
                        (cell.underline ? 'text-decoration:underline;' : '');
                    html += '<' + tag + ' rowspan="' + cell.rowspan + '" colspan="' + cell.colspan + '" style="' + style + '">' + content + '</' + tag + '>';
                });
                html += '</tr>';
            });
            if (bodyOpen) html += '</tbody>'; else if (headOpen) html += '</thead>';
            html += '</table></div>';
            return html;
        }

        preview() {
            if (!this.previewTarget) return;
            this.previewTarget.innerHTML = this.previewHtml();
            const modalElement = document.getElementById('vacancyPreviewModal');
            if (window.bootstrap && modalElement) window.bootstrap.Modal.getOrCreateInstance(modalElement).show();
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.vacancy-builder').forEach((root) => new VacancyBuilder(root));
    });
})();
