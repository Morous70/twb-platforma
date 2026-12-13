<?php
declare(strict_types=1);
// Kolekce bannerů: nová kolekce (více obrázkových bannerů se shodnými údaji najednou) nebo úprava kolekce. Proměnné: $app, $ui, $post.
use Reklamy\{Ui, Bannery, Kolekce, Kampane, Cileni, Chyba};

$kolekce = $app->kolekce();
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$s = $id !== null ? $kolekce->radek($id) : null;
$zKampane = (int)($_GET['kampan'] ?? 0);
$kampan = $zKampane > 0 ? $app->kampane()->radek($zKampane) : null;
$zBanneru = ($_GET['odkud'] ?? '') === 'bannery';
$zpet = $kampan && !$zBanneru ? Ui::odkaz('kampan', ['id' => $kampan['id']]) : Ui::odkaz('bannery');
$titulek = $s ? 'Kolekce: ' . $s['name'] : 'Nová kolekce bannerů';
$akce = $post ? (string)($_POST['akce'] ?? 'ulozit') : '';

if ($post) {
    $ok = $ui->zpracuj(function () use ($kolekce, $app, &$id, $s, $akce, $ui, $zpet) {
        switch ($akce) {
            case 'ulozit':
                if ($s) $kolekce->uloz((int)$id, $_POST);
                else $id = $kolekce->vytvor($_POST, Kolekce::polozkyZFormulare($_POST['polozky'] ?? []));
                break;
            case 'pridat':
                if (!$s) throw new Chyba('Kolekce nenalezena.');
                $n = count($kolekce->pridej((int)$id, Kolekce::polozkyZFormulare($_POST['polozky'] ?? [])));
                $ui->zprava('ok', "Přidáno bannerů: {$n}.");
                $ui->presmeruj(Ui::odkaz('kolekce', ['id' => $id]));
            case 'vyjmout':
                $kolekce->vyjmi((int)$id, (int)($_POST['banner'] ?? 0));
                break;
            case 'smazat-banner':
                $bid = (int)($_POST['banner'] ?? 0);
                if (!in_array($bid, array_map(fn($b) => (int)$b['id'], $kolekce->bannery((int)$id)), true)) throw new Chyba('Banner v této kolekci není.');
                $app->bannery()->smaz($bid);
                break;
            case 'smazat':
            case 'smazat-vse':
                $kolekce->smaz((int)$id, $akce === 'smazat-vse');
                $ui->zprava('ok', $akce === 'smazat-vse' ? 'Kolekce i její bannery smazány.' : 'Kolekce smazána, bannery zůstaly.');
                $ui->presmeruj(Ui::odkaz('bannery'));
            default:
                throw new Chyba('Neznámá akce.');
        }
    });
    if ($ok) {
        $ui->zprava('ok', $s ? 'Kolekce uložena.' : 'Kolekce vytvořena.');
        $ui->presmeruj(Ui::odkaz('kolekce', ['id' => $id]));
    }
}

$z = $s ?? ['name' => '', 'target_url' => '', 'target' => '_blank', 'alt' => '', 'status' => 'active', 'weight' => 1, 'devices' => null, 'note' => ''];
$bannery = $s ? $kolekce->bannery((int)$s['id']) : [];
$vsechnyKampane = $app->kampane()->seznam();
$kampaneKolekce = $s ? $kolekce->kampane((int)$s['id']) : [];
foreach ($kampaneKolekce as $kk) if (!in_array($kk['id'], array_map('intval', array_column($vsechnyKampane, 'id')), true)) $vsechnyKampane[] = $app->kampane()->radek($kk['id']);
$vybraneKampane = $post && $akce === 'ulozit' && isset($_POST['kampane']) ? array_map('intval', (array)$_POST['kampane'])
    : ($s ? array_column($kampaneKolekce, 'id') : ($kampan ? [(int)$kampan['id']] : []));
$vybranaZarizeni = $post && $akce === 'ulozit' ? array_map('strval', (array)($_POST['zarizeni'] ?? [])) : Bannery::zarizeni($z);
if (!$vybranaZarizeni) $vybranaZarizeni = array_keys(Cileni::ZARIZENI);
$rozdily = $s ? $kolekce->rozdily((int)$s['id']) : [];
$obrazky = array_values(array_filter($app->galerie()->vypis(), fn($m) => $m['druh'] === 'image' && !$m['archivovano']));
$rozmery = ['' => 'Běžné rozměry…'];
foreach (Bannery::ROZMERY as $r => $n) $rozmery[$r] = str_replace('x', '×', $r) . ' – ' . $n;
// řádky nových bannerů: po chybě se vrátí vyplněné, jinak tři prázdné
$radky = $post && in_array($akce, ['ulozit', 'pridat'], true) && is_array($_POST['polozky'] ?? null) ? array_values(array_filter($_POST['polozky'], 'is_array')) : [];
while (count($radky) < 3) $radky[] = [];

/** Řádek nového banneru (obrázek z galerie nebo adresa, rozměr). $i = index, u šablony __I__. */
$radek = function (string $i, array $r) use ($obrazky, $rozmery): string {
    $h = fn($k) => Ui::h((string)($r[$k] ?? ''));
    $out = '<tr class="kolekce-radek">';
    $out .= '<td><select name="polozky[' . $i . '][media_id]" data-kolekce-obrazek aria-label="Obrázek z galerie"><option value="">—</option>';
    foreach ($obrazky as $m) {
        $out .= '<option value="' . (int)$m['id'] . '" data-w="' . (int)$m['sirka'] . '" data-h="' . (int)$m['vyska'] . '"' . ((string)$m['id'] === (string)($r['media_id'] ?? '') ? ' selected' : '') . '>'
            . Ui::h($m['nazev']) . ' (' . (int)$m['sirka'] . '×' . (int)$m['vyska'] . ')</option>';
    }
    $out .= '</select></td>';
    $out .= '<td><input type="url" name="polozky[' . $i . '][image_url]" value="' . $h('image_url') . '" placeholder="https://…" aria-label="Adresa obrázku"></td>';
    $out .= '<td><input type="number" name="polozky[' . $i . '][width]" value="' . $h('width') . '" min="1" max="' . Bannery::MAX_ROZMER . '" aria-label="Šířka" data-kolekce-w></td>';
    $out .= '<td><input type="number" name="polozky[' . $i . '][height]" value="' . $h('height') . '" min="1" max="' . Bannery::MAX_ROZMER . '" aria-label="Výška" data-kolekce-h></td>';
    $out .= '<td><select data-kolekce-rozmer aria-label="Běžné rozměry">';
    foreach ($rozmery as $k => $t) $out .= '<option value="' . Ui::h($k) . '">' . Ui::h($t) . '</option>';
    return $out . '</select></td></tr>';
};
$tabulkaRadku = function (array $radky) use ($radek): string {
    $out = '<div class="tabulka-obal"><table class="kolekce-polozky"><thead><tr><th>Obrázek z galerie</th><th>nebo adresa obrázku</th><th>Šířka</th><th>Výška</th><th><span class="jen-ctecka">Rozměr</span></th></tr></thead><tbody>';
    foreach ($radky as $i => $r) $out .= $radek((string)$i, $r);
    $out .= '</tbody></table></div>';
    $out .= '<template data-kolekce-sablona>' . $radek('__I__', []) . '</template>';
    return $out . '<p><button type="button" class="maly" data-kolekce-pridat>+ Další řádek</button></p>'
        . '<p class="slabe mala" style="margin-top:0">V každém řádku vyberte obrázek z galerie, nebo vyplňte adresu obrázku. U obrázku z galerie se rozměr doplní sám, u adresy ho vyplňte. Prázdné řádky se přeskočí.</p>';
};
?>
<p class="slabe">Kolekce = více obrázkových bannerů (různé rozměry) se stejnou cílovou adresou, popisem obrázku, stavem, váhou, zařízeními a kampaněmi.
  <?= $s ? 'Změna společných údajů se uloží do všech bannerů kolekce.' : 'Bannery vzniknou najednou a pak je jde upravovat společně.' ?></p>
<?php if ($rozdily): ?>
  <div class="hlaska hlaska-varovani">Některé bannery byly upraveny jednotlivě a liší se od kolekce: <?= Ui::h(implode(', ', $rozdily)) ?>. Uložení kolekce je sjednotí.</div>
<?php endif; ?>
<?= $s ? '<div class="dva-sloupce">' : '<div class="kolekce-nova">' ?>
<section>
<form method="post" class="formular karta">
  <?= $ui->csrf() ?>
  <input type="hidden" name="akce" value="ulozit">
  <?= Ui::pole('Název', 'name', $z['name'], ['required' => true, 'maxlength' => 200, 'autofocus' => $s === null], 'Bannery se pojmenují „název rozměr“, např. „' . Ui::h(($z['name'] ?: 'Vánoce') . ' 300×250') . '“.') ?>
  <?= Ui::pole('Cílová adresa (proklik)', 'target_url', $z['target_url'], ['type' => 'url', 'placeholder' => 'https://…']) ?>
  <?= Ui::pole('Popis obrázku (alt)', 'alt', $z['alt'], ['maxlength' => 255]) ?>
  <div class="radek">
    <?= Ui::vyber('Otevřít', 'target', Bannery::CILE, $z['target']) ?>
    <?= Ui::vyber('Stav', 'status', Bannery::STAVY, $z['status']) ?>
    <?= Ui::pole('Váha', 'weight', $z['weight'], ['type' => 'number', 'min' => 1, 'max' => 1000], 'Poměr střídání v kampani.') ?>
  </div>
  <fieldset><legend>Zobrazovat na zařízeních</legend>
    <input type="hidden" name="zarizeni[]" value="">
    <div class="seznam-voleb">
      <?php foreach (Cileni::ZARIZENI as $zk => $zn): ?>
      <label><input type="checkbox" name="zarizeni[]" value="<?= $zk ?>"<?= in_array($zk, $vybranaZarizeni, true) ? ' checked' : '' ?>> <?= Ui::h($zn) ?></label>
      <?php endforeach; ?>
    </div>
  </fieldset>
  <fieldset><legend>Kampaně</legend>
    <input type="hidden" name="kampane[]" value="0">
    <?php if (!$vsechnyKampane): ?><p class="slabe">Nejdřív <a href="<?= Ui::h(Ui::odkaz('kampan')) ?>">založte kampaň</a>.</p><?php else: ?>
    <div class="seznam-voleb">
      <?php foreach ($vsechnyKampane as $vk): ?>
      <label><input type="checkbox" name="kampane[]" value="<?= (int)$vk['id'] ?>"<?= in_array((int)$vk['id'], $vybraneKampane, true) ? ' checked' : '' ?>>
        <?= Ui::h($vk['name']) ?> <?= Ui::stav($vk['status'], Kampane::STAVY[$vk['status']]) ?></label>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <p class="slabe mala" style="margin-bottom:0">Všechny bannery kolekce budou v zaškrtnutých kampaních. Zóny nastavte u kampaně („zóny celé kampaně“ – každá zóna vezme banner svého rozměru) nebo u jednotlivých bannerů.</p>
  </fieldset>
  <?= Ui::oblast('Poznámka', 'note', $z['note'], ['rows' => 2]) ?>
  <?php if (!$s): ?>
  <fieldset><legend>Bannery</legend>
    <?= $tabulkaRadku($radky) ?>
  </fieldset>
  <?php endif; ?>
  <div class="tlacitka">
    <button type="submit" class="hlavni"><?= $s ? 'Uložit kolekci' : 'Vytvořit kolekci' ?></button>
    <a href="<?= Ui::h($zpet) ?>"><?= $kampan && !$zBanneru ? 'Zpět na kampaň' : 'Zpět na bannery' ?></a>
  </div>
</form>
<?php if ($s): ?>
  <div class="tlacitka">
    <?= $ui->tlacitko('Smazat kolekci (bannery ponechat)', 'smazat', [], 'maly', 'Smazat kolekci „' . $s['name'] . '“? Bannery zůstanou jako samostatné.') ?>
    <?= $ui->tlacitko('Smazat kolekci i bannery', 'smazat-vse', [], 'maly nebezpecne', 'Smazat kolekci „' . $s['name'] . '“ i všechny její bannery (' . count($bannery) . ')?') ?>
  </div>
<?php endif; ?>
</section>
<?php if ($s): ?>
<section>
  <h2 style="margin-top:0">Bannery kolekce (<?= count($bannery) ?>)</h2>
  <?php if (!$bannery): ?>
    <div class="prazdne">Kolekce nemá bannery.</div>
  <?php else: ?>
  <div class="tabulka-obal"><table>
    <?php foreach ($bannery as $b): ?>
    <tr>
      <td><?= Ui::miniatura($b) ?></td>
      <td><a href="<?= Ui::h(Ui::odkaz('banner', ['id' => $b['id']])) ?>"><?= Ui::h($b['name']) ?></a><br>
        <span class="slabe mala"><?= Ui::h(Bannery::TYPY[$b['type']] ?? $b['type']) ?>, <?= (int)$b['width'] ?>×<?= (int)$b['height'] ?></span></td>
      <td><?= Ui::stav($b['status'], Bannery::STAVY[$b['status']]) ?></td>
      <td><div class="akce">
        <?= Ui::nahledTlacitko($b) ?>
        <?= $ui->tlacitko('Vyjmout', 'vyjmout', ['banner' => $b['id']], 'maly', 'Vyjmout banner „' . $b['name'] . '“ z kolekce? Zůstane jako samostatný banner.') ?>
        <?= $ui->tlacitko('Smazat', 'smazat-banner', ['banner' => $b['id']], 'maly nebezpecne', 'Smazat banner „' . $b['name'] . '“?') ?>
      </div></td>
    </tr>
    <?php endforeach; ?>
  </table></div>
  <?php endif; ?>
</section>
<?php endif; ?>
</div>
<?php if ($s): ?>
<h2>Přidat bannery</h2>
<form method="post" class="formular karta kolekce-pridat">
  <?= $ui->csrf() ?>
  <input type="hidden" name="akce" value="pridat">
  <?= $tabulkaRadku($radky) ?>
  <div><button type="submit" class="hlavni">Přidat do kolekce</button></div>
</form>
<?php endif; ?>
