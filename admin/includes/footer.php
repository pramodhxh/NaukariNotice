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
            'result' => 'result',
            'admit_card' => 'admit-card',
            'answer_key' => 'answer-key',
            'syllabus' => 'syllabus',
            'admission' => 'admission',
            'scholarship' => 'scholarship',
            'scheme' => 'scheme',
            'important_link' => 'important-link',
        ];
        $route = $manualRoutes[(string) $contentType] ?? '';
        if ($route !== '') {
            $publicPath = '/' . $route . '/' . rawurlencode((string) $slug);
        }
    } else {
        $publicPath = '/job/' . rawurlencode((string) $slug);
    }

    if ($publicPath !== '') {
        nnNotifyIndexNow([rtrim((string) SITE_URL, '/') . $publicPath]);
    }
}
?>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
(() => {
    'use strict';

    const sidebar = document.getElementById('adminSidebar');
    const toggle = document.getElementById('sidebarToggle');
    const backdrop = document.getElementById('sidebarBackdrop');

    function closeSidebar() {
        sidebar?.classList.remove('show');
        backdrop?.classList.remove('show');
    }

    toggle?.addEventListener('click', () => {
        sidebar?.classList.toggle('show');
        backdrop?.classList.toggle('show');
    });

    backdrop?.addEventListener('click', closeSidebar);

    window.addEventListener('resize', () => {
        if (window.innerWidth >= 992) {
            closeSidebar();
        }
    });

    document.querySelectorAll('.admin-sidebar a').forEach(link => {
        link.addEventListener('click', () => {
            if (window.innerWidth < 992) {
                closeSidebar();
            }
        });
    });

    const manualContentForm = document.getElementById('manualContentForm');

    if (manualContentForm) {
        const placeholders = {
            download_link: 'Paste the primary download or details URL',
            result_link_2: 'Optional alternate result server URL',
            result_link_3: 'Optional alternate result server URL',
            download_button_text: 'Example: Download Result, View Details',
            apply_link: 'Paste the official online application URL',
            official_website: 'Paste the department or organisation website URL',
            notification_link: 'Paste the direct official notification URL',
            'custom_link_title[]': 'Example: Correction Form',
            'custom_link_text[]': 'Example: Click Here',
            'custom_link_url[]': 'Paste the complete URL, including https://'
        };

        const applyLinkPlaceholders = root => {
            root.querySelectorAll('input[name]').forEach(input => {
                const placeholder = placeholders[input.name];
                if (placeholder && !input.hasAttribute('placeholder')) {
                    input.setAttribute('placeholder', placeholder);
                }
            });
        };

        applyLinkPlaceholders(manualContentForm);

        const observer = new MutationObserver(mutations => {
            mutations.forEach(mutation => {
                mutation.addedNodes.forEach(node => {
                    if (node.nodeType === Node.ELEMENT_NODE) {
                        applyLinkPlaceholders(node);
                    }
                });
            });
        });

        observer.observe(manualContentForm, { childList: true, subtree: true });
    }
})();
</script>
</body>
</html>