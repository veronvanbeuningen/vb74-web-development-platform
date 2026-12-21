-- Seed the two YouTube videos supplied for the homepage media gallery.
INSERT INTO content_media(organization_id,original_name,file_path,mime_type,width,height,file_size,title,tags)
SELECT o.id,'0Q6NLr8CW48','https://www.youtube.com/watch?v=0Q6NLr8CW48','video/youtube',1280,720,0,'Video 1','Hoofdpagina'
FROM organizations o WHERE o.code='eendracht' AND o.is_active=1
AND NOT EXISTS(SELECT 1 FROM content_media m WHERE m.organization_id=o.id AND m.file_path='https://www.youtube.com/watch?v=0Q6NLr8CW48');
INSERT INTO content_media(organization_id,original_name,file_path,mime_type,width,height,file_size,title,tags)
SELECT o.id,'wJXBYw2rov0','https://www.youtube.com/watch?v=wJXBYw2rov0','video/youtube',1280,720,0,'Video 2','Hoofdpagina'
FROM organizations o WHERE o.code='eendracht' AND o.is_active=1
AND NOT EXISTS(SELECT 1 FROM content_media m WHERE m.organization_id=o.id AND m.file_path='https://www.youtube.com/watch?v=wJXBYw2rov0');
