(function () {
    'use strict';

    const storageKey = 'nn_saved_jobs_v1';

    function readSaved() {
        try {
            const value = JSON.parse(localStorage.getItem(storageKey) || '[]');
            return Array.isArray(value) ? value : [];
        } catch (error) {
            return [];
        }
    }

    function writeSaved(items) {
        localStorage.setItem(storageKey, JSON.stringify(items.slice(0, 50)));
        renderSaved();
        syncSaveButtons();
    }

    function toggleSaved(url, title) {
        const items = readSaved();
        const index = items.findIndex(item => item.url === url);

        if (index >= 0) {
            items.splice(index, 1);
        } else {
            items.unshift({ url: url, title: title, savedAt: Date.now() });
        }

        writeSaved(items);
    }

    function syncSaveButtons() {
        const savedUrls = new Set(readSaved().map(item => item.url));
        document.querySelectorAll('[data-save-url]').forEach(button => {
            const active = savedUrls.has(button.dataset.saveUrl);
            button.classList.toggle('is-saved', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
            button.setAttribute('aria-label', active ? 'Remove saved job' : 'Save job');
            const icon = button.querySelector('i');
            if (icon) icon.className = active ? 'bi bi-bookmark-fill' : 'bi bi-bookmark';
        });
    }

    function renderSaved() {
        const items = readSaved();
        const count = document.getElementById('nnSavedCount');
        const list = document.getElementById('nnSavedList');

        if (count) count.textContent = String(items.length);
        if (!list) return;

        if (!items.length) {
            list.innerHTML = '<div class="nn-saved-empty"><i class="bi bi-bookmark"></i><p>No saved jobs yet.</p><small>Use the bookmark beside a job to save it here.</small></div>';
            return;
        }

        list.innerHTML = '';
        items.forEach(item => {
            const row = document.createElement('div');
            row.className = 'nn-saved-item';

            const link = document.createElement('a');
            link.href = item.url;
            link.textContent = item.title;

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.setAttribute('aria-label', 'Remove saved job');
            remove.innerHTML = '<i class="bi bi-trash3"></i>';
            remove.addEventListener('click', () => toggleSaved(item.url, item.title));

            row.append(link, remove);
            list.appendChild(row);
        });
    }

    function addHomepageSaveButtons() {
        document.querySelectorAll('.home-update-box[data-section="jobs"] .home-update-item').forEach(item => {
            if (item.querySelector('[data-save-url]')) return;
            const link = item.querySelector('.home-update-link');
            if (!link) return;

            const save = document.createElement('button');
            save.type = 'button';
            save.className = 'nn-save-job nn-save-job--compact';
            save.dataset.saveUrl = link.href;
            save.dataset.saveTitle = link.textContent.trim();
            save.innerHTML = '<i class="bi bi-bookmark"></i>';
            item.appendChild(save);
        });
    }

    document.addEventListener('click', event => {
        const saveButton = event.target.closest('[data-save-url]');
        if (saveButton) {
            event.preventDefault();
            toggleSaved(saveButton.dataset.saveUrl, saveButton.dataset.saveTitle || 'Saved job');
            return;
        }

        if (event.target.closest('[data-saved-close]')) {
            const panel = document.getElementById('nnSavedPanel');
            if (panel) {
                panel.classList.remove('is-open');
                panel.setAttribute('aria-hidden', 'true');
            }
        }
    });

    const savedOpen = document.getElementById('nnSavedOpen');
    if (savedOpen) {
        savedOpen.addEventListener('click', () => {
            const panel = document.getElementById('nnSavedPanel');
            if (panel) {
                panel.classList.add('is-open');
                panel.setAttribute('aria-hidden', 'false');
            }
        });
    }

    const filterRow = document.getElementById('nnHomeFilters');
    if (filterRow) {
        filterRow.addEventListener('click', event => {
            const chip = event.target.closest('[data-filter]');
            if (!chip) return;

            filterRow.querySelectorAll('[data-filter]').forEach(item => item.classList.remove('is-active'));
            chip.classList.add('is-active');

            if (chip.dataset.filter === 'private jobs') {
                window.location.href = 'private-jobs.php';
                return;
            }

            const terms = chip.dataset.filter.toLowerCase().split(/\s+/).filter(Boolean);
            document.querySelectorAll('.home-update-item, .nn-deadline-item').forEach(item => {
                const text = (item.dataset.searchText || item.textContent).toLowerCase();
                const visible = !terms.length || terms.some(term => text.includes(term));
                item.hidden = !visible;
            });

            document.querySelectorAll('.home-update-box').forEach(box => {
                const visibleCount = box.querySelectorAll('.home-update-item:not([hidden])').length;
                box.classList.toggle('is-filter-empty', visibleCount === 0);
            });
        });
    }

    function setupSuggestions() {
        const input = document.getElementById('nnHeroSearchInput');
        const panel = document.getElementById('nnSearchSuggestions');
        if (!input || !panel) return;

        let controller;
        let timer;

        function close() {
            panel.hidden = true;
            panel.innerHTML = '';
        }

        input.addEventListener('input', () => {
            clearTimeout(timer);
            const query = input.value.trim();

            if (query.length < 2) {
                close();
                return;
            }

            timer = setTimeout(async () => {
                if (controller) controller.abort();
                controller = new AbortController();

                panel.hidden = false;
                panel.innerHTML = '<div class="nn-suggestion-loading"><span></span><span></span><span></span></div>';

                try {
                    const response = await fetch('api/search-suggestions.php?q=' + encodeURIComponent(query), {
                        signal: controller.signal,
                        headers: { 'Accept': 'application/json' }
                    });
                    const suggestions = await response.json();
                    panel.innerHTML = '';

                    if (!suggestions.length) {
                        panel.innerHTML = '<a href="search.php?q=' + encodeURIComponent(query) + '"><i class="bi bi-search"></i><span>Search for “' + query.replace(/[<>&]/g, '') + '”</span></a>';
                        return;
                    }

                    suggestions.forEach(suggestion => {
                        const link = document.createElement('a');
                        link.href = suggestion.url;

                        const icon = document.createElement('i');
                        icon.className = 'bi bi-briefcase-fill';

                        const text = document.createElement('span');
                        const strong = document.createElement('strong');
                        strong.textContent = suggestion.title;
                        const small = document.createElement('small');
                        small.textContent = suggestion.meta;
                        text.append(strong, small);

                        link.append(icon, text);
                        panel.appendChild(link);
                    });
                } catch (error) {
                    if (error.name !== 'AbortError') close();
                }
            }, 220);
        });

        document.addEventListener('click', event => {
            if (!event.target.closest('.nn-hero-search-wrap')) close();
        });
    }

    function setupFooterSocialLinks() {
        const socialLinks = {
            twitter: 'https://x.com/naukarinotice',
            telegram: 'https://t.me/naukarinotice'
        };

        Object.entries(socialLinks).forEach(([network, url]) => {
            const disabledItem = document.querySelector('.nn-footer-v3__social--disabled.nn-footer-v3__social--' + network);
            if (!disabledItem) return;

            const link = document.createElement('a');
            link.className = disabledItem.className.replace('nn-footer-v3__social--disabled', '').trim();
            link.href = url;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.setAttribute('aria-label', network === 'twitter' ? 'X' : 'Telegram');
            link.innerHTML = disabledItem.innerHTML;

            const label = link.querySelector('span');
            if (label && network === 'twitter') label.textContent = 'X';

            disabledItem.replaceWith(link);
        });
    }

    addHomepageSaveButtons();
    renderSaved();
    syncSaveButtons();
    setupSuggestions();
    setupFooterSocialLinks();
    document.documentElement.classList.add('nn-ui-ready');
})();