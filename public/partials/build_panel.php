<?php
declare(strict_types=1);

/**
 * Komplektācijas veidotāja dinamiskā daļa. To renderē gan index.php, gan api/build.php,
 * lai JavaScript tikai nomaina HTML (bez saderības loģikas pārlūkā).
 * $v = BuildView::compose rezultāts; $draft = Draft::get(). $readonly = publiska skata (share.php) bez darbību pogām.
 */
function render_build_panel(array $v, array $draft, bool $readonly = false): void
{
    $engine = $v['engine'];
    $power = $engine['power'];
    $parts = $v['parts'];
    $warnN = count($engine['warnings']);
    $firstEmpty = 'cpu';
    foreach ($v['rows'] as $r) {
        if ($r['component'] === null) { $firstEmpty = $r['slot'] === 'storage2' ? 'storage' : $r['slot']; break; }
    }

    // --- stāvokļa josla ---
    if ($v['count'] === 0): ?>
<div class="alert alert-info"><?= icon('info', 18) ?><div><strong>Sāc ar procesoru</strong><p>Pievieno detaļas, un saderība tiks pārbaudīta uzreiz.</p></div></div>
    <?php elseif ($engine['errors']): ?>
<div class="alert alert-err"><?= icon('warning', 18) ?><div><strong>Konflikts atklāts</strong>
  <div class="issue-list"><?php foreach ($engine['errors'] as $i): ?><p><?= e($i['message']) ?></p><?php endforeach; ?></div></div></div>
    <?php else:
        $bits = [];
        if (!empty($parts['cpu']['socket'])) { $bits[] = $parts['cpu']['socket'] . ' ligzda'; }
        $mem = $parts['motherboard']['memory_type'] ?? $parts['ram']['memory_type'] ?? null;
        if ($mem) { $bits[] = $mem . ' atmiņa'; }
        if (isset($parts['case']) && (isset($parts['gpu']) || isset($parts['cooler']))) { $bits[] = 'korpusa izmēri'; }
        $text = ($bits ? implode(', ', array_slice($bits, 0, -1)) . (count($bits) > 1 ? ' un ' : '') . end($bits) . ' atbilst. ' : '')
            . 'Visas ' . (int) $v['count'] . ' izvēlētās detaļas ir saderīgas.';
    ?>
<details class="alert alert-ok"><summary><?= icon('shield', 18) ?><div><strong>Saderība apstiprināta</strong><p><?= e($text) ?></p></div>
  <?php if ($warnN): ?><span class="alert-aside badge badge-warn"><?= icon('info', 12) ?> <?= $warnN ?> iestatījumu piezīme</span><?= icon('chevron', 14) ?><?php endif; ?></summary>
  <?php if ($warnN): ?><div class="issue-list"><?php foreach ($engine['warnings'] as $w): ?><p><?= e($w['title']) ?></p><?php endforeach; ?></div><?php endif; ?>
</details>
    <?php endif; ?>

<div class="layout">
  <section class="card" style="overflow:hidden">
    <div class="tabs">
      <a href="#" class="tab is-active" data-tab-open="parts">Detaļas · <?= (int) $v['count'] ?></a>
      <a href="#" class="tab" data-tab-open="stores">Veikalu cenas</a>
      <?php if (!$readonly): ?><a class="btn btn-sm" href="<?= e(url('catalog.php?cat=' . $firstEmpty)) ?>"><?= icon('plus', 14) ?> Pievienot detaļu</a><?php endif; ?>
    </div>

    <div data-tab="parts">
      <div class="parts-head"><span>Detaļa</span><span>Modelis / parametri</span><span>Saderība</span><span class="r">Jauda</span><span class="r">Zemākā cena</span><span></span></div>
      <?php foreach ($v['rows'] as $r): $c = $r['component']; $cat = $r['slot'] === 'storage2' ? 'storage' : $r['slot']; ?>
        <?php if ($c === null && $readonly) { continue; } ?>
        <?php if ($c === null): ?>
          <div class="part-row is-empty">
            <span class="part-cat"><?= e($r['label']) ?></span>
            <span class="part-main"><span class="part-ico is-empty"><?= icon('plus', 16) ?></span><?= $r['slot'] === 'storage2' ? 'Vēl 1 brīva M.2 vieta' : 'Nav izvēlēts' ?></span>
            <span class="row-act"><span class="chip">Nav izvēlēts</span><a class="btn btn-sm" href="<?= e(url('catalog.php?cat=' . $cat)) ?>"><?= icon('plus', 14) ?> Pievienot</a></span>
          </div>
        <?php else: ?>
          <div class="part-row">
            <span class="part-cat"><?= e($r['label']) ?></span>
            <span class="part-main"><span class="part-ico"><?= component_img($c) ?: icon($cat, 18) ?></span>
              <span><div class="part-name"><a href="<?= e(url('part.php?id=' . (int) $c['id'])) ?>"><?= e($c['name']) ?></a></div><div class="part-meta"><?= e((string) ($c['summary'] ?? '')) ?></div></span></span>
            <span class="part-status<?= $r['ok'] ? '' : ' is-bad' ?>"><?= icon($r['ok'] ? 'shield' : 'warning', 14) ?> <?= $r['ok'] ? 'Saderīgs' : 'Konflikts' ?></span>
            <span class="r mono part-power"><?= $r['slot'] === 'psu' ? '–' : (int) $c['tdp_w'] . ' W' ?></span>
            <span class="part-price"><?= $r['price'] !== null ? e(money((float) $r['price'])) : '–' ?>
              <?php if ($r['store']): ?><small><?= ($r['url'] ? ext_link((string) $r['url'], e((string) $r['store'])) : '') ?: e((string) $r['store']) ?></small><?php endif; ?></span>
            <?php if (!$readonly): ?><details class="row-menu"><summary class="icon-btn" aria-label="Darbības"><?= icon('more', 16) ?></summary>
              <div class="menu"><a href="<?= e(url('catalog.php?cat=' . $cat)) ?>">Mainīt detaļu</a>
                <button type="button" data-remove-slot="<?= e($r['slot']) ?>">Noņemt</button></div></details><?php else: ?><span></span><?php endif; ?>
          </div>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>

    <div data-tab="stores" hidden>
      <?php foreach ($v['rows'] as $r): if ($r['component'] === null) { continue; } ?>
        <div class="part-row" style="grid-template-columns: 6.5rem minmax(0,1fr)">
          <span class="part-cat"><?= e($r['label']) ?></span>
          <div><div class="part-name"><?= e($r['component']['name']) ?></div>
            <?php render_prices($v['prices'][(int) $r['component']['id']] ?? ['main' => null, 'others' => [], 'stale' => false], $r['component']['compare_url'] ?? null, false); ?></div>
        </div>
      <?php endforeach; ?>
      <?php if ($v['count'] === 0): ?><div class="part-row is-empty"><span class="part-main">Pievieno detaļas, lai redzētu veikalu cenas.</span></div><?php endif; ?>
    </div>

    <div class="table-foot">
      <span><?= (int) $v['count'] ?> detaļas · <?= count($v['stores']) ?> veikali</span>
      <span><?php if ($readonly): ?><?= $draft['budget'] !== null ? 'Budžets: ' . e(money((float) $draft['budget'])) : '' ?><?php else: ?>Budžets: <input class="input" style="width:7.5rem;display:inline-block;padding:.25rem .5rem" type="number" min="0" step="1" data-meta="budget" aria-label="Budžets, EUR" value="<?= $draft['budget'] !== null ? e((string) $draft['budget']) : '' ?>" placeholder="—"> €<?php endif; ?>
        <?php if (!$readonly && $draft['budget'] !== null): $left = (float) $draft['budget'] - $v['total']; ?>
          · <span class="<?= $left >= 0 ? 'left-ok' : 'stale' ?>"><?= $left >= 0 ? 'Atlikums: ' . e(money($left)) : 'Pārsniegts par ' . e(money(-$left)) ?></span>
        <?php endif; ?></span>
    </div>
  </section>

  <aside class="stack">
    <div class="card">
      <div class="side-img">
        <?php $mb = $parts['motherboard'] ?? null; $sockMem = array_filter([$mb['socket'] ?? ($parts['cpu']['socket'] ?? null), $mb['memory_type'] ?? null]); ?>
        <?php if ($sockMem): ?><span class="badge"><?= e(implode(' / ', $sockMem)) ?></span><?php endif; ?>
        <?= (isset($parts['case']) ? component_img($parts['case']) : '') ?: icon('case', 96) ?>
      </div>
      <div class="side-body">
        <div class="side-label"><span>Kopējā cena</span><span class="mono" style="font-size:.7rem">ar PVN</span></div>
        <div class="big-price"><?= e(money((float) $v['total'])) ?></div>
        <p class="muted" style="font-size:.78rem"><?= $v['stores'] ? 'Zemāko cenu summa no ' . count($v['stores']) . ' veikaliem.' : 'Pievieno detaļas, lai redzētu cenu.' ?></p>
        <button class="btn btn-block" type="button" style="margin-top:.9rem" data-tab-open="stores"><?= icon('external', 14) ?> Skatīt veikalu cenas</button>
        <hr class="hr">
        <div class="side-label" style="font-size:.72rem"><span><?= e(implode(' · ', $v['stores'])) ?></span><?= icon('info', 13) ?></div>
      </div>
    </div>

    <div class="card card-pad">
      <div class="side-label" style="align-items:center"><strong style="font-weight:500;color:var(--text)">Jaudas rezerve</strong><span style="color:var(--warn)"><?= icon('bolt', 16) ?></span></div>
      <?php
        $cap = $power['capacity']; $used = (int) $power['used'];
        $on = $cap ? min(40, (int) round($used / $cap * 40)) : 0;
        $gpu = (int) ($parts['gpu']['tdp_w'] ?? 0); $cpuW = (int) ($parts['cpu']['tdp_w'] ?? 0); $other = max(0, $used - $gpu - $cpuW);
      ?>
      <div class="gauge-num" style="margin-top:.6rem"><?= $used ?> <small>/ <?= $cap !== null ? (int) $cap : '—' ?> W</small></div>
      <div class="gauge<?= ($power['reserve'] ?? 0) < 0 ? ' is-over' : '' ?>" aria-hidden="true"><?php for ($i = 0; $i < 40; $i++): ?><span<?= $i < $on ? ' class="on"' : '' ?>></span><?php endfor; ?></div>
      <div class="gauge-scale"><span>0 W</span><span class="mid"><?= $power['load_pct'] !== null ? (int) $power['load_pct'] . ' % noslodze' : 'nav barošanas bloka' ?></span><span><?= $cap !== null ? (int) $cap . ' W' : '—' ?></span></div>
      <?php if ($used > 0): ?>
      <div class="split-bar" aria-hidden="true"><span class="s1" style="flex:<?= max(1, $gpu) ?>"></span><span class="s2" style="flex:<?= max(1, $cpuW) ?>"></span><span class="s3" style="flex:<?= max(1, $other) ?>"></span></div>
      <div class="split-legend"><span>GPU <?= $gpu ?> W</span><span>CPU <?= $cpuW ?> W</span><span>Pārējais <?= $other ?> W</span></div>
      <?php endif; ?>
      <?php if ($cap === null): ?>
        <div class="reserve"><strong><?= icon('info', 15) ?> Nav barošanas bloka</strong><p>Pievieno barošanas bloku, lai redzētu jaudas rezervi.</p></div>
      <?php elseif ($power['reserve'] < 0): ?>
        <div class="reserve is-bad"><strong><?= icon('warning', 15) ?> Trūkst <?= (int) -$power['reserve'] ?> W</strong><p>Barošanas bloks ir par vāju šīm detaļām.</p></div>
      <?php else: ?>
        <div class="reserve"><strong><?= icon('shield', 15) ?> <?= (int) $power['reserve'] ?> W brīva rezerve</strong>
          <p><?= $power['reserve'] >= $cap * 0.2 ? 'Pietiek arī īslaicīgiem slodzes pīķiem.' : 'Rezerve ir maza; apsver jaudīgāku barošanas bloku.' ?></p></div>
      <?php endif; ?>
      <p class="fineprint">Aptuvenā detaļu jauda, nevis patēriņš no rozetes. CPU un GPU: ražotāja TDP / TGP.</p>
    </div>
    <?php if ($draft['saved_at']): ?><p class="saved-at"><?= icon('history', 12) ?> Pēdējoreiz saglabāts <?= e(saved_label((string) $draft['saved_at'])) ?></p><?php endif; ?>
  </aside>
</div>

<?php foreach ($engine['warnings'] as $w): ?>
<div class="alert alert-warn" style="margin-top:1.2rem"><?= icon('warning', 18) ?><div><strong><?= e($w['title']) ?></strong><p><?= e($w['message']) ?></p></div></div>
<?php endforeach;
}
