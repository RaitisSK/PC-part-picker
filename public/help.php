<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

render_header('', 'Palīdzība');
?>
<div class="crumbs">Palīdzība</div>
<div class="page-head"><h1 class="page-title" style="font-size:1.9rem;font-weight:500">Kā tas darbojas</h1></div>
<div class="prose">
  <h2>Saderības pārbaude</h2>
  <p>Katru reizi, kad pievieno vai noņem detaļu, tiek pārbaudīts: vai procesora un mātesplates ligzda sakrīt, vai mātesplate un atmiņa ir viena DDR tipa, vai detaļu kopējā jauda nepārsniedz barošanas bloka jaudu, vai videokarte un procesora dzesētājs ietilpst korpusā.</p>
  <p>Konflikts ir sarkans un liedz komplektāciju uzskatīt par saderīgu. Brīdinājums (piemēram, par EXPO profilu atmiņai) ir tikai atgādinājums, nevis konflikts.</p>
  <h2>Jaudas rezerve</h2>
  <p>Rezerve ir starpība starp barošanas bloka jaudu un detaļu kopējo TDP. Tā ir aptuvena: tas nav patēriņš no rozetes, un CPU/GPU skaitļi ir ražotāju TDP/TGP.</p>
  <h2>Cenas</h2>
  <p>Cenas ir piemēri, nevis aktuāli veikalu piedāvājumi, un piegāde nav iekļauta. Galvenā cena ir zemākā cena no salidzini.lv veikaliem ar 5 zvaigžņu vērtējumu. Blakus tai ir saite uz veikalu, kas preci pārdod, un saite uz salidzini.lv, lai cenu vari pārbaudīt pats. Cenai blakus redzams atjaunināšanas laiks; ja dati nav atjaunināti vairāk nekā 48 stundas, tie ir atzīmēti kā novecojuši.</p>
  <h2>Saglabāšana un kopīgošana</h2>
  <p>Saglabāt un kopīgot var tikai ar apstiprinātu e-pastu. Apstiprināšanas saite tiek nosūtīta pēc reģistrācijas un ir derīga 24 stundas. Kopīgošanas saiti var atvērt arī bez konta, taču tā ir tikai lasāma.</p>
  <h2>Problēmas?</h2>
  <p>Ja kaut kas nedarbojas vai cena ir nepareiza, <a href="<?= e(url('report.php')) ?>" style="color:var(--accent)">ziņo par kļūdu</a>.</p>
</div>
<?php render_footer();
