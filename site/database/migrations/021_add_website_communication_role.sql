-- Add the dedicated website and communication management role.
-- Safe to run once; INSERT IGNORE makes this migration repeatable.
INSERT IGNORE INTO roles(code,name)
VALUES ('website_communication','Website beheer en communicatie');
