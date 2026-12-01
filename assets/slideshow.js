(function () {
  var stage = document.getElementById('stage'),
      empty = document.getElementById('empty'),
      bar = document.getElementById('bar'),
      cfg = { photo_duration: 8, transition_type: 'fade', autoplay: 1 },
      list = [], idx = 0, current = null, timer = null, first = true,
      active = 0, layers = [];

  for (var k = 0; k < 2; k++) {
    var im = document.createElement('img'); im.className = 'layer fade'; im.alt = '';
    stage.appendChild(im); layers.push(im);
  }

  function applyType() { layers.forEach(function (l) { l.className = l.className.replace(/\b(fade|zoom)\b/, cfg.transition_type); }); }

  function show(i) {
    if (!list.length) { return; }
    idx = ((i % list.length) + list.length) % list.length;
    var p = list[idx]; current = p.id;
    var next = layers[1 - active], prev = layers[active];
    next.onload = function () {
      next.className = 'layer ' + cfg.transition_type + ' in';
      prev.className = 'layer ' + cfg.transition_type;
      active = 1 - active;
    };
    next.onerror = function () { if (list.length > 1) { show(idx + 1); } };
    next.src = p.url;
  }

  function restart() {
    clearInterval(timer); timer = null;
    if (cfg.autoplay && list.length > 1) {
      timer = setInterval(function () { show(idx + 1); }, Math.max(2, cfg.photo_duration) * 1000);
    }
  }

  function sameIds(a, b) {
    if (a.length !== b.length) { return false; }
    for (var i = 0; i < a.length; i++) { if (a[i].id !== b[i].id) { return false; } }
    return true;
  }

  function update(data) {
    cfg = data.settings; applyType();
    var fresh = data.photos, known = {};
    list.forEach(function (p) { known[p.id] = true; });
    var added = fresh.filter(function (p) { return !known[p.id]; });
    var changed = !sameIds(list, fresh);
    list = fresh;
    empty.style.display = list.length ? 'none' : 'grid';
    if (!list.length) { current = null; layers.forEach(function (l) { l.className = 'layer ' + cfg.transition_type; }); restart(); return; }
    if (first || changed) {
      var pos = -1;
      for (var i = 0; i < list.length; i++) { if (list[i].id === current) { pos = i; } }
      if (first || pos === -1) { show(first ? 0 : Math.min(idx, list.length - 1)); }
      else if (!first && added.length) { show(list.indexOf(added[added.length - 1])); }
      else { idx = pos; }
    }
    first = false; restart();
  }

  function poll() {
    fetch('slideshow_data.php?_=' + Date.now(), { cache: 'no-store', credentials: 'same-origin' })
      .then(function (r) { return r.json(); }).then(update).catch(function () {});
  }
  poll(); setInterval(poll, 4000);

  function fullscreen() {
    var d = document.documentElement;
    if (document.fullscreenElement) { document.exitFullscreen(); }
    else if (d.requestFullscreen) { d.requestFullscreen().catch(function () {}); }
  }
  document.getElementById('fs').onclick = function (e) { e.stopPropagation(); fullscreen(); };
  document.getElementById('prev').onclick = function (e) { e.stopPropagation(); show(idx - 1); restart(); };
  document.getElementById('next').onclick = function (e) { e.stopPropagation(); show(idx + 1); restart(); };
  document.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowRight') { show(idx + 1); restart(); }
    else if (e.key === 'ArrowLeft') { show(idx - 1); restart(); }
    else if (e.key === 'f' || e.key === 'F') { fullscreen(); }
  });

  var hide;
  function wake() { bar.classList.add('show'); document.body.style.cursor = ''; clearTimeout(hide);
    hide = setTimeout(function () { bar.classList.remove('show'); document.body.style.cursor = 'none'; }, 3000); }
  document.addEventListener('mousemove', wake); document.addEventListener('touchstart', wake); wake();
})();
