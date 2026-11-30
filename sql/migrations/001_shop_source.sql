-- Ja datu bāze jau ir izveidota ar iepriekšējo schema.sql: pievieno jauno cenu avotu 'shop' (cena no veikala lapas).
ALTER TABLE retailer_prices MODIFY source ENUM('manual','salidzini','shop') NOT NULL DEFAULT 'manual';
