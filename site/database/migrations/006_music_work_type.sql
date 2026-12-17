-- Voeg een vrij invulbaar type toe aan muziekstukken in het bladmuziekarchief.
ALTER TABLE music_works ADD COLUMN type VARCHAR(80) NULL AFTER title;
