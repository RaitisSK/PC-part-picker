-- Testa dati (importē pēc schema.sql, tajā pašā datu bāzē). Cenas ir piemēri (kājenē tā arī rakstīts). Saites uz veikaliem ir vietturi,
-- administrators tās aizvieto ar īstajām; compare_url (salidzini.lv) ievada administrators.
SET NAMES utf8mb4;

INSERT INTO categories (id, slug, name, sort_order) VALUES
(1,'cpu','Procesori',1),(2,'motherboard','Mātesplates',2),(3,'ram','Atmiņa',3),(4,'gpu','Videokartes',4),
(5,'storage','Datu glabāšana',5),(6,'psu','Barošanas bloki',6),(7,'case','Korpusi',7),(8,'cooler','Dzesēšana',8);

-- (id, category_id, name, brand, summary, socket, memory_type, tdp_w, psu_w, length_mm, height_mm, max_gpu_mm, max_cooler_mm, requires_expo, cores, threads, boost_ghz)
INSERT INTO components VALUES
(1,1,'AMD Ryzen 7 7800X3D','AMD','AM5 · 8 kodoli / 16 pavedieni · 4,2–5,0 GHz','AM5',NULL,120,NULL,NULL,NULL,NULL,NULL,0,8,16,5.0,NULL,NOW()),
(2,1,'AMD Ryzen 7 9800X3D','AMD','AM5 · 8 kodoli / 16 pavedieni · līdz 5,2 GHz','AM5',NULL,120,NULL,NULL,NULL,NULL,NULL,0,8,16,5.2,NULL,NOW()),
(3,1,'AMD Ryzen 7 9700X','AMD','AM5 · 8 kodoli / 16 pavedieni · līdz 5,5 GHz','AM5',NULL,65,NULL,NULL,NULL,NULL,NULL,0,8,16,5.5,NULL,NOW()),
(4,1,'AMD Ryzen 5 9600X','AMD','AM5 · 6 kodoli / 12 pavedieni · līdz 5,4 GHz','AM5',NULL,65,NULL,NULL,NULL,NULL,NULL,0,6,12,5.4,NULL,NOW()),
(5,1,'AMD Ryzen 9 7900X','AMD','AM5 · 12 kodoli / 24 pavedieni · līdz 5,6 GHz','AM5',NULL,170,NULL,NULL,NULL,NULL,NULL,0,12,24,5.6,NULL,NOW()),
(6,1,'AMD Ryzen 9 9950X','AMD','AM5 · 16 kodoli / 32 pavedieni · līdz 5,7 GHz','AM5',NULL,170,NULL,NULL,NULL,NULL,NULL,0,16,32,5.7,NULL,NOW()),
(7,1,'AMD Ryzen 5 5600','AMD','AM4 · 6 kodoli / 12 pavedieni · līdz 4,4 GHz','AM4',NULL,65,NULL,NULL,NULL,NULL,NULL,0,6,12,4.4,NULL,NOW()),
(8,1,'Intel Core i5-14600K','Intel','LGA1700 · 14 kodoli / 20 pavedieni · līdz 5,3 GHz','LGA1700',NULL,125,NULL,NULL,NULL,NULL,NULL,0,14,20,5.3,NULL,NOW()),

(9,2,'MSI B650 GAMING PLUS WIFI','MSI','ATX · AM5 · DDR5 · Wi-Fi 6E','AM5','DDR5',50,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),
(10,2,'ASUS TUF GAMING B650-PLUS WIFI','ASUS','ATX · AM5 · DDR5 · Wi-Fi 6','AM5','DDR5',50,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),
(11,2,'Gigabyte B550 AORUS ELITE','Gigabyte','ATX · AM4 · DDR4','AM4','DDR4',45,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),
(12,2,'MSI MAG B650M MORTAR WIFI','MSI','mATX · AM5 · DDR5 · Wi-Fi 6E','AM5','DDR5',50,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),
(13,2,'ASUS PRIME Z790-P','ASUS','ATX · LGA1700 · DDR5','LGA1700','DDR5',55,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),
(14,2,'Gigabyte X670E AORUS MASTER','Gigabyte','E-ATX · AM5 · DDR5 · Wi-Fi 6E','AM5','DDR5',65,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),

(15,3,'G.Skill Flare X5 32 GB','G.Skill','2 × 16 GB · DDR5-6000 · CL30 · EXPO',NULL,'DDR5',10,NULL,NULL,NULL,NULL,NULL,1,NULL,NULL,NULL,NULL,NOW()),
(16,3,'Corsair Vengeance 32 GB','Corsair','2 × 16 GB · DDR5-5600 · CL36',NULL,'DDR5',10,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),
(17,3,'Kingston Fury Beast 32 GB','Kingston','2 × 16 GB · DDR5-5200 · CL40',NULL,'DDR5',10,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),
(18,3,'Corsair Vengeance LPX 16 GB','Corsair','2 × 8 GB · DDR4-3200 · CL16',NULL,'DDR4',8,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),
(19,3,'G.Skill Trident Z5 RGB 32 GB','G.Skill','2 × 16 GB · DDR5-6400 · CL32 · EXPO',NULL,'DDR5',10,NULL,NULL,NULL,NULL,NULL,1,NULL,NULL,NULL,NULL,NOW()),
(20,3,'Kingston Fury Beast 16 GB','Kingston','2 × 8 GB · DDR4-3600 · CL17',NULL,'DDR4',8,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),

(21,4,'Gigabyte GeForce RTX 4070 SUPER','Gigabyte','WINDFORCE OC · 12 GB GDDR6X · 261 mm',NULL,NULL,220,NULL,261,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),
(22,4,'Gigabyte GeForce RTX 4060','Gigabyte','WINDFORCE OC · 8 GB GDDR6 · 242 mm',NULL,NULL,115,NULL,242,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),
(23,4,'MSI GeForce RTX 3060','MSI','VENTUS 2X · 12 GB GDDR6 · 235 mm',NULL,NULL,170,NULL,235,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),
(24,4,'ASUS GeForce RTX 4070 Ti SUPER','ASUS','TUF OC · 16 GB GDDR6X · 304 mm',NULL,NULL,285,NULL,304,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),
(25,4,'Sapphire Radeon RX 7800 XT','Sapphire','PULSE · 16 GB GDDR6 · 280 mm',NULL,NULL,263,NULL,280,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),
(26,4,'ASUS GeForce RTX 4090','ASUS','TUF OC · 24 GB GDDR6X · 348 mm',NULL,NULL,450,NULL,348,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),

(27,5,'Samsung 990 EVO 2 TB','Samsung','M.2 2280 · NVMe · PCIe 4.0 ×4',NULL,NULL,8,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),
(28,5,'WD Black SN850X 1 TB','Western Digital','M.2 2280 · NVMe · PCIe 4.0 ×4',NULL,NULL,7,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),
(29,5,'Kingston NV3 1 TB','Kingston','M.2 2280 · NVMe · PCIe 4.0 ×4',NULL,NULL,5,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),
(30,5,'Crucial P3 1 TB','Crucial','M.2 2280 · NVMe · PCIe 3.0 ×4',NULL,NULL,5,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),
(31,5,'Samsung 870 EVO 1 TB','Samsung','2,5" · SATA III',NULL,NULL,3,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),
(32,5,'Samsung 990 PRO 2 TB','Samsung','M.2 2280 · NVMe · PCIe 4.0 ×4',NULL,NULL,9,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),

(33,6,'Corsair RM750e','Corsair','750 W · 80 PLUS Gold · ATX 3.0 · moduļārs',NULL,NULL,0,750,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),
(34,6,'Corsair RM850e','Corsair','850 W · 80 PLUS Gold · ATX 3.0 · moduļārs',NULL,NULL,0,850,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),
(35,6,'be quiet! Pure Power 12 M 650W','be quiet!','650 W · 80 PLUS Gold · ATX 3.0 · moduļārs',NULL,NULL,0,650,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),
(36,6,'MSI MAG A550BN','MSI','550 W · 80 PLUS Bronze · nemoduļārs',NULL,NULL,0,550,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),
(37,6,'Seasonic Focus GX-1000','Seasonic','1000 W · 80 PLUS Gold · ATX 3.0 · moduļārs',NULL,NULL,0,1000,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),
(38,6,'Corsair CX650','Corsair','650 W · 80 PLUS Bronze · nemoduļārs',NULL,NULL,0,650,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),

(39,7,'Fractal Design Pop Air','Fractal Design','ATX · GPU līdz 405 mm · 3 ventilatori',NULL,NULL,10,NULL,NULL,NULL,405,170,0,NULL,NULL,NULL,NULL,NOW()),
(40,7,'Cooler Master NR200','Cooler Master','Mini-ITX · GPU līdz 330 mm · CPU dzesētājs līdz 155 mm',NULL,NULL,10,NULL,NULL,NULL,330,155,0,NULL,NULL,NULL,NULL,NOW()),
(41,7,'NZXT H5 Flow','NZXT','ATX · GPU līdz 365 mm · 2 ventilatori',NULL,NULL,10,NULL,NULL,NULL,365,165,0,NULL,NULL,NULL,NULL,NOW()),
(42,7,'Lian Li Lancool 216','Lian Li','ATX · GPU līdz 392 mm · 3 ventilatori',NULL,NULL,10,NULL,NULL,NULL,392,180,0,NULL,NULL,NULL,NULL,NOW()),
(43,7,'Fractal Design North','Fractal Design','ATX · GPU līdz 355 mm · 2 ventilatori',NULL,NULL,10,NULL,NULL,NULL,355,170,0,NULL,NULL,NULL,NULL,NOW()),
(44,7,'Corsair 4000D Airflow','Corsair','ATX · GPU līdz 360 mm · 2 ventilatori',NULL,NULL,10,NULL,NULL,NULL,360,170,0,NULL,NULL,NULL,NULL,NOW()),

(45,8,'Thermalright Peerless Assassin 120 SE','Thermalright','AM5 · 155 mm · 2 × 120 mm ventilatori',NULL,NULL,7,NULL,NULL,155,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),
(46,8,'Noctua NH-D15','Noctua','AM5 · 165 mm · 2 × 140 mm ventilatori',NULL,NULL,7,NULL,NULL,165,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),
(47,8,'Cooler Master Hyper 212 Black','Cooler Master','AM5 · 159 mm · 1 × 120 mm ventilators',NULL,NULL,6,NULL,NULL,159,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),
(48,8,'DeepCool AK620','DeepCool','AM5 · 160 mm · 2 × 120 mm ventilatori',NULL,NULL,7,NULL,NULL,160,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW()),
(49,8,'be quiet! Pure Rock 2','be quiet!','AM5 · 155 mm · 1 × 120 mm ventilators',NULL,NULL,5,NULL,NULL,155,NULL,NULL,0,NULL,NULL,NULL,NULL,NOW());

-- Zemākā cena un veikals, kurā tā ir; pārējos veikalos cena ir par 4–8 % augstāka.
CREATE TEMPORARY TABLE seed_base (id INT, price DECIMAL(10,2), store VARCHAR(60));
INSERT INTO seed_base VALUES
(1,349.90,'Dateks'),(2,479.90,'1a.lv'),(3,309.90,'Dateks'),(4,219.98,'Dateks'),(5,349.90,'1a.lv'),(6,599.90,'Dateks'),(7,99.90,'Dateks'),(8,289.90,'RD Electronics'),
(9,159.90,'1a.lv'),(10,189.90,'Dateks'),(11,109.90,'RD Electronics'),(12,149.90,'Dateks'),(13,199.90,'1a.lv'),(14,429.90,'Dateks'),
(15,109.90,'Dateks'),(16,99.90,'1a.lv'),(17,89.90,'Dateks'),(18,39.90,'RD Electronics'),(19,139.90,'1a.lv'),(20,49.90,'Dateks'),
(21,599.90,'RD Electronics'),(22,299.90,'Dateks'),(23,289.90,'1a.lv'),(24,899.90,'Dateks'),(25,529.90,'RD Electronics'),(26,1899.90,'Dateks'),
(27,129.90,'1a.lv'),(28,99.90,'Dateks'),(29,59.90,'RD Electronics'),(30,54.90,'Dateks'),(31,84.90,'1a.lv'),(32,189.90,'Dateks'),
(33,119.90,'Dateks'),(34,139.90,'1a.lv'),(35,94.90,'Dateks'),(36,49.90,'RD Electronics'),(37,169.90,'1a.lv'),(38,64.90,'Dateks'),
(39,89.90,'RD Electronics'),(40,139.90,'Dateks'),(41,94.90,'1a.lv'),(42,99.90,'Dateks'),(43,139.90,'RD Electronics'),(44,89.90,'1a.lv'),
(45,39.90,'Dateks'),(46,109.90,'1a.lv'),(47,34.90,'RD Electronics'),(48,44.90,'Dateks'),(49,29.90,'1a.lv');

INSERT INTO retailer_prices (component_id, store_name, price, url, source, updated_at)
SELECT b.id, s.name, ROUND(b.price * IF(s.name = b.store, 1, 1.04 + 0.02 * s.n), 2), s.url, 'manual', NOW()
FROM seed_base b CROSS JOIN (
  SELECT 'M79' AS name, 'https://www.m79.lv/' AS url, 0 AS n
  UNION ALL SELECT 'evelatus.lv', 'https://evelatus.lv/', 1
  UNION ALL SELECT 'RD Electronics', 'https://www.rdveikals.lv/', 2
) s;

-- Cenu vēsture grafikam (pēdējie ~3 mēneši).
INSERT INTO price_history (component_id, store_name, price, recorded_at)
SELECT p.component_id, p.store_name, ROUND(p.price * h.f, 2), DATE_SUB(NOW(), INTERVAL h.d DAY)
FROM retailer_prices p CROSS JOIN (
  SELECT 90 AS d, 1.10 AS f UNION ALL SELECT 60, 1.05 UNION ALL SELECT 30, 1.07 UNION ALL SELECT 7, 1.02 UNION ALL SELECT 0, 1.00
) h;
