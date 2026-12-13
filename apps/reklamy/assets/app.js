// TWB Reklamy – drobnosti administrace: potvrzení akcí, menu, náhled banneru, Passkey, formulář banneru, odhlášení po nečinnosti.
(function () {
  'use strict';

  // Potvrzení před odesláním (smazání apod.)
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (f.dataset && f.dataset.potvrdit && !window.confirm(f.dataset.potvrdit)) e.preventDefault();
  });

  // Přepínač postranního menu: na počítači menu skryje (zapamatuje se), na mobilu ho vysune přes obsah (klik na závoj ho zavře)
  var uzky = window.matchMedia('(max-width: 991.98px)');
  document.querySelectorAll('[data-prepni="menu"]').forEach(function (b) {
    b.addEventListener('click', function () {
      if (uzky.matches) {
        document.body.classList.toggle('menu-otevrene');
      } else {
        var skryte = document.documentElement.classList.toggle('menu-skryte');
        try { localStorage.setItem('twbr-menu', skryte ? 'skryte' : ''); } catch (e) { /* soukromé okno */ }
      }
      var prepinac = document.querySelector('.menu-prepinac');
      if (prepinac) prepinac.setAttribute('aria-expanded', String(uzky.matches ? document.body.classList.contains('menu-otevrene') : !document.documentElement.classList.contains('menu-skryte')));
    });
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') document.body.classList.remove('menu-otevrene'); });

  // Kopírování kódu do schránky
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-kopirovat]');
    if (!b) return;
    var el = document.getElementById(b.dataset.kopirovat);
    if (!el) return;
    var text = el.value !== undefined ? el.value : el.textContent;
    (navigator.clipboard ? navigator.clipboard.writeText(text) : Promise.reject()).then(function () {
      var p = b.textContent; b.textContent = 'Zkopírováno'; setTimeout(function () { b.textContent = p; }, 1500);
    }, function () { if (el.select) el.select(); });
  });

  // Náhled banneru v modálním okně (tlačítko s okem v seznamech bannerů): obrázek přímo, HTML a HTML5 v izolovaném rámu
  var okno = null;
  function zavriNahled() {
    if (!okno) return;
    okno.querySelector('.nahled-okno-obsah').innerHTML = '';   // zastaví animace a skripty banneru
    if (okno.open) okno.close();
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-nahled]');
    if (!b) return;
    e.preventDefault();
    if (!okno) {
      okno = document.createElement('dialog');
      okno.className = 'nahled-okno';
      okno.setAttribute('aria-labelledby', 'nahled-okno-nazev');
      okno.innerHTML = '<div class="nahled-okno-hlava"><h2 id="nahled-okno-nazev"></h2><span class="slabe mala nahled-okno-rozmer"></span>'
        + '<button type="button" class="maly ikona-tlacitko" data-zavrit-nahled aria-label="Zavřít" title="Zavřít (Esc)">×</button></div>'
        + '<div class="nahled nahled-okno-plocha"><div class="nahled-okno-obsah"></div></div>';
      document.body.appendChild(okno);
      okno.addEventListener('click', function (ev) { if (ev.target === okno || ev.target.closest('[data-zavrit-nahled]')) zavriNahled(); });
      okno.addEventListener('close', function () { okno.querySelector('.nahled-okno-obsah').innerHTML = ''; });
    }
    var w = parseInt(b.dataset.w, 10) || 300, h = parseInt(b.dataset.h, 10) || 250;
    okno.querySelector('h2').textContent = b.dataset.nazev || 'Náhled';
    okno.querySelector('.nahled-okno-rozmer').textContent = w + '×' + h + ' px';
    var obsah = okno.querySelector('.nahled-okno-obsah');
    var el;
    if (b.dataset.nahled === 'obrazek') {
      el = document.createElement('img');
      el.alt = '';
      el.referrerPolicy = 'no-referrer';
    } else {
      el = document.createElement('iframe');
      el.setAttribute('sandbox', 'allow-scripts allow-popups');
      el.setAttribute('scrolling', 'no');
      el.title = 'Náhled banneru';
    }
    el.width = w; el.height = h;
    el.src = b.dataset.src;
    obsah.innerHTML = '';
    obsah.appendChild(el);
    // velký banner se zmenší, aby se vešel do okna (rám i obrázek mají dál svůj skutečný rozměr)
    var meritko = Math.min(1, (window.innerWidth - 80) / w, (window.innerHeight - 180) / h);
    obsah.style.width = Math.round(w * meritko) + 'px';
    obsah.style.height = Math.round(h * meritko) + 'px';
    el.style.transform = meritko < 1 ? 'scale(' + meritko + ')' : '';
    okno.querySelector('.nahled-okno-rozmer').textContent += meritko < 1 ? ' · zmenšeno na ' + Math.round(meritko * 100) + ' %' : '';
    if (typeof okno.showModal === 'function') okno.showModal(); else okno.setAttribute('open', '');
  });

  // Rozměr z nabídky běžných rozměrů
  document.querySelectorAll('[data-rozmery]').forEach(function (s) {
    s.addEventListener('change', function () {
      if (!s.value) return;
      var r = s.value.split('x');
      document.getElementById(s.dataset.sirka || 'f-width').value = r[0];
      document.getElementById(s.dataset.vyska || 'f-height').value = r[1];
      s.value = '';
    });
  });

  // Statistiky: změna data přepne období na vlastní, výběr období formulář rovnou odešle
  var obdobi = document.querySelector('form.filtr #f-obdobi');
  if (obdobi) {
    obdobi.addEventListener('change', function () { if (obdobi.value !== 'vlastni') obdobi.form.submit(); });
    ['f-od', 'f-do'].forEach(function (id) {
      var d = document.getElementById(id);
      if (d) d.addEventListener('change', function () { obdobi.value = 'vlastni'; });
    });
  }

  // Formulář banneru: obrázek z galerie doplní rozměr
  var media = document.getElementById('f-media_id');
  if (media) media.addEventListener('change', function () {
    var o = media.options[media.selectedIndex];
    if (o && o.dataset.w) {
      document.getElementById('f-width').value = o.dataset.w;
      document.getElementById('f-height').value = o.dataset.h;
    }
    var n = document.getElementById('nahled-galerie');
    if (n) n.src = o && o.value ? 'media.php?id=' + o.value : '';
  });

  // Kolekce bannerů: obrázek z galerie a běžný rozměr doplní šířku a výšku řádku, „+ Další řádek“ přidá řádek ze šablony
  document.addEventListener('change', function (e) {
    var t = e.target, r = t.closest ? t.closest('.kolekce-radek') : null;
    if (!r) return;
    var w = r.querySelector('[data-kolekce-w]'), h = r.querySelector('[data-kolekce-h]');
    if (t.hasAttribute('data-kolekce-obrazek')) {
      var o = t.options[t.selectedIndex];
      if (o && o.dataset.w) { w.value = o.dataset.w; h.value = o.dataset.h; }
    } else if (t.hasAttribute('data-kolekce-rozmer') && t.value) {
      var x = t.value.split('x');
      w.value = x[0]; h.value = x[1]; t.value = '';
    }
  });
  document.querySelectorAll('[data-kolekce-pridat]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var form = btn.closest('form'), sablona = form.querySelector('template[data-kolekce-sablona]'), telo = form.querySelector('.kolekce-polozky tbody');
      var i = telo.querySelectorAll('.kolekce-radek').length;
      while (form.querySelector('[name="polozky[' + i + '][media_id]"]')) i++;
      var tmp = document.createElement('tbody');
      tmp.innerHTML = sablona.innerHTML.replace(/__I__/g, String(i));
      telo.appendChild(tmp.firstElementChild);
    });
  });

  // Odhlášení po nečinnosti: po vypršení limitu načíst stránku znovu (zobrazí přihlášení)
  var main = document.querySelector('main[data-necinnost]');
  if (main) {
    var limit = parseInt(main.dataset.necinnost, 10) * 1000;
    var casovac = setTimeout(function () { location.reload(); }, limit + 5000);
  }

  // ---------- Passkey (WebAuthn) ----------
  function b64u(buf) {
    var s = '', b = new Uint8Array(buf);
    for (var i = 0; i < b.length; i++) s += String.fromCharCode(b[i]);
    return btoa(s).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
  }
  function zB64u(s) {
    s = s.replace(/-/g, '+').replace(/_/g, '/');
    while (s.length % 4) s += '=';
    var bin = atob(s), b = new Uint8Array(bin.length);
    for (var i = 0; i < bin.length; i++) b[i] = bin.charCodeAt(i);
    return b.buffer;
  }
  function volej(akce, data) {
    return fetch('passkey.php?akce=' + akce, {
      method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data)
    }).then(function (r) { return r.json(); }).then(function (j) {
      if (!j.ok) throw new Error(j.error || 'Chyba');
      return j;
    });
  }
  function chyba(e) {
    if (e && e.name === 'NotAllowedError') return;   // uživatel zrušil
    window.alert(e && e.message ? e.message : 'Passkey se nezdařil.');
  }

  var prihlasit = document.getElementById('passkey-prihlasit');
  if (prihlasit) {
    if (!window.PublicKeyCredential) prihlasit.hidden = true;
    prihlasit.addEventListener('click', function () {
      var csrf = prihlasit.dataset.csrf;
      volej('moznosti-prihlaseni', { csrf: csrf }).then(function (j) {
        var o = j.publicKey;
        o.challenge = zB64u(o.challenge);
        return navigator.credentials.get({ publicKey: o });
      }).then(function (c) {
        return volej('prihlasit', { csrf: csrf, credential: {
          id: c.id, rawId: b64u(c.rawId), type: c.type,
          response: { clientDataJSON: b64u(c.response.clientDataJSON), authenticatorData: b64u(c.response.authenticatorData),
            signature: b64u(c.response.signature), userHandle: c.response.userHandle ? b64u(c.response.userHandle) : null }
        } });
      }).then(function () { location.href = 'index.php'; }).catch(chyba);
    });
  }

  var registrovat = document.getElementById('passkey-pridat');
  if (registrovat) {
    if (!window.PublicKeyCredential) { registrovat.disabled = true; registrovat.title = 'Tento prohlížeč Passkey neumí.'; }
    registrovat.addEventListener('click', function () {
      var csrf = registrovat.dataset.csrf;
      var nazev = (document.getElementById('passkey-nazev') || {}).value || '';
      volej('moznosti-registrace', { csrf: csrf }).then(function (j) {
        var o = j.publicKey;
        o.challenge = zB64u(o.challenge);
        o.user.id = zB64u(o.user.id);
        o.excludeCredentials = (o.excludeCredentials || []).map(function (x) { return { type: x.type, id: zB64u(x.id) }; });
        return navigator.credentials.create({ publicKey: o });
      }).then(function (c) {
        return volej('registrovat', { csrf: csrf, nazev: nazev, credential: {
          id: c.id, rawId: b64u(c.rawId), type: c.type,
          response: { clientDataJSON: b64u(c.response.clientDataJSON), attestationObject: b64u(c.response.attestationObject) }
        } });
      }).then(function () { location.reload(); }).catch(chyba);
    });
  }
})();
