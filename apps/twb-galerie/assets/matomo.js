// TWB Galerie 0.8.17: měření návštěvnosti v Matomu podle adresy serveru a ID webu z administrace (Veřejný web → Měření návštěvnosti).
// Údaje nese značka <script> v data-* (data-url, data-id, data-bez-cookies, na stránce hledání data-hledat a data-pocet), takže na stránce
// není žádný vložený skript a CSP může zůstat přísné (povolí jen server Matomo). Se souhlasem s cookies značku oživí až assets/verejne.js.
(function () {
  'use strict';
  var s = document.currentScript;
  if (!s) return;
  var url = s.getAttribute('data-url'), id = s.getAttribute('data-id');
  if (!url || !id) return;
  var _paq = window._paq = window._paq || [];
  if (s.hasAttribute('data-bez-cookies')) _paq.push(['disableCookies']);
  if (s.hasAttribute('data-hledat')) _paq.push(['trackSiteSearch', s.getAttribute('data-hledat'), false, parseInt(s.getAttribute('data-pocet') || '0', 10)]);
  else _paq.push(['trackPageView']);
  _paq.push(['enableLinkTracking']);
  _paq.push(['setTrackerUrl', url + 'matomo.php']);
  _paq.push(['setSiteId', id]);
  var g = document.createElement('script');
  g.async = true;
  g.src = url + 'matomo.js';
  document.head.appendChild(g);
})();
