<?php
declare(strict_types=1);
// TWB Reklamy 0.10: reklama v e-mailu a newsletteru – kód se značkou příjemce, stejný banner při dalším otevření, šířka u responzivní zóny,
// obrázek a proklik na vestavěném serveru, formulář na stránce zóny a nápověda.
require __DIR__ . '/pomocne.php';
require __DIR__ . '/server.php';

use Reklamy\{App, Kody, Vydej, Kontext};

echo "Reklamy: reklama v e-mailu\n";

const UA_MAIL = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Thunderbird/128.0';

test('hodnota n: prázdné a NAHODNE bez zapamatování, e-mail a dlouhé hodnoty jen jako otisk', function () {
    eq('', Vydej::cisloOdkazu([]));
    eq('', Vydej::cisloOdkazu(['n' => ' ']));
    eq('', Vydej::cisloOdkazu(['n' => 'NAHODNE']), 'nenahrazená značka');
    eq('', Vydej::cisloOdkazu(['n' => ['a']]));
    eq('a1b2c3d4e5', Vydej::cisloOdkazu(['n' => 'a1b2c3d4e5']));
    $e = Vydej::cisloOdkazu(['n' => 'jana@example.cz']);
    ok(preg_match('/^h[0-9a-f]{40}$/', $e) === 1 && !str_contains($e, 'jana'), $e);
    eq($e, Vydej::cisloOdkazu(['n' => 'jana@example.cz']), 'stejná hodnota = stejný otisk');
    ok(Vydej::cisloOdkazu(['n' => str_repeat('x', 65)]) !== Vydej::cisloOdkazu(['n' => str_repeat('x', 66)]), 'dlouhé hodnoty se neořezávají na stejnou');
});

test('kód pro e-mail: značka příjemce, rozměr obrázku, šířka u responzivní zóny', function () {
    $app = novaApp(['base_url' => 'https://ads.kazbo.eu']);
    $web = $app->weby()->uloz(['name' => 'Newsletter']);
    $z = $app->zony()->radek($app->zony()->uloz(['site_id' => $web, 'name' => 'E-mail', 'width' => 600, 'height' => 200]));
    $k = new Kody($app);
    $id = $z['id'];
    eq('<a href="https://ads.kazbo.eu/d/klik.php?zona=' . $id . '&amp;n=*|UNIQID|*" target="_blank" rel="sponsored noopener">'
        . '<img src="https://ads.kazbo.eu/d/obr.php?zona=' . $id . '&amp;n=*|UNIQID|*" width="600" height="200" border="0" alt="Reklama" style="display:block;border:0;max-width:100%;height:auto"></a>',
        $k->kod($z, 'odkaz', ['znacka' => ' *|UNIQID|* ']));
    ok(str_contains($k->kod($z, 'odkaz'), 'n=NAHODNE"'), 'bez značky NAHODNE');
    eq('NAHODNE', Kody::znacka(''));
    eq('NAHODNE', Kody::znacka(null));
    eq('{{ contact.ID }}', Kody::znacka('{{ contact.ID }}'), 'mezery uvnitř značky zůstanou');
    eq('xscriptalert(1)/script', Kody::znacka("x\"<script>alert(1)</script>\n&"), 'uvozovky, <>, & a zalomení pryč');
    eq('kazbo-#ORDER_ID#', Kody::znacka('kazbo-#ORDER_ID#'), 'Eshop-rychle: # zůstává');
    eq(100, mb_strlen(Kody::znacka(str_repeat('ž', 150))));
    // responzivní zóna: e-mail neumí změřit místo → sirka v obou adresách, obrázek bez pevného rozměru
    $r = $app->zony()->radek($app->zony()->uloz(['site_id' => $web, 'name' => 'Resp', 'sizes' => '970x250, 800x0, 728x90, 300x250']));
    eq([970, 728, 300], Kody::sirkyEmailu($r), 'prázdný rozměr se nenabízí');
    eq(300, Kody::vychoziSirkaEmailu($r), 'nejširší do 600 px');
    $kod = $k->kod($r, 'odkaz', ['znacka' => 'X']);
    ok(substr_count($kod, '&amp;sirka=300&amp;n=X"') === 2 && !str_contains($kod, 'width='), $kod);
    ok(substr_count($k->kod($r, 'odkaz', ['sirka' => 728]), 'sirka=728&amp;n=NAHODNE"') === 2);
    ok(substr_count($k->kod($r, 'odkaz', ['sirka' => 500]), 'sirka=300&amp;n=NAHODNE"') === 2, 'neplatná šířka → výchozí');
    $siroka = $app->zony()->radek($app->zony()->uloz(['site_id' => $web, 'name' => 'Široká', 'sizes' => '970x250, 728x90']));
    eq(728, Kody::vychoziSirkaEmailu($siroka), 'nic do 600 px → nejužší');
    eq(0, Kody::vychoziSirkaEmailu($z));
});

test('stejné n = stejný banner, dokud ho zóna může zobrazit; jen obrázkové bannery', function () {
    $app = novaApp();
    $web = $app->weby()->uloz(['name' => 'Newsletter']);
    $z = $app->zony()->radek($app->zony()->uloz(['site_id' => $web, 'name' => 'E-mail', 'width' => 300, 'height' => 250]));
    $kid = kampan($app);
    $ids = [];
    foreach (['a', 'b', 'c'] as $n) {
        $m = $app->galerie()->uloz(pngSoubor(300, 250), "$n.png");
        $ids[] = $app->bannery()->uloz(['campaign_id' => $kid, 'type' => 'image', 'name' => $n, 'media_id' => $m['id'], 'target_url' => "https://kazbo.eu/$n"]);
    }
    htmlBanner($app, $kid, 300, 250, ['weight' => 1000]);
    $app->zony()->prirad((int)$z['id'], [$kid], []);
    $d = $app->dorucovani();
    $k = fn() => new Kontext(prohlizec: UA_MAIL);
    $prvni = $d->proOdkaz($z, $k(), 'zprava-1');
    ok(in_array((int)$prvni['id'], $ids, true), 'HTML banner do e-mailu nejde');
    eq([(int)$prvni['id'], $kid], $d->zapamatovany('zprava-1', (int)$z['id']));
    for ($i = 0; $i < 15; $i++) eq((int)$prvni['id'], (int)$d->proOdkaz($z, $k(), 'zprava-1')['id'], 'další otevření zprávy');
    $jine = [];
    for ($i = 0; $i < 30; $i++) $jine[(int)$d->proOdkaz($z, $k(), "jina-$i")['id']] = true;
    ok(count($jine) > 1, 'různí příjemci dostávají různé bannery');
    // banner pozastavený: další otevření dostane jiný a zapamatuje si ho
    $app->db->q("UPDATE banners SET status = 'paused' WHERE id = ?", [(int)$prvni['id']]);
    $novy = $d->proOdkaz($z, $k(), 'zprava-1');
    ok((int)$novy['id'] !== (int)$prvni['id']);
    eq((int)$novy['id'], $d->zapamatovany('zprava-1', (int)$z['id'])[0]);
    // bez n: výběr bez zapamatování
    $pred = (int)$app->db->q('SELECT COUNT(*) FROM view_map')->fetchColumn();
    ok($d->proOdkaz($z, $k(), '') !== null);
    eq($pred, (int)$app->db->q('SELECT COUNT(*) FROM view_map')->fetchColumn());
});

test('responzivní zóna v e-mailu: banner nejvýš tak široký jako zvolená šířka', function () {
    $app = novaApp();
    $web = $app->weby()->uloz(['name' => 'Newsletter']);
    $z = $app->zony()->radek($app->zony()->uloz(['site_id' => $web, 'name' => 'Resp', 'sizes' => '970x250, 728x90, 300x250']));
    $kid = kampan($app);
    foreach ([[970, 250], [728, 90], [300, 250]] as [$w, $h]) {
        $m = $app->galerie()->uloz(pngSoubor($w, $h), "$w.png");
        $app->bannery()->uloz(['campaign_id' => $kid, 'type' => 'image', 'name' => "$w", 'media_id' => $m['id'], 'target_url' => "https://kazbo.eu/$w"]);
    }
    $app->zony()->prirad((int)$z['id'], [$kid], []);
    $d = $app->dorucovani();
    eq(300, (int)$d->proOdkaz($z, new Kontext(prohlizec: UA_MAIL), 'm1', 300)['width']);
    eq(728, (int)$d->proOdkaz($z, new Kontext(prohlizec: UA_MAIL), 'm2', 728)['width']);
    eq(970, (int)$d->proOdkaz($z, new Kontext(prohlizec: UA_MAIL), 'm3')['width'], 'bez šířky jako dřív (prohlížeč počítače = bez omezení)');
});

// ---------- na vestavěném serveru ----------
$s = new TestServer();
register_shutdown_function(fn() => $s->zastav());
$app = new App(KOREN . '/apps/reklamy', ['data_dir' => $s->data . '/data', 'base_url' => $s->url]);
$app->migruj();
$app->nastaveni()->uloz('click_param', '0');
$app->heslo()->nastav('tajneheslo1');
$b = new Prohlizec($s);
$b->ua = UA_MAIL;
$kid = kampan($app, ['name' => 'Newsletter']);
$web = $app->weby()->uloz(['name' => 'Newsletter']);
$zid = $app->zony()->uloz(['site_id' => $web, 'name' => 'V e-mailu', 'width' => 600, 'height' => 200]);
$bannery = [];
foreach (['jedna', 'dva', 'tri'] as $n) {
    $m = $app->galerie()->uloz(pngSoubor(600, 200), "$n.png");
    $bannery[$app->bannery()->uloz(['campaign_id' => $kid, 'type' => 'image', 'name' => $n, 'media_id' => $m['id'], 'target_url' => "https://kazbo.eu/$n"])] = "https://kazbo.eu/$n";
}
$app->zony()->prirad($zid, [$kid], []);
$stat = fn(string $co) => (int)$app->db->q("SELECT COALESCE(SUM($co), 0) FROM stats")->fetchColumn();

test('obrázek a proklik: opakované otevření stejný banner (každé se počítá), e-mail v n jen jako otisk', function () use ($b, $app, $zid, $bannery, $stat) {
    $o = $b->jdi("d/obr.php?zona=$zid&n=abc123");
    eq([200, 'image/png'], [$o['code'], $o['type']]);
    $banner = $app->dorucovani()->zapamatovany('abc123', $zid)[0];
    for ($i = 0; $i < 8; $i++) {
        eq($o['body'], $b->jdi("d/obr.php?zona=$zid&n=abc123")['body']);
        eq($banner, $app->dorucovani()->zapamatovany('abc123', $zid)[0]);
    }
    eq(9, $stat('impressions'), 'každé načtení obrázku je zobrazení');
    $k = $b->jdi("d/klik.php?zona=$zid&n=abc123");
    eq([302, $bannery[$banner]], [$k['code'], $k['location']]);
    eq(1, $stat('clicks'));
    // e-mailová adresa jako n
    $b->jdi("d/obr.php?zona=$zid&n=" . rawurlencode('jana@example.cz'));
    eq(0, (int)$app->db->q("SELECT COUNT(*) FROM view_map WHERE n LIKE '%@%'")->fetchColumn(), 'adresa se neuloží');
    $zap = $app->db->q("SELECT banner_id FROM view_map WHERE n LIKE 'h%'")->fetchColumn();
    eq($bannery[(int)$zap], $b->jdi("d/klik.php?zona=$zid&n=" . rawurlencode('jana@example.cz'))['location']);
    // nenahrazené NAHODNE: obrázek se doručí, nic se nezapamatuje
    eq(200, $b->jdi("d/obr.php?zona=$zid&n=NAHODNE")['code']);
    eq(0, (int)$app->db->q("SELECT COUNT(*) FROM view_map WHERE n = 'NAHODNE'")->fetchColumn());
});

test('stránka zóny: kód pro e-mail se značkou a šířkou, upozornění, nápověda', function () use ($b, $app, $zid, $web) {
    $b->ua = (new Prohlizec($GLOBALS['s']))->ua;
    $b->jdi('index.php');
    $b->jdi('index.php', ['akce' => 'prihlasit', 'heslo' => 'tajneheslo1']);
    $r = $b->jdi("index.php?p=zona&id=$zid");
    ok(str_contains($r['body'], 'E-mail a newsletter (obrázek s odkazem)'));
    ok(str_contains($r['body'], 'n=NAHODNE') && str_contains($r['body'], 'Apple Mail'));
    $r = $b->jdi("index.php?p=zona&id=$zid&znacka=" . rawurlencode('*|UNIQID|*'));
    ok(str_contains($r['body'], '<details class="kod-vlozeni" id="vlozeni-odkaz" open>'), 'po úpravě je e-mail otevřený');
    ok(str_contains($r['body'], 'n=*|UNIQID|*&amp;amp;') || str_contains($r['body'], 'n=*|UNIQID|*'), 'značka v kódu');
    ok(str_contains($r['body'], 'name="znacka" value="*|UNIQID|*"'));
    $resp = $app->zony()->uloz(['site_id' => $web, 'name' => 'Resp', 'sizes' => '970x250, 300x250']);
    $r = $b->jdi("index.php?p=zona&id=$resp&znacka=X&sirka=970");
    ok(str_contains($r['body'], '<option value="970" selected>970 px</option>'), 'výběr šířky');
    ok(str_contains($r['body'], 'sirka=970'));
    $h = $b->jdi('index.php?p=napoveda&s=reklama-v-emailu');
    eq(200, $h['code']);
    ok(str_contains($h['body'], 'Reklama v e-mailu a newsletteru') && str_contains($h['body'], '*|UNIQID|*'));
});

test('nenahrazená značka (0.10.2): nezapamatuje se, proklik podle IP adresy obrázku, upozornění v protokolu', function () use ($b, $app, $zid, $bannery) {
    foreach (['kazbo-odeslano-', 'kazbo-#ORDER_ID#', 'kazbo-%23ORDER_ID%23', '*|UNIQID|*', '{{contact.id}}', '{$id}'] as $n) ok(Vydej::nenahrazeno($n), $n);
    foreach (['kazbo-odeslano-12345', 'a1b2c3', '2026001'] as $n) ok(!Vydej::nenahrazeno($n), $n);
    eq('', Vydej::cisloOdkazu(['n' => 'kazbo-odeslano-']));
    $b->ua = UA_MAIL;
    // starý záznam pod nenahrazenou hodnotou (před opravou ho vytvořil náhled v e-shopu) – nesmí určovat všechna kliknutí
    $jiny = array_keys($bannery)[2];
    $app->db->q("INSERT INTO view_map (n, zone_id, banner_id, campaign_id, at) VALUES ('kazbo-odeslano-', ?, ?, 0, ?)", [$zid, $jiny, time()]);
    foreach ([1, 2, 3, 4, 5, 6] as $i) {
        $b->jdi("d/obr.php?zona=$zid&n=kazbo-odeslano-10$i");
        $videl = $app->dorucovani()->zapamatovany("kazbo-odeslano-10$i", $zid)[0];
        // e-shop nahradil značku jen v obrázku: odkaz má „kazbo-odeslano-“ → banner posledního obrázku z této IP adresy
        eq($bannery[$videl], $b->jdi("d/klik.php?zona=$zid&n=kazbo-odeslano-")['location'], "e-mail $i");
        eq($bannery[$videl], $b->jdi("d/klik.php?zona=$zid&n=kazbo-odeslano-99$i")['location'], "jiná hodnota v odkazu $i");
    }
    eq(0, (int)$app->db->q("SELECT COUNT(*) FROM view_map WHERE n = 'ip'")->fetchColumn());
    ok((int)$app->db->q("SELECT COUNT(*) FROM view_map WHERE n LIKE 'ip%'")->fetchColumn() >= 1, 'záznam podle IP (otisk)');
    eq(0, (int)$app->db->q("SELECT COUNT(*) FROM view_map WHERE n LIKE '%127.0.0.1%'")->fetchColumn(), 'IP adresa se neukládá');
    $log = implode("\n", $app->db->q("SELECT message FROM log WHERE level = 'warn'")->fetchAll(PDO::FETCH_COLUMN));
    ok(str_contains($log, "zóna #$zid (odkaz): značka v adrese nebyla nahrazena (n=kazbo-odeslano-)"), $log);
    ok(str_contains($log, 'proklik s n=kazbo-odeslano-991 nemá záznam z obrázku'), $log);
    // stránka zóny ukáže poslední hodnoty n
    $b->ua = (new Prohlizec($GLOBALS['s']))->ua;
    $r = $b->jdi("index.php?p=zona&id=$zid");
    ok(str_contains($r['body'], 'Poslední otevřené e-maily') && str_contains($r['body'], '<code>kazbo-odeslano-106</code>'));
    ok(!str_contains($r['body'], '<code>ip'), 'záznamy IP se neukazují');
});
