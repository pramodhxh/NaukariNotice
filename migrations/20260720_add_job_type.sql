-- Add private-job support while preserving every existing record as a government job.
ALTER TABLE jobs
    ADD COLUMN job_type ENUM('government', 'private')
    NOT NULL DEFAULT 'government'
    AFTER slug;
