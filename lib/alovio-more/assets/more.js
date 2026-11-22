/* "More from Alovio": the All / Not here yet / On this site switch, and dismissing the note after
   switching a product on. Without JavaScript every section is simply shown. */
(function () {
  document.querySelectorAll('[data-amo]').forEach(function (root) {
    var seg = root.querySelector('[data-amo-seg]');
    if (seg) {
      seg.hidden = false;
      var buttons = seg.querySelectorAll('[data-amo-show]');
      buttons.forEach(function (b) {
        b.addEventListener('click', function () {
          var show = b.getAttribute('data-amo-show');
          buttons.forEach(function (o) { o.setAttribute('aria-pressed', String(o === b)); });
          root.querySelectorAll('[data-amo-in]').forEach(function (sec) {
            sec.hidden = show !== 'all' && sec.getAttribute('data-amo-in') !== show;
          });
        });
      });
    }
    var dismiss = root.querySelector('[data-amo-dismiss]');
    if (dismiss) {
      dismiss.addEventListener('click', function () {
        var t = root.querySelector('[data-amo-toast]');
        if (t) t.hidden = true;
      });
    }
  });
})();
