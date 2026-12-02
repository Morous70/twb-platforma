<?php
declare(strict_types=1);
// TWB Reklamy 0.11: provázání bannerů, kampaní a zón (zóny v úpravě banneru, zóny banneru a celé kampaně na stránce kampaně),
// miniatura s náhledem v řádku a kód pro e-mail bez atributu height u zóny bez pevné výšky.
require __DIR__ . '/pomocne.php';
require __DIR__ . '/server.php';

use Reklamy\{App, Kody};

echo "Reklamy: provázání bannerů, kampaní a zón\n";

test('Zony: přímé zóny banneru a zóny kampaně (nahrazení, rozměr, protokol)', function () {
    $app = novaApp();
    $web = $app->weby()->uloz(['name' => 'Kazbo']);
    $ctverec = $app->zony()->uloz(['site_id' => $web, 'name' => 'Čtverec', 'width' => 300, 'height' => 250]);
    $pruh = $app->zony()->uloz(['site_id' => $web, 'name' => 'Pruh', 'width' => 728, 'height' => 90]);
    $volna = $app->zony()->uloz(['site_id' => $web, 'name' => 'Volná']);
    $k = kampan($app, ['name' => 'Advent']);
    $b = htmlBanner($app, $k, 300, 250, ['name' => 'Čtverec A']);

    eq([], $app->zony()->primoBanneru($b));
    eq(['Kazbo / Pruh (728×90)'], $app->zony()->nastavZonyBanneru($b, [$ctverec, $pruh, $volna, '0', $ctverec]), 'nesedící zóna se přeskočí a vrátí');
    eq([$ctverec, $volna], $app->zony()->primoBanneru($b));
    eq([$b], $app->zony()->prirazeni($ctverec)['bannery'], 'stejná tabulka jako přiřazení na stránce zóny');
    eq([], $app->zony()->nastavZonyBanneru($b, [$volna]));
    eq([$volna], $app->zony()->primoBanneru($b), 'nahradí dosavadní');
    eq([], $app->zony()->nastavZonyBanneru($b, []));
    eq([], $app->zony()->primoBanneru($b));
    try { $app->zony()->nastavZonyBanneru($b, [999]); ok(false, 'neexistující zóna'); } catch (Reklamy\Chyba $e) { ok(str_contains($e->getMessage(), 'Zóna nenalezena')); }

    // zóny kampaně: přiřazení banneru přímo se nemění
    $app->zony()->nastavZonyBanneru($b, [$volna]);
    $app->zony()->nastavZonyKampane($k, [$pruh, $ctverec]);
    eq([$ctverec, $pruh], $app->zony()->zonyKampane($k));
    eq([$k], $app->zony()->prirazeni($pruh)['kampane']);
    eq([$volna], $app->zony()->primoBanneru($b));
    eq([$b], array_column($app->zony()->bannery($ctverec), 'id'), 'zóna s kampaní zobrazí banner kampaně');
    eq([], $app->zony()->bannery($pruh), 'jen bannery rozměru zóny');
    $app->zony()->nastavZonyKampane($k, [$pruh]);
    eq([$pruh], $app->zony()->zonyKampane($k));
    $app->zony()->nastavZonyKampane($k, []);
    eq([], $app->zony()->zonyKampane($k));
    $log = implode("\n", array_column($app->db->q('SELECT message FROM log ORDER BY id')->fetchAll(), 'message'));
    ok(str_contains($log, "Banner Čtverec A: zóny #$ctverec, #$volna") && str_contains($log, "Kampaň Advent: zóny #$ctverec, #$pruh") && str_contains($log, 'Kampaň Advent: zóny žádné'), $log);
});

test('e-mail: zóna bez pevné výšky nemá v kódu height (Outlook pro Windows by banner zdeformoval)', function () {
    $app = novaApp(['base_url' => 'https://ads.kazbo.eu']);
    $web = $app->weby()->uloz(['name' => 'Newsletter']);
    $k = new Kody($app);
    $kid = kampan($app);
    $volna = $app->zony()->radek($app->zony()->uloz(['site_id' => $web, 'name' => 'Libovolná']));
    htmlBanner($app, $kid, 600, 248);
    htmlBanner($app, $kid, 600, 200);
    $app->zony()->nastavZonyKampane($kid, [(int)$volna['id']]);
    $kod = $k->kod($volna, 'odkaz', ['znacka' => 'X']);
    ok(str_contains($kod, '&amp;n=X" width="600" border="0"') && !str_contains($kod, 'height="'), 'jen šířka nejširšího banneru: ' . $kod);
    ok(str_contains($kod, 'style="display:block;border:0;max-width:100%;height:auto"'));
    $sirka = $app->zony()->radek($app->zony()->uloz(['site_id' => $web, 'name' => 'Jen šířka', 'width' => 600]));
    ok(str_contains($k->kod($sirka, 'odkaz'), ' width="600" border="0"') && !str_contains($k->kod($sirka, 'odkaz'), 'height="'));
    $pevna = $app->zony()->radek($app->zony()->uloz(['site_id' => $web, 'name' => 'Pevná', 'width' => 600, 'height' => 200]));
    ok(str_contains($k->kod($pevna, 'odkaz'), ' width="600" height="200" border="0"'), 'pevná výška zůstává');
    $vyska = $app->zony()->radek($app->zony()->uloz(['site_id' => $web, 'name' => 'Jen výška', 'height' => 90]));
    ok(str_contains($k->kod($vyska, 'odkaz'), '" height="90" border="0"') && !str_contains($k->kod($vyska, 'odkaz'), 'width="'));
    ok(str_contains($k->kod($volna, 'iframe'), 'width="600" height="248"'), 'rám dál potřebuje oba rozměry');
});

$s = new TestServer();
register_shutdown_function(fn() => $s->zastav());
$app = new App(KOREN . '/apps/reklamy', ['data_dir' => $s->data . '/data', 'base_url' => $s->url]);
$app->migruj();
$app->heslo()->nastav('tajneheslo1');
$b = new Prohlizec($s);
$b->jdi('index.php');
$b->jdi('index.php', ['akce' => 'prihlasit', 'heslo' => 'tajneheslo1']);
$web = $app->weby()->uloz(['name' => 'Kazbo']);
$ctverec = $app->zony()->uloz(['site_id' => $web, 'name' => 'Čtverec', 'width' => 300, 'height' => 250]);
$pruh = $app->zony()->uloz(['site_id' => $web, 'name' => 'Pruh', 'width' => 728, 'height' => 90]);
$advent = kampan($app, ['name' => 'Advent']);
$leto = kampan($app, ['name' => 'Léto']);
$banner = htmlBanner($app, $advent, 300, 250, ['name' => 'Čtverec A']);

test('úprava banneru: zaškrtnout zóny, nesedící zóna je vypnutá, zóna přes kampaň je popsaná', function () use ($b, $app, $banner, $ctverec, $pruh, $advent) {
    $app->zony()->nastavZonyKampane($advent, [$ctverec]);
    $r = $b->jdi("index.php?p=banner&id=$banner");
    ok(str_contains($r['body'], '<legend>Zóny</legend>'));
    ok(str_contains($r['body'], 'name="zony[]" value="' . $ctverec . '">'), 'sedící zóna jde zaškrtnout');
    ok(str_contains($r['body'], 'name="zony[]" value="' . $pruh . '" disabled>'), 'nesedící je vypnutá');
    ok(str_contains($r['body'], '300×250 · přes kampaň Advent'), 'zóna s celou kampaní');
    ok(str_contains($r['body'], '728×90 · nesedí rozměr'));
    $pole = ['akce' => 'ulozit', 'name' => 'Čtverec A', 'width' => 300, 'height' => 250, 'html' => '<p>x</p>', 'target' => '_blank', 'status' => 'active', 'weight' => 1, 'kampane' => [0, $advent]];
    $r = $b->jdi("index.php?p=banner&id=$banner", $pole + ['zony' => [0, $ctverec, $pruh]]);
    eq(303, $r['code']);
    eq([$ctverec], $app->zony()->primoBanneru($banner));
    $r = $b->jdi("index.php?p=banner&id=$banner");
    ok(str_contains($r['body'], 'Banner rozměrem nesedí do zón, proto do nich nebyl přiřazen: Kazbo / Pruh (728×90).'), 'upozornění na přeskočenou zónu');
    ok(str_contains($r['body'], 'name="zony[]" value="' . $ctverec . '" checked>'));
    $b->jdi("index.php?p=banner&id=$banner", $pole + ['zony' => [0]]);
    eq([], $app->zony()->primoBanneru($banner), 'nic nezaškrtnuto = žádná přímá zóna');
    // změna rozměru: zóna, která už nesedí, se odebere (dosavadní chování), nová se přiřadí
    $app->zony()->nastavZonyBanneru($banner, [$ctverec]);
    $b->jdi("index.php?p=banner&id=$banner", ['width' => 728, 'height' => 90, 'zony' => [0, $ctverec, $pruh]] + $pole);
    eq([$pruh], $app->zony()->primoBanneru($banner));
    $b->jdi("index.php?p=banner&id=$banner", $pole + ['zony' => [0]]);
    // nový banner v kampani: zóny se nastaví hned při vytvoření
    $r = $b->jdi("index.php?p=banner&kampan=$advent&typ=html", ['akce' => 'ulozit', 'name' => 'Nový', 'width' => 300, 'height' => 250, 'html' => '<p>n</p>',
        'target' => '_blank', 'status' => 'active', 'weight' => 1, 'kampane' => [0, $advent], 'zony' => [0, $ctverec]]);
    eq(303, $r['code']);
    $novy = (int)$app->db->q("SELECT id FROM banners WHERE name = 'Nový'")->fetchColumn();
    eq([$ctverec], $app->zony()->primoBanneru($novy));
    $app->bannery()->smaz($novy);
    $app->zony()->nastavZonyKampane($advent, []);
});

test('kampaň: zóny banneru v řádku a zóny celé kampaně', function () use ($b, $app, $banner, $ctverec, $pruh, $advent, $leto) {
    $r = $b->jdi("index.php?p=kampan&id=$advent");
    ok(str_contains($r['body'], '<summary>Zóny banneru</summary>'));
    ok(str_contains($r['body'], 'name="akce" value="banner-zony"><input type="hidden" name="banner" value="' . $banner . '">'));
    ok(!str_contains($r['body'], 'name="zony[]" value="' . $pruh . '">' . "\n" . '                Kazbo / Pruh'), 'v řádku banneru jen zóny jeho rozměru');
    $b->odesli("index.php?p=kampan&id=$advent", ['akce' => 'banner-zony', 'banner' => $banner, 'zony' => [0, $ctverec]]);
    eq([$ctverec], $app->zony()->primoBanneru($banner));
    $r = $b->jdi("index.php?p=kampan&id=$advent");
    ok(str_contains($r['body'], '<summary>Zóny banneru (1)</summary>'));
    $r = $b->odesli("index.php?p=kampan&id=$leto", ['akce' => 'banner-zony', 'banner' => $banner, 'zony' => [0]]);
    ok(str_contains($r['body'], 'Banner v této kampani není.'));
    eq([$ctverec], $app->zony()->primoBanneru($banner), 'cizí kampaň banner nezmění');
    // celá kampaň
    ok(str_contains($r['body'], 'name="akce" value="zony"'));
    $b->odesli("index.php?p=kampan&id=$advent", ['akce' => 'zony', 'zony' => [0, $ctverec, $pruh]]);
    eq([$ctverec, $pruh], $app->zony()->zonyKampane($advent));
    $r = $b->jdi("index.php?p=kampan&id=$advent");
    ok(str_contains($r['body'], '300×250 · bannerů kampaně: 1') && str_contains($r['body'], '728×90 · žádný banner kampaně nesedí'), 'počet bannerů, které zóna vezme');
    ok(str_contains($r['body'], '<span>Kazbo / Čtverec <span class="slabe">· celá kampaň</span></span>'));
    $b->odesli("index.php?p=kampan&id=$advent", ['akce' => 'zony', 'zony' => [0]]);
    eq([], $app->zony()->zonyKampane($advent));
});

test('miniatura v řádku otevře náhled (bannery, kampaň, zóna)', function () use ($b, $app, $banner, $ctverec, $advent) {
    $m = $app->galerie()->uloz(pngSoubor(300, 250), 'ctverec.png');
    $obr = $app->bannery()->uloz(['campaign_id' => $advent, 'type' => 'image', 'name' => 'Obrázek', 'media_id' => $m['id']]);
    $app->zony()->nastavZonyKampane($advent, [$ctverec]);
    foreach (['index.php?p=bannery', "index.php?p=kampan&id=$advent", "index.php?p=zona&id=$ctverec"] as $u) {
        $r = $b->jdi($u);
        ok(str_contains($r['body'], '<button type="button" class="miniatura-tlacitko" data-nahled="obrazek" data-src="media.php?id=' . $m['id'] . '" data-w="300" data-h="250" data-nazev="Obrázek"'), "obrázek: $u");
        ok(str_contains($r['body'], '<img class="miniatura" src="media.php?id=' . $m['id'] . '" alt=""></button>'), $u);
        ok(str_contains($r['body'], 'class="miniatura-tlacitko" data-nahled="ram" data-src="nahled.php?id=' . $banner . '"'), "HTML banner bez obrázku: $u");
        eq(4, substr_count($r['body'], 'data-nahled='), "miniatura i oko u obou bannerů: $u");
    }
});

test('0.11.1: nový banner ze stránky Bannery (výběr kampaně a druhu, zpět na Bannery)', function () use ($b, $app, $advent, $leto) {
    $app->kampane()->nastavStav($leto, 'paused');
    $r = $b->jdi('index.php?p=bannery');
    ok(str_contains($r['body'], '<h2 style="margin:0">Nový banner</h2>'));
    ok(str_contains($r['body'], '<input type="hidden" name="p" value="banner"><input type="hidden" name="odkud" value="bannery">'));
    ok(str_contains($r['body'], '<option value="' . $advent . '">Advent</option>') && str_contains($r['body'], '<option value="' . $leto . '">Léto (pozastavená)</option>'));
    ok(str_contains($r['body'], '<option value="html5">'), 'všechny druhy');
    $r = $b->jdi("index.php?p=banner&odkud=bannery&kampan=$advent&typ=html");
    eq(200, $r['code']);
    ok(str_contains($r['body'], 'Kampaň: <a href="index.php?p=kampan&amp;id=' . $advent . '">Advent</a>'));
    ok(str_contains($r['body'], '<a href="index.php?p=bannery">Zpět na bannery</a>'));
    $r = $b->jdi("index.php?p=banner&odkud=bannery&kampan=$advent&typ=slide");
    ok(str_contains($r['body'], 'action="slide.php"') && str_contains($r['body'], '<a href="index.php?p=bannery">Zpět na bannery</a>'), 'slide: rozměr plátna');
    $r = $b->jdi("index.php?p=banner&odkud=bannery&kampan=$advent&typ=html", ['akce' => 'ulozit', 'name' => 'Ze seznamu', 'width' => 300, 'height' => 250, 'html' => '<p>s</p>',
        'target' => '_blank', 'status' => 'active', 'weight' => 1, 'kampane' => [0, $advent], 'zony' => [0]]);
    eq(303, $r['code']);
    $id = (int)$app->db->q("SELECT id FROM banners WHERE name = 'Ze seznamu'")->fetchColumn();
    eq([$advent], $app->bannery()->kampane($id));
});

test('0.11.1: bez kampaně formulář nabídne založení kampaně', function () use ($b, $app) {
    $app->db->q("UPDATE campaigns SET status = 'archived'");
    $r = $b->jdi('index.php?p=bannery');
    ok(str_contains($r['body'], 'nejdřív <a href="index.php?p=kampan">založte kampaň</a>'), 'jen archivované kampaně');
    $app->db->q("UPDATE campaigns SET status = 'active'");
});
