<?php
declare(strict_types=1);
// TWB Media galerie 0.8.17: Matomo podle adresy serveru a ID webu (přísné CSP s povoleným serverem) a vlastní skripty na čtyřech místech stránky.
require __DIR__ . '/pomocne.php';
require __DIR__ . '/server.php';

use MediaGalerie\{App, Web};

echo "Media galerie: 0.8.17\n";

test('Matomo: sjednocení adresy serveru, kontrola ID, obojí nebo nic', function () {
    eq('https://matomo.example.cz/', Web::matomoAdresa('matomo.example.cz'));
    eq('https://example.cz/stats/', Web::matomoAdresa('https://Example.cz/stats/matomo.php'));
    eq('https://example.cz:8443/', Web::matomoAdresa('//example.cz:8443/index.php'));
    eq('https://example.cz/a/b/', Web::matomoAdresa(' https://example.cz/a/b '));
    eq('', Web::matomoAdresa('  '));
    foreach (['http://example.cz/', 'https://example.cz/?x=1', 'https://example.cz/#a', 'javascript:alert(1)', 'https://u:p@example.cz/', 'https://exa mple.cz/', 'https://example.cz/"onload="'] as $zla) {
        throws(fn() => Web::matomoAdresa($zla), 'https://');
    }
    $app = novaApp();
    $web = $app->web();
    $n = $web->nastaveni();
    eq(['', '', false, null], [$n['matomo_url'], $n['matomo_id'], $n['matomo_bez_cookies'], Web::matomo($n)], 'výchozí bez Matoma');
    throws(fn() => $web->uloz('mereni', ['mereni_zapnuto' => '1', 'matomo_url' => 'matomo.example.cz', 'matomo_id' => '']), 'obojí');
    throws(fn() => $web->uloz('mereni', ['mereni_zapnuto' => '1', 'matomo_url' => 'matomo.example.cz', 'matomo_id' => '0']), 'kladné');
    throws(fn() => $web->uloz('mereni', ['mereni_zapnuto' => '1', 'matomo_url' => 'matomo.example.cz', 'matomo_id' => '1;x']), 'kladné');
    $web->uloz('mereni', ['mereni_zapnuto' => '1', 'matomo_url' => 'matomo.example.cz/matomo.js', 'matomo_id' => ' 7 ', 'matomo_bez_cookies' => '1']);
    $n = $web->nastaveni();
    eq(['url' => 'https://matomo.example.cz/', 'id' => '7', 'bez_cookies' => true], Web::matomo($n));
    ok(Web::meri($n) && !Web::maMericiKod($n), 'Matomo stačí k měření, ručně vložený kód není');
    eq(['mereni' => 'Měření návštěvnosti'], Web::kategorieSouhlasu($n), 'lišta se ptá na měření');
    ok(str_contains($web->vzorZasad($n), 'Matomo (server matomo.example.cz), nastavený tak, aby neukládal cookies'), 'zásady jmenují Matomo');
    // vypnuté měření = Matomo se nepoužije, údaje zůstanou; formulář bez polí Matoma (starší klient) je nezmění
    $web->uloz('mereni', ['mereni_kod' => '']);
    $n = $web->nastaveni();
    eq([null, false, 'https://matomo.example.cz/'], [Web::matomo($n), Web::meri($n), $n['matomo_url']]);
    eq('https://matomo.example.cz', Web::puvod('https://matomo.example.cz/stats/'));
    eq('https://m.cz:8443', Web::puvod('https://m.cz:8443/'));
    // CSP: s Matomem přísné, jen jeho server navíc; s kódem volnější jako dřív
    $csp = Web::csp(false, 'https://matomo.example.cz');
    ok(str_contains($csp, "script-src 'self' https://matomo.example.cz;") && str_contains($csp, "connect-src 'self' https://matomo.example.cz;") && !str_contains($csp, 'unsafe-inline'));
    eq(Web::csp(false), "default-src 'self'; img-src 'self' https: data:; style-src 'self'; script-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
    ok(str_contains(Web::csp(true, 'https://matomo.example.cz'), "'unsafe-inline'"));
});

test('vlastní skripty: čtyři místa, souhlas u každého, vypínač, délka, kategorie lišty', function () {
    $app = novaApp();
    $web = $app->web();
    $n = $web->nastaveni();
    eq(['head_zacatek', 'head_konec', 'body_zacatek', 'body_konec'], array_keys($n['skripty']));
    eq(array_fill_keys(array_keys(Web::MISTA_SKRIPTU), 'mereni'), $n['skripty_souhlas'], 'výchozí: až po souhlasu s měřením');
    eq('Vlastní skripty', Web::CASTI['skripty']);
    eq([], Web::kategorieSouhlasu($n));
    $web->uloz('skripty', ['skripty_zapnuto' => '1', 'skript_head_zacatek' => "<script>a()</script>\r\n", 'skript_head_konec' => '<meta name="ov" content="1">',
        'skript_body_konec' => '<script>b()</script>', 'skript_souhlas_head_zacatek' => 'reklama', 'skript_souhlas_head_konec' => 'vzdy',
        'skript_souhlas_body_zacatek' => 'mereni', 'skript_souhlas_body_konec' => 'mereni']);
    $n = $web->nastaveni();
    eq(['<script>a()</script>', '<meta name="ov" content="1">', '', '<script>b()</script>'], array_values($n['skripty']));
    eq(['reklama', 'vzdy', 'mereni', 'mereni'], array_values($n['skripty_souhlas']));
    eq(['mereni' => 'Měření návštěvnosti', 'reklama' => 'Reklama'], Web::kategorieSouhlasu($n), 'lišta se ptá na kategorie, na které skripty čekají');
    ok(Web::skriptCeka($n, 'reklama') && Web::skriptCeka($n, 'mereni'));
    throws(fn() => $web->uloz('skripty', ['skript_souhlas_head_konec' => 'nikdy']), 'Vyberte');
    throws(fn() => $web->uloz('skripty', ['skript_body_konec' => str_repeat('a', Web::MAX_KOD + 1)]), 'nejvýš');
    // vypnuté skripty zůstanou uložené, ale nepoužijí se
    $web->uloz('skripty', ['skript_head_konec' => '<meta name="ov" content="1">']);
    $n = $web->nastaveni();
    eq(['', '<meta name="ov" content="1">'], [Web::skript($n, 'head_konec'), $n['skripty']['head_konec']]);
    eq([], Web::kategorieSouhlasu($n));
    // jiná karta na skripty nesahá; nastavení z 0.8.16 (bez klíčů) = výchozí; neznámé místo a souhlas se zahodí
    $app->nastaveni()->uloz('web', json_encode(['skripty' => ['body_konec' => '<i>x</i>', 'cizi' => 'y'], 'skripty_souhlas' => ['body_konec' => 'vzdy', 'head_konec' => 'kdovi']]));
    $n = $web->nastaveni();
    eq(['', '', '', '<i>x</i>'], array_values($n['skripty']));
    eq(['mereni', 'mereni', 'mereni', 'vzdy'], array_values($n['skripty_souhlas']));
});

test('0.8.17 na serveru: Matomo v hlavičce s přísným CSP, hledání, souhlas; skripty na svých místech; administrace', function () {
    $s = new TestServer();
    register_shutdown_function(fn() => $s->zastav());
    $b = new Prohlizec($s);
    $b->jdi('install.php');
    $b->jdi('install.php', ['heslo' => 'tajneheslo1', 'heslo2' => 'tajneheslo1']);
    $app = new App(KOREN . '/apps/twb-galerie', ['data_dir' => $s->data . '/data', 'base_url' => $s->url]);
    $app->nastaveni()->uloz('web', json_encode(['cookies_souhlas' => false]));
    $anon = new Prohlizec($s);

    // administrace: karta Měření má pole Matoma, nová karta Vlastní skripty se čtyřmi místy
    $r = $b->jdi('index.php?p=web&karta=mereni');
    ok(str_contains($r['body'], 'name="matomo_url"') && str_contains($r['body'], 'name="matomo_id"') && str_contains($r['body'], 'name="matomo_bez_cookies"'));
    ok(str_contains($r['body'], 'id="karta-skripty"'), 'karta Vlastní skripty v navigaci');
    $r = $b->odesli('index.php?p=web&karta=mereni', ['akce' => 'mereni', 'mereni_zapnuto' => '1', 'mereni_umisteni' => 'konec', 'matomo_url' => 'http://matomo.example.cz', 'matomo_id' => '3']);
    ok(str_contains($r['body'], 'https://') && !str_contains($r['body'], 'Nastavení webu uloženo'), 'chyba u http adresy');
    ok(str_contains($r['body'], 'value="http://matomo.example.cz"'), 'po chybě zůstane zadaná hodnota');
    $r = $b->odesli('index.php?p=web&karta=mereni', ['akce' => 'mereni', 'mereni_zapnuto' => '1', 'mereni_umisteni' => 'konec', 'matomo_url' => 'matomo.example.cz/', 'matomo_id' => '3']);
    ok(str_contains($r['body'], 'Nastavení webu uloženo') && str_contains($r['body'], 'Měří se do <strong>https://matomo.example.cz/</strong>'));

    $html = $anon->jdi('verejne.php')['body'];
    $znacka = '<script src="assets/matomo.js?v=0.8.17" data-url="https://matomo.example.cz/" data-id="3" defer></script>';
    ok(str_contains($html, $znacka . "\n</head>"), 'Matomo před </head>');
    ok(str_contains($anon->posledniHlavicky, "script-src 'self' https://matomo.example.cz;") && !str_contains($anon->posledniHlavicky, 'unsafe-inline'), 'přísné CSP + server Matoma');
    $html = $anon->jdi('verejne.php?s=hledat&q=' . rawurlencode('les "x"'))['body'];
    ok(str_contains($html, 'data-hledat="les &quot;x&quot;" data-pocet="0"'), 'hledání se měří jako vyhledávání na webu');
    ok(!str_contains($anon->jdi('verejne.php?s=hledat')['body'], 'data-hledat'), 'prázdné hledání = obyčejné zobrazení');
    ok(!str_contains((new Prohlizec($s))->jdi('index.php')['body'], 'matomo'), 'přihlášení bez Matoma');
    ok(!str_contains($b->jdi('index.php?p=prehled')['body'], 'assets/matomo.js'), 'administrace bez Matoma');
    eq(200, $anon->jdi('assets/matomo.js')['code']);

    // vlastní skripty na čtyřech místech
    $r = $b->jdi('index.php?p=web&karta=skripty');
    eq(4, preg_match_all('/name="skript_(head_zacatek|head_konec|body_zacatek|body_konec)"/', $r['body']));
    eq(4, preg_match_all('/name="skript_souhlas_/', $r['body']));
    $r = $b->odesli('index.php?p=web&karta=skripty', ['akce' => 'skripty', 'skripty_zapnuto' => '1',
        'skript_head_zacatek' => '<script id="s-hz"></script>', 'skript_head_konec' => '<meta name="s-hk" content="1">',
        'skript_body_zacatek' => '<noscript id="s-bz"></noscript>', 'skript_body_konec' => '<script id="s-bk"></script>',
        'skript_souhlas_head_zacatek' => 'mereni', 'skript_souhlas_head_konec' => 'vzdy', 'skript_souhlas_body_zacatek' => 'reklama', 'skript_souhlas_body_konec' => 'mereni']);
    ok(str_contains($r['body'], 'Nastavení webu uloženo'));
    ok(str_contains($r['body'], '&lt;script id=&quot;s-bk&quot;&gt;') && !str_contains($r['body'], '<script id="s-bk">'), 'v administraci escapované');
    $html = $anon->jdi('verejne.php?s=o-galerii')['body'];
    ok(str_contains($html, "<meta charset=\"utf-8\">\n<script id=\"s-hz\"></script>\n<meta name=\"viewport\""), 'za <head> (za meta charset)');
    ok(str_contains($html, $znacka . "\n<meta name=\"s-hk\" content=\"1\">\n</head>"), 'před </head> za Matomem');
    ok(str_contains($html, "<body>\n<noscript id=\"s-bz\"></noscript>\n"), 'za <body>');
    ok(str_contains($html, "<script id=\"s-bk\"></script>\n</body>"), 'před </body>');
    ok(str_contains($anon->posledniHlavicky, "'unsafe-inline'"), 'stránka s vlastním skriptem má volnější CSP');
    ok(!str_contains((new Prohlizec($s))->jdi('index.php')['body'], 's-hz'), 'přihlášení bez skriptů');

    // se souhlasem s cookies: Matomo i skripty jako neživé <template> podle kategorie, „hned“ zůstane živé
    $b->odesli('index.php?p=web&karta=gdpr', ['akce' => 'gdpr', 'cookies_souhlas' => '1']);
    $html = $anon->jdi('verejne.php')['body'];
    ok(str_contains($html, '<template data-souhlas="mereni">' . $znacka . '</template>'), 'Matomo čeká na souhlas s měřením');
    ok(str_contains($html, '<template data-souhlas="mereni"><script id="s-hz"></script></template>'));
    ok(str_contains($html, "\n<meta name=\"s-hk\" content=\"1\">\n</head>"), 'skript „hned“ bez šablony');
    ok(str_contains($html, '<template data-souhlas="reklama"><noscript id="s-bz"></noscript></template>'));
    ok(preg_match('/data-kategorie="mereni,reklama"/', $html) === 1, 'lišta se ptá i na reklamu kvůli skriptu');

    // vypnuté skripty a měření: nic se nevkládá, CSP přísné
    $b->odesli('index.php?p=web&karta=skripty', ['akce' => 'skripty', 'skript_head_zacatek' => '<script id="s-hz"></script>']);
    $b->odesli('index.php?p=web&karta=mereni', ['akce' => 'mereni', 'mereni_umisteni' => 'konec', 'matomo_url' => 'matomo.example.cz', 'matomo_id' => '3']);
    $html = $anon->jdi('verejne.php')['body'];
    ok(!str_contains($html, 's-hz') && !str_contains($html, 'matomo') && !str_contains($html, 'data-cookies '), 'nic navíc');
    eq("default-src 'self'", explode(';', explode('Content-Security-Policy: ', $anon->posledniHlavicky)[1] ?? '')[0]);
});
