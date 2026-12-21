-- Optional photo-library tag used to select a page's dynamic hero image.
ALTER TABLE content_pages ADD COLUMN image_tag VARCHAR(100) NULL AFTER image_alt;
