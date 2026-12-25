-- Add an optional external URL to project entries.
-- Run this once against the existing resume_db database.

ALTER TABLE resume_entries
ADD COLUMN project_url VARCHAR(2048) DEFAULT NULL AFTER description;
