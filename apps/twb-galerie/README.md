# TWB Media galerie

Soukromé odkladiště médií (obrázky, videa, PDF), která si vytvoříte a zatím nepoužijete ve svých aplikacích: jeden uživatel, česky.
Média se třídí do kategorií a tagů a každé má veřejný odkaz.
Adresa nasazení `https://galerie.kazbo.eu`, slug na TWB Update Serveru `twb-galerie` (stejný je i interní slug migrací).
Aplikace je složená z modulů platformy (`modules/`), vlastní kód je v `lib/` (třídy `MediaGalerie\…`) a `stranky/`.
Hosting Wedos NoLimit, PHP 8.5 (kód běží od 8.1), SQLite, bez Composeru.

## Etapy
| Verze | Obsah | Stav |
|---|---|---|
| 0.1 | Kostra z modulů (jadro, prihlaseni, galerie, tagy, obrazky, zalohy, aktualizace, napoveda), instalace, přihlášení heslem / Google / Passkey, zámek pokusů, obnova zapomenutého hesla e-mailem, odhlášení po nečinnosti nastavitelné v aplikaci, vzhled administrace (jako TWB Reklamy), přehled, protokol, nápověda, kontrola zdraví | hotovo |
| 0.2 | Galerie: nahrávání po částech (přetažením, až 1 GB), mřížka s náhledy, přehrání videa, detail, tagy, kategorie jako složky, hledání a filtry, stránkování, archiv, nahrazení souboru, komprese s uchováním originálu (ve výchozím stavu vypnutá), hromadné akce, veřejné neuhodnutelné odkazy na soubory (Range, ETag, CORS) | hotovo |
| 0.3 | JSON API `api.php/v1` pro čtení i zápis: média (seznam s filtry, detail, stažení s Range, nahrání i po částech a z adresy, úpravy, nahrazení, odkaz, smazání), kategorie, tagy; API klíče s oprávněním čtení / zápis (jen otisk), zámek proti zkoušení klíčů, stránka API, popis v nápovědě | hotovo |
| 0.4 | Zálohy (denní cronem, ruční, stažení, obnova v rozhraní s náhledem obsahu a pojistnou zálohou), aktualizace z Update Serveru (`twb-galerie`), cron s úklidem, upozornění v přehledu, nápověda, balíčky FULL a UPDATE | hotovo |
| 0.4.1 | Kampaně přejmenované na **kategorie** (rozhraní, nápověda, API `/kategorie` a pole `kategorie`, tabulka `categories`, sloupec `media.category_id`; schéma 4 převede starší instalace) a upřesněný účel: odkladiště vlastních médií, která zatím nejsou použitá v aplikacích | hotovo |
| 0.5 | Nahrání ZIPu s obrázky (galerie i API), název, štítky, autor a licence z metadat obrázku (XMP, IPTC, EXIF), autor a licence u média (detail, API, hledání), nápověda „Autor, licence a metadata“ | hotovo |
| 0.5.1 | Galerie: nahrávání ve dvou sloupcích (soubory vlevo, kategorie a tagy vpravo), tagy jako štítky s našeptáváním (galerie i detail), výběr médií tažením myši (Ctrl/Shift přidá, Esc zruší, posun u okraje) | hotovo |
| 0.6.1 | Hledání `q` jako fulltext: každé slovo v názvu, tazích, autorovi i poznámce, bez diakritiky a velikosti písmen, fráze v uvozovkách, řazení podle relevance (`razeni=relevance`, výchozí s `q`, pole `relevance`), `q_rezim` všechna / kterékoli slovo, aliasy `all` / `any` u `q_rezim` i `tagy_rezim`; totéž hledání v galerii v administraci | hotovo |
| 0.6.2 | Galerie v administraci: přepínač zobrazení **Mřížka / Seznam / Jen média** (zapamatuje se), větší náhled obrázku (1920 px) nebo přehrání videa v modálním okně s listováním šipkami; `media.php?nahled=<px>` | hotovo |
| 0.6.3 | Okno náhledu jednotně v celé aplikaci (galerie, přehled, detail včetně originálu, PDF a veřejného odkazu); nic se neotevírá v nové kartě, Ctrl i prostřední klik otevřou okno; v okně Stáhnout místo Původní soubor | hotovo |
| 0.6.4 | Ctrl/Cmd+klik a prostřední klik na náhled otevře **detail média ve stejné kartě** (ne zvětšený obrázek ani novou kartu); v detailu, kde detail není kam otevřít, otevře okno | hotovo |
| 0.8.0 | **Veřejný web** na kořeni domény (`verejne.php` přes `DirectoryIndex`, administrace zůstává na `index.php`): hlavní stránka podle návrhu (logo, menu Domů / Galerie / O galerii, tlačítko Přihlášení do administrace, úvodní fotka s nadpisem a tlačítkem, dvě reklamní plochy, karty Vybrané galerie s obálkou a počtem fotografií, patička), stránky Galerie (veřejné kategorie, nejnovější fotky), galerie kategorie (mřížka, stránkování, okno náhledu) a O galerii. Ukazuje jen kategorie označené jako veřejné a v nich obrázky s veřejným odkazem mimo archiv. Stránka administrace **Veřejný web** (texty, úvodní fotka, reklamní plochy, O galerii, vypnutí), u kategorie zveřejnění, popis, obálka a pořadí, v detailu tlačítko Úvodní fotka webu. **Hromadná akce Komprimovat obrázky** (JPEG/WebP, kvalita, největší rozměr, ponechat originál, zachovat metadata) po dávkách se souhrnem ušetřeného místa. Moduly obrazky 0.2.0 (WebP, přenos metadat JPEG) a galerie 0.2.0 (`komprimujPodrobne`) | hotovo |
| 0.8.1 | **Nastavení v kartách** místo jedné dlouhé stránky: Zabezpečení (heslo, obnova hesla, automatické odhlášení, Google, Passkey), Komprese obrázků, Zálohy (nastavení a obnova vlevo, uložené zálohy se Zálohovat teď vpravo), Aktualizace, Systém. Karta se přepne bez načtení stránky a zapamatuje v adrese (`?karta=…#…`), takže obnovení i odkaz vedou zpět; po uložení formuláře i po chybě se vrátí na kartu formuláře, náhled obnovy zálohy zůstane na kartě Zálohy. Staré odkazy `#zalohy`, `#obnova`… otevřou správnou kartu. Tečka u karty, která chce pozornost (chybí e-mail pro obnovu nebo heslo záloh, nová verze, cron neběží). Šipky na klávesnici, na mobilu se lišta karet posouvá do strany | hotovo |
| 0.8.2 | **Reklamy jako kódy z reklamních systémů**: každá reklamní plocha (pod úvodní fotkou, pod galeriemi) má volbu *Obsah plochy* – vlastní text a tlačítko (jako dosud) nebo **kód z reklamního systému** (AdSense, Sklik, Etarget…; HTML/JS se na web vloží bez úprav, nepovinný štítek „Reklama“ nad ním). Nová pole **Kód do hlavičky stránky** (ověření webu, automatické reklamy, měřicí kód) a **Obsah ads.txt** (web ho vydá na `/ads.txt`). Stránka s kódem dostane volnější CSP (skripty, rámečky a styly z https), stránka bez kódu zůstává na přísné. Dosavadní textové plochy se nemění | hotovo |
| 0.8.3 | **Veřejný web v kartách** Základ a texty / Reklama / Měření návštěvnosti / GDPR a cookies (každá svým formulářem). **Reklama**: vypínač a pro každou pozici (Pod úvodem, Pod galeriemi, Před patičkou) jen pole pro kód z reklamního systému; textové plochy a volba text/kód z 0.8.2 zrušeny (kód zobrazené plochy se převede na pozici, kód do hlavičky na měření). ads.txt zůstává. **Měření návštěvnosti**: vypínač, měřicí kód, kam vložit (konec stránky / hlavička). **GDPR a cookies**: cookie lišta se souhlasem – bez souhlasu se měřicí ani reklamní kód nenačte (neživý `<template>`, oživí `assets/verejne.js`), odkaz Nastavení cookies v patičce; stránka **Zásady ochrany osobních údajů** (`/zasady-ochrany-osobnich-udaju`, provozovatel, IČO, e-mail, adresa, název stránky, vlastní Markdown nebo vzorový text podle nastavení, tlačítko Vložit vzor) | hotovo |
| 0.8.17 | **Matomo a vlastní skripty**: v kartě *Měření návštěvnosti* stačí pro **Matomo** vyplnit **adresu serveru** a **ID webu** (volitelně *Měřit bez cookies*) – sledovací kód sestaví `assets/matomo.js`, vloží se před `</head>`, stránka zůstane na přísném CSP (povolí jen server Matomo), na stránce hledání se měří jako *vyhledávání na webu*. Nová karta **Vlastní skripty** se čtyřmi místy: **za `<head>`**, **před `</head>`**, **za `<body>`** a **před `</body>`**, u každého volba *Kdy se smí načíst* (hned / po souhlasu s měřením / po souhlasu s reklamou) a společný vypínač. Jen na veřejných stránkách, ne na přihlášení a v administraci | hotovo |
| 0.8.16 | **Úvodní fotky na Přehledu**: pod *Naposledy nahranými* karta **Úvodní fotky webu** se všemi zvolenými úvodními fotkami (až 5, v pořadí z nastavení, s počtem „3 z 5“) v jednom řádku – náhled 16:9 s ohniskem jako na webu, kliknutím větší náhled v okně, odkaz *Spravovat* na Veřejný web; na mobilu posuvný pás. Upozorní na zvolené fotky, které se na webu neukážou (vypnutý odkaz, archiv, smazaná); bez výběru řekne, kterou obálku web ukazuje. **Ikony u karty média** v Galerii (mřížka i seznam) u spodního okraje: **Upravit** (detail média), **Kopírovat odkaz** (bez veřejného odkazu neaktivní), **Do archivu** (v archivu *Vrátit z archivu*) a **Smazat** s potvrzením; nahradily textové tlačítko Kopírovat odkaz. Akce jednoho média jde samostatným formulářem, se zaškrtnutými položkami hromadného výběru se nemíchá | hotovo |
| 0.8.15 | **Ohnisko fotky pro veřejný web**: v detailu obrázku karta *Ohnisko a zobrazení na webu* (tlačítko **Ohnisko na webu**) – kliknutím nebo tažením do fotky se zvolí bod, který musí zůstat vidět (procenta zleva a shora, jdou zadat i čísly), pod ní živý **náhled výřezu** úvodní fotky na počítači a na mobilu, mřížky (4:3) a karty galerie (5:3). Volba **Zobrazit celou fotku**: web ukáže celý snímek (`contain`) a okolí doplní rozmazaná kopie. Platí pro úvodní fotku, pozadí přihlášení, mřížky fotek (galerie, nejnovější, doporučené, výsledky hledání) a obálky galerií; soubor se nemění. Přísné CSP zůstává (třídy `ox-N oy-N`, bez `style=""`). Ořez, otočení, vrácení originálu a nahrazení souboru ohnisko zruší. API a MCP: pole `ohnisko` ({x, y} nebo null) a `cela_fotka` ve výstupu i v úpravě. Schéma 11 (`focus_x`, `focus_y`, `show_whole`) | hotovo |
| 0.8.14 | **Vyhledávání na veřejném webu**: v záhlaví místo tlačítka *Přihlášení do administrace* pole **Hledat fotografie** (na mobilu ikona lupy vedle menu a pole nahoře v rozbaleném menu), stránka výsledků `?s=hledat&q=…` ve vzhledu webu – stejný fulltext jako API `q` (název, tagy, autor, poznámka, bez diakritiky, fráze v uvozovkách, řazení podle relevance) a přepínač **Všechna slova / Kterékoli slovo** jako `q_rezim`, po 36 fotkách se stránkováním, reklamní pozice Pod úvodem a Před patičkou. Hledá jen to, co web smí ukázat (veřejná kategorie, veřejný odkaz, mimo archiv). Odkaz na přihlášení zůstává v **patičce** (vypínač v Základ a texty se teď týká jen jí), administrace na `index.php`. Přísné CSP, bez JavaScriptu, `noindex, follow` | hotovo |
| 0.8.13 | **Úprava obrázku v detailu média**: tlačítko *Upravit obrázek* otevře editor – **otočení** o 90° doleva/doprava, **překlopení** vodorovně/svisle a **ořez** tažením myší (prstem) s úchyty; **poměr stran** Volný, 1:1, 16:9, 4:3, 3:2, 2:1 a volba *Prohodit* (na výšku 9:16, 3:4 …). Úprava se provede na serveru (PHP GD, bez knihoven), formát zůstává (JPEG s metadaty, PNG s průhledností, WebP; GIF/BMP → PNG), animovaný GIF upravit nejde. **Původní soubor se ponechá** – *Vrátit původní soubor* vrátí úpravu i kompresi. Nový soubor = nové md5, takže náhledy, ETag a adresy s `?v=` se obnoví samy; veřejný odkaz zůstává. V detailu řádek *Upraveno*, v API pole `upraveno`. Schéma 10 (sloupec `edits`), moduly obrazky 0.3.0 a galerie 0.3.0 | hotovo |
| 0.8.12 | **Štítek „Reklama“ nad bannerem**: Veřejný web → Reklama – u každé pozice (Pod úvodem, Před fotografiemi, Před patičkou) vlastní vypínač *Nad bannerem malým písmem zobrazit „Reklama“* (výchozí vypnuto, `reklama_stitek`); se souhlasem s cookies se štítek ukáže až s reklamou. **Vlastní CSS**: nová karta Veřejný web → *Vlastní CSS* s vypínačem a polem pro styly (nejvýš 50 000 znaků); styly se načtou za styly webu na všech veřejných stránkách (ne na přihlášení ani v administraci) | hotovo |
| 0.8.11 | **Vlastní grafické logo**: Veřejný web → Základ a texty → Logo a patička – nahrání obrázku (PNG, JPG, WebP, GIF, SVG, nejvýš 1 MB), náhled, nahrazení a odebrání, volba *Vedle loga zobrazit i název webu*. Logo je v záhlaví veřejného webu (48 px, mobil 40 px), na přihlášení a v postranním menu administrace (36 px na světlém podkladu); bez loga zůstává znak s názvem. Logo je v databázi (tabulka `web_files`, schéma 9, base64 – zálohuje se), vydává ho `logo.php`. **Až pět úvodních fotek** na hlavní stránce, při každém načtení náhodně jedna (i jako pozadí přihlášení); pět výběrů s náhledem, tlačítko v detailu média *Přidat mezi úvodní fotky* / *Odebrat z úvodních fotek*; dosavadní úvodní fotka je první | hotovo |
| 0.8.10 | **Tlačítko Zobrazit web** v horní liště administrace (před Nápovědou) otevře veřejný web v nové záložce – jediný odkaz administrace, který se otevírá jinde. **Přehled**: pod Naposledy nahrané **seznam kategorií** (počet médií, štítek „web“ u kategorií na webu, Bez kategorie, odkaz do Galerie s filtrem) a plocha **Rychlé nahrání** (přetažení nebo výběr souborů včetně ZIP, kategorie, tagy; stejné nahrávání po částech jako v Galerii, po dokončení se Přehled obnoví) | hotovo |
| 0.8.9 | **Oprava zadání reklamy z 0.8.8 – zase tři pozice**: hlavní stránka Pod úvodem, **Před fotografiemi** (před doporučenými fotografiemi) a Před patičkou; stránka Galerie Pod úvodem, Před fotografiemi (před nejnovějšími fotografiemi) a Před patičkou; galerie jedné kategorie jen Pod úvodem a Před patičkou. Klíč pozice zůstává `pod_galeriemi`; kód, který 0.8.8 uschovala do `reklama_odlozena`, se vrátí. **Stránka O galerii** na stejnou šířku jako ostatní stránky. **Přihlášení do administrace ve vzhledu veřejného webu** (`Ui::prihlasovaci`, `assets/verejne.css`): stejné záhlaví s logem a menu a patička jako hlavní stránka (společné v `MediaGalerie\VerejneRozvrzeni`), úvodní fotka webu jako pozadí, formulář v kartě; platí i pro Zapomenuté heslo a Nové heslo; vypnutý web = jen logo bez menu a bez fotky | hotovo |
| 0.8.8 | **Pořadí kategorií myší**: na stránce Kategorie se řádek přetáhne za úchyt ⠿ (myš i dotyk, nebo šipkami na úchytu), pořadí se hned uloží (`Kategorie::nastavPoradi`, sloupec `web_order`, JSON akce `poradi`) a platí ve výběrech kategorií, v API, MCP i na veřejném webu; číselné pole Pořadí na webu zrušeno. **Veřejný web → Základ a texty** v přehledných skupinách (Stav webu, Logo a patička, Úvodní část s náhledem fotky, Vybrané galerie, Doporučené fotografie se souhrnem a sbaleným seznamem těch mimo web, Stránka O galerii), vypínače místo zaškrtávátek. **Přehled**: Naposledy nahrané v mřížce **8 × 2** (16 médií; na užší ploše 4 × 4 nebo 2 × 8 – sloupce jen dělitele 16, nic se neskryje). **Nová stránka Štítky** (`stranky/stitky.php`, `MediaGalerie\Stitky`): seznam s počty médií (mimo archiv / v archivu, odkaz do Galerie), hledání, přejmenování (se sloučením, když název existuje), sloučení vybraných do jednoho, smazání. **Reklama jen Pod úvodem a Před patičkou** (vráceno v 0.8.9): pozice Pod galeriemi zrušena; její uložený kód se přesunul Před patičku, a když byla obsazená, uschoval se (`reklama_odlozena`) | hotovo |
| 0.8.7 | **Doporučené mimo web**: v Veřejný web → Základ a texty je pod počtem doporučených seznam těch, které se na webu neukážou – název s odkazem na detail, kategorie a důvod (jen obrázky, archiv, bez veřejného odkazu, kategorie není na webu) | hotovo |
| 0.8.6 | **Oprava doporučených fotek z 0.8.5**: ukáže se nastavený počet řádků i s neúplným posledním řádkem (0.8.5 neúplný řádek skryla, takže při 9 doporučených v mřížce 5 × 2 zůstal jen jeden řádek); na užších obrazovkách se skryjí jen fotky nad nastavený počet řádků | hotovo |
| 0.8.5 | **Oprava mřížky – poslední řádek už není o jednu fotku kratší.** Galerie v administraci (48 na stránku) volí počet sloupců jen z dělitelů 48 (2, 3, 4, 6, 8, 12) podle šířky (dřív třeba 7 sloupců → poslední médium stránky samo v řádku / přesunuté); veřejná galerie kategorie (36) a Nejnovější (12) mají 2, 3, 4 nebo 6 sloupců (dřív 5); doporučené fotky na hlavní stránce se ukazují jen v celých řádcích i na užších obrazovkách | hotovo |
| 0.8.4 | **Doporučené fotografie**: příznak *doporučená* u média (`media.featured`, schéma 8) – tlačítko v detailu, hromadné akce Označit jako doporučené / Zrušit doporučení, štítek ★ Doporučená a filtr Jen doporučené v Galerii, API (`doporucena`, filtr `doporucene`) a MCP (`uprav_medium`, `hledej_media`). Hlavní stránka veřejného webu ukazuje **náhodný výběr** z veřejných doporučených fotek (veřejná kategorie, veřejný odkaz, mimo archiv) s nastavitelným **nadpisem, podnadpisem a mřížkou** (sloupce 3–8, řádky 1–5) v kartě Základ a texty; detail média řekne, proč se doporučená fotka na webu neukazuje | hotovo |
| 0.7.2 | **MCP a ZIP:** `nahraj_medium` se ZIPem zapíše autora, licenci a údaje o AI (`ai_model` → autor a licence „Vygenerováno AI“) každému rozbalenému obrázku, ne jen tagy, kategorii a poznámku. Popis nástroje ZIP zmiňuje, takže ho AI klient zná. Nápověda „Připojení AI (MCP)“ má oddíl ZIP s obrázky | hotovo |
| 0.7.1 | **Oprava:** nahrání přes API, MCP i v aplikaci už nespadne na „Nepodporovaný typ souboru .“, když jiná aplikace pošle jako `nazev` jen titulek bez přípony (např. „Čelní pohled 30°“) nebo soubor jako `application/octet-stream`. Přípona se vezme z názvu poslaného souboru, jinak podle obsahu (finfo, bez něj první bajty) – jen z povolených typů. Hláška uvádí zjištěný typ obsahu | hotovo |
| 0.7.0 | **MCP server** (`mcp.php`) pro Claude, ChatGPT a další AI klienty: médium vytvořené AI jde poslat rovnou do galerie (z adresy nebo base64) s názvem, tagy, kategorií, autorem, licencí, modelem a promptem; hledání, detail, úprava údajů, kategorie, licence a tagy. Přihlášení OAuth 2.1 (konektor v Claude.ai / ChatGPT, souhlas v administraci) nebo API klíčem (Claude Code). Nový modul platformy `mcp`. Stránka **API a MCP** s adresou a seznamem připojení, nápověda „Připojení AI (MCP)“ | hotovo |
| 0.6 | Galerie jako zdroj médií pro jiné aplikace (podobně jako Pixabay nebo Wikimedia Commons): náhledy 150–1920 px (trvalé u veřejného odkazu, jinak podepsané na 1–2 h), stažení v dané velikosti, licence jako kód ze společného modulu `licence` (shodný se Social Plannerem) s verzí a hotovou atribucí, orientace, trvalá adresa média, rozpoznání vloženého odkazu (`/media/odkaz`), filtry orientace, min. rozměry, více tagů, kategorie podle názvu, výběr podle id, náhodné pořadí se semenem, číselník `/licence`, ETag/304, limit požadavků na klíč; nápověda „Napojení jiné aplikace“ | hotovo |

## Struktura
```
verejne.php      veřejný web (kořen domény přes DirectoryIndex): ?s=domu | galerie [&k=<id-název>&strana=] | o-galerii; index.php?s=… sem předá také
index.php        administrace (?p=stránka), přihlášení, zapomenuté heslo (?zapomenute), nové heslo z e-mailu (?reset=token)
install.php      první spuštění: config.php (když chybí), databáze, heslo, e-mail pro obnovu hesla
google.php       přihlášení / propojení Google účtu (OpenID Connect)
passkey.php      JSON rozhraní Passkey (WebAuthn) pro assets/app.js
health.php       kontrola po aktualizaci (modul aktualizace)
nahrat.php       nahrávání po částech (JSON, jen přihlášený, CSRF v hlavičce X-CSRF), i nahrazení souboru
media.php        soubor v administraci (jen přihlášený): ?id=, &nahled=1 (480 px) nebo &nahled=<px> (150–1920), &original=1, &stahnout=1
soubor.php       veřejný odkaz soubor.php/<klíč>/<název> (bez přihlášení, ?stahnout=1), náhled soubor.php/<klíč>/w<px>/<název>
nahled.php       podepsaný náhled nahled.php/<id>/<px>/<platí do>/<podpis>/<název> pro média bez veřejného odkazu (adresy vydává API)
cron.php         pravidelné úlohy: cron.php?key=<cron_key> – denní záloha, kontrola aktualizací, úklid nahrávání, náhledů a protokolu
api.php          JSON API api.php/v1/… (klíč v Authorization: Bearer nebo X-Api-Key), popis help/sprava/api.md
mcp.php          MCP server pro AI klienty (Streamable HTTP, OAuth token tgoa_… nebo API klíč tgk_…), popis help/sprava/mcp.md
oauth.php        OAuth 2.1 pro MCP konektory: ?akce=metadata|metadata-zdroje|register|authorize|token|revoke
.well-known/     oauth-authorization-server a oauth-protected-resource (přepis v .htaccess na PHP soubory → oauth.php)
lib/             App (služby a moduly), Schema, Web (veřejný web), Komprese (hromadná komprese), Media (i náhledy a podpisy), Hledani, Metadata, Kategorie, Vydej, Api, ApiKlice, Mcp (nástroje MCP), ZAdresy, Ui, Vstup, Http, ProtokolDb, Chyba, autoload, bootstrap
stranky/         prihlaseni (ve vzhledu webu, Ui::prihlasovaci), prehled, galerie, medium (detail), komprese (průběh hromadné komprese), kategorie (pořadí přetažením), stitky (správa štítků), web (Veřejný web), api (klíče a připojení MCP), nastaveni, protokol, napoveda, souhlas (OAuth)
help/            nápověda v Markdownu (_obsah.json + sekce/stránka.md), vykresluje modul napoveda
assets/          verejne.css a verejne.js (veřejný web), style.css, app.js (nahrávání, štítky tagů `input[data-stitky]`, výběr tažením, okno náhledu, Passkey…), ikona.svg
data/            databáze galerie.sqlite, média (media/), náhledy (nahledy/, dají se kdykoli vytvořit znovu), části nahrávání (tmp/),
                 zálohy (backups/) – chráněno .htaccess
```

## Přihlášení
- Heslo je vždy záložní způsob; Google (jediný propojený účet, porovnává se `sub`) a Passkey se jen přidávají v **Nastavení → Zabezpečení**.
- Jeden společný zámek pokusů (modul prihlaseni `Zamek`) pro heslo, Google, Passkey i neplatný odkaz obnovy: 5 chyb → 5 minut.
- Obnova hesla (`TWB\Prihlaseni\Obnova`): odkaz `{base_url}/index.php?reset={token}` jen na e-mail z nastavení `reset_email`, platí 30 minut, jednou, nejvýš 1 žádost za 2 minuty; odpověď je vždy stejná.
  E-mail se posílá přes `mail()` s odesílatelem `mail_from`; `mail_to_file` v config.php (jen testy) ukládá e-maily do složky.
- Odhlášení po nečinnosti: nastavení `idle_minutes` (0 = nikdy, 5–1440), bez něj `session_timeout_min` z config.php (výchozí 120).
- Tabulky `passkeys` a `auth_tokens` nejsou v zálohách (`App::TABULKY`), nastavení zámku a obnovy jsou místní (`App::MISTNI`).

## Galerie (0.2)
- **Tabulka `media`** je z modulu galerie (soubory, názvy, druh, velikost, MD5, rozměry, originál před kompresí, tagy, archiv). Aplikace (schéma 2) přidává
  `category_id`, `note` a `public_key`; modul tyto sloupce nezná a nečte. Kategorie jsou v tabulce `categories` (je v zálohách, obnovuje se před `media`).
- **Nahrávání** (`nahrat.php`, `assets/app.js`): soubor po částech 2 MB (`App::CAST_NAHRANI`) přes `TWB\Galerie\Nahravani`, nejvýš 1 GB (`App::MAX_NAHRANI`),
  při výpadku 3 pokusy; po poslední části `Galerie::uloz` (kontrola typu i obsahu) a `Media::poNahrani` (veřejný klíč, kategorie). Nedokončené části starší než hodina se mažou při dalším nahrávání.
- **Veřejný odkaz** (`soubor.php`): klíč 24 hex znaků (96 bitů, `Media::novyKlic`), unikátní index. Funguje i pro archivovaná média; „Nový odkaz“ starý zneplatní,
  „Vypnout odkaz“ nastaví `public_key = NULL`. Po nahrazení souboru zůstává stejný (ETag = MD5, `max-age=3600`).
- **Vydání souborů** (`Vydej`): Range (přetáčení videa, 206/416), If-None-Match (304), `nosniff`, CSP `sandbox` (kromě PDF, které v sandboxu Chrome nezobrazí),
  `Content-Disposition` s názvem. Veřejné soubory navíc `Access-Control-Allow-Origin: *` a `X-Robots-Tag: noindex`.
- **Náhledy** (`Media::nahled`): obrázky delší než 480 px se pro mřížku zmenší do JPEG v `data/nahledy/<id>-<md5>.jpg`; obrázky nad 40 Mpx se posílají celé (paměť GD).
  Videa ukazuje prohlížeč z `media.php` (`preload="metadata"`), PDF ikonou.
- **Komprese**: nastavení modulu obrazky (`img_auto`, `img_max_w`, `img_max_h`, `img_quality`, `img_min_kb`) v Nastavení. Aplikace při první migraci nastaví `img_auto = 0` –
  odložená média se ukládají v plné kvalitě.

## ZIP a metadata (0.5)
- **Metadata** (`Metadata::cti`): bez knihoven. XMP = textový blok `<x:xmpmeta>` v prvních 4 MB souboru (JPEG, PNG, WebP, TIFF), čte se DOM bez sítě
  a s DOCTYPE se odmítne (XXE); IPTC přes `getimagesize` + `iptcparse` (UTF-8 podle 1:90, jinak Windows-1250); EXIF přes `exif_read_data`
  s `exif.encode_unicode = UTF-8` (Windows XP… pole). Přednost: XMP → IPTC → EXIF, štítky ze všech zdrojů bez opakování.
- **Nahrání** (`Media::nahraj`): společné pro `nahrat.php`, API i ZIP. Metadata se čtou z dočasného souboru ještě před `Galerie::uloz`
  (před kompresí); název = titulek + přípona (`Media::nazevZTitulku`), když ho nezadal klient API; štítky se přidají k zadaným tagům
  (`Media::spojTagy`, jen platné a nejvýš 10). Nahrazení souboru metadata nečte.
- **Autor a licence**: sloupce `media.author`, `license`, `license_url` (schéma 5), `Media::nastavAutora`; odkaz jen http(s).
- **ZIP** (`Media::nahrajZip`): jen obrázky (`Media::ZIP_PRIPONY`), i z podsložek; přeskočí složky, skryté soubory, `__MACOSX`, `Thumbs.db`
  a jiné typy (vrátí je v `preskoceno`); nejvýš 2 000 položek a 1 GB rozbaleně; každá položka se rozbaluje po 1 MB a nesmí být větší, než ZIP uvádí
  (zip bomba); zaheslované položky se odmítnou; jména z Windows v CP852 se převedou. Chybný obrázek se nahlásí v `chyby`, ostatní se uloží.

## API (0.3)
- **Směrování** v `Api::smeruj` (cesty `/`, `/media`, `/media/{id}`, `/media/{id}/soubor`, `/media/{id}/odkaz`, `/kategorie`, `/kategorie/{id}`, `/tagy`). Test hlídá,
  že každou cestu popisuje `help/sprava/api.md`. PATCH přijímá JSON; soubory jen POST (PHP multipart u PATCH/PUT nečte).
- **Klíče** (`ApiKlice`, tabulka `api_keys`, schéma 3): `tgk_` + 40 hex, v databázi SHA-256 a prvních 12 znaků; ukáže se jednou (stránka API, bez přesměrování
  a bez uložení do relace). Oprávnění `read` = jen GET/HEAD, `write` = vše. Tabulka se nezálohuje. Po 20 neplatných klíčích za 5 minut odpověď 429
  (počítadlo `api_fails` / `api_fail_since` je místní nastavení).
- **Úpravy** médií se nejdřív celé ověří a pak zapíšou v transakci (neplatný tag nezmění ani název). Neznámé pole = 400.
- **Stažení z adresy** (`ZAdresy`): jen http(s) na portech 80/443, bez jména a hesla v adrese, všechny IP adresy hostitele musí být veřejné
  (ne soukromé, rezervované, link-local, 100.64/10, IPv4 v IPv6), spojení přes `CURLOPT_RESOLVE` na ověřenou IP, přesměrování nejvýš 3 a každé se ověří,
  velikost se hlídá během stahování (1 GB). `stahovani_http` v config.php nahradí stahování (jen testy).
- **Typ souboru** (0.7.1) rozhoduje obsah: `Galerie::zjistiMime` (finfo, záloha podle prvních bajtů), `nazevSPriponou` doplní příponu k názvu bez povolené přípony. API nejdřív zkusí příponu z názvu poslaného souboru, MCP (`data_base64`) dá přednost obsahu před udaným `mime`.
- **Apache** předává hlavičku Authorization přes `SetEnvIf` v `.htaccess` (PHP jako CGI/FastCGI ji jinak nevidí); záloha je hlavička `X-Api-Key`.

## Galerie jako zdroj pro jiné aplikace (0.6)
- **Návrh** vychází z Knihovny médií Social Planneru 1.9.2 (`app/lib/stockimg.php`): aplikace volá zdroje **ze serveru**, výsledky převádí
  do společného tvaru (název, náhled ~320 px, stažení ≤ 2000 px, rozměry, trvalá adresa stránky kvůli duplicitám, autor, licence jako kód),
  obrázek si stáhne k sobě. Galerie je proto pro ostatní aplikace další zdroj s klíčem jen ke čtení; klíč pro prohlížeč (CORS) není potřeba.
- **Náhledy** (`Media::varianta`, `Media::NAHLEDY` = 150, 320, 640, 1280, 1920 px delší strany): JPEG s bílým podkladem v `data/nahledy/<id>-<md5>-<px>.jpg`,
  vzniknou při prvním použití; menší obrázek nebo nad 40 Mpx = původní soubor. Úklid smaže náhledy jiného obsahu i starý tvar `<id>-<md5>.jpg` z 0.5.
- **Adresy náhledů** (`Media::adresyNahledu`): médium s veřejným odkazem → `soubor.php/<klíč>/w<px>/<název>.jpg?v=<md5>` (cache rok, immutable);
  bez odkazu → `nahled.php/<id>/<px>/<platí do>/<HMAC>` (HMAC-SHA256 s místním nastavením `nahled_tajemstvi`, platnost zaokrouhlená na celé hodiny,
  1–2 h, delší platnost se odmítne). Obě s CORS `*` a `Cross-Origin-Resource-Policy: cross-origin`, takže jdou do `<img>` na jiném webu.
- **Licence**: modul `licence` (`TWB\Licence\Licence`: číselník `KODY` shodný s `IMG_LICENSES`, `vycisti`, `odhad`, `nazev`, `odkaz`, `uvedeni`).
  Sloupce `media.license_code`, `license_version` (schéma 6, dosavadní text se převede odhadem; „©…“ zůstane neurčený). Text `license` zůstává jako podrobnosti.
  Při nahrání obrázku se kód odhadne z metadat. Detail média: výběr licence, verze, podrobnosti, odkaz; zobrazí „Uvedení autora“.
- **API**: nová pole média `licence_kod`, `licence_verze`, `licence_nazev`, `licence_odkaz`, `atribuce` (`text`, `html`, `povinne`), `orientace`, `nahledy`,
  `nahledy_plati_do`, `stranka_url`; `GET /media/odkaz?url=` (detail, veřejný odkaz, náhled, adresa API – jen tento server), `GET /licence`,
  `GET /media/{id}/soubor?sirka=`; filtry `orientace`, `min_sirka`, `min_vyska`, `tagy` + `tagy_rezim`, `kategorie` i názvem, `id=1,2,3`, `razeni=nahodne` + `seme`.
- **Šetrnost**: čtení má `ETag` a `Cache-Control: private, no-cache` (If-None-Match → 304). Limit požadavků na klíč za minutu (`api_limit_za_minutu`
  v config.php, výchozí 300, 0 = vypnuto; sloupce `api_keys.rate_window`, `rate_count`), hlavičky `X-RateLimit-Limit`, `X-RateLimit-Remaining`, při překročení 429 + `Retry-After`.
- **Prompt pro napojení** jiné aplikace (adaptér hledání, odkaz, převod, stažení, licence): v projektových souborech `twb-galerie-api/prompt-napojeni-galerie.md`;
  totéž stručně v nápovědě `help/sprava/napojeni-aplikaci.md`.

## Hledání (0.6.1)
- `Hledani` (lib/Hledani.php): normalizace (malá písmena, bez diakritiky přes `Normalizer` NFD a záložní mapu pro hosting bez intl), výrazy z dotazu
  (slova, fráze v uvozovkách, nejvýš 10), skóre podle polí (`Hledani::VAHY`). `Media::seznam` nejdřív zúží řádky SQL filtry, pak hledá v PHP
  (bez FTS5: na hostingu nemusí být a diakritiku neumí; galerie jednoho uživatele má tisíce, ne miliony položek). Skóre jde k řádku jako `_skore`.

## Zobrazení galerie a okno náhledu (0.6.2)
- **Přepínač** nad mřížkou: `Mřížka` (náhled s názvem, rozměry, kategorií, tagy a odkazem), `Seznam` (řádek s malým náhledem, druhem a datem nahrání),
  `Jen média` (jen obrázky bez popisků, oříznuté do čtverců, zaškrtávátko se ukáže po najetí myší nebo když je něco vybráno). Volby jsou `Media::ZOBRAZENI`.
  Odkaz `?p=galerie&zobrazeni=<mrizka|seznam|media>` zobrazení přepne a uloží do nastavení `galerie_zobrazeni` (místní, obnova zálohy ho nemění);
  další stránky, filtry a hromadné akce už parametr nepotřebují. Všechna zobrazení mají stejné `<figure>`, takže hromadné akce i výběr tažením fungují ve všech.
- **Okno náhledu** (0.6.3 jednotné pro celou aplikaci, `assets/app.js` + `Ui::okno`): prvek s `data-otevrit-okno` uvnitř skupiny `data-okno-skupina`
  otevře médium v modálním okně; položky skupiny nesou atributy z `Ui::okno($m, $verejna, $src, $detail, $popis)` (`data-okno` druh, `data-okno-src`,
  název, popis, odkaz na detail, stažení, veřejný odkaz). Obrázek je náhled 1920 px (`Media::NAHLED_VELKY_PX`, `media.php?id=&nahled=1920`; menší obrázek
  se pošle celý), video se přehraje, PDF se ukáže v rámu. Šipky ← → (i tlačítka) listují skupinou, sousední obrázky se načtou dopředu; Esc, křížek nebo klik
  vedle okno zavře. Dole název, rozměry, pořadí a tlačítka Detail (ve stejné kartě, v detailu se skryje), Stáhnout a Kopírovat odkaz.
  Skupiny: mřížka galerie, Naposledy nahrané v přehledu, obrázek / PDF v detailu, „zobrazit“ u originálu před kompresí, „Otevřít“ u veřejného odkazu.
  **Nic se neotevírá v nové kartě**: Ctrl/Cmd+klik i prostřední tlačítko na náhledu otevřou detail média ve stejné kartě (0.6.4; kde položka
  nemá detail, tedy v detailu samotném, otevřou okno); na detail vede také název média a tlačítko Detail v okně. Shift+klik otevře okno.
  V nové kartě zůstává jen externí odkaz „podmínky licence“.
- `media.php?nahled=<px>` vydá variantu `Media::varianta` pro px z `Media::NAHLEDY` (ETag obsahuje velikost); `nahled=1` zůstává 480 px pro mřížku.

## MCP server (0.7)
Účel: AI asistent (Claude, ChatGPT …) pošle médium, které vytvořil, rovnou do galerie – i s názvem, tagy, kategorií a údaji o AI.

- **Adresa** `{base_url}/mcp.php`, Streamable HTTP bez trvalého spojení (POST = JSON-RPC, odpověď JSON; GET 405, DELETE 204, OPTIONS 204 s CORS).
  Protokol, verze (2024-11-05 až 2025-11-25 s `initialize`, bezstavová 2026-07-28 se `server/discover`) a chyby řeší modul **`mcp`** (`TWB\Mcp\Server`), převzato z MCP Social Planneru.
- **Přihlášení** (v `mcp.php`): token z `Authorization: Bearer …`
  - `tgk_…` = API klíč galerie (Claude Code, skripty): stejný zámek po neplatných klíčích a limit požadavků jako API; klíč Čtení = oprávnění `read`, Čtení i zápis = `read write`.
  - `tgoa_…` = OAuth přístupový token (`TWB\Mcp\OAuth`): konektor v Claude.ai / ChatGPT. Dynamická registrace klienta, PKCE S256, kód 5 min, přístupový token 1 h,
    refresh 90 dní s rotací, v databázi jen SHA-256. Souhlas `stranky/souhlas.php` (oauth.php?akce=authorize) vyžaduje přihlášení do administrace
    (nepřihlášeného pošle na přihlášení a `index.php` ho vrátí zpět přes `$_SESSION['po_prihlaseni']`); zápis jde při souhlasu odškrtnout.
    Opětovné připojení téže aplikace zruší starší připojení. Připojení jsou na stránce **API a MCP** (odebrání zruší všechny tokeny).
  - bez platného tokenu 401 s `WWW-Authenticate: Bearer resource_metadata="{base_url}/oauth.php?akce=metadata-zdroje"`.
- **Metadata**: `/.well-known/oauth-authorization-server` (RFC 8414) a `/.well-known/oauth-protected-resource` (RFC 9728) – `.well-known/.htaccess` přepisuje na PHP soubory.
  Aplikace proto musí běžet v kořeni domény.
- **Tabulky** modulu: `oauth_clients`, `oauth_grants`, `oauth_codes`, `oauth_tokens` (migrace `mcp` v `module_versions`); nejsou v zálohách.
  `App::migrujPodlePotreby()` (api.php, mcp.php, oauth.php) spustí migraci i u instalace, kde je schéma aplikace aktuální, ale chybí tabulky modulu.
- **Nástroje** (`MediaGalerie\Mcp`, české názvy jako v Social Planneru) volají `Api::vnitrni()` – stejné cesty, kontroly a odpovědi jako API v1:
  `nahraj_medium` (zápis; `url` nebo `data_base64` do 20 MB, i `data:` URI; bez přípony se určí podle `mime` nebo obsahu; ZIP se rozbalí a od 0.7.2 dostane autora, licenci i údaje o AI každý obrázek),
  `hledej_media` (stručné položky, nejvýš 50 na stránku), `detail_media` (id nebo odkaz), `uprav_medium` (zápis), `seznam_kategorii`,
  `vytvor_kategorii` (zápis), `seznam_licenci`, `seznam_tagu`. Mazat přes MCP nejde. Kategorie jde zadat id nebo názvem.
- **Médium z AI**: `ai_model` / `ai_prompt` → licence `ai` (pokud není `licence_kod`), autor = model (pokud není `autor`), do poznámky „Vytvořeno AI (model).“ a „Prompt: …“
  (poznámka do 5000 znaků, prompt se zkrátí) – fulltext pak najde médium i podle promptu. Autor a licence se ověří před uložením souboru.
- Každý zápis přes MCP je v protokolu i s klientem (`MCP (Claude): nahraj_medium`).
- **Připojení v Claude**: Nastavení → Konektory → Přidat vlastní konektor → adresa `https://galerie.kazbo.eu/mcp.php` (OAuth Client ID nechat prázdné) → přihlásit se do galerie
  a povolit. Claude Code: `claude mcp add --transport http galerie https://galerie.kazbo.eu/mcp.php --header "Authorization: Bearer tgk_…"`.

## Veřejný web (0.8)
- **Adresy**: `.htaccess` má `DirectoryIndex verejne.php index.php`, takže `https://galerie.kazbo.eu/` je veřejný web a administrace zůstává
  na `index.php` (přihlášení, `?p=…`, odkaz obnovy hesla, Google, OAuth – vše míří na `index.php` výslovně). Odkazy webu jsou `./`, `?s=galerie`,
  `?s=galerie&k=<id>-<název>` a `?s=o-galerii`; `index.php` s `s=` a bez `p=` (jen GET) předá na `verejne.php`, kdyby hosting `DirectoryIndex` nepoužil.
  Odkaz Přihlášení do administrace (v patičce, od 0.8.14 už ne v záhlaví) vede na `index.php?p=prehled`.
- **Vyhledávání (0.8.14)**: `?s=hledat&q=…[&q_rezim=kterykoli][&strana=N]`. `Web::hledej($q, $vse, $strana)` projde veřejné obrázky
  (podmínka `VEREJNA`) a ohodnotí je `Hledani::skore` – stejný fulltext jako `api.php/v1/media?q=` (výrazy `Hledani::vyrazy`, nejvýš 10 slov,
  dotaz zkrácený na `Web::MAX_DOTAZ` = 200 znaků), řazení podle skóre, při shodě nejnovější, `Web::NA_STRANKU` = 36 na stránku (dělitelné
  sloupci mřížky). Formulář `VerejneRozvrzeni::hledaciPole` (GET na `verejne.php`, bez JS) je v záhlaví webu i přihlášení (parametr `$hledani`
  funkce `zahlavi` nahradil `$admin`); vypnutý web (záhlaví jen s logem) pole nemá. Stránka výsledků posílá `X-Robots-Tag: noindex, follow`.
- **Co je veřejné** (`MediaGalerie\Web`, podmínka `VEREJNA`): kategorie s `categories.web_public = 1` a v ní média `kind = image`, `archived_at IS NULL`,
  `public_key IS NOT NULL`. Výchozí stav po aktualizaci: žádná kategorie veřejná, web ukáže „Galerie se připravuje“. Vypnutý veřejný odkaz
  fotku z webu odebere. Videa, PDF a originály se na webu neukazují.
- **Obrázky** jsou trvalé náhledy veřejného odkazu (`Media::adresyNahledu`, 640 px v kartách a mřížce, 1920 px úvodní fotka a okno náhledu),
  takže je drží mezipaměť prohlížeče a nová podepsaná adresa není potřeba.
- **Schéma 7**: `categories.web_public`, `web_description`, `web_cover_id` (obálka; když není veřejná, nejnovější fotka), `web_order` (pořadí, pak název).
- **Nastavení** `web` (JSON, je v zálohách): zapnuto, název, štítek, nadpis, podnadpis, tlačítko, poznámka, `uvod_id` (úvodní fotka – obrázek
  s veřejným odkazem mimo archiv; bez ní obálka první veřejné kategorie), vybrané galerie (nadpis, podnadpis, počet 0–12), doporučené fotografie (nadpis, podnadpis, sloupce, řádky), text O galerii
  (Markdown modulu napoveda), patička, tlačítko administrace, `noindex`; reklama (`reklama_zapnuto`, `reklama` = kód pro `Web::POZICE`, `ads_txt`),
  měření (`mereni_zapnuto`, `mereni_kod`, `mereni_umisteni` konec/hlavicka), GDPR (`cookies_souhlas`, `zasady_zapnuto`, `provozovatel`, `ico`,
  `email`, `adresa`, `nazev_stranky`, `zasady_text`). Administrace ukládá po částech (`Web::uloz($cast, $_POST)`, `Web::CASTI`). Vypnutý web
  přesměruje na `index.php` (kromě zásad a ads.txt).
- **Úvodní fotky (0.8.11)**: nastavení `uvod_ids` (až `Web::MAX_UVODNI` = 5, pořadí jako ve formuláři), `uvod_id` = první z nich (starší
  klienti; nastavení z 0.8.10 s jen `uvod_id` se při čtení převede). Formulář posílá `uvod_1` … `uvod_5` (prázdné a opakované se vynechají),
  starší formulář `uvod_id`, bez obojího zůstane seznam beze změny. `Web::uvodniFotky()` = platné zvolené (veřejný odkaz, ne archiv),
  `Web::uvodni()` = náhodně jedna z nich, bez nich obálka první veřejné kategorie. `nastavUvodni` přidá na konec (místo po neplatné se uvolní,
  víc než pět = chyba), `odeberUvodni`, `jeUvodni`. Hlavní stránka má `Cache-Control: no-cache`, aby se při novém načtení opravdu vybrala jiná.
- **Vlastní logo (0.8.11)**: tabulka `web_files` (schéma 9; `name` = `logo`, `mime`, `data` v base64 – záloha je JSON, `md5`, `width`, `height`,
  `updated_at`; je v `App::TABULKY`, takže v zálohách). `Web::ulozLogo($_FILES['logo'])` / `ulozLogoData()` pozná typ podle obsahu (PNG, JPEG,
  WebP, GIF přes `getimagesize`, SVG podle kořene `<svg>`; rozměry z width/height nebo viewBox), nejvýš `Web::LOGO_MAX` (1 MB), rastr aspoň 16 px;
  `smazLogo()`, `logo()` (údaje bez obsahu), `logoAdresa()` = `logo.php?v=<otisk>`. `logo.php` je veřejné, s `?v=` platným otiskem
  `max-age=31536000, immutable`, ETag/304, CSP se `sandbox` (SVG otevřené přímo nic nespustí; v `<img>` se skripty nespouštějí vůbec).
  `VerejneRozvrzeni::zahlavi(..., $logo)` a `Ui::logoAdministrace()`: s logem `<img class="logo-obrazek">`, název jen při `logo_nazev`
  (jinak je název v `alt`). Formulář Základ a texty je `multipart/form-data`; skryté `logo_nazev_pole` odliší nezaškrtnutý vypínač od staršího klienta.
- **Doporučené fotografie (0.8.4)**: `media.featured` (schéma 8, index `media_featured`), `Media::nastavDoporucene($ids, bool)`, filtr `doporucene`
  v `Media::seznam`. `Web::doporucene()` vybere `ORDER BY RANDOM()` z `featured = 1 AND VEREJNA`, počet = `doporucene_sloupce` (3–8, `Web::SLOUPCE`)
  × `doporucene_radky` (1–5, `Web::RADKY`); nastavení `doporucene_nadpis`, `doporucene_podnadpis` (chybí-li pole ve formuláři, zůstane dosavadní
  hodnota; mimo rozsah se při čtení srovná). Sekce `<section class="sekce sekce-doporucene">` je na hlavní stránce pod vybranými galeriemi;
  mřížka `fotky doporucene sloupce-N` (CSS proměnná `--sloupce`, bez `style=` kvůli CSP; ≤ 1100 px nejvýš 6, ≤ 860 px 4, ≤ 640 px 3, ≤ 420 px 2).
  Bez veřejných doporučených se sekce nevypíše. `Web::procNeniNaWebu` – důvod v detailu média. API: pole `doporucena`, PATCH `doporucena`, filtr `doporucene`.
- **Doporučené mimo web (0.8.7)**: `Web::doporuceneMimoWeb()` vrátí doporučená média, pro která `Web::procNeniNaWebu` dá důvod (id, nazev, kategorie, duvod; nejnovější první); stránka `web` je vypíše v `<details class="doporucene-mimo-web">`, jen když jich je víc než nula.
- **Mřížky jen v celých řádcích (0.8.5)**: počet sloupců se nevolí `auto-fill`, ale container query podle šířky obalu (`.galerie-obal` v administraci,
  `.fotky-obal` na webu; CSS proměnná `--sloupce`) jen z dělitelů velikosti stránky: administrace `Media::NA_STRANKU` = 48 → mřížka 2/3/4/6/8,
  Jen média 3/4/6/8/12, Seznam 1; web `Web::NA_STRANKU` = 36 a Nejnovější 12 → 2/3/4/6. Při změně velikosti stránky hlídat dělitelnost.
  Doporučené: `Web::viditelneDoporucene($pocet, $sloupce, $radky)` spočte pro pásma šířky `Web::PASMA_DOPORUCENYCH` (d > 1100 px, m1100, m860, m640, m420;
  sloupce v pásmu `Web::sloupceVPasmu`, shodně s `assets/verejne.css`) kolik fotek ukázat – nejvýš sloupce v pásmu × řádky (od 0.8.6 i s neúplným
  posledním řádkem, nic se nezaokrouhluje dolů); fotky navíc dostanou třídu `skryt-<pásmo>` a v CSS se v tom pásmu skryjí (okno náhledu je přeskočí).
- **Reklama a měření (0.8.3)**: kód se vloží bez escapování (`<aside class="reklama reklama-<pozice>">`, měření před `</body>` nebo na konec `<head>`).
  Zadává ho jen přihlášený správce (v administraci se jen escapovaně ukáže v poli); kontroluje se jen délka (`Web::MAX_KOD` = 20 000 znaků).
  Nastavení z 0.8.0–0.8.2 se převede při čtení: kód zobrazené plochy `banner1`/`banner2` → `pod_uvodem`/`pod_galeriemi`, `kod_hlavicka` → měření v hlavičce.
  0.8.9: pozice `pod_uvodem`, `pod_galeriemi` (v administraci „Před fotografiemi“: hlavní stránka před doporučenými, Galerie před nejnovějšími,
  v galerii kategorie se nevypisuje) a `pred_patickou`. Kód uschovaný verzí 0.8.8 v `reklama_odlozena` se při čtení vrátí do prázdné `pod_galeriemi`.
- **Štítek „Reklama“ (0.8.12)**: `reklama_stitek` = pro každou pozici `Web::POZICE` true/false (výchozí false, starší nastavení bez klíče = vypnuto).
  Zapnutý přidá na začátek vkládaného kódu `<p class="reklama-stitek">Reklama</p>` – je tedy i uvnitř `<template data-souhlas="reklama">`,
  takže se bez souhlasu neukáže nad prázdným místem. Vzhled lze změnit vlastním CSS.
- **Vlastní CSS (0.8.12)**: karta `css` (`vlastni_css_zapnuto`, `vlastni_css`, `Web::MAX_CSS` = 50 000 znaků; `Web::cistiCss` sjednotí konce řádků
  a odstraní řídicí znaky). CSS se do HTML nevkládá: stránky mají `<link rel="stylesheet" href="verejne.php?s=vlastni.css&v=<md5 10 znaků>">`
  za `assets/verejne.css` a `verejne.php?s=vlastni.css` ho vydá jako `text/css` s `nosniff` (s otiskem `immutable` na rok, bez CSS 404).
  Proto stačí přísné CSP `style-src 'self'` a obsah nemůže ukončit `</style>` a vložit HTML či skript. Funguje i při vypnutém webu (stránka zásad).
  Přihlášení ani administrace vlastní CSS nenačítají – chybou ve stylech se nedá zablokovat přístup k nastavení.
- **Souhlas s cookies**: `Web::kategorieSouhlasu` (jen vyplněné měření/reklama). Se souhlasem je kód v `<template data-souhlas="mereni|reklama">`
  a lišta `[data-cookies]`; `assets/verejne.js` po povolení šablonu nahradí obsahem a skripty vytvoří znovu (aby se spustily). Volba v cookie
  `twbg_souhlas` (`mereni=1&reklama=0`, rok, SameSite=Lax). Odvolání už spuštěné kategorie stránku načte znovu. Bez JS se kód nenačte.
- **Zásady** `?s=zasady-ochrany-osobnich-udaju` (`.htaccess` přepíše i `/zasady-ochrany-osobnich-udaju`): vlastní Markdown, jinak `Web::vzorZasad`
  podle údajů a zapnutých funkcí. Provozovatel a e-mail jsou povinné při zveřejnění, IČO 8 číslic.
- **ads.txt**: `.htaccess` (mod_rewrite) přepíše `/ads.txt` na `verejne.php?s=ads.txt` (jde i `index.php?s=ads.txt`), vydá `text/plain` z `ads_txt`,
  prázdné = 404.
- **Hlavičky**: `Cache-Control: public, max-age=60`, CSP jen vlastní skripty a styly, `X-Frame-Options: SAMEORIGIN`. Když stránka obsahuje reklamní
  nebo měřicí kód (i jako šablonu čekající na souhlas), `Web::csp(true)` povolí `https:` a `'unsafe-inline'` pro skripty, styly, rámečky a spojení (AdSense a Sklik
  načítají skripty z mnoha domén a vkládají vložené skripty); `frame-ancestors`, `base-uri` a `form-action` zůstávají `'self'`. Skript `assets/verejne.js` (menu na mobilu, okno
  náhledu se šipkami, Esc a posunem prstu), styl `assets/verejne.css` (bez externích písem).

## Hromadná komprese (0.8)
- Galerie → hromadná akce **Komprimovat obrázky**: formát JPEG (průhledné zůstanou PNG) nebo WebP, kvalita 40–95, největší rozměr (`Komprese::ROZMERY`),
  **Ponechat originál** (výchozí) a **Zachovat metadata** (JPEG → JPEG: EXIF s orientací 1, XMP, IPTC, ICC; modul obrazky 0.2.0).
- **Po krocích** (`MediaGalerie\Komprese`): úloha v místním nastavení `komprese_uloha`, stránka `?p=komprese` volá `akce=krok` (JSON, `Accept: application/json`)
  dokud není hotovo; krok trvá nejvýš 8 s a aspoň jeden obrázek, `set_time_limit(120)`, `ignore_user_abort`. Před každým obrázkem se zapíše `rozpracovano`;
  kdyby PHP spadlo (paměť), další krok obrázek přeskočí jako chybu. Bez JS tlačítko Pokračovat. Přerušit = už hotové zůstanou.
- **Originály**: s ponecháním zůstává `orig_filename` (návrat v detailu, další komprese vždy z originálu), takže místo na disku přibude zmenšená kopie.
  Bez ponechání se originál i předchozí verze smažou (`Galerie::komprimujPodrobne(..., ponechatOriginal: false)`) a místo se uvolní; aplikace se předem zeptá.
  Výsledek, který není menší než dosavadní soubor, se zahodí (`jenMensi`).
- **Souhrn**: počet zkomprimovaných, přeskočených a chyb, velikost vydávaných souborů před a po, změna místa na disku; zapíše se do protokolu.

## Úprava obrázku (0.8.13)
- Detail média → **Upravit obrázek** (rozbalovací karta pod údaji, odkaz `#uprava` ji otevře; nic se neotevírá v nové kartě). Nabízí se u obrázků kromě animovaného GIFu.
- **Editor** (`assets/app.js`, bez knihoven): náhled na `<canvas>` s otočením a překlopením, nad ním výřez s osmi úchyty (s poměrem stran jen rohy),
  tažení mimo výřez nakreslí nový, uvnitř ho posune, šipky na zaměřeném výřezu posunou o 1 % (Shift 10 %). Otočení a překlopení výřez přenesou na stejné
  místo fotky (s poměrem se při otočení přepne *Prohodit*). Pod náhledem výsledný rozměr v px; *Uložit úpravu* je aktivní jen při skutečné změně.
- **Formulář** `akce=upravit`: `otoceni` (0/90/180/270 po směru hodin), `preklopit_h`, `preklopit_v` (po otočení), výřez `orez_x/y/w/h` jako podíl 0–1
  z otočeného obrázku (nezávisí na velikosti náhledu) a `pomer` (`16:9`, prohozený `9:16`). Server (`Obrazky::upravaZFormulare`, `Obrazky::vyrez`)
  hodnoty omezí a výřez v poměru stran zarovná na celé násobky (16:9 → přesně 1920×1080), obojí překlopení převede na otočení o 180°.
- **Zpracování** (`Galerie::upravObrazek`, `Obrazky::uprav`): nejdřív otočení podle EXIF, pak otočení, překlopení a ořez. JPEG zůstane JPEG
  (kvalita 92, EXIF/XMP/IPTC/ICC s orientací 1), PNG s průhledností, WebP; GIF a BMP se uloží jako PNG. Vychází z aktuálního souboru, takže úpravy jdou skládat.
- **Originál**: když položka ještě nemá `orig_filename`, stane se jím dosavadní soubor; jinak (už zkomprimováno nebo upraveno) originál zůstává a předchozí
  verze se smaže. *Vrátit původní soubor* vrátí originál a vymaže `edits`. Sloupec `edits` (schéma 10) drží popis úprav („otočeno o 90° doprava; oříznuto 16:9 (1920×1080 px)“);
  podle něj komprese (jednotlivá i hromadná) vychází z upravené verze, ne z originálu – jinak by úprava zmizela. Komprese bez ponechání originálu, nahrazení
  souboru a návrat `edits` vymažou.
- **Mezipaměti**: upravený soubor má nové md5 – adresy `media.php?…&v=` i `soubor.php?…&v=` se změní, ETag i náhledy (`data/nahledy/<id>-<md5>-<px>.jpg`)
  vzniknou znovu, staré smaže `uklidNahledy`. Veřejný odkaz (klíč) zůstává stejný. Podepsané adresy náhledů platí dál a vydají už nový obsah.

## Matomo a vlastní skripty (0.8.17)
- **Nastavení** (`web` JSON): `matomo_url` (sjednoceno `Web::matomoAdresa` na `https://server/cesta/`, jen https, bez dotazu; `matomo.php`/`matomo.js`/`index.php` na konci se odebere),
  `matomo_id` (kladné celé číslo), `matomo_bez_cookies`; adresa a ID jen obojí nebo nic. `Web::matomo($n)` vrací údaje jen se zapnutým měřením.
  `Web::meri()` platí i pro samotný Matomo, `Web::maMericiKod()` jen pro ručně vložený kód. Formulář bez polí Matoma (starší klient) je nemění.
- **Veřejný web** (`verejne.php`): před `</head>` `<script src="assets/matomo.js" data-url data-id [data-bez-cookies] [data-hledat data-pocet] defer>`;
  `assets/matomo.js` čte `document.currentScript` a naplní `_paq` (`disableCookies`, `trackPageView` nebo na stránce hledání `trackSiteSearch`, `setTrackerUrl`, `setSiteId`)
  a načte `<server>/matomo.js`. Bez vloženého kódu zůstává CSP přísné, jen `script-src` a `connect-src` dostanou původ serveru (`Web::csp($sKodem, Web::puvod(...))`).
  Se souhlasem s cookies je značka v `<template data-souhlas="mereni">` a oživí ji `assets/verejne.js` jako ostatní kód.
- **Vlastní skripty** (karta `skripty`, `Web::MISTA_SKRIPTU`): `skripty[head_zacatek|head_konec|body_zacatek|body_konec]` (max `MAX_KOD`), `skripty_souhlas[…]`
  = `vzdy|mereni|reklama` (výchozí `mereni`), vypínač `skripty_zapnuto`. „Za `<head>`“ se vkládá hned za `<meta charset>` (kódování musí zůstat první),
  „před `</head>`“ za Matomo a měřicí kód v hlavičce, „za `<body>`“ před záhlaví, „před `</body>`“ za měřicí kód na konci. Skript čekající na souhlas přidá
  svou kategorii do cookie lišty (`Web::skriptCeka`, `Web::kategorieSouhlasu`); stránka s vlastním skriptem má volnější CSP jako s reklamou.

## Úvodní fotky na Přehledu a ikony u karty média (0.8.16)
- **Přehled** (`stranky/prehled.php`): karta `.prehled-uvodni` z `Web::uvodniFotky()` (jen ty, které web teď může ukázat, v pořadí `uvod_ids`);
  rozdíl proti počtu `uvod_ids` = varování. Náhled `media.php?nahled=640`, `object-position` podle ohniska (administrace inline styl povoluje), u celé fotky `contain`.
  Mřížka `.uvodni-fotky`: od šířky karty 640 px pět sloupců (1–2 fotky ve třech), užší plocha posuvný pás – žádná fotka se neskryje.
- **Galerie** (`stranky/galerie.php`): u každé karty `<div class="akce-medium">` za `figcaption`; karta v mřížce je flex sloupec, takže ikony sedí u spodního okraje
  a v řádku ve stejné výšce. Archiv / vrácení / smazání posílá `<form id="akce-medium">` (tlačítka `form="akce-medium" name="medium" value="akce:id"`),
  zpracování před hromadnými akcemi, platné jen `archivovat|vratit|smazat`. Potvrzení `data-potvrdit-tlacitko` (`assets/app.js`), kopírování u ikony ukáže na chvíli ✓.
  Ikony `upravit`, `odkaz`, `archiv`, `vratit`, `smazat` v `Ui::IKONY` (Feather).

## Ohnisko a celá fotka (0.8.15)
- **Data**: `media.focus_x`, `media.focus_y` (celá procenta 0–100 zleva a shora, `NULL` = bez ohniska) a `media.show_whole` (0/1), schéma 11.
  `Media::nastavOhnisko($id, $x, $y, $cela)` (obě souřadnice, nebo žádná), `Media::zrusOhnisko($id)`, `Media::ohnisko($radek)` → `{x, y}` / `null`.
- **Detail média** (`stranky/medium.php`, `akce=ohnisko` s poli `focus_x`, `focus_y`, `cela`; `akce=ohnisko-zrusit`): karta `#ohnisko` se zmenšenou fotkou,
  bod se nastaví klepnutím nebo tažením (pointer události, `assets/app.js`), čísla jdou zadat i ručně (funguje i bez JS). Náhledy výřezů: úvodní fotka počítač
  (poměr 1440×390 jako `.hero` při šířce 1440 px) a mobil (100:56 jako `.hero-fotka` 56vw), mřížka 4:3, karta galerie 5:3; bez ohniska ukazují výchozí polohu (úvod 50 % 60 %, jinde střed).
- **Veřejný web** (`Web::fotkaHtml($m, $src, $trida, $atributy)`): s ohniskem `<img class="… ohnisko ox-30 oy-25">`, v `assets/verejne.css` je
  `img.ohnisko { object-position: var(--ox) var(--oy) }` a třídy `ox-0…100`, `oy-0…100` – CSP webu (`style-src 'self'`) inline styl nepovolí.
  S celou fotkou `<span class="… cela-obal">` se dvěma `<img>`: `cela-pozadi` (cover, `blur(22px)`, zvětšené) a `cela-popredi` (contain).
  Použito v úvodní fotce (`hero-fotka`), na pozadí přihlášení (`prihlaseni-fotka`, `Ui::prihlaseni`), v mřížkách (`.foto`) a kartách galerií (`.karta-obrazek`).
- **Zrušení**: po `akce=upravit` (ořez, otočení) a vrácení upraveného originálu se ohnisko vymaže a hláška to řekne; nahrazení souboru (`Media::nahraj`
  s `$nahradit`) také. Komprese ohnisko nechá – mění jen velikost, procenta platí dál. Volba celé fotky zůstává vždy.
- **API / MCP**: v médiu `ohnisko` ({x, y} / null) a `cela_fotka` (bool); `PATCH media/{id}` a nástroj `uprav_medium` je přijmou (jen u obrázku).

## Zálohy, aktualizace a cron (0.4)
- **Zálohy** (modul zalohy, `App::zalohy`): šifrovaný ZIP `twb-galerie-…zip` v `data/backups/` s tabulkami `App::TABULKY` a skupinou souborů `media`
  (média i originály). Denní záloha z cronu (`backup_auto`, nutné heslo záloh), ruční v Nastavení. Obnova: výběr nebo nahrání souboru → náhled
  (počet médií, kategorií, souborů; potvrzení v relaci `twbg_obnova` platí 10 minut a jednou) → pojistná záloha → obnova. Místní nastavení (`App::MISTNI`),
  heslo, Passkey a API klíče zůstávají. Veřejné odkazy jsou v tabulce `media`, takže po obnově platí ty ze zálohy.
- **Aktualizace** (modul aktualizace): Update Server, slug `twb-galerie`, kořen balíčku `twb-galerie/`, `config.php` a `data/` se nemění; `update_token` v config.php.
- **Cron**: klíč `cron_key` (instalace vygeneruje náhodný), čas posledního běhu `cron_last_run`; přehled upozorní, když cron neběží 2 dny, když chybí heslo záloh
  nebo je k dispozici nová verze.

## Testy a vydání
```
php tests/run.php twb-galerie              # testy aplikace (vestavěný server PHP)
php tools/sestavit.php twb-galerie         # dist/twb-galerie-<verze>-full.zip a -update.zip
```

## Instalace (Wedos NoLimit)
1. Nahrát obsah `twb-galerie-<verze>-full.zip` (složka `twb-galerie/`) přes FTP do kořene domény galerie.kazbo.eu.
2. Otevřít `https://galerie.kazbo.eu/` → instalace vytvoří `config.php` (s náhodným `cron_key`) a databázi, nastaví heslo a e-mail pro obnovu hesla.
3. V `config.php` doplnit podle potřeby `google_client_id`, `google_client_secret` (přesměrování `https://galerie.kazbo.eu/google.php`) a `update_token`.
4. V PHP na Wedosu zvýšit `upload_max_filesize` a `post_max_size` aspoň na 8 MB (nahrávání jde po 2 MB částech).
5. V administraci Wedos nastavit cron na adresu z Nastavení → Systém (každých 5–15 minut).
6. Nastavení → Zálohy: heslo záloh. Google účet a Passkey se propojují v Nastavení → Zabezpečení, API klíče na stránce API.
