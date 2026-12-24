-- Eendracht verkoopuitbreiding: QR-betaalinstructies, bezorging en oliebollenactie.
ALTER TABLE events ADD COLUMN sales_deadline DATETIME NULL;
ALTER TABLE events ADD COLUMN payment_qr_url VARCHAR(1000) NULL;
ALTER TABLE shop_products ADD COLUMN payment_qr_url VARCHAR(1000) NULL;
ALTER TABLE sales_orders ADD COLUMN customer_address VARCHAR(500) NULL;
ALTER TABLE sales_orders ADD COLUMN delivery_method VARCHAR(30) NULL;
ALTER TABLE sales_orders ADD COLUMN delivery_address VARCHAR(500) NULL;
ALTER TABLE sales_orders ADD COLUMN delivery_note TEXT NULL;
SET @org_id := (SELECT id FROM organizations WHERE code='eendracht' AND is_active=1 LIMIT 1);
INSERT INTO shop_products(organization_id,name,description,price,stock,is_active)
SELECT @org_id,v.name,v.description,v.price,NULL,1
FROM (
 SELECT 'Oliebollen naturel – 5 stuks' name,'5 oliebollen naturel' description,5.50 price UNION ALL
 SELECT 'Oliebollen naturel – 10 stuks','10 oliebollen naturel',10.00 UNION ALL
 SELECT 'Oliebollen krenten – 5 stuks','5 oliebollen met krenten',6.50 UNION ALL
 SELECT 'Oliebollen krenten – 10 stuks','10 oliebollen met krenten',12.00 UNION ALL
 SELECT 'Appelbeignets – 2 stuks','2 appelbeignets',4.00 UNION ALL
 SELECT 'Appelbeignets – 4 stuks','4 appelbeignets',7.50
) v
WHERE @org_id IS NOT NULL AND NOT EXISTS(SELECT 1 FROM shop_products p WHERE p.organization_id=@org_id AND p.name=v.name);
INSERT INTO events(organization_id,title,description,venue,starts_at,ticket_price,event_type,sales_open,sales_deadline)
SELECT @org_id,'Oliebollenactie','Versgebakken oliebollen en appelbeignets. Met je bestelling steun je onze vereniging. Bedankt voor je steun!','St. Victorstraat 24, Afferden','2026-12-31 10:00:00',0,'action',1,'2026-12-24 23:59:59'
WHERE @org_id IS NOT NULL AND NOT EXISTS(SELECT 1 FROM events WHERE organization_id=@org_id AND title='Oliebollenactie' AND starts_at='2026-12-31 10:00:00');
INSERT IGNORE INTO event_products(event_id,product_id)
SELECT e.id,p.id FROM events e JOIN shop_products p ON p.organization_id=e.organization_id
WHERE e.organization_id=@org_id AND e.title='Oliebollenactie' AND e.starts_at='2026-12-31 10:00:00'
AND p.name IN ('Oliebollen naturel – 5 stuks','Oliebollen naturel – 10 stuks','Oliebollen krenten – 5 stuks','Oliebollen krenten – 10 stuks','Appelbeignets – 2 stuks','Appelbeignets – 4 stuks');
