-- Detaļu bildes: kolonna ar augšupielādētās bildes faila nosaukumu (fails atrodas public/uploads/components/).
-- Izpildi VIENREIZ phpMyAdmin SQL cilnē (ar izvēlētu savu datu bāzi), ja datu bāze izveidota pirms šīs funkcijas.
-- Ja phpMyAdmin pasaka "Duplicate column name 'image'", kolonna jau ir un vairs nekas nav jādara.
ALTER TABLE components ADD COLUMN image VARCHAR(120) NULL;
