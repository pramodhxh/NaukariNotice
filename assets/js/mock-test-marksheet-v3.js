(function () {
    'use strict';

    /*
     * Legacy compatibility file.
     *
     * Public and private mock tests now render their marksheets directly through
     * includes/mock-exam-engine.php. The previous DOM transformer added a second
     * NaukariNotice/institute header on top of the new marksheet, so it is
     * intentionally disabled. Keep this file as a harmless no-op because an old
     * live installer or cached template may still reference its URL.
     */
})();
