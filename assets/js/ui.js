(function () {
  var calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // ---------- hlavička po odrolování ----------
  var header = document.querySelector('.header');
  function onScroll() { if (header) header.classList.toggle('scrolled', window.scrollY > 10); }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  // ---------- plynulé objevování bloků ----------
  if (!calm && 'IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        en.target.classList.add('in');
        io.unobserve(en.target);
      });
    }, { rootMargin: '0px 0px -40px 0px' });
    var sel = '.sec-head, .type, .section .pcard, .stats-strip .wrap > div, .how li, .about > div, .download, .news, .cta-in, .ccard, .contact-grid > *, .usp-item';
    document.querySelectorAll(sel).forEach(function (el) {
      if (el.getBoundingClientRect().top < window.innerHeight) return; // co je vidět hned, neschováváme
      var i = Array.prototype.indexOf.call(el.parentNode.children, el);
      el.style.transitionDelay = (i % 6) * 60 + 'ms';
      el.classList.add('rv');
      io.observe(el);
      el.addEventListener('transitionend', function () { el.classList.remove('rv', 'in'); el.style.transitionDelay = ''; }, { once: true });
    });
  }

  // ---------- „doletění“ produktu do poptávky ----------
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (calm || !f.classList || !f.classList.contains('add-form') || !document.body.animate) return;
    var card = f.closest('.pcard, .detail');
    var img = card && card.querySelector('img');
    var target = document.querySelector('.ex-cart:not([hidden])') || document.querySelector('.cart-link');
    if (!img || !target) return;
    var a = img.getBoundingClientRect(), b = target.getBoundingClientRect();
    if (!b.width) b = document.querySelector('.burger').getBoundingClientRect();
    var ghost = img.cloneNode();
    ghost.className = 'fly';
    ghost.style.cssText = 'left:' + a.left + 'px;top:' + a.top + 'px;width:' + a.width + 'px;height:' + a.height + 'px';
    document.body.appendChild(ghost);
    var dx = b.left + b.width / 2 - (a.left + a.width / 2), dy = b.top + b.height / 2 - (a.top + a.height / 2);
    ghost.animate([{ transform: 'none', opacity: 1 }, { transform: 'translate(' + dx + 'px,' + dy + 'px) scale(.08)', opacity: .4 }],
      { duration: 650, easing: 'cubic-bezier(.5,-.2,.6,1)' }).onfinish = function () {
        ghost.remove();
        target.classList.remove('bump'); void target.offsetWidth; target.classList.add('bump');
      };
  }, true);

  // ---------- mapa až po kliknutí ----------
  document.addEventListener('click', function (e) {
    var btn = e.target.closest && e.target.closest('[data-map-load]');
    if (!btn) return;
    var box = btn.closest('[data-map]'), frame = document.createElement('iframe');
    frame.src = box.getAttribute('data-map');
    frame.title = 'Mapa – kde nás najdete';
    frame.referrerPolicy = 'no-referrer-when-downgrade';
    box.textContent = '';
    box.appendChild(frame);
  });

  // ---------- množství v poptávce ----------
  var cartForm = document.querySelector('.cart-form');
  if (cartForm) {
    var timer;
    var totals = function () {
      var packs = 0, pallets = 0;
      cartForm.querySelectorAll('.citems li').forEach(function (li) {
        var q = Math.max(1, parseInt(li.querySelector('input').value, 10) || 1), per = +li.getAttribute('data-pallet');
        packs += q; if (per) pallets += q / per;
      });
      var p = document.querySelector('[data-sum=packs]'), l = document.querySelector('[data-sum=pallets]');
      if (p) p.textContent = packs.toLocaleString('cs-CZ');
      if (l) l.textContent = pallets >= 0.1 ? pallets.toLocaleString('cs-CZ', { maximumFractionDigits: 1 }) : '–';
    };
    var save = function () {
      totals();
      clearTimeout(timer);
      timer = setTimeout(function () { fetch(cartForm.action, { method: 'POST', body: new FormData(cartForm), credentials: 'same-origin' }); }, 400);
    };
    cartForm.addEventListener('click', function (e) {
      var s = e.target.closest('[data-qty]');
      if (!s) return;
      var i = s.parentNode.querySelector('input');
      i.value = Math.max(1, (parseInt(i.value, 10) || 1) + +s.getAttribute('data-qty'));
      save();
    });
    cartForm.addEventListener('input', save);
    cartForm.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
  }

  // ---------- chytré formuláře ----------
  var domains = { 'gmial.com': 'gmail.com', 'gmai.com': 'gmail.com', 'gmail.cz': 'gmail.com', 'gamil.com': 'gmail.com', 'seznma.cz': 'seznam.cz', 'sezam.cz': 'seznam.cz', 'seznam.com': 'seznam.cz', 'centrum.com': 'centrum.cz', 'emial.cz': 'email.cz' };
  function icoOk(v) {
    if (!/^\d{8}$/.test(v)) return false;
    var sum = 0;
    for (var i = 0; i < 7; i++) sum += +v[i] * (8 - i);
    return +v[7] === (11 - sum % 11) % 10;
  }
  function problem(el) {
    var v = el.value.trim();
    switch (el.getAttribute('data-check')) {
      case 'name': return v.length < 2 ? 'Napište prosím své jméno.' : '';
      case 'email': return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) ? '' : 'Zkontrolujte e-mail, například jan@firma.cz.';
      case 'phone': return !v || /^[0-9+()\s.\/-]{9,}$/.test(v) ? '' : 'Telefon má mít alespoň 9 číslic.';
      case 'ico': return !v || icoOk(v.replace(/\s/g, '')) ? '' : 'Tohle IČO neexistuje, zkontrolujte číslice.';
      case 'message': return v ? '' : 'Napište nám zprávu.';
      case 'gdpr': return el.checked ? '' : 'Bez souhlasu nemůžeme formulář odeslat.';
    }
    return '';
  }
  function show(el, msg) {
    var wrap = el.closest('.field, .check'), out = wrap.querySelector('.field-err');
    wrap.classList.toggle('bad', !!msg);
    wrap.classList.toggle('good', !msg && el.type !== 'checkbox' && !!el.value.trim());
    el.setAttribute('aria-invalid', msg ? 'true' : 'false');
    if (out) out.textContent = msg;
  }

  document.querySelectorAll('form.smart').forEach(function (form) {
    var checks = [].slice.call(form.querySelectorAll('[data-check]'));
    checks.forEach(function (el) {
      el.addEventListener('blur', function () { if (el.value.trim() || el.closest('.bad')) show(el, problem(el)); });
      el.addEventListener(el.type === 'checkbox' ? 'change' : 'input', function () { if (el.closest('.bad')) show(el, problem(el)); });
    });
    form.addEventListener('submit', function (e) {
      var first = null;
      checks.forEach(function (el) { var m = problem(el); show(el, m); if (m && !first) first = el; });
      if (first) {
        e.preventDefault();
        first.focus({ preventScroll: true });
        first.closest('.field, .check').scrollIntoView({ block: 'center', behavior: calm ? 'auto' : 'smooth' });
        return;
      }
      var b = form.querySelector('button[type=submit]');
      b.disabled = true; b.classList.add('busy'); b.textContent = 'Odesílám…';
    });

    var area = form.querySelector('[data-count]');
    if (area) {
      var counter = area.parentNode.querySelector('.counter');
      area.addEventListener('input', function () { counter.textContent = area.value.length ? area.value.length + ' / ' + area.maxLength : ''; });
    }

    var email = form.querySelector('[data-check=email]'), tip = form.querySelector('.suggest');
    if (email && tip) {
      email.addEventListener('blur', function () {
        var p = email.value.split('@'), fix = p.length === 2 && domains[p[1].toLowerCase()];
        tip.hidden = !fix;
        if (fix) { tip.textContent = 'Mysleli jste ' + p[0] + '@' + fix + '?'; tip.value = p[0] + '@' + fix; }
      });
      tip.addEventListener('click', function (e) { e.preventDefault(); email.value = tip.value; tip.hidden = true; show(email, problem(email)); });
    }

    var ares = form.querySelector('[data-ares]');
    if (ares) ares.addEventListener('click', function () {
      var ico = form.querySelector('[name=ico]'), v = ico.value.replace(/\s/g, '');
      if (!v || !icoOk(v)) { show(ico, v ? 'Tohle IČO neexistuje, zkontrolujte číslice.' : 'Nejdřív napište IČO.'); ico.focus(); return; }
      var d = new FormData(); d.append('ico', v); d.append('_csrf', form.querySelector('[name=_csrf]').value);
      ares.disabled = true; ares.textContent = 'Hledám…';
      fetch(ares.getAttribute('data-ares'), { method: 'POST', body: d, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          if (j.name) { form.querySelector('[name=company]').value = j.name; show(ico, ''); }
          else show(ico, j.error || 'Firmu se nepodařilo dohledat.');
        })
        .catch(function () { show(ico, 'Firmu se nepodařilo dohledat, vyplňte ji ručně.'); })
        .then(function () { ares.disabled = false; ares.textContent = 'Doplnit firmu'; });
    });
  });
})();
