/* Staff pages (admin and agent). Kept in a file, not inline, so the content security policy
   can allow scripts from this site only (B18, DEC-120). */
(function () {
  // <form data-confirm="Delete this photo?">: ask before sending
  document.addEventListener('submit', function (e) {
    var msg = e.target.getAttribute && e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) e.preventDefault();
  }, true);

  // <select data-autosubmit>: send the form when the choice changes
  document.addEventListener('change', function (e) {
    if (e.target.matches && e.target.matches('select[data-autosubmit]') && e.target.form) e.target.form.submit();
  });

  // Listing form: show only the fields that fit the category, sale/rent and price display (B5)
  var box = document.getElementById('listing-form');
  if (!box) return;
  var notAllowed = JSON.parse(box.dataset.notAllowed), required = JSON.parse(box.dataset.required);
  var slugs = JSON.parse(box.dataset.categorySlugs), hiddenPrice = JSON.parse(box.dataset.hiddenPrice);
  function el(id) { return document.getElementById(id); }
  function toggle() {
    var slug = slugs[el('category_id').value] || '';
    var off = notAllowed[slug] || [], req = required[slug] || [];
    ['bedrooms', 'bathrooms', 'floors', 'size_m2', 'land_m2'].forEach(function (f) {
      var wrap = box.querySelector('[data-field="' + f + '"]'), input = el(f), hide = off.indexOf(f) !== -1;
      wrap.hidden = hide; if (hide) input.value = ''; input.required = req.indexOf(f) !== -1;
    });
    box.querySelector('[data-field="rent_term"]').hidden = el('transaction').value !== 'rent';
    el('rent_term').required = el('transaction').value === 'rent';
    var priceHidden = hiddenPrice.indexOf(parseInt(el('price_display_option_id').value, 10)) !== -1;
    el('price').required = !priceHidden;
  }
  ['category_id', 'transaction', 'price_display_option_id'].forEach(function (id) { el(id).addEventListener('change', toggle); });
  toggle();
})();
