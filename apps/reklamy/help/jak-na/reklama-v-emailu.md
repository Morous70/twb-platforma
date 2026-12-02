---
titulek: Reklama v e-mailu a newsletteru
sekce: jak-na
admin: ne
souvisi: zpusoby-vlozeni, weby-a-zony, druhy-banneru, statistiky
klicova: e-mail, newsletter, mailchimp, obrázek s odkazem, uniqid, gmail, outlook, apple mail
---
# Reklama v e-mailu a newsletteru

Banner jde vložit i do e-mailu: po otevření zprávy se zobrazí banner zóny a kliknutí vede na jeho cíl. Funguje to jako zóna „E-mail/newsletter“ v Revive.

## Jak na to
1. Založte (nebo použijte) zónu, třeba web „Newsletter“ a zónu 600×200. Přiřaďte jí kampaně nebo bannery jako u webu.
2. V zóně otevřete **Kód pro vložení → E-mail a newsletter**.
3. Do pole **Značka příjemce** napište značku, kterou váš rozesílací nástroj v každém e-mailu nahradí hodnotou příjemce – v Mailchimpu `*|UNIQID|*`,
   jinde značku s ID kontaktu nebo zprávy. Klikněte na **Upravit kód**.
4. Kód vložte do šablony e-mailu jako HTML (blok „Kód“ / „HTML“).

Kód je obyčejný odkaz s obrázkem: obrázek se načítá z `…/d/obr.php?zona=…&n=…`, kliknutí vede přes `…/d/klik.php?zona=…&n=…`.
Obě adresy mají stejnou hodnotu `n`, proto kliknutí vede vždy na banner, který čtenář viděl. Když zprávu otevře znovu, uvidí stejný banner (dokud ho zóna může zobrazit – kampaň neskončila, nevyčerpala limit).

Bez značky v kódu zůstane `NAHODNE`; nahraďte ho v obou adresách stejnou hodnotou. Jedna hodnota pro celou rozesílku také funguje, všichni čtenáři pak uvidí stejný banner.
Značka s e-mailovou adresou se do databáze neukládá, jen její otisk.

## Co v e-mailu jde
- Jen **obrázkové bannery a slidy** (JPG, PNG, GIF, i animovaný GIF). HTML a HTML5 bannery v e-mailu nefungují – zóna je pro e-mail přeskočí.
- **Responzivní zóna**: e-mail neumí změřit místo, proto v kódu zvolíte **nejširší banner** (výchozí je největší rozměr do 600 px). Vybere se nejširší banner, který se do této šířky vejde.
- Kampaň cílená na stránku nebo na to, odkud návštěvník přišel, se v e-mailu nezobrazí (e-mail žádnou stránku nemá). Cílení na čas, den, zařízení a jazyk funguje.

## Omezení e-mailových programů
- **Outlook** a některé webmaily obrázky ve výchozím stavu blokují, dokud je čtenář nepovolí – banner se pak nezobrazí ani nezapočítá.
- **Gmail** načítá obrázky přes svůj server a ukládá si je. Opakované otevření se proto často nezapočítá a zařízení ve statistikách bývá „počítač“.
- **Apple Mail** (ochrana soukromí) stahuje obrázky předem, i když zprávu nikdo neotevře – zobrazení se započítá i nepřečteným zprávám.
- Počty zobrazení z e-mailů jsou proto jen orientační. Spolehlivější jsou **prokliky** a **konverze**.

Záznam „hodnota `n` → banner“ se po 30 dnech smaže (cron). Kliknutí ve starší zprávě pak vede na banner, který by zóna zobrazila teď.
