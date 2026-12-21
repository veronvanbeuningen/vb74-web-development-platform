-- Consolidate the legacy "logo" and "logo sponsor" media tags.
-- The canonical tag is "Logo sponsor".
UPDATE content_media
SET tags = TRIM(BOTH ',' FROM
  REPLACE(
    REPLACE(
      REPLACE(
        REPLACE(
          REPLACE(CONCAT(',', REPLACE(tags, ', ', ','), ','),
            ',logo,', ',Logo sponsor,'),
          ',Logo,', ',Logo sponsor,'),
        ',logo sponsor,', ',Logo sponsor,'),
      ',Logo sponsor,Logo sponsor,', ',Logo sponsor,'),
    ',Logo sponsor,Logo sponsor,', ',Logo sponsor,')
)
WHERE tags IS NOT NULL AND tags <> ''
  AND (FIND_IN_SET('logo', REPLACE(tags, ' ', '')) > 0
    OR FIND_IN_SET('Logo', REPLACE(tags, ' ', '')) > 0
    OR FIND_IN_SET('logo sponsor', REPLACE(tags, ' ', '')) > 0
    OR FIND_IN_SET('Logo sponsor', REPLACE(tags, ' ', '')) > 0);
