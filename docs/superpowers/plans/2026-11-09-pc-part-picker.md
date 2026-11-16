# PC Part Picker Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Latviešu tīmekļa lietotne datoru komplektāciju veidošanai ar saderības pārbaudi, jaudas rezervi, cenām no salidzini.lv, cenu vēsturi, e-pasta apstiprināšanu un administratora paneli.

**Architecture:** PHP lapas ar servera renderējumu; JS izsauc nelielus JSON galapunktus (`public/api/`). Visa saderības loģika ir vienā klasē `CompatibilityEngine`, kas strādā ar masīviem un nepieskaras datu bāzei. Tekošā komplektācija dzīvo sesijā (`Draft`), un datu bāzē nonāk tikai ar "Saglabāt".

**Tech Stack:** PHP 8.2+, MySQL 8.0+ (PDO), HTML5/CSS/JS ES6+ bez ietvariem un bez Composer atkarībām.

**Spec:** `docs/superpowers/specs/2026-11-09-pc-part-picker-design.md`

## Global Constraints

- PHP 8.2+, MySQL 8.0+, Apache/Nginx; HTML5, CSS Grid/Flexbox, JS ES6+ bez ietvariem.
- `password_hash` (BCRYPT/Argon2), cost 12; tikai PDO sagatavotie vaicājumi.
- Sīkfaili HttpOnly + Secure; sesija beidzas pēc 30 min bezdarbības.
- Responsīvs no 320 px līdz 4K; vaicājumi < 0,2 s; 3. normālforma.
- Komentāri pie `CompatibilityEngine`; viena vieta katram saderības noteikumam; JS neko neaprēķina pats.
- Izskats 1:1 kā trīs ekrānšāvumos (tumšā tēma, tirkīza akcenti, latviešu teksti, EUR); kājenē "Cenas ir piemēri, nevis aktuāli veikalu piedāvājumi. Piegāde nav iekļauta."
- Ārējās saites: jauna cilne, `rel="noopener noreferrer"`, tikai `http`/`https`.
- Admin lapas un API pārbauda `users.role = 'admin'` serverī.
- Neapstiprināts konts nevar saglabāt un kopīgot; e-pasta saite derīga 24 h, vienreizlietojama, glabā tikai jaucējkodu.
- Cena no salidzini.lv = zemākā cena no veikaliem ar 5 zvaigznēm; vecā cena paliek, ja nolasīšana neizdodas; pēc 48 h atzīme "dati novecojuši".
- Vide: izstrāde un testēšana lokāli uz XAMPP (Windows, Apache + MariaDB/MySQL, PHP 8.2), vēlāk pārcelšana uz serveri (Linux). Tāpēc: shēma jāiet gan MariaDB, gan MySQL 8 (`utf8mb4` + `utf8mb4_unicode_ci`, bez MySQL 8 specifiskām īpašībām); nekādu absolūto ceļu (tikai `__DIR__`); visas iekšējās saites caur `url(string $path)` no `config('base_url')` (lokāli `http://localhost/pc-part-picker/public`, serverī saknes mape); failu nosaukumi ar vienādu reģistru; LF rindu beigas; `date_default_timezone_set('Europe/Riga')`.
- Konkrēti testa gadījumi: konflikts dzesētājs 160 mm pret korpusu 155 mm; jaudas rezerve 425/750 W.

## Review Focus

1. **Nepilna komplektācija** (tikai CPU, vai bez PSU): nekādu kļūdaini rādītu konfliktu, jaudas rezerve tukša, nevis 0 vai kļūda. Tests Task 2.
2. **Detaļa ar tukšu izmēru** (`length_mm` NULL): noteikums tiek izlaists, nevis rada konfliktu. Tests Task 2.
3. **Cenas teksts salidzini.lv lapā** ("1 599,20 €" ar nedalāmu atstarpi, komats, bez piedāvājumiem, sagrauzts HTML): atgriež pareizu skaitli vai `null`, nekad neizmet kļūdu skriptā. Tests Task 8.
4. **Apstiprināšanas saite**: beigusies, jau izmantota, cita lietotāja vai atkārtoti nosūtīta (vecā vairs nederīga). Tests Task 4.
5. **Svešas komplektācijas piekļuve** (cita lietotāja `build_id` dzēšanai, saglabāšanai vai atvēršanai): 404 un nekādu izmaiņu. Tests Task 7.

## Lēmumi šajā plānā, kas nav spec tekstā

- Papildu klases: `Draft` (sesijas melnraksts), `PriceRepository` (viena vieta cenu un vēstures ierakstam, ko izmanto admin un cron), `Url`, `Csrf` metodes `Auth` klasē. Visi POST galapunkti prasa CSRF marķieri.
- `components` papildu lauki: `requires_expo`, `cores`, `threads`, `boost_ghz`, `summary` (attēlojamais apraksts, piem. "AM5 · 8 kodoli").
- `build_items(build_id, slot, component_id)`, `slot` ∈ cpu, motherboard, ram, gpu, storage, storage2, psu, case, cooler. `storage2` ir ekrānšāvuma rinda "Papildu disks".
- **Netiek būvēts:** rinda "Operētājsistēma" (nav ne spec, ne dokumentācijā); tā ekrānšāvumā 1 netiks attēlota.
- **XAMPP:** `mail_dev` pēc noklusējuma `true` (XAMPP `mail()` nav konfigurēts; serverī `config.php` iestata `false`); `Secure` sīkfails tiek ieslēgts tikai pie HTTPS, lai sesija strādā uz `http://localhost`; cron vietā README apraksta rokas palaišanu `C:\xampp\php\php.exe bin\update_prices.php` un Windows Task Scheduler; vajadzīgi paplašinājumi `pdo_mysql`, `curl`, `mbstring`, `dom` (XAMPP tie parasti ir ieslēgti, README tos pārbauda); `storage/` ar `.htaccess` `Require all denied`; pārcelšanai uz serveri `public/` ir dokumentu sakne, `config.php` un `src/` atrodas ārpus tās.
- No šīs vides PHP nav pieejams, tāpēc testi tiek rakstīti, bet palaisti būs lietotāja datorā (`php tests/run.php`). Visur, kur zemāk rakstīts "Run", tas attiecas uz vidi ar PHP.

---

### Task 1: Datu bāze, konfigurācija, testu skelets

**Files:**
- Create: `sql/schema.sql`, `sql/seed.sql`, `config.example.php`, `src/Db.php`, `src/helpers.php`, `tests/run.php`, `tests/bootstrap.php`, `.gitignore` (ar `config.php`, `storage/*.log`), `.gitattributes` (`* text=auto eol=lf`), `storage/.htaccess`, `README.md`

**Interfaces:**
- Produces: `Db::pdo(): PDO` (singleton, `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, emulate prepares off); `config(string $key): mixed` (nolasa `config.php`, atslēgas `db.dsn`, `db.user`, `db.pass`, `base_url`, `mail_dev`, `user_agent`), `url(string $path): string` (`base_url` + ceļš, failā `src/helpers.php`); testu palīgi `assertSame($expected, $actual, string $msg='')`, `assertTrue(bool $c, string $msg='')`; `tests/run.php` izpilda katru funkciju `test_*` no `tests/*Test.php` un beidzas ar kodu 1 pie kļūmes.

- [ ] **Step 1:** `sql/schema.sql` ar tabulām `users`(+`display_name`,`role`,`email_verified_at`), `categories`, `components` (visi lauki no spec 6. punkta + Plāna lēmumi), `retailer_prices` (UNIQUE `component_id, store_name, source`), `price_history`, `builds`(`name`,`tag`,`budget`,`share_token` UNIQUE), `build_items`, `email_verifications`; FK ar `ON DELETE CASCADE`; indeksi uz `components(category_id, price)`-filtriem un `retailer_prices(component_id)`.
- [ ] **Step 2:** `sql/seed.sql`: 8 kategorijas (`cpu`,`motherboard`,`ram`,`gpu`,`storage`,`psu`,`case`,`cooler` ar latviešu nosaukumiem no kataloga cilnēm); 6–8 detaļas katrā kategorijā, ieskaitot visas ekrānšāvumu detaļas ar to TDP, izmēriem un cenām (Ryzen 7 7800X3D 349,90 Dateks; MSI B650 GAMING PLUS WIFI 159,90; G.Skill Flare X5 32 GB 109,90 `requires_expo=1`; RTX 4070 SUPER 599,90 garums 261; Samsung 990 EVO 2 TB 129,90; Corsair RM750e 750 W 119,90; Fractal Pop Air 89,90 `max_gpu_mm=405`, `max_cooler_mm=155`; Thermalright Peerless Assassin 120 SE 39,90 `height_mm=155`; Cooler Master NR200 kā korpuss ar `max_cooler_mm=155`; 160 mm dzesētājs konflikta demo), katalogā redzamie Ryzen modeļi, 3 veikali (Dateks, 1a.lv, RD Electronics) ar `url`, 4–6 `price_history` punkti uz detaļu.
- [ ] **Step 3:** `config.example.php`, `Db`, `config()`, testu skelets; `README.md` ar XAMPP soļiem (projekts `htdocs/pc-part-picker`, phpMyAdmin → importēt `schema.sql` un `seed.sql`, `config.php` no `config.example.php`) un pārcelšanu uz serveri; `UPDATE users SET role='admin' WHERE email=...` un cron rindu.
- [ ] **Step 4: Run** `php tests/run.php` → izvade `0 tests, 0 failed`.
- [ ] **Step 5: Commit** `git add -A && git commit -m "feat: schema, seed, config, test runner"`

### Task 2: CompatibilityEngine

**Files:**
- Create: `src/CompatibilityEngine.php`
- Test: `tests/CompatibilityEngineTest.php`

**Interfaces:**
- Produces: `CompatibilityEngine::validateBuild(array $parts): array`. `$parts` = slot → detaļas masīvs ar atslēgām `name, socket, memory_type, tdp_w, psu_w, length_mm, height_mm, max_gpu_mm, max_cooler_mm, requires_expo` (jebkura var būt `null`). Atgriež `['status'=>'compatible'|'conflict', 'errors'=>list<Issue>, 'warnings'=>list<Issue>, 'power'=>['used'=>int,'capacity'=>?int,'reserve'=>?int,'load_pct'=>?int]]`, kur `Issue = ['code'=>string,'message'=>string,'slots'=>list<string>]`. Kodi: `socket_mismatch`, `memory_mismatch`, `psu_underpowered`, `gpu_too_long`, `cooler_too_tall`; brīdinājums `expo_required`.

- [ ] **Step 1: Write the failing tests** (ar palīgfunkciju `part(array $over): array`):
  - `test_socket_mismatch`: cpu `AM5` + motherboard `AM4` → `errors[0]['code']==='socket_mismatch'`, `status==='conflict'`.
  - `test_memory_mismatch`: motherboard `DDR5` + ram `DDR4` → `memory_mismatch`.
  - `test_power_matches_screenshot`: TDP cpu 120, motherboard 50, ram 10, gpu 220, storage 8, case 10, cooler 7, psu `psu_w` 750 → `used 425, capacity 750, reserve 325, load_pct 57`, `status==='compatible'`.
  - `test_psu_underpowered`: `psu_w` 400 pie 425 W → `psu_underpowered`.
  - `test_cooler_too_tall`: cooler `height_mm` 160, case `max_cooler_mm` 155 → `cooler_too_tall`, ziņojums satur `160` un `155`.
  - `test_gpu_length`: 261 pret 405 → nav `gpu_too_long`; 420 pret 405 → ir.
  - `test_expo_is_warning_only`: ram `requires_expo=1` → `warnings[0]['code']==='expo_required'`, `status==='compatible'`.
  - `test_partial_build`: tikai cpu → `errors===[]`, `capacity===null`, `reserve===null`, `load_pct===null`, `used===120`.
  - `test_null_dimension_skips_rule`: gpu `length_mm=null` → nav `gpu_too_long`.
- [ ] **Step 2: Run** `php tests/run.php` → FAIL (`Class CompatibilityEngine not found`).
- [ ] **Step 3: Implement** `validateBuild`; katrs noteikums ir sava privāta statiska metode (`checkSocket`, `checkMemory`, `checkPower`, `checkGpuLength`, `checkCoolerHeight`, `checkExpo`), noteikums tiek izlaists, ja kāds no vajadzīgajiem laukiem vai slotiem ir `null`/trūkst; `storage2` TDP tiek ieskaitīts jaudā; `load_pct = round(used/capacity*100)`; ziņojumi latviski (piem. "Izvēlētais CPU dzesētājs (160 mm) pārsniedz korpusa atļauto augstumu (155 mm).").
- [ ] **Step 4: Run** → PASS.
- [ ] **Step 5: Commit** `feat: CompatibilityEngine with socket, memory, power, size and EXPO rules`

### Task 3: Izskata pamats (CSS, galvene, kājene)

**Files:**
- Create: `public/assets/css/app.css`, `public/partials/header.php`, `public/partials/footer.php`, `src/helpers.php`

**Interfaces:**
- Produces: `e(?string $s): string` (htmlspecialchars UTF-8), `money(float $v): string` (`1 599,20 €`, nedalāma atstarpe), `render_header(string $active, string $title): void`, `render_footer(): void`; CSS klases `.card`, `.btn`, `.btn-primary`, `.btn-ghost`, `.chip`, `.badge`, `.alert-ok`, `.alert-warn`, `.alert-err`, `.table-row`, `.mono`, CSS mainīgie `--bg --surface --border --text --muted --accent --warn --danger`.

- [ ] **Step 1:** Ar Python PIL nolasīt krāsas no `/mnt/user-data/uploads/Screenshot_2026-11-09_121009_1.png` (fons, kartes, apmales, akcents, brīdinājuma dzeltenā, kļūdas sarkanā) un ierakstīt tās kā `:root` mainīgos.
- [ ] **Step 2:** Uzrakstīt `app.css` pēc ekrānšāvumiem: virsraksta josla ar logotipu "Datora komplektācija / PRECIZITĀTE KATRĀ DETAĻĀ", aktīvā navigācijas cilne ar tirkīza apakšējo līniju, profila avatārs ar iniciāļiem, kartes ar 1 px apmali, mono cipari, kājene "Palīdzība · Ziņot par kļūdu · LV / EUR". Lauku/režģa pārrāvumi pie 1100, 720 un 400 px; `min-width:0` uz režģa bērniem.
- [ ] **Step 3:** `helpers.php`, `render_header` (navigācija: Datora salikšana, Detaļu katalogs, Manas komplektācijas; admin saite tikai ar `Auth::isAdmin`), `render_footer`.
- [ ] **Step 4: Verify** atvērt jebkuru lapu pēc Task 4 un salīdzināt ar ekrānšāvumiem 1:1 pie 1440 px un 375 px platuma; rezultāts: nav horizontāla ritinājuma.
- [ ] **Step 5: Commit** `feat: design tokens, shell layout, helpers`

### Task 4: Reģistrācija, pieslēgšanās, e-pasta apstiprināšana

**Files:**
- Create: `src/Auth.php`, `src/Mailer.php`, `src/Url.php`, `public/login.php`, `public/register.php`, `public/logout.php`, `public/verify.php`
- Test: `tests/AuthTest.php`, `tests/UrlTest.php`

**Interfaces:**
- Consumes: `Db::pdo()`, `config()`, `e()`.
- Produces: `Auth::start(): void` (cookie `httponly`, `secure` tikai kad HTTPS (XAMPP lokāli ir HTTP), `samesite=Lax`; beidz sesiju pēc 1800 s bezdarbības), `Auth::user(): ?array`, `Auth::isAdmin(?array $u): bool`, `Auth::requireLogin(): array`, `Auth::requireAdmin(): array` (403), `Auth::csrfToken(): string`, `Auth::checkCsrf(?string $t): bool`, `Auth::validateRegistration(string $email, string $name, string $password): list<string>` (parole ≥ 8), `Auth::register(string $email, string $name, string $password): int` (cost 12), `Auth::login(string $email, string $password): bool`, `Auth::newToken(): array{token:string,hash:string}` (64 hex, `sha256`), `Auth::tokenMatches(string $token, string $hash): bool`, `Auth::tokenExpired(string $expiresAt, DateTimeImmutable $now): bool`, `Auth::issueVerification(int $userId): void` (dzēš vecās rindas, 24 h, nosūta saiti), `Auth::verify(string $token): bool` (vienreizlietojams), `Mailer::send(string $to, string $subject, string $body): void` (`mail_dev` → pievieno `storage/mail.log`), `Url::isSafeHttp(string $url): bool`.

- [ ] **Step 1: Write the failing tests:** `test_validate_registration_rejects_short_password` (`'short'` → nepārtukšs saraksts), `test_validate_registration_ok` (`[]`), `test_new_token_shape` (garums 64, `hash==hash('sha256',token)`), `test_token_matches` (true/false), `test_token_expiry` (`'2026-11-09 12:00:00'`, 12:00:01 → true; 11:59:59 → false), `test_is_admin` (`['role'=>'admin']` true; `null` un `['role'=>'user']` false), `UrlTest::test_safe_http` (`https://www.salidzini.lv/x` true; `javascript:alert(1)`, `ftp://x`, `http://`, `''` false). Datu bāzes testi `test_verify_rejects_used_expired_foreign_and_superseded_token` izpildās tikai ar `PCPP_TEST_DSN`: izmantots, beidzies, cita lietotāja un aizstāts (pēc `issueVerification` otrreiz) marķieris → `false`.
- [ ] **Step 2: Run** → FAIL.
- [ ] **Step 3: Implement** `Auth`, `Mailer`, `Url`; `verify` salīdzina `tokenMatches`, pārbauda `tokenExpired`, ieraksta `email_verified_at` un dzēš rindu vienā transakcijā.
- [ ] **Step 4: Run** → PASS.
- [ ] **Step 5:** Lapas `register.php` (nosūta apstiprināšanas saiti, pāradresē uz paziņojumu "Pārbaudi e-pastu"; šeit arī poga "Nosūtīt vēlreiz"), `login.php`, `verify.php`, `logout.php` (POST + CSRF); noformējums ar Task 3 klasēm, vienas kartes centrēts izkārtojums ar to pašu logotipu.
- [ ] **Step 6: Verify** reģistrēties → `storage/mail.log` satur saiti → saites atvēršana parāda "E-pasts apstiprināts", otrā atvēršana parāda kļūdu.
- [ ] **Step 7: Commit** `feat: auth, e-mail verification, login and register pages`

### Task 5: Detaļu katalogs un detaļas lapa (ar cenām, saitēm un grafiku)

**Files:**
- Create: `src/PriceRepository.php`, `src/ComponentRepository.php`, `public/catalog.php`, `public/part.php`, `public/assets/js/chart.js`
- Test: `tests/ChartTest.js` (Node), `tests/PriceRepositoryTest.php` (ar `PCPP_TEST_DSN`)

**Interfaces:**
- Consumes: `Draft::parts(): array` (Task 6; līdz tam tukšs), `CompatibilityEngine`, `Url`.
- Produces: `PriceRepository::forComponent(int $id): array` → `['main'=>?row,'others'=>list<row>,'stale'=>bool]`, kur `main` ir `source='salidzini'` rinda, ja tāda ir, citādi zemākā `manual`; rinda = `store_name, price, url, source, updated_at`; `stale` ja `main.updated_at` vecāks par 48 h; `PriceRepository::record(int $componentId, string $store, float $price, string $url, string $source): bool` (upsert, ieraksta `price_history` tikai ja cena mainījusies, atgriež vai mainījās); `PriceRepository::history(int $componentId): array` (`store_name → list<{at,price}>`); `ComponentRepository::search(array $filters): array`, `::find(int $id): ?array`; `chart.js` eksportē `renderPriceChart(el, series)` → SVG, kur `series = [{name, points:[{at, price}]}]`.

- [ ] **Step 1: Write the failing tests:** `ChartTest.js` — `renderPriceChart` ar divām sērijām atgriež virkni ar diviem `<polyline` un nulles punktu sēriju apstrādā bez kļūdas (`''` vai ziņojums "Nav datu"); `PriceRepositoryTest` — `record` ar to pašu cenu otrreiz atgriež `false` un nepievieno vēstures rindu, ar jaunu cenu atgriež `true`.
- [ ] **Step 2: Run** `node tests/ChartTest.js` un `php tests/run.php` → FAIL.
- [ ] **Step 3: Implement** repozitorijus un `chart.js` (tīrs SVG, ass ar datumiem un EUR, katram veikalam sava līnija).
- [ ] **Step 4:** `catalog.php` pēc ekrānšāvuma 2: cilnes pa kategorijām, filtri (cena, ražotājs, ligzda, kodoli, TDP), "Tikai saderīgās detaļas" (izmanto `CompatibilityEngine` pret aktīvo melnrakstu), kārtošana, 6 kartes lapā ar lapošanu, veikalu cenu rindas ar "ZEMĀKĀ" atzīmi, **pie katras cenas saite uz veikalu un uz salidzini.lv (`compare_url`)**, atjaunināšanas laiks un atzīme "dati novecojuši".
- [ ] **Step 5:** `part.php`: specifikācijas, cenu tabula ar to pašu saišu bloku, cenu vēstures grafiks, poga "Pievienot komplektācijai".
- [ ] **Step 6: Run** testus → PASS; **Verify** katalogs pēc izskata atbilst ekrānšāvumam 2.
- [ ] **Step 7: Commit** `feat: catalog, part page, price links and history chart`

### Task 6: Komplektācijas veidotājs (Datora salikšana)

**Files:**
- Create: `src/Draft.php`, `public/index.php`, `public/api/build.php`, `public/assets/js/builder.js`
- Test: `tests/DraftTest.php`

**Interfaces:**
- Consumes: `CompatibilityEngine::validateBuild`, `Auth::requireLogin`, `Auth::checkCsrf`, `ComponentRepository::find`.
- Produces: `Draft::get(): array` (`['build_id'=>?int,'name'=>string,'tag'=>?string,'parts'=>array<slot,int>]`), `Draft::setPart(string $slot, int $componentId): void`, `Draft::removePart(string $slot): void`, `Draft::reset(): void`, `Draft::parts(): array<slot,array>` (pilnas detaļu rindas pēc `ComponentRepository`); `POST /api/build.php` ar `{action:'set'|'remove', slot, component_id}` → atgriež `CompatibilityEngine::validateBuild` rezultātu + katras rindas statusu un kopējo cenu; slota derīgums tiek pārbaudīts (`gpu` slotā drīkst būt tikai kategorijas `gpu` detaļa).

- [ ] **Step 1: Write the failing test:** `test_set_part_replaces_same_slot`, `test_remove_part`, `test_invalid_slot_is_rejected` (izmet `InvalidArgumentException`).
- [ ] **Step 2: Run** → FAIL. **Step 3: Implement** `Draft` pār `$_SESSION['draft']`. **Step 4: Run** → PASS.
- [ ] **Step 5:** `index.php` pēc ekrānšāvuma 1: nosaukuma lauks un birka, "Saderība apstiprināta" josla ar sabrūkošu piezīmju sarakstu, tabula (detaļa, modelis, saderība, jauda, zemākā cena), rindas "Papildu disks" ar "Pievienot", budžeta josla ar atlikumu, labā kolonna (kopējā cena, "Skatīt veikalu cenas", jaudas rezerves josla 425 / 750 W), dzeltenā EXPO piezīme. `builder.js` tikai izsauc API un pārzīmē DOM no atbildes (bez saderības aprēķiniem).
- [ ] **Step 6: Verify** ar seed detaļām pievienot ekrānšāvuma 8 detaļas → rāda 425 / 750 W un 325 W rezerve; nomainīt dzesētāju uz 160 mm → rāda konfliktu.
- [ ] **Step 7: Commit** `feat: build page with live compatibility and power gauge`

### Task 7: Manas komplektācijas, saglabāšana, kopīgošana

**Files:**
- Create: `src/BuildRepository.php`, `public/builds.php`, `public/share.php`
- Modify: `public/api/build.php` (darbības `save`, `duplicate`, `delete`, `share`, `open`)
- Test: `tests/BuildRepositoryTest.php` (ar `PCPP_TEST_DSN`)

**Interfaces:**
- Produces: `BuildRepository::forUser(int $uid): array`, `::find(int $id, int $uid): ?array` (null, ja nepieder), `::findByToken(string $token): ?array`, `::save(int $uid, array $draft): int`, `::duplicate(int $id, int $uid): ?int`, `::delete(int $id, int $uid): bool`, `::share(int $id, int $uid): ?string` (32 hex `share_token`), `::parts(int $id): array<slot,array>`.

- [ ] **Step 1: Write the failing test** `test_other_users_build_is_invisible`: lietotājs B izsauc `find`, `duplicate`, `delete`, `share` ar A komplektācijas id → `null`/`false`, A komplektācija nemainīta.
- [ ] **Step 2: Run** → FAIL. **Step 3: Implement**; visi vaicājumi ar `WHERE id=? AND user_id=?`. **Step 4: Run** → PASS.
- [ ] **Step 5:** `save` un `share` API atgriež 403 ar ziņojumu "Apstiprini e-pastu", ja `email_verified_at` ir `NULL`. `builds.php` pēc ekrānšāvuma 3: trīs kopsavilkuma kartes (saglabātās / saderība apstiprināta / nepieciešama pārskatīšana), filtri Visas/Saderīgas/Jāpārskata, komplektāciju kartes ar "Atvērt", "Kopēt" (kopīgošanas saite), "Dublēt", "Dzēst", bloki "Pēdējās izmaiņas" un "jāpārskata" ar "Atrast saderīgu". `share.php` publiska, tikai lasāma.
- [ ] **Step 6: Verify** saglabāt → atvērt → dublēt → dzēst; kopīgošanas saite atveras bez pieslēgšanās; neapstiprināts konts saņem aicinājumu apstiprināt.
- [ ] **Step 7: Commit** `feat: saved builds, duplication, share links`

### Task 8: Cenas no salidzini.lv

**Files:**
- Create: `src/SalidziniFetcher.php`, `bin/update_prices.php`
- Test: `tests/SalidziniFetcherTest.php`, `tests/fixtures/salidzini_sample.html`

**Interfaces:**
- Consumes: `PriceRepository::record`, `Url::isSafeHttp`, `config('user_agent')`.
- Produces: `SalidziniFetcher::parsePrice(string $text): ?float`, `::parseOffers(string $html): list<array{shop:string,price:float,url:string,stars:int}>`, `::lowestFiveStar(array $offers): ?array`, `(new SalidziniFetcher)->fetch(string $url): string` (cURL, 10 s, `User-Agent` no konfigurācijas; izmet `RuntimeException`).

- [ ] **Step 1: Write the failing tests:** `test_parse_price` (`"1 599,20 €"` ar nedalāmu atstarpi → `1599.2`; `"349,90 €"` → `349.9`; `"cena"` → `null`); `test_lowest_five_star` uz fixture ar trim piedāvājumiem (5★ 1 599,20; 4★ 1 499,00; 5★ 1 649,90) → veikals ar 1599,20; `test_no_five_star_returns_null`; `test_garbage_html_returns_empty_list` (`'<<<'` → `[]`).
- [ ] **Step 2: Run** → FAIL.
- [ ] **Step 3: Implement** ar `DOMDocument` + `DOMXPath`; piedāvājumu izcelšana vienā metodē pēc fixture struktūras (`div.offer[data-stars]`, `a.shop`, `.price`). Fixture ir līgums ar īsto lapu: īstās lapas atlasītāji jāsalāgo uz lietotāja servera (spec 9. punkts); `lowestFiveStar` izlaiž nederīgus `url` ar `Url::isSafeHttp`.
- [ ] **Step 4: Run** → PASS.
- [ ] **Step 5:** `bin/update_prices.php`: katrai detaļai ar `compare_url` — `fetch`, `parseOffers`, `lowestFiveStar`, `PriceRepository::record(..., 'salidzini')`; pauze 2 s starp pieprasījumiem; kļūdas tiek izdrukātas un neaptur pārējās detaļas; beigās izdrukā kopsavilkumu "atjaunināti N, izlaisti M".
- [ ] **Step 6: Commit** `feat: salidzini.lv price fetcher and cron script`

### Task 9: Administratora panelis

**Files:**
- Create: `public/admin/index.php`, `public/admin/component.php`
- Modify: `src/ComponentRepository.php` (`create`, `update`, `delete`)
- Test: `tests/AdminGuardTest.php`

**Interfaces:**
- Consumes: `Auth::requireAdmin`, `Auth::isAdmin`, `Url::isSafeHttp`, `PriceRepository::record`, `Auth::checkCsrf`.
- Produces: `ComponentRepository::create(array $data): int`, `::update(int $id, array $data): void`, `::delete(int $id): void`; formas validators `validateComponent(array $data): list<string>` failā `src/helpers.php` (`compare_url` un katras cenas `url` jāiztur `Url::isSafeHttp`, cena > 0).

- [ ] **Step 1: Write the failing tests:** `test_regular_user_is_not_admin` (`Auth::isAdmin(['role'=>'user'])` false), `test_validate_component_rejects_bad_urls_and_prices` (`javascript:` saite, cena `-5` un `0` → kļūdas).
- [ ] **Step 2: Run** → FAIL. **Step 3: Implement.** **Step 4: Run** → PASS.
- [ ] **Step 5:** Saraksts ar meklēšanu un dzēšanu; forma ar visiem `components` laukiem, `compare_url` un veikalu cenu rindām (veikals, cena, saite); saglabājot cenu — `PriceRepository::record(..., 'manual')`. Katras lapas pirmā rinda `Auth::requireAdmin()`.
- [ ] **Step 6: Verify** parasts lietotājs saņem 403; admins pievieno detaļu un tā parādās katalogā.
- [ ] **Step 7: Commit** `feat: admin panel for components and prices`

### Task 10: Atlikušās lapas

**Files:**
- Create: `public/compare.php`, `public/profile.php`, `public/help.php`, `public/report.php`

**Interfaces:**
- Consumes: `ComponentRepository::find`, `PriceRepository::forComponent`, `Auth::requireLogin`, `Auth::validateRegistration`.

- [ ] **Step 1:** `compare.php?ids=1,2,3` (2–3 detaļas, rinda pa rindai ar tiem pašiem parametriem un galveno cenu kā Task 5); katalogā rūtiņa "Salīdzināt" nosūta atzīmētos id uz šo lapu.
- [ ] **Step 2:** `profile.php` (vārds, paroles maiņa, e-pasta apstiprināšanas statuss ar "Nosūtīt vēlreiz"), `help.php` (kā darbojas saderība un cenas, tai skaitā skaidrojums par 5 zvaigžņu atlasi un atjaunināšanas laiku), `report.php` (forma, kas pievieno rindu `storage/reports.log`).
- [ ] **Step 3: Verify** visas kājenes un galvenes saites atver lapu bez kļūdas.
- [ ] **Step 4: Commit** `feat: compare, profile, help and report pages`

---

## Self-review

**Spec coverage:** reģistrācija/pieslēgšanās/30 min sesija (T4); katalogs ar filtriem, saderīgo filtru (T5); veidotājs, jaudas rezerve, EXPO (T2, T6); saglabāšana, dublēšana, dzēšana, kopīgošana (T7); admin (T9); cenu vēstures grafiks (T5); e-pasts (T4); cenu saites uz veikalu un salidzini.lv (T5); cena no salidzini.lv ar 5★ un novecošanu (T5, T8); lapas "Salīdzināt", "Profila iestatījumi", "Palīdzība", "Ziņot par kļūdu" (T10). Spec 9. punkta risks ir ierakstīts T8 Step 3 un README. Nepārklātu prasību nav.

**Types:** `validateBuild`, `PriceRepository::record/forComponent`, `Auth::*`, `Draft::*`, `BuildRepository::*`, `Url::isSafeHttp` nosaukumi un paraksti sakrīt visos uzdevumos.

**Proporcija:** plāns satur parakstus, testus un vērtības, bet ne metožu pamattekstus.
