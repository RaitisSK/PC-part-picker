# PC Part Picker: dizaina dokuments

Datums: 2026-11-09 · Statuss: **apstiprināts 2026-11-09**

## 1. Nodoms
Latviešu tīmekļa lietotne, kurā cilvēks salasa datoru no detaļām, uzreiz redz, vai detaļas ir savstarpēji saderīgas, cik jaudas pietiek un kur katra detaļa ir lētāk. Lai lietotājs cenas saprastu un varētu tās pārbaudīt, pie katras cenas ir saite uz latviešu veikalu vai cenu salīdzināšanas vietni (piemēram, salidzini.lv), kur šī cena ir redzama. Pamats ir lietotāja produkta plānošanas dokumentācija, izskats ir jāpārņem 1:1 no trim ekrānšāvumiem (tumšā tēma, tirkīza akcenti, latviešu teksti, EUR).

## 2. Mērķi, ne-mērķi, anti-mērķi
**Mērķi**
- Reģistrācija, pieslēgšanās, sesija ar automātisku beigšanos pēc 30 min.
- Detaļu katalogs ar filtriem, veikalu cenām un "tikai saderīgās detaļas".
- Komplektācijas veidotājs ar saderības pārbaudi un jaudas rezervi bez lapas pārlādes.
- Komplektāciju saglabāšana, dublēšana, dzēšana un kopīgošana ar unikālu saiti.
- Vizuāli identisks ekrānšāvumiem.
- **Administratora panelis**: detaļu un veikalu cenu pievienošana, labošana, dzēšana.
- **Cenu vēstures grafiki** detaļas lapā (cena pa veikaliem laika gaitā).
- **E-pasta apstiprināšana** pēc reģistrācijas ar vienreizlietojamu saiti.
- **Cenu izcelsme redzama**: katrai veikala cenai ir saite uz piedāvājumu, un detaļai ir saite uz latviešu cenu salīdzināšanas vietni (salidzini.lv u.c.), lai lietotājs var pārbaudīt cenu pats.
- **Cena no salidzini.lv**: sistēma no salidzini.lv produkta lapas paņem **zemāko cenu no veikaliem ar 5 zvaigžņu vērtējumu**, rāda to vietnē kā galveno cenu, un blakus ir divas saites: uz **veikalu**, kas šo preci pārdod, un uz **salidzini.lv** produkta lapu, lai lietotājs pats var pārbaudīt.

**Ne-mērķi**
- Cenu iegūšana no citām vietnēm, izņemot salidzini.lv (citu veikalu cenas var ievadīt administrators).
- Administratoru norīkošanas saskarne (administratora loma tiek iestatīta ar SQL).
- Paroles atiestatīšana pa e-pastu.

**Anti-mērķi**: nesaderīga komplektācija, kas tiek rādīta kā saderīga; dublēta saderības loģika JS un PHP; cenas, kas izskatās kā aktuālas (kājenē jāpaliek "Cenas ir piemēri").

## 3. Ierobežojumi (no dokumentācijas)
PHP 8.2+, MySQL 8.0+, Apache/Nginx; HTML5, CSS Grid/Flexbox, JS ES6+ bez ietvariem; `password_hash` (BCRYPT/Argon2, cost 12); tikai PDO sagatavotie vaicājumi; sīkfaili HttpOnly + Secure; responsīvs no 320 px līdz 4K; vaicājumi < 0,2 s; 3. normālforma; komentāri pie `CompatibilityEngine`.

**Vide:** izstrāde un testēšana lokāli uz XAMPP (Apache + MariaDB/MySQL), vēlāk pārcelšana uz serveri. Shēma un kods jāraksta tā, lai strādātu abās vidēs (bez absolūtiem ceļiem, saites no konfigurācijas, `Secure` sīkfails tikai pie HTTPS, e-pasta izstrādes režīms pēc noklusējuma ieslēgts).

## 4. Pieejas
| # | Pieeja | Kompromiss |
|---|---|---|
| **1 (izvēlēta)** | PHP lapas ar servera renderējumu + nelieli JSON galapunkti, JS izmanto `fetch` | Atbilst dokumentācijai, vismazāk koda |
| 2 | Viens maršrutētājs + pilns JSON API, lapas zīmē JS | Tīrāka arhitektūra, bet ievērojami vairāk koda |
| 3 | Tikai formu iesūtīšana ar pārlādi | Pārkāpj prasību par rezultātu bez pārlādes |

## 5. Lapas
| Lapa | Pamats |
|---|---|
| Pieslēgšanās / reģistrācija | `users`, funkcionālā prasība |
| Datora salikšana | ekrānšāvums 1, `builds`, `build_items` |
| Detaļu katalogs | ekrānšāvums 2, `components`, `categories` |
| Manas komplektācijas | ekrānšāvums 3 |
| Detaļas lapa (specifikācijas + veikalu cenas) | `retailer_prices`, cenu salīdzināšanas prasība |
| Salīdzināšana (katalogā atzīmētās detaļas) | rūtiņa "Salīdzināt" |
| Kopīgota komplektācija (publiska, tikai lasāma) | saglabāšanas prasība, unikāla saite |
| Profila iestatījumi | poga ekrānšāvumā 3 |
| Palīdzība, Ziņot par kļūdu | kājene |
| E-pasta apstiprināšana (saites atvēršana, atkārtota nosūtīšana) | e-pasta apstiprināšanas prasība |
| Admin: detaļu saraksts un forma | administratora panelis |
| Admin: veikalu cenu ievade pie detaļas | administratora panelis, cenu vēsture |

Cenu vēstures grafiks atrodas detaļas lapā (nav atsevišķas lapas).

## 6. Dati
Dokumentācijas 6 tabulas (`users`, `categories`, `components`, `builds`, `build_items`, `retailer_prices`) paliek. Papildinājumi:
- `components`: `memory_type`, `length_mm`, `height_mm`, `max_gpu_mm`, `max_cooler_mm` (nullējami; ierakstu jēga atkarīga no kategorijas).
- `builds`: `share_token` (unikāls), `budget` (nullējams).
- `retailer_prices`: `updated_at`.
- `retailer_prices`: `url` (saite uz piedāvājumu veikalā), `source` (`manual` / `salidzini`), `updated_at`. `components`: `compare_url` (nullējams, saite uz produkta lapu salidzini.lv; to ievada administrators, un tā ir arī avots automātiskajai cenu nolasīšanai). Vērtējuma zvaigznes netiek glabātas, tiek izmantotas tikai atlasei.
- `users`: `role` (`user` / `admin`, noklusējums `user`), `email_verified_at` (nullējams).
- Jauna tabula `email_verifications` (`user_id` FK, `token_hash`, `expires_at`); tokenu glabā tikai kā jaucējkodu.
- Jauna tabula `price_history` (`id`, `component_id` FK, `store_name`, `price`, `recorded_at`); katra cenas izmaiņa admin panelī pievieno rindu, `retailer_prices` glabā tikai pašreizējo cenu.
- Aprēķinātais "saderīgs / konflikts / jāpārskata" statuss netiek glabāts, to vienmēr rēķina `CompatibilityEngine`.

## 7. Struktūra un saderības loģika
```
public/   lapas, assets (css, js), api/ (JSON galapunkti), admin/ (administratora lapas)
src/      CompatibilityEngine, Db (PDO), Auth, BuildRepository, Mailer, SalidziniFetcher
bin/      update_prices.php (cron)
sql/      schema.sql, seed.sql
tests/    CompatibilityEngine pašpārbaudes
```
`CompatibilityEngine::validateBuild()` atgriež kļūdu un brīdinājumu masīvu. Noteikumi: CPU/mātesplates ligzda; DDR tips; kopējais TDP pret PSU jaudu; GPU garums pret korpusu; dzesētāja augstums pret korpusu; brīdinājums par EXPO (nav konflikts). Šo klasi izsauc gan lapas, gan API, JS neko neaprēķina pats. Ponytail princips: viena vieta katram noteikumam, bez papildu abstrakcijām un atkarībām.

## 8. Jaunās funkcijas: kā tās strādā
- **Admin piekļuve**: katra admin lapa un API pārbauda `users.role = 'admin'` serverī, nevis tikai slēpj saites.
- **Cenu vēsture**: grafiku zīmē ar vienkāršu SVG, ko ģenerē JS, bez grafiku bibliotēkas (nav jaunu atkarību).
- **E-pasts**: `Mailer` izmanto PHP `mail()`; izstrādes režīmā saite netiek sūtīta, bet ierakstīta failā `storage/mail.log`, lai varētu pārbaudīt bez pasta servera. Derīguma termiņš 24 h.
- **Automātiska cenu atjaunināšana (salidzini.lv)**: komandrindas skripts `bin/update_prices.php`, ko palaiž pēc grafika (cron, reizi dienā). Katrai detaļai ar `compare_url` tas nolasa salidzini.lv lapu, atlasa piedāvājumus no veikaliem ar 5 zvaigznēm, izvēlas zemāko cenu un ieraksta to `retailer_prices` ar `source = salidzini`. Ja cena mainījusies, pievieno rindu `price_history`. Ja nolasīšana neizdodas vai nav neviena 5 zvaigžņu piedāvājuma, vecā cena paliek, un pēc 48 h tā tiek rādīta ar atzīmi "dati novecojuši". Lapas nolasīšana ir atsevišķā klasē `SalidziniFetcher`, lai lapas izmaiņu gadījumā jālabo tikai tā. Cenai vietnē vienmēr redzams atjaunināšanas laiks. Administrators joprojām var ievadīt cenas pats.
- **Cenu saites**: saites tiek rādītas detaļas lapā (pie katras cenas "Skatīt veikalā" un detaļai "Salīdzināt cenas citur"), kā arī katalogā uz cenu rindām. Tās atveras jaunā cilnē ar `rel="noopener noreferrer"`. Admin forma pieņem tikai `http`/`https` saites. Saites uz salidzini.lv ievada administrators (adreses formātu neesmu pārbaudījis).
- **Neapstiprināts konts**: var pārlūkot un veidot komplektācijas, bet nevar saglabāt un kopīgot, kamēr e-pasts nav apstiprināts (mans lēmums).

## 9. Riski, kas jāapzinās (salidzini.lv nolasīšana)
- Man nav atrasts publisks salidzini.lv cenu API; atrasts tikai, ka veikali tam piegādā datus. Tātad cenu nolasīšana nozīmētu **lapas nolasīšanu** (scraping). Tas var būt pretrunā ar salidzini.lv lietošanas noteikumiem, un tos neesmu varējis pārbaudīt. Pirms publiskas izmantošanas ieteicams ar salidzini.lv vienoties vai pārbaudīt noteikumus. Skripts nolasa pieklājīgi: reizi dienā, ar pauzēm starp pieprasījumiem un skaidru User-Agent.
- Lapas uzbūve var mainīties, tad nolasīšana pārstās strādāt (tāpēc `SalidziniFetcher` ir atsevišķs un ir rezerves ceļš ar manuālu cenu ievadi).
- No šīs vides nevaru piekļūt tīklam, tāpēc nolasītāju testēšu uz saglabāta lapas paraugs; pēdējā pielāgošana īstajai lapai jāveic tur, kur lietotne darbosies.

## 10. Apstiprinājums
Apstiprināts, ieskaitot 9. punkta riskus.

## 11. Atstāts būvētājam
Testa datu apjoms (ap 6–8 detaļas katrā kategorijā), precīzas CSS vērtības (nolasīt no ekrānšāviem), parolēs minimālais garums (piedāvāju 8).

## 12. Pārbaude
Pašpārbaude `CompatibilityEngine` katram noteikumam; e-pasta tokena derīgums un vienreizlietošana; admin piekļuves noraidīšana parastam lietotājam; saites validācija (atļauj tikai http/https); `SalidziniFetcher` uz saglabāta lapas paraugs (zemākā 5 zvaigžņu cena, nav piedāvājumu, nolasīšanas kļūda); ekrānšāvumu piemēri (konflikts 160 mm pret 155 mm, jaudas rezerve 425/750 W) kā testa gadījumi.
