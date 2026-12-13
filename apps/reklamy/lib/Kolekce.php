<?php
declare(strict_types=1);
namespace Reklamy;

/**
 * Kolekce bannerů: skupina obrázkových bannerů (z galerie nebo z adresy) se společnými údaji – cílová adresa, okno, popis obrázku,
 * stav, váha, zařízení, poznámka a kampaně. Bannery se liší jen obrázkem a rozměrem.
 *
 * Kolekce je uložená (tabulka banner_sets, banners.set_id), aby šlo společné údaje později změnit u všech bannerů najednou.
 * Bannery kolekce jsou běžné bannery: zobrazují se, počítají a dají se upravit i jednotlivě (pak se od kolekce mohou lišit,
 * uložení kolekce je zase sjednotí). Banner jde z kolekce vyjmout; smazání kolekce bannery buď ponechá, nebo smaže.
 */
final class Kolekce
{
    /** Druhy bannerů, které kolekce umí. */
    public const TYPY = ['image', 'external'];
    /** Společné sloupce banneru, které určuje kolekce (sloupec => popis pro upozornění na rozdíly). */
    public const SPOLECNE = [
        'target_url' => 'cílová adresa', 'target' => 'otevřít', 'alt' => 'popis obrázku', 'status' => 'stav',
        'weight' => 'váha', 'devices' => 'zařízení', 'note' => 'poznámka',
    ];
    public const MAX_POLOZEK = 50;

    public function __construct(private App $app) {}

    /** Kolekce s počtem bannerů a kampaněmi (sjednocení kampaní bannerů). @return list<array<string, mixed>> */
    public function seznam(?int $kampan = null): array
    {
        $db = $this->app->db;
        $rows = $kampan === null
            ? $db->q('SELECT s.*, (SELECT COUNT(*) FROM banners b WHERE b.set_id = s.id) AS pocet FROM banner_sets s ORDER BY s.name COLLATE NOCASE, s.id')->fetchAll()
            : $db->q('SELECT s.*, (SELECT COUNT(*) FROM banners b WHERE b.set_id = s.id) AS pocet FROM banner_sets s
                WHERE EXISTS (SELECT 1 FROM banners b JOIN campaign_banners cb ON cb.banner_id = b.id WHERE b.set_id = s.id AND cb.campaign_id = ?)
                ORDER BY s.name COLLATE NOCASE, s.id', [$kampan])->fetchAll();
        foreach ($rows as &$r) {
            $r['pocet'] = (int)$r['pocet'];
            $r['kampane'] = $this->kampane((int)$r['id']);
        }
        unset($r);
        return $rows;
    }

    /** @return array<string, mixed> */
    public function radek(int $id): array
    {
        return $this->app->db->q('SELECT * FROM banner_sets WHERE id = ?', [$id])->fetch() ?: throw new Chyba('Kolekce nenalezena.');
    }

    /** Bannery kolekce i s kampaněmi (Bannery::sKampanemi), seřazené podle rozměru. @return list<array<string, mixed>> */
    public function bannery(int $id): array
    {
        $rows = $this->app->db->q('SELECT * FROM banners WHERE set_id = ? ORDER BY width * height DESC, width DESC, id', [$id])->fetchAll();
        return $this->app->bannery()->sKampanemi($rows);
    }

    /** Kampaně bannerů kolekce (sjednocení) jako [id, name, status]. @return list<array{id:int, name:string, status:string}> */
    public function kampane(int $id): array
    {
        return array_map(fn($r) => ['id' => (int)$r['id'], 'name' => (string)$r['name'], 'status' => (string)$r['status']],
            $this->app->db->q('SELECT DISTINCT c.id, c.name, c.status FROM campaigns c JOIN campaign_banners cb ON cb.campaign_id = c.id
                JOIN banners b ON b.id = cb.banner_id WHERE b.set_id = ? ORDER BY c.name COLLATE NOCASE, c.id', [$id])->fetchAll());
    }

    /**
     * Společné údaje, ve kterých se některý banner od kolekce liší (upraven jednotlivě), a zda se liší kampaně.
     * @return list<string> popisy polí
     */
    public function rozdily(int $id): array
    {
        $s = $this->radek($id);
        $bannery = $this->bannery($id);
        $out = [];
        foreach (self::SPOLECNE as $sl => $popis) {
            foreach ($bannery as $b) {
                if ((string)($b[$sl] ?? '') !== (string)($s[$sl] ?? '')) { $out[] = $popis; break; }
            }
        }
        $sady = array_unique(array_map(fn($b) => implode(',', array_column($b['kampane'], 'id')), $bannery));
        if (count($sady) > 1) $out[] = 'kampaně';
        return $out;
    }

    /**
     * Společné údaje z formuláře (stejná pole jako banner: name, target_url, target, alt, status, weight, zarizeni[], note).
     * @param array<string, mixed> $v
     * @return array<string, mixed>
     */
    private function spolecne(array $v): array
    {
        return [
            'name' => Vstup::text($v, 'name', 'Název'),
            'target_url' => Vstup::adresa($v, 'target_url', 'Cílová adresa'),
            'target' => Vstup::volba($v, 'target', 'Otevřít', Bannery::CILE, '_blank'),
            'alt' => Vstup::text($v, 'alt', 'Popis obrázku (alt)', 255, false),
            'status' => Vstup::volba($v, 'status', 'Stav', Bannery::STAVY, 'active'),
            'weight' => Vstup::cislo($v, 'weight', 'Váha', 1, 1000) ?? 1,
            'devices' => array_key_exists('zarizeni', $v) ? Bannery::zarizeniZFormulare($v) : null,
            'note' => Vstup::text($v, 'note', 'Poznámka', 5000, false),
        ];
    }

    /** ID vybraných kampaní (aspoň jedna, všechny existují). @return list<int> */
    private function vybraneKampane(array $v): array
    {
        $k = array_values(array_unique(array_filter(array_map('intval', (array)($v['kampane'] ?? [])), fn($x) => $x > 0)));
        if (!$k) throw new Chyba('Vyberte aspoň jednu kampaň.');
        foreach ($k as $x) $this->app->kampane()->radek($x);
        return $k;
    }

    /**
     * Řádky bannerů z formuláře: pole polozky[i][media_id|image_url|width|height]. Prázdné řádky se vynechají.
     * Řádek má buď obrázek z galerie, nebo adresu obrázku.
     * @return list<array{radek:int, type:string, media_id:?int, image_url:?string, width:mixed, height:mixed}>
     */
    public static function polozkyZFormulare(mixed $polozky): array
    {
        $out = [];
        $i = 0;
        foreach (is_array($polozky) ? $polozky : [] as $p) {
            $i++;
            if (!is_array($p)) continue;
            $media = (int)($p['media_id'] ?? 0);
            $url = trim((string)($p['image_url'] ?? ''));
            $w = trim((string)($p['width'] ?? ''));
            $h = trim((string)($p['height'] ?? ''));
            if ($media <= 0 && $url === '' && $w === '' && $h === '') continue;
            if ($media > 0 && $url !== '') throw new Chyba("Řádek {$i}: vyberte buď obrázek z galerie, nebo vyplňte adresu obrázku, ne obojí.");
            if ($media <= 0 && $url === '') throw new Chyba("Řádek {$i}: vyberte obrázek z galerie nebo vyplňte adresu obrázku.");
            $out[] = ['radek' => $i, 'type' => $media > 0 ? 'image' : 'external', 'media_id' => $media > 0 ? $media : null, 'image_url' => $url !== '' ? $url : null, 'width' => $w, 'height' => $h];
        }
        if (count($out) > self::MAX_POLOZEK) throw new Chyba('Najednou jde přidat nejvýš ' . self::MAX_POLOZEK . ' bannerů.');
        return $out;
    }

    /**
     * Nová kolekce i s bannery. Vrací ID kolekce.
     * @param array<string, mixed> $v společné údaje a kampane[]
     * @param list<array<string, mixed>> $polozky z polozkyZFormulare
     */
    public function vytvor(array $v, array $polozky): int
    {
        $d = $this->spolecne($v);
        $kampane = $this->vybraneKampane($v);
        if (!$polozky) throw new Chyba('Přidejte do kolekce aspoň jeden banner (obrázek z galerie nebo adresu obrázku).');
        $db = $this->app->db;
        $id = $db->transakce(function () use ($db, $d, $kampane, $polozky) {
            $t = time();
            $db->q('INSERT INTO banner_sets (name, target_url, target, alt, status, weight, devices, note, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$d['name'], $d['target_url'], $d['target'], $d['alt'], $d['status'], $d['weight'], $d['devices'], $d['note'], $t, $t]);
            $id = $db->posledniId();
            $this->vlozBannery($id, $d, $kampane, $polozky);
            return $id;
        });
        $this->app->log('info', "Nová kolekce bannerů {$d['name']} (" . count($polozky) . ' bannerů)');
        return $id;
    }

    /**
     * Přidá do kolekce další bannery (se společnými údaji a kampaněmi kolekce). Vrací ID nových bannerů.
     * @param list<array<string, mixed>> $polozky z polozkyZFormulare
     * @return list<int>
     */
    public function pridej(int $id, array $polozky): array
    {
        $s = $this->radek($id);
        if (!$polozky) throw new Chyba('Vyplňte aspoň jeden řádek s obrázkem.');
        $kampane = array_column($this->kampane($id), 'id');
        if (!$kampane) throw new Chyba('Kolekce nemá žádnou kampaň – uložte ji nejdřív s vybranou kampaní.');
        $ids = $this->app->db->transakce(fn() => $this->vlozBannery($id, $s, $kampane, $polozky));
        $this->app->log('info', "Kolekce {$s['name']}: přidáno bannerů " . count($ids));
        return $ids;
    }

    /**
     * @param array<string, mixed> $s společné údaje
     * @param list<int> $kampane
     * @param list<array<string, mixed>> $polozky
     * @return list<int>
     */
    private function vlozBannery(int $id, array $s, array $kampane, array $polozky): array
    {
        $db = $this->app->db;
        $ids = [];
        foreach ($polozky as $p) {
            $v = [
                'type' => $p['type'], 'name' => $s['name'], 'campaign_id' => $kampane[0], 'kampane' => $kampane,
                'media_id' => $p['media_id'], 'image_url' => $p['image_url'], 'width' => $p['width'], 'height' => $p['height'],
                'target_url' => $s['target_url'], 'target' => $s['target'], 'alt' => $s['alt'], 'status' => $s['status'], 'weight' => $s['weight'], 'note' => $s['note'],
                'zarizeni' => $s['devices'] !== null ? explode(',', (string)$s['devices']) : array_keys(Cileni::ZARIZENI),
            ];
            try {
                $bid = $this->app->bannery()->uloz($v);
            } catch (Chyba $e) {
                throw new Chyba("Řádek {$p['radek']}: " . $e->getMessage());
            }
            $b = $db->q('SELECT width, height FROM banners WHERE id = ?', [$bid])->fetch();
            $db->q('UPDATE banners SET set_id = ?, name = ? WHERE id = ?', [$id, self::nazevBanneru((string)$s['name'], (int)$b['width'], (int)$b['height']), $bid]);
            $ids[] = $bid;
        }
        return $ids;
    }

    /** Název banneru v kolekci: „Název kolekce 300×250“. */
    public static function nazevBanneru(string $kolekce, int $w, int $h): string
    {
        return mb_substr($kolekce . ' ' . $w . '×' . $h, 0, 200);
    }

    /**
     * Uloží společné údaje kolekce a přenese je na všechny její bannery (i kampaně – nahradí dosavadní kampaně bannerů).
     * Bannery pojmenované podle kolekce („Stará 300×250“) se přejmenují.
     * @param array<string, mixed> $v
     */
    public function uloz(int $id, array $v): void
    {
        $s = $this->radek($id);
        $d = $this->spolecne($v);
        $kampane = $this->vybraneKampane($v);
        $db = $this->app->db;
        $bannery = $this->bannery($id);
        $db->transakce(function () use ($db, $d, $id, $s, $kampane, $bannery) {
            $t = time();
            $db->q('UPDATE banner_sets SET name = ?, target_url = ?, target = ?, alt = ?, status = ?, weight = ?, devices = ?, note = ?, updated_at = ? WHERE id = ?',
                [$d['name'], $d['target_url'], $d['target'], $d['alt'], $d['status'], $d['weight'], $d['devices'], $d['note'], $t, $id]);
            $db->q('UPDATE banners SET target_url = ?, target = ?, alt = ?, status = ?, weight = ?, devices = ?, note = ?, updated_at = ? WHERE set_id = ?',
                [$d['target_url'], $d['target'], $d['alt'], $d['status'], $d['weight'], $d['devices'], $d['note'], $t, $id]);
            foreach ($bannery as $b) {
                if ($b['name'] === self::nazevBanneru((string)$s['name'], (int)$b['width'], (int)$b['height']) && $s['name'] !== $d['name']) {
                    $db->q('UPDATE banners SET name = ? WHERE id = ?', [self::nazevBanneru($d['name'], (int)$b['width'], (int)$b['height']), $b['id']]);
                }
                $this->app->bannery()->nastavKampane((int)$b['id'], $kampane);
            }
        });
        $this->app->log('info', "Kolekce {$d['name']} uložena (" . count($bannery) . ' bannerů)');
    }

    /** Vyjme banner z kolekce (banner zůstane jako samostatný). */
    public function vyjmi(int $id, int $banner): void
    {
        $s = $this->radek($id);
        $n = $this->app->db->q('UPDATE banners SET set_id = NULL WHERE id = ? AND set_id = ?', [$banner, $id])->rowCount();
        if ($n === 0) throw new Chyba('Banner v této kolekci není.');
        $this->app->log('info', "Kolekce {$s['name']}: banner #{$banner} vyjmut");
    }

    /** Smaže kolekci. Bannery se smažou, nebo zůstanou jako samostatné. */
    public function smaz(int $id, bool $sBannery): void
    {
        $s = $this->radek($id);
        $bannery = array_map(fn($b) => (int)$b['id'], $this->bannery($id));
        if ($sBannery) foreach ($bannery as $b) $this->app->bannery()->smaz($b);
        $this->app->db->q('UPDATE banners SET set_id = NULL WHERE set_id = ?', [$id]);
        $this->app->db->q('DELETE FROM banner_sets WHERE id = ?', [$id]);
        $this->app->log('info', "Kolekce smazána: {$s['name']}" . ($sBannery ? ' i s bannery (' . count($bannery) . ')' : ' (bannery zůstaly)'));
    }
}
