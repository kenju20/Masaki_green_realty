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

/* Listing form: Location as a type-to-search box (B21, DEC-124). ARIA combobox with a listbox:
   arrow keys move, Enter picks, Escape closes. The plain <select> stays in the page (hidden) and
   is what gets sent; choosing "Add …" sends new_location[area|city|region] instead. Without this
   script the select and the "Not in the list?" fields work on their own. */
(function () {
  var field = document.getElementById('loc-field');
  if (!field || !window.fetch) return;
  var select = document.getElementById('location_id');
  var newBox = document.getElementById('loc-new');
  var newArea = document.getElementById('new_location_area');
  var showUnreviewed = field.dataset.showUnreviewed === '1';
  var url = field.dataset.searchUrl;
  var uid = 'loc-' + Math.random().toString(36).slice(2, 8);

  // Build the box
  var wrap = document.createElement('div');
  wrap.className = 'combo';
  var input = document.createElement('input');
  input.type = 'text';
  input.id = 'location_search';
  input.className = 'combo-input';
  input.setAttribute('role', 'combobox');
  input.setAttribute('aria-autocomplete', 'list');
  input.setAttribute('aria-expanded', 'false');
  input.setAttribute('aria-controls', uid + '-list');
  input.setAttribute('aria-describedby', uid + '-help');
  input.setAttribute('autocomplete', 'off');
  input.setAttribute('placeholder', 'Type an area, e.g. Masaki');
  input.maxLength = 120;
  input.required = true;
  var list = document.createElement('ul');
  list.id = uid + '-list';
  list.className = 'combo-list';
  list.setAttribute('role', 'listbox');
  list.setAttribute('aria-label', 'Matching locations');
  list.hidden = true;
  var help = document.createElement('p');
  help.id = uid + '-help';
  help.className = 'muted small combo-help';
  help.textContent = 'Type at least one letter, then use the arrow keys and Enter to choose.';
  var live = document.createElement('div');
  live.className = 'sr-only';
  live.setAttribute('role', 'status');
  live.setAttribute('aria-live', 'polite');
  var box = document.createElement('div');
  box.className = 'combo-box';
  box.appendChild(input); box.appendChild(list);
  wrap.appendChild(box); wrap.appendChild(help); wrap.appendChild(live);
  select.parentNode.insertBefore(wrap, select);
  select.hidden = true;
  select.setAttribute('aria-hidden', 'true');
  select.tabIndex = -1;
  document.getElementById('location_label').setAttribute('for', 'location_search');
  newBox.querySelector('.loc-new-title').hidden = true;
  newBox.querySelector('.loc-new-area').hidden = true; // the box itself holds the new area's name

  var items = [], active = -1, timer = null, seq = 0, adding = newBox.dataset.adding === '1';

  function clean(s) { return (s || '').replace(/\s+/g, ' ').trim(); }
  function setAdding(on, text) {
    adding = on;
    newBox.hidden = !on;
    newArea.value = on ? clean(text) : '';
    if (on) select.value = '';
  }
  function close() {
    list.hidden = true; input.setAttribute('aria-expanded', 'false');
    input.removeAttribute('aria-activedescendant'); active = -1;
  }
  function highlight(i) {
    var opts = list.querySelectorAll('[role="option"]');
    if (!opts.length) return;
    active = (i + opts.length) % opts.length;
    opts.forEach(function (o, n) { o.setAttribute('aria-selected', n === active ? 'true' : 'false'); });
    input.setAttribute('aria-activedescendant', opts[active].id);
    opts[active].scrollIntoView({ block: 'nearest' });
  }
  function choose(i) {
    var it = items[i];
    if (!it) return;
    if (it.add) {
      setAdding(true, it.text);
      input.value = clean(it.text);
      live.textContent = 'Adding ' + input.value + ' as a new area. Check the city and region below.';
      close();
      document.getElementById('new_location_city').focus();
      return;
    }
    setAdding(false);
    if (!select.querySelector('option[value="' + it.id + '"]')) {
      var o = document.createElement('option'); o.value = it.id; o.textContent = it.label; select.appendChild(o);
    }
    select.value = String(it.id);
    input.value = it.label;
    live.textContent = it.label + ' chosen.';
    close();
  }
  function render(q, results) {
    list.textContent = '';
    items = results.slice();
    var typed = clean(q).toLowerCase();
    var exact = results.some(function (r) { return r.area.toLowerCase() === typed; });
    if (!exact) items.push({ add: true, text: clean(q) });
    items.forEach(function (it, n) {
      var li = document.createElement('li');
      li.id = uid + '-opt-' + n;
      li.setAttribute('role', 'option');
      li.setAttribute('aria-selected', 'false');
      if (it.add) {
        li.className = 'combo-add';
        li.textContent = 'Add "' + it.text + '" as a new area';
      } else {
        li.textContent = it.label;
        if (it.unreviewed && showUnreviewed) {
          var tag = document.createElement('span'); tag.className = 'badge badge-unreviewed'; tag.textContent = 'unreviewed';
          li.appendChild(document.createTextNode(' ')); li.appendChild(tag);
        }
      }
      li.addEventListener('mousedown', function (e) { e.preventDefault(); choose(n); });
      list.appendChild(li);
    });
    list.hidden = false;
    input.setAttribute('aria-expanded', 'true');
    live.textContent = results.length ? results.length + (results.length === 1 ? ' match.' : ' matches.') : 'No matches. You can add it as a new area.';
    active = -1;
  }
  function search() {
    var q = clean(input.value);
    if (!q) { close(); return; }
    var mine = ++seq;
    fetch(url + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
      .then(function (data) { if (mine === seq && document.activeElement === input) render(q, data); })
      .catch(function () { if (mine === seq) { live.textContent = 'Suggestions are not available right now. Use the fields below to add the area.'; setAdding(true, q); } });
  }

  input.addEventListener('input', function () {
    // Typing again clears the earlier choice until a new one is picked
    select.value = '';
    if (adding) setAdding(false);
    clearTimeout(timer);
    timer = setTimeout(search, 150);
  });
  input.addEventListener('keydown', function (e) {
    var open = !list.hidden;
    if (e.key === 'ArrowDown') { e.preventDefault(); if (!open) { search(); } else { highlight(active + 1); } }
    else if (e.key === 'ArrowUp') { if (open) { e.preventDefault(); highlight(active - 1); } }
    else if (e.key === 'Enter') { if (open) { e.preventDefault(); choose(active === -1 ? 0 : active); } }
    else if (e.key === 'Escape') { if (open) { e.preventDefault(); close(); } }
  });
  input.addEventListener('blur', function () { setTimeout(close, 100); });

  // Start from the saved choice, or from a new area typed before a failed save
  if (adding) {
    input.value = newArea.value;
    newBox.hidden = false;
  } else {
    newBox.hidden = true;
    var chosen = select.options[select.selectedIndex];
    if (chosen && chosen.value) input.value = chosen.textContent.replace(/ \(unreviewed\)$/, '');
  }
  // Something typed but nothing picked: say so before sending
  if (input.form) input.form.addEventListener('submit', function (e) {
    if (!adding && !select.value) {
      e.preventDefault();
      input.setCustomValidity('Choose a location from the suggestions, or choose "Add … as a new area".');
      input.reportValidity();
      input.addEventListener('input', function reset() { input.setCustomValidity(''); input.removeEventListener('input', reset); });
    }
  });
})();
