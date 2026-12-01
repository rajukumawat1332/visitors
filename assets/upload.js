(function () {
  var input = document.getElementById('photos');
  if (!input) { return; }
  var form = document.getElementById('upform'),
      preview = document.getElementById('preview'),
      note = document.getElementById('note'),
      consent = document.getElementById('consent'),
      send = document.getElementById('send'),
      max = parseInt(input.getAttribute('data-max'), 10) || 10,
      maxBytes = parseInt(input.getAttribute('data-bytes'), 10) || 10485760,
      okTypes = ['image/jpeg', 'image/png', 'image/webp'],
      chosen = [];

  function sync() {
    try {
      var dt = new DataTransfer();
      chosen.forEach(function (f) { dt.items.add(f); });
      input.files = dt.files;
    } catch (e) { /* very old browsers: native selection is used */ }
  }

  function render() {
    preview.innerHTML = '';
    chosen.forEach(function (f, i) {
      var tile = document.createElement('div'); tile.className = 'tile';
      var img = document.createElement('img'); img.alt = f.name;
      img.src = URL.createObjectURL(f);
      img.onload = function () { URL.revokeObjectURL(img.src); };
      var b = document.createElement('button'); b.type = 'button'; b.className = 'btn sm ghost'; b.textContent = 'Remove';
      b.onclick = function () { chosen.splice(i, 1); sync(); render(); };
      tile.appendChild(img); tile.appendChild(b); preview.appendChild(tile);
    });
    send.disabled = !(chosen.length && consent.checked);
    send.textContent = chosen.length ? 'Upload ' + chosen.length + ' photo' + (chosen.length > 1 ? 's' : '') : 'Upload photos';
  }

  input.addEventListener('change', function () {
    var skipped = 0, files = Array.prototype.slice.call(input.files);
    files.forEach(function (f) {
      if (okTypes.indexOf(f.type) === -1 || f.size > maxBytes) { skipped++; return; }
      if (chosen.length >= max) { skipped++; return; }
      chosen.push(f);
    });
    note.textContent = skipped ? skipped + ' file(s) skipped (JPG, PNG or WEBP, within the size limit, up to ' + max + ' photos).' : '';
    sync(); render();
  });
  consent.addEventListener('change', render);
  form.addEventListener('submit', function () {
    send.disabled = true; send.textContent = 'Uploading… please wait';
  });
  render();
})();
