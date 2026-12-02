<?php
declare(strict_types=1);
namespace Reklamy;

/**
 * Společné kroky veřejných souborů doručování (složka d/): kontext požadavku, zóna, výběr a vykreslení banneru,
 * hlavičky. Doručování nikdy nesmí rozbít stránku, na které je reklama – chyby se zapíšou do protokolu a vrátí se prázdný výsledek.
 */
final class Vydej
{
    public const MAX_ZON = 20;
    /** Izolace HTML banerů: dokument dostane vlastní (prázdný) původ, smí skripty, okna a přechod celé stránky po kliknutí. */
    public const SANDBOX = "sandbox allow-scripts allow-popups allow-popups-to-escape-sandbox allow-top-navigation-by-user-activation allow-forms";
    public const GIF = "GIF89a\x01\x00\x01\x00\x80\x00\x00\x00\x00\x00\x00\x00\x00!\xf9\x04\x01\x00\x00\x00\x00,\x00\x00\x00\x00\x01\x00\x01\x00\x00\x02\x02D\x01\x00;";

    public readonly bool $pripraveno;

    public function __construct(public readonly App $app)
    {
        $this->pripraveno = $app->pripravDoruceni();
    }

    /**
     * Kontext z požadavku. Náhled z administrace (podepsaný parametr nahled) se nepočítá.
     * Cookies návštěvníka (frekvence, přiřazení konverzí) jen z prohlížeče – volání ze serveru (parametr ua) je nemá.
     * @param array<string, mixed> $get
     */
    public function kontext(array $get, int $zona = 0): Kontext
    {
        $nahled = isset($get['nahled']) && $this->app->dorucovani()->overPodpis("nahled|$zona", $get['nahled']);
        $k = Kontext::zPozadavku($get, $_SERVER, !$nahled);
        if ($this->cookiesPovolene() && !isset($get['ua'])) $k->nactiCookies($_COOKIE);
        return $k;
    }

    /** Cookies návštěvníků povolené v nastavení (výchozí ano). */
    public function cookiesPovolene(): bool { return $this->pripraveno && $this->app->nastaveni()->dej('visitor_cookies', '1') === '1'; }

    /** Pošle cookies návštěvníka (nový identifikátor, změněná frekvence). Volat před výstupem. */
    public static function ulozCookies(Kontext $k): void
    {
        if (!$k->cookies || headers_sent()) return;
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $o = ['path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => $https ? 'None' : 'Lax'];
        if ($k->novyNavstevnik) setcookie('twbr_v', $k->navstevnik, ['expires' => time() + 365 * 86400] + $o);
        if ($k->zmenaFrekvence) setcookie('twbr_f', $k->cookieFrekvence(), ['expires' => time() + 30 * 86400] + $o);
    }

    /** Podpis náhledu zóny pro administraci. */
    public function podpisNahledu(int $zona): string { return $this->app->dorucovani()->podpis("nahled|$zona"); }

    /** @return ?array<string, mixed> */
    public function zona(mixed $id): ?array
    {
        if (!$this->pripraveno || !is_scalar($id) || !ctype_digit((string)$id)) return null;
        return $this->app->db->q('SELECT * FROM zones WHERE id = ?', [(int)$id])->fetch() ?: null;
    }

    /**
     * Vybere banner pro zónu, započítá zobrazení a vrátí HTML pro stránku.
     * $sirkaMista = šířka místa na stránce ze skriptu (responzivní zóny), 0 = neznámá.
     * @param list<string> $typy
     * @return array{banner: ?array<string, mixed>, html: string}
     */
    public function proZonu(array $zona, Kontext $k, array $typy = [], int $sirkaMista = 0): array
    {
        $b = $this->app->dorucovani()->vyber($zona, $k, $typy, $sirkaMista);
        if (!$b) return ['banner' => null, 'html' => Vykresleni::nahradni($zona)];
        $this->app->dorucovani()->zobrazeni((int)$b['id'], (int)$zona['id'], $k, (int)$b['campaign_id']);
        return ['banner' => $b, 'html' => $this->app->vykresleni()->html($b, (int)$zona['id'])];
    }

    /** Veřejné údaje o banneru pro JSON a XML-RPC. @return array<string, mixed> */
    public function udaje(array $b, int $zona): array
    {
        $v = $this->app->vykresleni();
        return [
            'id' => (int)$b['id'], 'kampan' => (int)$b['campaign_id'], 'typ' => (string)$b['type'],
            'sirka' => (int)$b['width'], 'vyska' => (int)$b['height'], 'alt' => (string)($b['alt'] ?? ''),
            'klik' => !empty($b['target_url']) ? $v->klik($b, $zona) : null,
            'obrazek' => in_array($b['type'], Bannery::OBRAZKOVE, true) ? $v->obrazek($b) : null,
            'obrazek2x' => in_array($b['type'], Bannery::OBRAZKOVE, true) ? $v->obrazek($b, true) : null,
            'zarizeni' => (string)($b['zarizeni'] ?? ''),
            'dokument' => in_array($b['type'], Bannery::OBRAZKOVE, true) ? null : $v->dokument($b, $zona),
        ];
    }

    public static function bezCache(): void
    {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('X-Content-Type-Options: nosniff');
    }

    /** CORS pro volání ze stránek s reklamou (i s cookies). */
    public static function cors(): void
    {
        $o = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
        if ($o !== '' && preg_match('~^https?://[^/\s]+$~i', $o)) {
            header('Access-Control-Allow-Origin: ' . $o);
            header('Access-Control-Allow-Credentials: true');
            header('Vary: Origin');
        } else {
            header('Access-Control-Allow-Origin: *');
        }
    }

    /** Chyba doručování: do protokolu (jednou za minutu stejná), návštěvník nic nevidí. */
    public function chyba(\Throwable $e, string $kde): void
    {
        try {
            $klic = 'delivery_error_' . substr(md5($kde . $e->getMessage()), 0, 8);
            $n = $this->app->nastaveni();
            if ((int)$n->dej($klic, 0) < time() - 60) {
                $n->uloz($klic, (string)time());
                $this->app->log('error', "Doručování ($kde): " . $e->getMessage());
            }
        } catch (\Throwable) {
        }
    }

    /** Šířka místa z parametru (číslo v px), 0 = neznámá. */
    public static function sirka(mixed $v): int
    {
        return is_scalar($v) && ctype_digit((string)$v) ? min(20000, (int)$v) : 0;
    }

    /** Šířky míst z parametru „sirky“ (ve stejném pořadí jako zóny), nebo „sirka“ pro jednu zónu. @param array<string, mixed> $get @return list<int> */
    public static function sirkyZParametru(array $get): array
    {
        if (is_string($get['sirky'] ?? null)) return array_map(fn($c) => self::sirka(trim($c)), array_slice(explode(',', $get['sirky']), 0, self::MAX_ZON));
        return [self::sirka($get['sirka'] ?? '')];
    }

    /** Seznam zón z parametru „zony“ (1,2,3) nebo „zona“. @param array<string, mixed> $get @return list<int> */
    public static function zonyZParametru(array $get): array
    {
        $s = is_string($get['zony'] ?? null) ? $get['zony'] : (is_scalar($get['zona'] ?? null) ? (string)$get['zona'] : '');
        $out = [];
        foreach (explode(',', $s) as $c) if (ctype_digit(trim($c))) $out[] = (int)trim($c);
        return array_slice($out, 0, self::MAX_ZON);
    }

    /**
     * Hodnota n u vložení odkazem (e-mail): obrázek a proklik se stejným n vedou na stejný banner.
     * Prázdné nebo nenahrazené NAHODNE = bez zapamatování. Dlouhé hodnoty a e-mailové adresy se ukládají jen jako otisk.
     * @param array<string, mixed> $get
     */
    public static function cisloOdkazu(array $get): string
    {
        $n = is_string($get['n'] ?? null) ? trim($get['n']) : '';
        if ($n === '' || $n === 'NAHODNE' || self::nenahrazeno($n)) return '';
        return strlen($n) > 64 || str_contains($n, '@') ? 'h' . substr(hash('sha256', $n), 0, 40) : $n;
    }

    /**
     * Vypadá hodnota n jako značka, kterou rozesílací nástroj nenahradil? (#ORDER_ID#, %23…, *|UNIQID|*, {{…}}, {$…},
     * nebo předpona končící pomlčkou – prohlížeč zahodí vše od # dál, takže z „kazbo-#ORDER_ID#“ přijde „kazbo-“.)
     * Taková hodnota je stejná ve všech e-mailech, proto se nezapamatuje (jinak by všechna kliknutí vedla na jeden banner).
     */
    public static function nenahrazeno(string $n): bool
    {
        return (bool)preg_match('/#|%23|\*\||\|\*|\{\{|\}\}|\{\$|[-_.:\/]$/', $n);
    }

    /** Upozornění do protokolu nejvýš jednou za hodinu pro stejný klíč (vložení do e-mailu: nenahrazená značka, proklik bez záznamu). */
    public function upozorneni(string $klic, string $zprava): void
    {
        try {
            $k = 'delivery_warn_' . substr(md5($klic), 0, 8);
            $nst = $this->app->nastaveni();
            if ((int)$nst->dej($k, 0) < time() - 3600) {
                $nst->uloz($k, (string)time());
                $this->app->log('warn', $zprava);
            }
        } catch (\Throwable) {
        }
    }

    /** Zkontroluje n z adresy vložení do e-mailu a nenahrazenou značku nebo proklik bez záznamu zapíše do protokolu. @param array<string, mixed> $get */
    public function kontrolaOdkazu(array $get, int $zona, string $kde, ?bool $maZaznam = null): void
    {
        $n = is_string($get['n'] ?? null) ? mb_substr(trim($get['n']), 0, 100) : '';
        if ($n === '' || $n === 'NAHODNE') return;
        if (self::nenahrazeno($n)) {
            $this->upozorneni("nenahrazeno|$zona|$kde", "E-mail, zóna #$zona ($kde): značka v adrese nebyla nahrazena (n=" . (str_contains($n, '@') ? 'e-mail' : $n)
                . '). Všechny e-maily mají stejnou hodnotu, proklik proto nepozná, který banner čtenář viděl. Zkontrolujte, že rozesílací nástroj nahrazuje značku v adrese obrázku i odkazu.');
        } elseif ($maZaznam === false) {
            $this->upozorneni("bezzaznamu|$zona", "E-mail, zóna #$zona: proklik s n=" . (str_contains($n, '@') ? 'e-mail' : $n)
                . ' nemá záznam z obrázku – obrázek se s touto hodnotou nenačetl (jiná hodnota v adrese obrázku a odkazu, blokované obrázky, nebo záznam starší 30 dní). Použil se banner naposledy zobrazený stejné IP adrese, jinak náhodný.');
        }
    }

    /** Je adresa bezpečná pro přesměrování? */
    public static function http(string $u): bool { return (bool)preg_match('~^https?://[^\s]+$~i', $u); }
}
