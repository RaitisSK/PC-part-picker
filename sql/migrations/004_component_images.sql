-- Papildu detaļu bildes (galerija). Galvenā bilde paliek components.image; šeit ir papildu bildes.
-- Izpildi VIENREIZ phpMyAdmin SQL cilnē (ar izvēlētu savu datu bāzi). Ja tabula jau pastāv, nekas nav jādara.
CREATE TABLE IF NOT EXISTS component_images (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  component_id INT UNSIGNED NOT NULL,
  file VARCHAR(120) NOT NULL,
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_component_images (component_id, sort_order, id),
  FOREIGN KEY (component_id) REFERENCES components(id) ON DELETE CASCADE
) ENGINE=InnoDB;
