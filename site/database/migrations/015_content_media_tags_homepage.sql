-- Add editorial tags and explicit homepage selection to the media library.
ALTER TABLE content_media
 ADD COLUMN tags TEXT NULL AFTER file_path,
 ADD COLUMN is_homepage TINYINT(1) NOT NULL DEFAULT 0 AFTER tags,
 ADD INDEX idx_content_media_homepage (organization_id,is_homepage,created_at);
