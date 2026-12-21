(function () {
  var calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var fine = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;

  // tlačítko nahoru + ukazatel odrolování
  var bar = document.createElement('div'), up = document.createElement('button');
  bar.className = 'scroll-bar';
  up.type = 'button'; up.className = 'to-top'; up.setAttribute('aria-label', 'Zpět nahoru'); up.textContent = '↑';
  document.body.appendChild(bar); document.body.appendChild(up);
  up.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: calm ? 'auto' : 'smooth' }); });
  var waiting = false;
  function onScroll() {
    if (waiting) return;
    waiting = true;
    requestAnimationFrame(function () {
      var max = document.documentElement.scrollHeight - window.innerHeight;
      bar.style.transform = 'scaleX(' + (max > 0 ? Math.min(1, window.scrollY / max) : 0) + ')';
      up.classList.toggle('show', window.scrollY > 700);
      waiting = false;
    });
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  // našeptávač v úvodu (texty se vkládají jen jako text, nikdy jako HTML)
  var sugData = document.getElementById('hsug-data');
  if (sugData) {
    var list = JSON.parse(sugData.textContent), box = document.getElementById('hsug');
    var field = document.querySelector('.hsearch input'), active = -1;
    var plain = function (s) { return s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); };
    list.forEach(function (p) { p.t = plain(p.n + ' ' + p.c); });
    var close = function () { box.hidden = true; active = -1; };
    var show = function () {
      var words = plain(field.value).split(/\s+/).filter(Boolean);
      box.textContent = ''; active = -1;
      if (!words.length) return close();
      var found = list.filter(function (p) { return words.every(function (w) { return p.t.indexOf(w) > -1; }); });
      found.slice(0, 5).forEach(function (p) {
        var a = document.createElement('a'), img = document.createElement('img'), text = document.createElement('span'), name = document.createElement('b'), code = document.createElement('small');
        a.href = p.u; img.src = p.i; img.alt = ''; name.textContent = p.n; code.textContent = p.c ? 'kód ' + p.c : '';
        text.appendChild(name); text.appendChild(code); a.appendChild(img); a.appendChild(text); box.appendChild(a);
      });
      var more = document.createElement(found.length ? 'a' : 'p');
      more.className = 'more';
      more.textContent = found.length ? 'Zobrazit všechny výsledky (' + found.length + ')' : 'Nic jsme nenašli, zkuste jiný název nebo kód.';
      if (found.length) more.href = field.form.getAttribute('action') + '?q=' + encodeURIComponent(field.value);
      box.appendChild(more);
      box.hidden = false;
    };
    field.addEventListener('input', show);
    field.addEventListener('focus', show);
    field.addEventListener('keydown', function (e) {
      var links = box.querySelectorAll('a');
      if (e.key === 'Escape') return close();
      if (box.hidden || !links.length) return;
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        active = (active + (e.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length;
        [].forEach.call(links, function (l, i) { l.classList.toggle('on', i === active); });
      } else if (e.key === 'Enter' && active > -1) { e.preventDefault(); location.href = links[active].href; }
    });
    document.addEventListener('click', function (e) { if (!e.target.closest('.hsearch')) close(); });
  }

  if (calm) return;

  // počítadla (stránka má správnou hodnotu i bez skriptu)
  if ('IntersectionObserver' in window) {
    var co = new IntersectionObserver(function (es) {
      es.forEach(function (en) {
        if (!en.isIntersecting) return;
        co.unobserve(en.target);
        var el = en.target, to = +el.getAttribute('data-to'), from = +(el.getAttribute('data-from') || 0), start = null;
        requestAnimationFrame(function step(t) {
          start = start || t;
          var k = Math.min(1, (t - start) / 1400), v = Math.round(from + (to - from) * (1 - Math.pow(1 - k, 3)));
          el.textContent = v;
          if (k < 1) requestAnimationFrame(step);
        });
      });
    }, { threshold: .6 });
    document.querySelectorAll('[data-to]').forEach(function (el) { co.observe(el); });

    var line = document.querySelector('.how');
    if (line) {
      var lo = new IntersectionObserver(function (es) {
        if (es[0].isIntersecting) { line.classList.add('go'); lo.disconnect(); }
      }, { threshold: .4 });
      line.classList.add('armed');
      lo.observe(line);
    }
  }

  if (!fine) return;

  // hloubka v úvodu: fotky se lehce hýbou za myší
  var hero = document.querySelector('.hero');
  if (hero) {
    var shots = hero.querySelector('.hero-shots');
    hero.addEventListener('mousemove', function (e) {
      var r = hero.getBoundingClientRect(), x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5;
      if (shots) shots.style.transform = 'translate3d(' + (x * -22).toFixed(1) + 'px,' + (y * -16).toFixed(1) + 'px,0)';
    });
    hero.addEventListener('mouseleave', function () { if (shots) shots.style.transform = ''; });
  }

  // světlo, které sleduje kurzor na kartách
  document.addEventListener('mousemove', function (e) {
    var c = e.target.closest && e.target.closest('.pcard, .type, .how li, .ccard');
    if (!c) return;
    var r = c.getBoundingClientRect();
    c.style.setProperty('--mx', (e.clientX - r.left) + 'px');
    c.style.setProperty('--my', (e.clientY - r.top) + 'px');
  }, { passive: true });

  // lupa na detailu produktu
  var zoom = document.querySelector('.detail-img .zoom');
  if (zoom) {
    var img = zoom.querySelector('img');
    zoom.addEventListener('mousemove', function (e) {
      var r = zoom.getBoundingClientRect();
      img.style.transformOrigin = ((e.clientX - r.left) / r.width * 100) + '% ' + ((e.clientY - r.top) / r.height * 100) + '%';
      img.style.transform = 'scale(1.8)';
    });
    zoom.addEventListener('mouseleave', function () { img.style.transform = ''; });
  }
})();
