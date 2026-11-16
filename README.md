# PC Part Picker (Datora komplektācija)

PHP 8.2+ · MySQL 8 / MariaDB (XAMPP) · HTML/CSS/JS bez ietvariem.

## Lokāli uz XAMPP
1. Nokopē mapi `pc-part-picker` uz `C:\xampp\htdocs\` (pārbaudi, ka NEIZVEIDOJAS dubultā mape `pc-part-picker\pc-part-picker`).
2. XAMPP Control Panel: palaid **Apache** (un **MySQL**, ja lieto lokālo datu bāzi). `php.ini` jābūt ieslēgtiem `pdo_mysql`, `curl`, `mbstring`, `dom`.
3. Datu bāze: phpMyAdmin → izvēlies tukšu datu bāzi → **Import** → `sql/schema.sql`, tad `sql/seed.sql`.
4. Nokopē `config.example.php` kā `config.php` un ieraksti datu bāzes `dsn`, `user`, `pass` (skat. komentārus failā). `base_url` atstāj tukšu.
5. Atver adresi, kur atrodas mape `public`, piem. `http://localhost/pc-part-picker/public/`.
6. E-pasta apstiprināšanas saites lokāli parādās failā `storage/mail.log`.
7. Administratora loma: `UPDATE users SET role='admin' WHERE email='tavs@epasts.lv';`
8. Testi: `C:\xampp\php\php.exe tests\run.php`.
9. Cenu atjaunināšana no salidzini.lv: `C:\xampp\php\php.exe bin\update_prices.php`.

### Servera datu bāze no lokālā Apache
`config.php` `dsn` norādi servera DB adresi (nevis `127.0.0.1`). Servera MySQL jāatļauj savienojumi no tava datora IP (hostinga panelī "Remote MySQL" / "Atļautie hosti"), un ports 3306 nedrīkst būt bloķēts. Ja saņem "Access denied" vai "Connection refused", problēma ir servera pusē, nevis kodā.

## Pārcelšana uz serveri
- `public/` jābūt dokumentu saknei; `src/`, `sql/`, `storage/`, `config.php` paliek ārpus tās.
- `config.php`: īstā datu bāze, `base_url` (https://tavs-domens.lv), `mail_dev => false`.
- Cron (reizi dienā): `0 4 * * * php /ceļš/bin/update_prices.php`.
- Pirms publiskas lietošanas pārbaudi salidzini.lv lietošanas noteikumus (skat. dizaina dokumenta 9. punktu).
- Seed cenas ir piemēri; veikalu saites seedā ir vietturi.

## Piezīme par cURL uz XAMPP (Windows)
Ja `update_prices.php` rāda SSL kļūdu, `php.ini` iestati `curl.cainfo` uz derīgu `cacert.pem` (https://curl.se/docs/caextract.html) un restartē Apache.
