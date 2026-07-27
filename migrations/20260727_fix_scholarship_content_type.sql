-- Fix scholarship posts imported through the manual-content workflow.
-- The 10 scholarship records were imported as content_type='admission',
-- so the Scholarship homepage box and scholarships.php could not see them.
-- Convert only the known scholarship slugs; no other admissions are changed.

SET NAMES utf8mb4;
START TRANSACTION;

UPDATE manual_contents
SET content_type = 'scholarship',
    updated_at = NOW()
WHERE slug IN (
    'pm-usp-central-sector-scholarship-2026',
    'pm-yasasvi-scholarship-2026-obc-ebc-dnt',
    'nmmss-scholarship-2026',
    'top-class-education-scholarship-sc-students-2026-27',
    'national-overseas-scholarship-2026-27',
    'up-scholarship-2026-27-pre-post-matric',
    'bihar-post-matric-scholarship-2026-27',
    'maharashtra-rajarshi-shahu-maharaj-merit-scholarship-2026-27',
    'punjab-post-matric-scholarship-sc-2026-27',
    'mp-state-scholarship-2026-27'
)
AND content_type = 'admission';

COMMIT;

-- Verification: should return 10 rows with content_type='scholarship'.
SELECT id, title, slug, content_type, publication_status
FROM manual_contents
WHERE slug IN (
    'pm-usp-central-sector-scholarship-2026',
    'pm-yasasvi-scholarship-2026-obc-ebc-dnt',
    'nmmss-scholarship-2026',
    'top-class-education-scholarship-sc-students-2026-27',
    'national-overseas-scholarship-2026-27',
    'up-scholarship-2026-27-pre-post-matric',
    'bihar-post-matric-scholarship-2026-27',
    'maharashtra-rajarshi-shahu-maharaj-merit-scholarship-2026-27',
    'punjab-post-matric-scholarship-sc-2026-27',
    'mp-state-scholarship-2026-27'
)
ORDER BY id DESC;