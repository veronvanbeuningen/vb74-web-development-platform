-- Add an optional editorial title to media-library photos.
ALTER TABLE content_media
 ADD COLUMN title VARCHAR(190) NULL AFTER original_name;
