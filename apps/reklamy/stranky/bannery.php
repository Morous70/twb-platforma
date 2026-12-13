<?php
declare(strict_types=1);
// Všechny bannery (mimo ty, které jsou jen v archivovaných kampaních). Banner může být ve více kampaních. Proměnné: $app, $ui, $post.
use Reklamy\{Ui, Bannery, Kampane};

$roz = (string)($_GET['rozmer'] ?? '');
$seznam = $app->bannery()->seznam();
$rozmery = [];
foreach ($seznam as $b) $rozmery[$b['width'] . 'x' . $b['height']] = $b['width'] . '×' . $b['height'];
ksort($rozmery, SORT_NATURAL);
if ($roz !== '') $seznam = array_values(array_filter($seznam, fn($b) => $b['width'] . 'x' . $b['height'] === $roz));
?>
<?php $kampaneNove = $app->kampane()->seznam(); ?>
<form method="get" class="formular karta novy-banner">
  <h2 style="margin:0">Nový banner</h2>
  <?php if (!$kampaneNove): ?>
    <p class="slabe" style="margin:0">Banner patří do kampaně – nejdřív <a href="<?= Ui::h(Ui::odkaz('kampan')) ?>">založte kampaň</a>.</p>
  <?php else: ?>
  <input type="hidden" name="p" value="banner"><input type="hidden" name="odkud" value="bannery">
  <div class="radek">
    <label class="pole" for="f-novy-kampan"><span>Kampaň</span><select id="f-novy-kampan" name="kampan" required>
      <?php foreach ($kampaneNove as $k): ?><option value="<?= (int)$k['id'] ?>"><?= Ui::h($k['name']) ?><?= $k['status'] !== 'active' ? ' (' . Ui::h(mb_strtolower(Kampane::STAVY[$k['status']])) . ')' : '' ?></option><?php endforeach; ?>
    </select><small>Další kampaně a zóny zaškrtnete v úpravě banneru.</small></label>
    <label class="pole" for="f-novy-typ"><span>Druh</span><select id="f-novy-typ" name="typ">
      <?php foreach (Bannery::TYPY as $t => $n): ?><option value="<?= Ui::h($t) ?>"><?= Ui::h($n) ?></option><?php endforeach; ?>
    </select></label>
  </div>
  <div class="tlacitka"><button type="submit" class="hlavni">Pokračovat</button>
    <button type="submit" name="p" value="kolekce" title="Více obrázkových bannerů různých rozměrů se stejnou cílovou adresou a popisem">Nová kolekce bannerů</button></div>
  <?php endif; ?>
</form>
<?php $kolekce = $app->kolekce()->seznam();
if ($kolekce): ?>
<h2>Kolekce bannerů</h2>
<div class="tabulka-obal"><table>
  <tr><th>Kolekce</th><th>Kampaně</th><th>Bannerů</th><th>Cílová adresa</th><th>Stav</th></tr>
  <?php foreach ($kolekce as $kl): ?>
  <tr>
    <td><a href="<?= Ui::h(Ui::odkaz('kolekce', ['id' => $kl['id']])) ?>"><?= Ui::h($kl['name']) ?></a></td>
    <td><?= Ui::kampaneBanneru($kl) ?></td>
    <td class="cisla"><?= (int)$kl['pocet'] ?></td>
    <td class="mala"><?= Ui::h((string)$kl['target_url']) ?></td>
    <td><?= Ui::stav($kl['status'], Bannery::STAVY[$kl['status']] ?? $kl['status']) ?></td>
  </tr>
  <?php endforeach; ?>
</table></div>
<h2>Bannery</h2>
<?php endif; ?>
<div class="nastroje">
  <form method="get" class="tlacitka">
    <input type="hidden" name="p" value="bannery">
    <select name="rozmer" onchange="this.form.submit()" aria-label="Rozměr">
      <option value="">Všechny rozměry</option>
      <?php foreach ($rozmery as $k => $t): ?><option value="<?= Ui::h($k) ?>"<?= $k === $roz ? ' selected' : '' ?>><?= Ui::h($t) ?></option><?php endforeach; ?>
    </select>
    <noscript><button type="submit">Filtrovat</button></noscript>
  </form>
</div>
<?php if (!$seznam): ?>
  <div class="prazdne">Žádné bannery. <a href="<?= Ui::h(Ui::odkaz('kampane')) ?>">Otevřít kampaně</a></div>
<?php else: ?>
<div class="tabulka-obal"><table>
  <tr><th></th><th>Banner</th><th>Kampaně</th><th>Druh</th><th>Rozměr</th><th>Stav</th><th><span class="jen-ctecka">Náhled</span></th></tr>
  <?php foreach ($seznam as $b): ?>
  <tr>
    <td><?= Ui::miniatura($b) ?></td>
    <td><a href="<?= Ui::h(Ui::odkaz('banner', ['id' => $b['id']])) ?>"><?= Ui::h($b['name']) ?></a></td>
    <td><?= Ui::kampaneBanneru($b) ?></td>
    <td><?= Ui::h(Bannery::TYPY[$b['type']] ?? $b['type']) ?></td>
    <td><?= (int)$b['width'] ?>×<?= (int)$b['height'] ?></td>
    <td><?= Ui::stav($b['status'], Bannery::STAVY[$b['status']]) ?></td>
    <td><?= Ui::nahledTlacitko($b) ?></td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php endif;
