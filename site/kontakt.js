/* Beskytter e-mail og telefonnummer mod robotter, der høster kontaktoplysninger.
   I HTML står værdierne kun kodet (baglæns + base64) i data-k, så de ikke kan læses i kildekoden.
   De afkodes først, når en besøgende rører siden (scroll, mus, touch eller tastatur) eller klikker på feltet.

   Brug:  <a class="kbeskyt" data-type="tel" data-k="..." data-v="...">Vis telefonnummer</a>
          data-k = værdi i linket, data-v = værdi der vises (valgfri, ellers bruges data-k).
   Kodning:  btoa(værdi.split('').reverse().join(''))                                        */
(function () {
  var afkod = function (k) {
    try { return atob(k).split('').reverse().join(''); } catch (e) { return ''; }
  };
  var vist = false;

  function vis() {
    if (vist) return;
    vist = true;
    document.querySelectorAll('.kbeskyt').forEach(function (el) {
      var link = afkod(el.dataset.k);
      if (!link) return;
      el.textContent = el.dataset.v ? afkod(el.dataset.v) : link;
      el.href = (el.dataset.type === 'tel' ? 'tel:' : 'mailto:') + link;
      el.removeAttribute('role');
    });
    ['scroll', 'pointermove', 'touchstart', 'keydown', 'wheel'].forEach(function (t) {
      removeEventListener(t, vis, true);
    });
  }

  // Klik på et felt, der endnu ikke er vist, afslører det uden at følge linket.
  document.addEventListener('click', function (e) {
    var el = e.target.closest && e.target.closest('.kbeskyt');
    if (el && !vist) { e.preventDefault(); vis(); }
  });
  ['scroll', 'pointermove', 'touchstart', 'keydown', 'wheel'].forEach(function (t) {
    addEventListener(t, vis, { capture: true, passive: true });
  });

  // Til andre scripts, fx fejlbesked i formularen.
  window.ranselKontakt = function () {
    var el = document.querySelectorAll('.kbeskyt');
    var tel = '', mail = '';
    el.forEach(function (x) {
      if (x.dataset.type === 'tel' && !tel) tel = afkod(x.dataset.v || x.dataset.k);
      if (x.dataset.type === 'mail' && !mail) mail = afkod(x.dataset.k);
    });
    return { tel: tel, mail: mail };
  };
})();
