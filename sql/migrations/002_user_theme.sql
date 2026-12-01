-- Lietotāja izvēlētās vietnes krāsas (profila iestatījumi -> Izskats).
-- Izpildi VIENREIZ phpMyAdmin SQL cilnē (ar izvēlētu savu datu bāzi), ja datu bāze izveidota pirms šīs funkcijas.
-- NULL = noklusējuma krāsas. Ja kolonnas jau pastāv, phpMyAdmin pateiks "Duplicate column name": tad vairs nav jādara nekas.
ALTER TABLE users
  ADD COLUMN theme_bg CHAR(7) NULL,
  ADD COLUMN theme_text CHAR(7) NULL,
  ADD COLUMN theme_accent CHAR(7) NULL;
