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

## Detaļu bildes (administratora panelis)
Vienreiz importē `sql/migrations/003_component_image.sql`. Pie detaļas administratora formā ir sadaļa **Bilde** (JPG, PNG vai WebP, līdz 2 MB).
Bildes tiek glabātas mapē `public/uploads/components/` (mapei jābūt ar rakstīšanas tiesībām tīmekļa serverim; Linux: `chown -R www-data public/uploads` un `chmod 775`).
nginx: pievieno `client_max_body_size 2m;` (noklusējums ir 1 MB), un `php.ini`: `upload_max_filesize = 2M`. Mapē `uploads` skripti nedrīkst tikt izpildīti
(Apache to nodrošina ar `public/uploads/.htaccess`; nginx noklusējuma konfigurācija izpilda tikai `.php` failus, un bildēm vienmēr ir .jpg/.png/.webp).
Korpusa bilde tiek rādīta arī komplektācijas priekšskatījumā un komplektāciju kartē.

## Vairākas bildes un palielināšana
Vienreiz importē `sql/migrations/004_component_images.sql`. Administratora formā pie detaļas ir **Papildu bildes** (līdz 8, var izvēlēties vairākus failus uzreiz,
katra līdz 2 MB), ar iespēju dzēst bildi vai padarīt to par galveno. Detaļas lapā bildes redz kā galeriju ar sīktēliem; dubultklikšķis uz jebkuras detaļas bildes
(arī katalogā un komplektācijā) atver palielinājumu, kurā var šķirstīt bildes ar bultiņām un tuvināt ar vēl vienu dubultklikšķi.
Kopējam augšupielādes apjomam jāietilpst serveri: nginx `client_max_body_size 20m;`, `php.ini` `post_max_size = 20M`, `upload_max_filesize = 2M`, `max_file_uploads = 20`.

## Lietotāja krāsas (profila iestatījumi → Izskats)
Vienreiz importē `sql/migrations/002_user_theme.sql` (pievieno 3 kolonnas tabulai `users`). Līdz tam vietne strādā ar noklusējuma krāsām,
bet krāsu saglabāšana rāda kļūdu. Lietotājs izvēlas fonu, tekstu un akcentu (vai gatavu tēmu); pārējie toņi tiek izrēķināti automātiski,
un nelasāmas kombinācijas netiek pieņemtas. Kods: `src/Theme.php`.

## Īstās cenas no veikalu lapām
Seed cenas ir tikai paraugs. Lai rādītu īstas cenas:
1. **Vienreiz** (ja datu bāze izveidota ar vecāku shēmu): importē `sql/migrations/001_shop_source.sql`.
2. Atrodi preces **produkta lapu** veikalā (nevis sākumlapu) un pārbaudi, vai no tās var nolasīt cenu:
   `C:\xampp\php\php.exe bin\check_url.php "https://...produkts"`
   Ja raksta "Cena: 349.9 EUR", lapa der. Ja raksta, ka cena nav atrasta, šis veikals nav nolasāms (nav schema.org datu).
3. Pievieno saiti: administratora panelī pie detaļas cenu rindā ievadi veikalu, saiti un atzīmē **Auto**, vai masveidā ar CSV:
   `C:\xampp\php\php.exe bin\import_links.php links.csv` (paraugs: `links.example.csv`).
4. Atjaunini visas cenas: `C:\xampp\php\php.exe bin\update_prices.php shops`
   (reizi dienā: Windows Task Scheduler vai serverī cron). Cena, kas nav atjaunota 48 h, tiek atzīmēta "dati novecojuši".

## Pārcelšana uz serveri
- `public/` jābūt dokumentu saknei; `src/`, `sql/`, `storage/`, `config.php` paliek ārpus tās.
- `config.php`: īstā datu bāze, `base_url` (https://tavs-domens.lv), `mail_dev => false`.
- Cron (reizi dienā): `0 4 * * * php /ceļš/bin/update_prices.php`.
- Pirms publiskas lietošanas pārbaudi salidzini.lv lietošanas noteikumus (skat. dizaina dokumenta 9. punktu).
- Seed cenas ir piemēri; veikalu saites seedā ir vietturi.

## Piezīme par cURL uz XAMPP (Windows)
Ja `update_prices.php` rāda SSL kļūdu, `php.ini` iestati `curl.cainfo` uz derīgu `cacert.pem` (https://curl.se/docs/caextract.html) un restartē Apache.
