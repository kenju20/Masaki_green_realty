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

/* Listing photo and video uploads (DEC-125): check type and size in the browser before sending,
   then send with a progress bar. <form data-upload data-max-bytes data-max-total data-max-files
   data-exts data-types>. The server checks everything again. Without this script (or in an old
   browser) the form still sends normally and the server's messages are shown. */
(function () {
  var forms = document.querySelectorAll('form[data-upload]');
  if (!forms.length || !window.FormData || !window.XMLHttpRequest) return;
  var busy = false;
  window.addEventListener('beforeunload', function (e) { if (busy) { e.preventDefault(); e.returnValue = ''; } });

  function mb(bytes) {
    if (bytes < 1048576) return Math.max(1, Math.round(bytes / 1024)) + ' KB';
    var v = bytes / 1048576;
    return (v >= 10 || v === Math.floor(v) ? Math.round(v) : v.toFixed(1)) + ' MB';
  }
  function ext(name) { var m = /\.([^.]+)$/.exec(name || ''); return m ? m[1].toLowerCase() : ''; }

  Array.prototype.forEach.call(forms, function (form) {
    var input = form.querySelector('input[type=file]');
    var button = form.querySelector('button[type=submit]');
    var kind = form.dataset.upload; // photos | video
    var maxBytes = parseInt(form.dataset.maxBytes, 10) || 0;
    var maxTotal = parseInt(form.dataset.maxTotal, 10) || 0;
    var maxFiles = parseInt(form.dataset.maxFiles, 10) || 1;
    var exts = (form.dataset.exts || '').split(',');
    var types = form.dataset.types;

    // Message and progress area, right under the form
    var box = document.createElement('div');
    box.className = 'upload-status';
    box.hidden = true;
    var msg = document.createElement('div');
    msg.setAttribute('role', 'alert');
    var bar = document.createElement('div');
    bar.className = 'upload-progress';
    bar.hidden = true;
    var prog = document.createElement('progress');
    prog.max = 100; prog.value = 0;
    var label = document.createElement('span');
    label.className = 'upload-progress-label';
    label.setAttribute('aria-live', 'polite');
    bar.appendChild(prog); bar.appendChild(label);
    box.appendChild(msg); box.appendChild(bar);
    form.parentNode.insertBefore(box, form.nextSibling);

    function show(kindOfMsg, lines) {
      box.hidden = false;
      msg.className = lines.length ? 'alert ' + (kindOfMsg === 'ok' ? 'alert-ok' : 'alert-err') : '';
      msg.textContent = '';
      if (lines.length === 1) { msg.textContent = lines[0]; return; }
      var ul = document.createElement('ul');
      lines.forEach(function (l) { var li = document.createElement('li'); li.textContent = l; ul.appendChild(li); });
      msg.appendChild(ul);
    }
    function clear() { msg.className = ''; msg.textContent = ''; box.hidden = bar.hidden; }

    // Returns the problems with the chosen files, in plain words
    function check() {
      var files = Array.prototype.slice.call(input.files || []), problems = [], total = 0;
      if (files.length > maxFiles) problems.push(kind === 'video' ? 'Choose one video at a time.' : 'Choose up to ' + maxFiles + ' photos at a time (you chose ' + files.length + ').');
      files.forEach(function (f) {
        total += f.size;
        if (exts.indexOf(ext(f.name)) === -1) problems.push('"' + f.name + '" is not a supported file. Use ' + types + '.');
        else if (maxBytes && f.size > maxBytes) problems.push('"' + f.name + '" is ' + mb(f.size) + '. The limit is ' + mb(maxBytes) + (kind === 'video' ? ' per video. Try a shorter video, or export it at a lower quality (for example 1080p).' : ' per photo.'));
      });
      if (!problems.length && maxTotal && total > maxTotal) problems.push('Together these files are ' + mb(total) + '; the server accepts ' + mb(maxTotal) + ' per upload. Choose fewer photos at a time.');
      return problems;
    }

    input.addEventListener('change', function () {
      var problems = check();
      if (problems.length) show('err', problems); else clear();
      button.disabled = problems.length > 0;
    });

    form.addEventListener('submit', function (e) {
      if (e.defaultPrevented) return; // e.g. a "Delete?" question answered No
      e.preventDefault();
      var problems = check();
      if (problems.length) { show('err', problems); return; }
      if (busy) return;

      var files = input.files, total = 0;
      for (var k = 0; k < files.length; k++) total += files[k].size;
      var what = kind === 'video' ? 'video' : (files.length === 1 ? '1 photo' : files.length + ' photos');
      var data = new FormData(form);
      var xhr = new XMLHttpRequest();
      xhr.open('POST', form.action);
      xhr.setRequestHeader('Accept', 'application/json');
      xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

      busy = true;
      button.disabled = true; input.disabled = true;
      clear();
      box.hidden = false; bar.hidden = false; prog.value = 0;
      label.textContent = 'Uploading ' + what + ' (' + mb(total) + ')… 0%';

      xhr.upload.onprogress = function (ev) {
        if (!ev.lengthComputable) return;
        var pct = Math.floor(ev.loaded / ev.total * 100);
        prog.value = pct;
        label.textContent = pct < 100
          ? 'Uploading ' + what + '… ' + pct + '% (' + mb(ev.loaded) + ' of ' + mb(ev.total) + ')'
          : (kind === 'video' ? 'Saving the video…' : 'Preparing the photos for the website…');
      };
      function fail(text) {
        busy = false;
        button.disabled = false; input.disabled = false;
        bar.hidden = true;
        show('err', [text]);
      }
      xhr.onload = function () {
        var body = null;
        try { body = JSON.parse(xhr.responseText); } catch { body = null; }
        if (xhr.status >= 200 && xhr.status < 300) {
          label.textContent = (body && body.message) || 'Done.';
          prog.value = 100;
          busy = false;
          // Reload to show the new photos or video (the message appears at the top)
          var anchor = kind === 'video' ? 'videos' : 'photos';
          var search = window.location.search.replace(/([?&])upload_error=[^&]*&?/, '$1').replace(/[?&]$/, '');
          if (search !== window.location.search) { window.location.assign(window.location.pathname + search + '#' + anchor); return; }
          window.location.hash = anchor;
          window.location.reload();
          return;
        }
        if (xhr.status === 422 && body && body.errors) {
          var lines = [];
          Object.keys(body.errors).forEach(function (key) { body.errors[key].forEach(function (m) { if (lines.indexOf(m) === -1) lines.push(m); }); });
          return fail(lines.join(' '));
        }
        if (xhr.status === 413) return fail((body && body.message) || 'This upload is too large for the server. Choose a smaller file.');
        if (xhr.status === 419) return fail('Your session expired. Reload the page and try again.');
        if (xhr.status === 401) return fail('You are signed out. Sign in again and retry.');
        fail((body && body.message) || 'The upload did not finish (error ' + xhr.status + '). Please try again.');
      };
      xhr.onerror = function () { fail('The connection was lost during the upload. Check the internet connection and try again.'); };
      xhr.ontimeout = xhr.onerror;
      xhr.send(data);
    });
  });
})();
