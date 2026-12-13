<?php
declare(strict_types=1);
// TWB Reklamy 0.12: kolekce bannerů – více obrázkových bannerů se shodnými údaji (cílová adresa, alt, stav, váha, zařízení, kampaně), lišících se obrázkem a rozměrem.
require __DIR__ . '/pomocne.php';
require __DIR__ . '/server.php';

use Reklamy\{App, Kolekce, Schema, Chyba};

echo "Reklamy: kolekce bannerů\n";

/** Společné údaje kolekce z formuláře. */
function kolekceForm(array $v = []): array
{
    return $v + ['name' => 'Vánoce', 'target_url' => 'https://kazbo.cz/vanoce', 'target' => '_blank', 'alt' => 'Vánoční sleva', 'status' => 'active', 'weight' => 2,
        'zarizeni' => ['', 'pocitac', 'tablet', 'mobil'], 'note' => 'Prosinec'];
}

test('vytvoření: obrázky z galerie i z adresy, společné údaje, názvy podle rozměru, kampaně', function () {
    $app = novaApp();
    $a = kampan($app, ['name' => 'Advent']);
    $l = kampan($app, ['name' => 'Léto']);
    $m1 = $app->galerie()->uloz(pngSoubor(300, 250), 'ctverec.png');
    $m2 = $app->galerie()->uloz(pngSoubor(728, 90), 'pruh.png');
    $polozky = Kolekce::polozkyZFormulare([
        ['media_id' => $m1['id'], 'image_url' => '', 'width' => '', 'height' => ''],
        ['media_id' => '', 'image_url' => '', 'width' => '', 'height' => ''],   // prázdný řádek se přeskočí
        ['media_id' => $m2['id']],
        ['image_url' => 'https://cdn.example.com/velky.png', 'width' => '300', 'height' => '600'],
    ]);
    eq([1, 3, 4], array_column($polozky, 'radek'));
    eq(['image', 'image', 'external'], array_column($polozky, 'type'));
    $id = $app->kolekce()->vytvor(kolekceForm(['kampane' => ['0', $a, $l]]), $polozky);
    $bannery = $app->kolekce()->bannery($id);
    eq(['Vánoce 300×600', 'Vánoce 300×250', 'Vánoce 728×90'], array_column($bannery, 'name'), 'seřazené podle plochy');
    foreach ($bannery as $b) {
        eq($id, (int)$b['set_id']);
        eq('https://kazbo.cz/vanoce', $b['target_url']);
        eq('Vánoční sleva', $b['alt']);
        eq(2, (int)$b['weight']);
        eq(null, $b['devices'], 'všechna zařízení = NULL');
        eq('Prosinec', $b['note']);
        eq([$a, $l], array_column($b['kampane'], 'id'));
    }
    eq('https://cdn.example.com/velky.png', $bannery[0]['image_url']);
    eq((int)$m1['id'], (int)$bannery[1]['media_id']);
    eq([], $app->kolekce()->rozdily($id));
    $s = $app->kolekce()->seznam();
    eq(3, $s[0]['pocet']);
    eq(['Advent', 'Léto'], array_column($s[0]['kampane'], 'name'));
    eq([$id], array_map(fn($r) => (int)$r['id'], $app->kolekce()->seznam($l)));
    eq([], $app->kolekce()->seznam(kampan($app)));
    // zóna celé kampaně vezme banner svého rozměru
    $web = $app->weby()->uloz(['name' => 'Kazbo']);
    $z = $app->zony()->uloz(['site_id' => $web, 'name' => 'Pruh', 'width' => 728, 'height' => 90]);
    $app->zony()->nastavZonyKampane($a, [$z]);
    eq(['Vánoce 728×90'], array_column($app->zony()->bannery($z), 'name'));
});

test('vytvoření: chyby v řádcích, bez kampaně, bez bannerů – nic nevznikne', function () {
    $app = novaApp();
    $a = kampan($app);
    $m = $app->galerie()->uloz(pngSoubor(300, 250), 'a.png');
    throws(fn() => Kolekce::polozkyZFormulare([['media_id' => $m['id'], 'image_url' => 'https://x.cz/a.png']]), 'Řádek 1: vyberte buď obrázek z galerie');
    throws(fn() => Kolekce::polozkyZFormulare([[], ['width' => '300']]), 'Řádek 2: vyberte obrázek');
    throws(fn() => $app->kolekce()->vytvor(kolekceForm(['kampane' => [$a]]), []), 'aspoň jeden banner');
    throws(fn() => $app->kolekce()->vytvor(kolekceForm(['kampane' => ['0']]), Kolekce::polozkyZFormulare([['media_id' => $m['id']]])), 'Vyberte aspoň jednu kampaň');
    throws(fn() => $app->kolekce()->vytvor(kolekceForm(['kampane' => [$a], 'target_url' => 'kazbo']), Kolekce::polozkyZFormulare([['media_id' => $m['id']]])), 'Cílová adresa');
    // druhý řádek bez rozměru: chyba s číslem řádku, první banner se nevytvoří (transakce)
    $e = throws(fn() => $app->kolekce()->vytvor(kolekceForm(['kampane' => [$a]]), Kolekce::polozkyZFormulare([['media_id' => $m['id']], ['image_url' => 'https://x.cz/b.png']])));
    ok(str_starts_with($e, 'Řádek 2: '), $e);
    eq(0, (int)$app->db->q('SELECT COUNT(*) FROM banners')->fetchColumn());
    eq(0, (int)$app->db->q('SELECT COUNT(*) FROM banner_sets')->fetchColumn());
    $hodne = array_fill(0, Kolekce::MAX_POLOZEK + 1, ['image_url' => 'https://x.cz/b.png', 'width' => 1, 'height' => 1]);
    throws(fn() => Kolekce::polozkyZFormulare($hodne), 'nejvýš');
});

test('úprava: společné údaje a kampaně pro všechny bannery, přejmenování, rozdíly, přidání, vyjmutí, smazání', function () {
    $app = novaApp();
    $a = kampan($app, ['name' => 'Advent']);
    $l = kampan($app, ['name' => 'Léto']);
    $id = $app->kolekce()->vytvor(kolekceForm(['kampane' => [$a]]), Kolekce::polozkyZFormulare([
        ['image_url' => 'https://x.cz/a.png', 'width' => 300, 'height' => 250], ['image_url' => 'https://x.cz/b.png', 'width' => 728, 'height' => 90]]));
    [$b1, $b2] = array_map(fn($b) => (int)$b['id'], $app->kolekce()->bannery($id));
    // jednotlivá úprava jednoho banneru: přejmenovat a jiný odkaz
    $app->db->q("UPDATE banners SET name = 'Vlastní', target_url = 'https://jinde.cz' WHERE id = ?", [$b2]);
    $app->bannery()->pridejDoKampane($b2, $l);
    eq(['cílová adresa', 'kampaně'], $app->kolekce()->rozdily($id));
    $app->kolekce()->uloz($id, kolekceForm(['name' => 'Zima', 'target_url' => 'https://kazbo.cz/zima', 'alt' => '', 'status' => 'paused', 'weight' => 5,
        'zarizeni' => ['', 'mobil'], 'note' => '', 'kampane' => [$l]]));
    $bannery = $app->kolekce()->bannery($id);
    eq(['Zima 300×250', 'Vlastní'], array_column($bannery, 'name'), 'přejmenují se jen bannery pojmenované podle kolekce');
    foreach ($bannery as $b) {
        eq('https://kazbo.cz/zima', $b['target_url']);
        eq(null, $b['alt']);
        eq('paused', $b['status']);
        eq(5, (int)$b['weight']);
        eq('mobil', $b['devices']);
        eq([$l], array_column($b['kampane'], 'id'));
    }
    eq([], $app->kolekce()->rozdily($id));
    eq('Zima', $app->kolekce()->radek($id)['name']);
    // obrázek a rozměr kolekce nemění
    eq('https://x.cz/a.png', $app->bannery()->radek($b1)['image_url']);

    $nove = $app->kolekce()->pridej($id, Kolekce::polozkyZFormulare([['image_url' => 'https://x.cz/c.png', 'width' => 160, 'height' => 600]]));
    $c = $app->bannery()->radek($nove[0]);
    eq(['Zima 160×600', 'https://kazbo.cz/zima', 'paused', 'mobil', [$l]], [$c['name'], $c['target_url'], $c['status'], $c['devices'], array_column($c['kampane'], 'id')]);

    $app->kolekce()->vyjmi($id, $b2);
    eq(null, $app->bannery()->radek($b2)['set_id']);
    throws(fn() => $app->kolekce()->vyjmi($id, $b2), 'v této kolekci není');
    // kopie banneru zůstává v kolekci
    $kopie = $app->bannery()->duplikuj($b1);
    eq($id, (int)$app->bannery()->radek($kopie)['set_id']);

    $app->kolekce()->smaz($id, false);
    throws(fn() => $app->kolekce()->radek($id), 'nenalezena');
    eq(null, $app->bannery()->radek($b1)['set_id'], 'bannery zůstanou samostatné');
    $id2 = $app->kolekce()->vytvor(kolekceForm(['kampane' => [$a]]), Kolekce::polozkyZFormulare([['image_url' => 'https://x.cz/a.png', 'width' => 1, 'height' => 1]]));
    $bid = (int)$app->kolekce()->bannery($id2)[0]['id'];
    $app->kolekce()->smaz($id2, true);
    eq(false, $app->db->q('SELECT id FROM banners WHERE id = ?', [$bid])->fetch(), 'smazání i s bannery');
});

test('schéma 7: převod je opakovatelný, kolekce je v zálohách', function () {
    $app = novaApp();
    eq(7, Schema::verze());
    eq('7', (string)$app->nastaveni()->dej('schema_version'));
    $db = $app->db;
    $db->q("UPDATE module_versions SET version = 6 WHERE module = 'reklamy'");
    ok($app->migruj());
    eq(false, $app->migruj());
    ok(in_array('banner_sets', App::TABULKY, true));
    ok(array_search('banner_sets', App::TABULKY, true) < array_search('banners', App::TABULKY, true), 'kolekce se obnovuje před bannery');
});

test('záloha s kolekcí se obnoví', function () {
    $app = novaApp();
    $a = kampan($app);
    $id = $app->kolekce()->vytvor(kolekceForm(['kampane' => [$a]]), Kolekce::polozkyZFormulare([['image_url' => 'https://x.cz/a.png', 'width' => 300, 'height' => 250]]));
    $app->nastaveni()->uloz('backup_password', 'heslo-zaloh-123');
    $z = $app->zalohy()->vytvor('rucni');
    $app->kolekce()->smaz($id, true);
    $app->zalohy()->obnov($app->zalohy()->cesta($z['name']), 'heslo-zaloh-123');
    eq('Vánoce', $app->kolekce()->radek($id)['name']);
    eq(['Vánoce 300×250'], array_column($app->kolekce()->bannery($id), 'name'));
});

// ---------- web ----------
$s = new TestServer();
register_shutdown_function(fn() => $s->zastav());
$app = new App(KOREN . '/apps/reklamy', ['data_dir' => $s->data . '/data', 'base_url' => $s->url]);
$app->migruj();
$app->heslo()->nastav('tajneheslo1');
$br = new Prohlizec($s);
$br->jdi('index.php');
$br->jdi('index.php', ['akce' => 'prihlasit', 'heslo' => 'tajneheslo1']);
$adv = kampan($app, ['name' => 'Advent']);

test('web: nová kolekce z kampaně, úprava, přidání a smazání', function () use ($br, $app, $adv) {
    $m = $app->galerie()->uloz(pngSoubor(300, 250), 'ctverec.png');
    $r = $br->jdi("index.php?p=kampan&id=$adv");
    ok(str_contains($r['body'], 'href="index.php?p=kolekce&amp;kampan=' . $adv . '"'), 'tlačítko v kampani');
    $r = $br->jdi("index.php?p=kolekce&kampan=$adv");
    eq(200, $r['code']);
    ok(str_contains($r['body'], 'name="kampane[]" value="' . $adv . '" checked'), 'kampaň předvybraná');
    eq(4, substr_count($r['body'], 'class="kolekce-radek"'), 'tři řádky a šablona');
    ok(str_contains($r['body'], 'name="polozky[__I__][media_id]"'));
    ok(str_contains($r['body'], 'data-w="300" data-h="250"'));
    // chyba v řádku: formulář se vrátí vyplněný
    $pole = kolekceForm(['akce' => 'ulozit', 'kampane' => [0, $adv]]);
    $r = $br->jdi("index.php?p=kolekce&kampan=$adv", $pole + ['polozky' => [['media_id' => $m['id']], ['image_url' => 'https://x.cz/b.png']]]);
    ok(str_contains($r['body'], 'Řádek 2: Vyplňte šířku a výšku'), 'chyba řádku');
    ok(str_contains($r['body'], 'value="https://x.cz/b.png"'), 'řádek zůstane vyplněný');
    $r = $br->odesli("index.php?p=kolekce&kampan=$adv", $pole + ['polozky' => [['media_id' => $m['id']], ['image_url' => 'https://x.cz/b.png', 'width' => 728, 'height' => 90], []]]);
    $id = (int)$app->db->q('SELECT id FROM banner_sets')->fetchColumn();
    ok($id > 0);
    eq("index.php?p=kolekce&id=$id", $r['presmerovano']);
    ok(str_contains($r['body'], 'Kolekce vytvořena.') && str_contains($r['body'], 'Bannery kolekce (2)'));
    ok(str_contains($r['body'], 'Vánoce 728×90'));
    // stránka kampaně a seznam bannerů ukazují kolekci
    $r = $br->jdi("index.php?p=kampan&id=$adv");
    ok(str_contains($r['body'], 'Kolekce: <a href="index.php?p=kolekce&amp;id=' . $id . '&amp;kampan=' . $adv . '">Vánoce</a>'));
    $r = $br->jdi('index.php?p=bannery');
    ok(str_contains($r['body'], 'Kolekce bannerů') && str_contains($r['body'], 'href="index.php?p=kolekce&amp;id=' . $id . '">Vánoce</a>'));
    ok(str_contains($r['body'], 'name="p" value="kolekce"'), 'nová kolekce ze stránky Bannery');
    $r = $br->jdi("index.php?p=kolekce&kampan=$adv&typ=image&odkud=bannery&p=kolekce");
    ok(str_contains($r['body'], 'Zpět na bannery'));
    // úprava banneru ukazuje, že je v kolekci
    $bid = (int)$app->kolekce()->bannery($id)[0]['id'];
    $r = $br->jdi("index.php?p=banner&id=$bid");
    ok(str_contains($r['body'], 'Banner je v kolekci <a href="index.php?p=kolekce&amp;id=' . $id . '">Vánoce</a>'));
    // jednotlivá změna → upozornění na rozdíl, uložení kolekce sjednotí
    $app->db->q("UPDATE banners SET target_url = 'https://jinde.cz' WHERE id = ?", [$bid]);
    $r = $br->jdi("index.php?p=kolekce&id=$id");
    ok(str_contains($r['body'], 'liší se od kolekce: cílová adresa'));
    $r = $br->odesli("index.php?p=kolekce&id=$id", kolekceForm(['akce' => 'ulozit', 'kampane' => [0, $adv], 'target_url' => 'https://kazbo.cz/novy']));
    ok(str_contains($r['body'], 'Kolekce uložena.') && !str_contains($r['body'], 'liší se od kolekce'));
    eq(['https://kazbo.cz/novy'], array_values(array_unique(array_column($app->kolekce()->bannery($id), 'target_url'))));
    // přidání
    $r = $br->odesli("index.php?p=kolekce&id=$id", ['akce' => 'pridat', 'polozky' => [['image_url' => 'https://x.cz/c.png', 'width' => 160, 'height' => 600]]]);
    ok(str_contains($r['body'], 'Přidáno bannerů: 1.') && str_contains($r['body'], 'Bannery kolekce (3)'));
    $r = $br->jdi("index.php?p=kolekce&id=$id", ['akce' => 'pridat', 'polozky' => [[]]]);
    ok(str_contains($r['body'], 'Vyplňte aspoň jeden řádek'));
    // vyjmutí a smazání banneru
    $r = $br->odesli("index.php?p=kolekce&id=$id", ['akce' => 'vyjmout', 'banner' => $bid]);
    ok(str_contains($r['body'], 'Bannery kolekce (2)'));
    $dalsi = (int)$app->kolekce()->bannery($id)[0]['id'];
    $r = $br->odesli("index.php?p=kolekce&id=$id", ['akce' => 'smazat-banner', 'banner' => $bid]);
    ok(str_contains($r['body'], 'Banner v této kolekci není'));
    $r = $br->odesli("index.php?p=kolekce&id=$id", ['akce' => 'smazat-banner', 'banner' => $dalsi]);
    ok(str_contains($r['body'], 'Bannery kolekce (1)'));
    $r = $br->odesli("index.php?p=kolekce&id=$id", ['akce' => 'smazat-vse']);
    ok(str_contains($r['body'], 'Kolekce i její bannery smazány.'));
    eq(0, (int)$app->db->q('SELECT COUNT(*) FROM banner_sets')->fetchColumn());
    eq(1, (int)$app->db->q('SELECT COUNT(*) FROM banners')->fetchColumn(), 'zůstal jen vyjmutý banner');
    $r = $br->jdi("index.php?p=kolekce&id=$id");
    eq(404, $r['code']);
});

$node = trim((string)shell_exec('command -v node'));
$pw = $node !== '' && trim((string)shell_exec('node -e "require(\'playwright\'); console.log(1)" 2>/dev/null')) === '1';
test('web: řádky v prohlížeči – galerie doplní rozměr, běžný rozměr, + Další řádek', function () use ($pw, $s, $br, $app, $adv) {
    if (!$pw) { echo "      (přeskočeno: chybí node nebo playwright)\n"; return; }
    $app->galerie()->uloz(pngSoubor(970, 250), 'billboard.png');
    $cookies = [];
    foreach (file($br->jar()) ?: [] as $l) {
        $c = explode("\t", trim(preg_replace('/^#HttpOnly_/', '', $l)));
        if (count($c) === 7 && !str_starts_with($l, '# ')) $cookies[] = ['name' => $c[5], 'value' => $c[6], 'domain' => '127.0.0.1', 'path' => $c[2]];
    }
    $skript = docasna('pw') . '.js';
    $cookiesJs = json_encode($cookies);
    $url = $s->url;
    file_put_contents($skript, <<<JS
const { chromium } = require('playwright');
(async () => {
  const b = await chromium.launch();
  const v = { chyby: [] };
  const ctx = await b.newContext();
  await ctx.addCookies($cookiesJs);
  const p = await ctx.newPage();
  p.on('pageerror', e => v.chyby.push(e.message));
  await p.goto('$url/index.php?p=kolekce&kampan=$adv');
  await p.selectOption('select[name="polozky[0][media_id]"]', { label: 'billboard.png (970×250)' });
  v.w = await p.inputValue('input[name="polozky[0][width]"]');
  v.h = await p.inputValue('input[name="polozky[0][height]"]');
  await p.selectOption('form > fieldset tr.kolekce-radek:nth-child(2) select[data-kolekce-rozmer]', '728x90');
  v.w2 = await p.inputValue('input[name="polozky[1][width]"]');
  await p.click('[data-kolekce-pridat]');
  v.radku = await p.locator('table.kolekce-polozky tbody tr').count();
  v.novy = await p.locator('input[name="polozky[3][image_url]"]').count();
  await p.fill('input[name="polozky[3][image_url]"]', 'https://x.cz/m.png');
  await p.selectOption('tr.kolekce-radek:nth-child(4) select[data-kolekce-rozmer]', '320x50');
  await p.fill('#f-name', 'Mobil');
  await p.click('button.hlavni');
  await p.waitForLoadState();
  v.text = await p.textContent('main');
  console.log(JSON.stringify(v));
  await b.close();
})().catch(e => { console.log(JSON.stringify({ chyba: String(e) })); process.exit(1); });
JS);
    $out = (string)shell_exec('node ' . escapeshellarg($skript) . ' 2>&1');
    $v = json_decode(trim((string)strrchr("\n" . trim($out), "\n")), true);
    ok(is_array($v) && !isset($v['chyba']), $out);
    eq(['970', '250', '728', 4, 1, []], [$v['w'], $v['h'], $v['w2'], $v['radku'], $v['novy'], $v['chyby']]);
    ok(str_contains($v['text'], 'Řádek 2: Vyberte obrázek') || str_contains($v['text'], 'Řádek 2: vyberte obrázek'), 'řádek jen s rozměrem je chyba: ' . mb_substr($v['text'], 0, 300));
});
