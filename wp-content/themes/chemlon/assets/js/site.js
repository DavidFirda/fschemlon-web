/* FS Chemlon – public scripts. Everything works without JS; this only makes it faster and friendlier. */
(function () {
  'use strict';

  function $(sel, root) { return (root || document).querySelector(sel); }
  function $all(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

  // The English version (/en) gets the English texts; Slovak is the default.
  var EN = /^en/i.test(document.documentElement.lang || '');
  function T(sk, en) { return EN ? en : sk; }

  function money(cents) {
    return (cents / 100).toLocaleString(EN ? 'en-IE' : 'sk-SK', { style: 'currency', currency: 'EUR' });
  }
  function seatsWord(n) {
    if (EN) return n + (n === 1 ? ' seat' : ' seats');
    if (n === 1) return '1 miesto';
    if (n >= 2 && n <= 4) return n + ' miesta';
    return n + ' miest';
  }

  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- Header & navigation ---------- */
  function initNav() {
    var btn = $('.nav-toggle');
    var nav = $('#hlavne-menu');
    var header = $('#site-header');
    if (header) {
      // On the home page the header lies over the photos until they scroll away under it.
      var hero = document.body.classList.contains('has-hero-header') ? $('.hero, .cover') : null;
      var onScroll = function () {
        header.classList.toggle('is-scrolled', window.scrollY > 8);
        if (hero) header.classList.toggle('is-over-hero', hero.getBoundingClientRect().bottom > header.getBoundingClientRect().bottom);
      };
      onScroll();
      window.addEventListener('scroll', onScroll, { passive: true });
      window.addEventListener('resize', onScroll);
    }
    if (!btn || !nav) return;
    function setOpen(open) {
      // The panel starts right under the header (which may sit below the test-mode bar).
      if (open && header) nav.style.setProperty('--nav-top', Math.max(0, header.getBoundingClientRect().bottom) + 'px');
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      nav.classList.toggle('is-open', open);
      document.body.classList.toggle('menu-open', open);
    }
    btn.addEventListener('click', function () { setOpen(btn.getAttribute('aria-expanded') !== 'true'); });
    nav.addEventListener('click', function (e) { if (e.target.closest('a')) setOpen(false); });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && nav.classList.contains('is-open')) { setOpen(false); btn.focus(); }
    });
    window.matchMedia('(min-width: 1080px)').addEventListener('change', function () { setOpen(false); });
  }

  /* ---------- Links to a part of a page (#zlozky): also when written with diacritics or capitals (#Zložky),
     and again after the page has fully loaded (photos and fonts can move the part after the first jump) ---------- */
  function initHashFallback() {
    var moved = false;
    ['wheel', 'touchmove', 'keydown', 'pointerdown'].forEach(function (ev) {
      window.addEventListener(ev, function () { moved = true; }, { passive: true, once: true });
    });
    function target() {
      var raw = window.location.hash.slice(1);
      if (!raw) return null;
      var h = raw;
      try { h = decodeURIComponent(raw); } catch (e) { /* keep as it is */ }
      var el = document.getElementById(h);
      if (!el && h.normalize) el = document.getElementById(h.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim().replace(/\s+/g, '-'));
      return el;
    }
    function go(smooth) {
      var el = target();
      if (!el) return;
      var header = $('.site-header');
      var top = el.getBoundingClientRect().top;
      var want = header ? header.getBoundingClientRect().bottom : 0;
      if (Math.abs(top - want) > 24) el.scrollIntoView({ behavior: smooth && !reduceMotion ? 'smooth' : 'auto', block: 'start' });
    }
    window.addEventListener('hashchange', function () { go(true); });
    var settle = function () { if (!moved) go(false); };
    if (document.readyState === 'complete') settle(); else window.addEventListener('load', function () { setTimeout(settle, 60); });
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { setTimeout(settle, 60); });
  }

  /* ---------- People cards: open on click, or after holding the pointer on a card; the row scrolls sideways ---------- */
  function initPeople() {
    $all('.people-block').forEach(function (block) {
      var list = $('.leaders', block);
      if (!list) return;
      var row = block.getAttribute('data-arrange') === 'rad';
      var canHover = block.hasAttribute('data-hover') && window.matchMedia('(hover: hover) and (pointer: fine)').matches;
      var cards = $all('.leader.has-more', list);
      var dragging = false;

      // Cards side by side: positions and phone numbers start at the same height,
      // even when one name or position takes two lines and the other one.
      function alignCaptions() {
        var rows = {};
        var all = $all('.leader', list);
        all.forEach(function (li) { li.style.removeProperty('--name-h'); li.style.removeProperty('--caption-h'); });
        all.forEach(function (li) {
          if (li.classList.contains('is-open')) return;
          var key = row ? 0 : li.offsetTop;
          (rows[key] = rows[key] || []).push(li);
        });
        Object.keys(rows).map(function (key) {
          var name = 0, role = 0;
          rows[key].forEach(function (li) {
            var n = $('.leader-name', li), p = $('.leader-role', li);
            if (n) name = Math.max(name, n.getBoundingClientRect().height);
            if (p) role = Math.max(role, p.getBoundingClientRect().height + 5);
          });
          return [rows[key], name, name + role];
        }).forEach(function (x) {
          x[0].forEach(function (li) {
            li.style.setProperty('--name-h', x[1].toFixed(1) + 'px');
            li.style.setProperty('--caption-h', x[2].toFixed(1) + 'px');
          });
        });
      }
      alignCaptions();
      if (document.fonts && document.fonts.ready) document.fonts.ready.then(alignCaptions);
      var alignedAt = list.clientWidth;
      window.addEventListener('resize', function () {
        if (list.clientWidth !== alignedAt) { alignedAt = list.clientWidth; alignCaptions(); }
      });

      function keepInView(li) {
        if (!row) return;
        var left = li.offsetLeft - list.offsetLeft, right = left + li.offsetWidth;
        var to = null;
        if (right > list.scrollLeft + list.clientWidth) to = right - list.clientWidth + 8;
        if (left < list.scrollLeft) to = left - 8;
        if (to !== null) list.scrollTo({ left: Math.max(0, to), behavior: reduceMotion ? 'auto' : 'smooth' });
      }
      // The open card takes its new size at once; the cards around it glide to their new places
      // (no animated width, so nothing jumps half way and the text keeps its size).
      var settledUntil = 0;
      function glide(change) {
        var items = $all('.leader', list);
        var photos = items.map(function (el) { return $('.leader-photo', el); });
        var before = items.map(function (el) { return el.getBoundingClientRect(); });
        var photoBefore = photos.map(function (ph) { return ph ? ph.getBoundingClientRect() : null; });
        change();
        settledUntil = Date.now() + 700;
        if (reduceMotion || !Element.prototype.animate) return;
        var how = { duration: 420, easing: 'cubic-bezier(.22, .8, .2, 1)' };
        items.forEach(function (el, i) {
          var b = el.getBoundingClientRect();
          var dx = before[i].left - b.left, dy = before[i].top - b.top;
          if (Math.abs(dx) >= 1 || Math.abs(dy) >= 1) el.animate([{ transform: 'translate(' + dx + 'px, ' + dy + 'px)' }, { transform: 'none' }], how);
          // The photo inside the opened or closed card keeps its place and only slides to the new one.
          var ph = photos[i];
          if (!ph || !photoBefore[i]) return;
          var p = ph.getBoundingClientRect();
          var px = (photoBefore[i].left - before[i].left) - (p.left - b.left), py = (photoBefore[i].top - before[i].top) - (p.top - b.top);
          if (Math.abs(px) >= 1 || Math.abs(py) >= 1) ph.animate([{ transform: 'translate(' + px + 'px, ' + py + 'px)' }, { transform: 'none' }], how);
        });
      }
      function mark(li, open, how) {
        li.classList.toggle('is-open', open);
        li.setAttribute('data-how', open ? how : '');
        $('.leader-face', li).setAttribute('aria-expanded', open ? 'true' : 'false');
      }
      function setOpen(li, open, how) {
        glide(function () {
          if (open) cards.forEach(function (o) { if (o !== li && o.classList.contains('is-open')) mark(o, false); });
          mark(li, open, how);
          alignCaptions();
        });
        if (open && how === 'click') window.requestAnimationFrame(function () { keepInView(li); });
        update();
      }
      var hoverTimer = 0, leaveTimer = 0;
      function closeHovered() {
        var o = $('.leader.is-open[data-how="hover"]', list);
        if (o) setOpen(o, false);
      }
      cards.forEach(function (li) {
        var face = $('.leader-face', li);
        face.addEventListener('click', function () {
          window.clearTimeout(hoverTimer);
          var open = li.classList.contains('is-open');
          if (open && li.getAttribute('data-how') === 'hover') { li.setAttribute('data-how', 'click'); return; }
          setOpen(li, !open, 'click');
        });
        if (canHover) {
          // Only a real movement of the mouse over a card opens it (not cards sliding under a resting pointer).
          li.addEventListener('pointermove', function (e) {
            if (e.pointerType !== 'mouse' || e.buttons || dragging || li.classList.contains('is-open') || hoverTimer || Date.now() < settledUntil) return;
            hoverTimer = window.setTimeout(function () { hoverTimer = 0; setOpen(li, true, 'hover'); }, 650);
          });
          li.addEventListener('pointerleave', function () { window.clearTimeout(hoverTimer); hoverTimer = 0; });
        }
      });
      if (canHover) {
        // A card opened by the mouse closes when the mouse leaves the whole row, after a short pause.
        list.addEventListener('pointerleave', function () { leaveTimer = window.setTimeout(closeHovered, 300); });
        list.addEventListener('pointerenter', function () { window.clearTimeout(leaveTimer); });
      }
      block.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        var open = $('.leader.is-open', list);
        if (open) { setOpen(open, false); $('.leader-face', open).focus(); }
      });

      // The row: edges fade where more people wait, and the mouse can drag it sideways
      // (hold the button and move); a finger swipes it as any scrolling list.
      function update() {
        if (!row) return;
        var max = list.scrollWidth - list.clientWidth;
        var scrolls = max > 4;
        list.classList.toggle('can-drag', scrolls);
        list.classList.toggle('more-left', scrolls && list.scrollLeft > 4);
        list.classList.toggle('more-right', scrolls && list.scrollLeft < max - 4);
        if (scrolls) list.setAttribute('tabindex', '0'); else list.removeAttribute('tabindex');
      }
      if (row) {
        var drag = null, swallowClick = false;
        function cardStarts() {
          var pad = parseFloat(window.getComputedStyle(list).paddingLeft) || 0;
          return $all('.leader', list).map(function (li) { return li.offsetLeft - pad; });
        }
        list.addEventListener('pointerdown', function (e) {
          if (e.pointerType !== 'mouse' || e.button !== 0 || !list.classList.contains('can-drag')) return;
          if (e.target.closest && e.target.closest('.leader-more, a')) return; // text and links in an open card stay usable
          drag = { id: e.pointerId, x: e.clientX, left: list.scrollLeft, lastX: e.clientX, lastT: e.timeStamp, v: 0 };
          window.clearTimeout(hoverTimer); hoverTimer = 0;
        });
        window.addEventListener('pointermove', function (e) {
          if (!drag || e.pointerId !== drag.id) return;
          var dx = e.clientX - drag.x;
          if (!dragging) {
            if (Math.abs(dx) < 6) return;
            dragging = true;
            list.classList.add('is-dragging');
          }
          e.preventDefault();
          list.scrollLeft = drag.left - dx;
          var dt = e.timeStamp - drag.lastT;
          if (dt > 0) drag.v = .8 * ((e.clientX - drag.lastX) / dt) + .2 * drag.v;
          drag.lastX = e.clientX; drag.lastT = e.timeStamp;
        });
        function endDrag() {
          if (!drag) return;
          var was = dragging, v = drag.v;
          drag = null;
          if (!was) return;
          dragging = false;
          swallowClick = true;
          window.setTimeout(function () { swallowClick = false; }, 60);
          // A little glide in the direction of the throw, then the nearest card's edge.
          var max = list.scrollWidth - list.clientWidth;
          var aim = Math.max(0, Math.min(max, list.scrollLeft - (reduceMotion ? 0 : v * 220)));
          var best = max;
          cardStarts().concat([max]).forEach(function (x) { if (x >= 0 && x <= max && Math.abs(x - aim) < Math.abs(best - aim)) best = x; });
          list.scrollTo({ left: best, behavior: reduceMotion ? 'auto' : 'smooth' });
          window.setTimeout(function () { list.classList.remove('is-dragging'); }, reduceMotion ? 0 : 450);
        }
        window.addEventListener('pointerup', endDrag);
        window.addEventListener('pointercancel', endDrag);
        // After a drag the released button must not open the card under it.
        list.addEventListener('click', function (e) { if (swallowClick) { e.preventDefault(); e.stopPropagation(); swallowClick = false; } }, true);
        list.addEventListener('dragstart', function (e) { e.preventDefault(); });
        list.addEventListener('scroll', update, { passive: true });
        window.addEventListener('resize', update);
        if ('ResizeObserver' in window) new ResizeObserver(update).observe(list);
        update();
      }
    });
  }

  /* ---------- Back to the top: shows after scrolling, stays above the bar with the chosen seats ---------- */
  function initToTop() {
    var btn = $('[data-to-top]');
    if (!btn) return;
    var bar = $('.selection-bar');
    var hall = $('#hall-scroll');
    var queued = false;
    function update() {
      queued = false;
      var vh = window.innerHeight, lift = 0;
      if (bar) {
        var r = bar.getBoundingClientRect();
        if (r.height && r.top < vh && r.bottom > vh - 90) lift = Math.round(vh - r.top) + 4;
      }
      // Never over the seat plan: a tap there must choose a seat.
      var overHall = false;
      if (hall) {
        var h = hall.getBoundingClientRect();
        overHall = h.top < vh - lift - 12 && h.bottom > vh - lift - 90;
      }
      btn.classList.toggle('is-visible', !overHall && window.scrollY > Math.max(600, vh * 0.9));
      btn.style.setProperty('--to-top-lift', lift + 'px');
    }
    function queue() { if (!queued) { queued = true; window.requestAnimationFrame(update); } }
    update();
    window.addEventListener('scroll', queue, { passive: true });
    window.addEventListener('resize', queue);
    btn.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
      var brand = $('.brand');
      if (brand) brand.focus({ preventScroll: true });
    });
  }

  /* ---------- Night theme: a button in the header, remembered on this device ---------- */
  function initTheme() {
    var root = document.documentElement;
    var meta = $('meta[name="theme-color"]');
    var buttons = $all('[data-theme-toggle]');
    if (!buttons.length) return;
    function sync() {
      var dark = root.getAttribute('data-theme') === 'dark';
      buttons.forEach(function (b) {
        b.setAttribute('aria-pressed', dark ? 'true' : 'false');
        b.setAttribute('title', dark ? T('Svetlý režim', 'Light mode') : T('Tmavý režim', 'Dark mode'));
        var label = b.querySelector('span:not(.sr-only)');
        if (label) label.textContent = dark ? 'Svetlý režim' : 'Tmavý režim'; // administration only (Slovak)
      });
      if (meta) meta.setAttribute('content', dark ? '#0C1628' : '#FBF7F0');
    }
    function apply(dark) {
      if (dark) root.setAttribute('data-theme', 'dark'); else root.removeAttribute('data-theme');
      try { window.localStorage.setItem(root.getAttribute('data-theme-key') || 'fsc-tema', dark ? 'tmava' : 'svetla'); } catch (e) { /* not remembered */ }
      sync();
    }
    buttons.forEach(function (b) {
      b.addEventListener('click', function () {
        var dark = root.getAttribute('data-theme') !== 'dark';
        if (document.startViewTransition && !reduceMotion) document.startViewTransition(function () { apply(dark); });
        else apply(dark);
      });
    });
    sync();
  }

  /* ---------- Home hero slideshow (ribbons show progress) ---------- */
  function initHero() {
    var hero = $('#hero');
    if (!hero) return;
    var slides = $all('[data-slide]', hero);
    var dots = $all('[data-dot]', hero);
    var pause = $('[data-pause]', hero);
    var ms = parseInt(hero.getAttribute('data-slide-ms'), 10) || 7000;
    hero.style.setProperty('--slide-ms', ms + 'ms');
    if (slides.length < 2) return;
    var i = 0, timer = null, paused = reduceMotion, hovered = false;
    function show(n) {
      slides[i].classList.remove('is-active');
      dots[i].removeAttribute('aria-current');
      i = (n + slides.length) % slides.length;
      var img = slides[i].querySelector('img');
      if (img && img.loading === 'lazy') img.loading = 'eager';
      slides[i].classList.add('is-active');
      dots.forEach(function (d, k) { d.classList.toggle('is-done', k < i); });
      void dots[i].offsetWidth;
      dots[i].setAttribute('aria-current', 'true');
      schedule();
    }
    function schedule() {
      clearTimeout(timer);
      if (!paused && !hovered && !document.hidden) timer = setTimeout(function () { show(i + 1); }, ms);
    }
    function setPaused(p) {
      paused = p;
      hero.classList.toggle('is-paused', p);
      if (pause) {
        pause.setAttribute('aria-label', p ? T('Spustiť prehrávanie fotografií', 'Play the photos') : T('Zastaviť prehrávanie fotografií', 'Pause the photos'));
        pause.innerHTML = p ? '<span aria-hidden="true">▶</span>' : '<span aria-hidden="true">❚❚</span>';
      }
      schedule();
    }
    dots.forEach(function (d) { d.addEventListener('click', function () { show(parseInt(d.getAttribute('data-dot'), 10)); }); });
    if (pause) pause.addEventListener('click', function () { setPaused(!paused); });
    hero.addEventListener('focusin', function () { hovered = true; hero.classList.add('is-paused'); clearTimeout(timer); });
    hero.addEventListener('focusout', function () { hovered = false; hero.classList.toggle('is-paused', paused); schedule(); });
    document.addEventListener('visibilitychange', schedule);
    setPaused(paused);
    // preload the second photo after the first one is shown
    window.addEventListener('load', function () { var img = slides[1].querySelector('img'); if (img) img.loading = 'eager'; });
  }

  /* ---------- Horizontal rail of shows: buttons + drag with mouse ---------- */
  function initRails() {
    $all('[data-rail]').forEach(function (rail) {
      var section = rail.closest('section') || document;
      var prev = $('[data-rail-prev]', section), next = $('[data-rail-next]', section);
      function step() { var c = rail.firstElementChild; return c ? c.getBoundingClientRect().width + 16 : 300; }
      function update() {
        if (prev) prev.disabled = rail.scrollLeft < 8;
        if (next) next.disabled = rail.scrollLeft + rail.clientWidth > rail.scrollWidth - 8;
      }
      if (prev) prev.addEventListener('click', function () { rail.scrollBy({ left: -step(), behavior: reduceMotion ? 'auto' : 'smooth' }); });
      if (next) next.addEventListener('click', function () { rail.scrollBy({ left: step(), behavior: reduceMotion ? 'auto' : 'smooth' }); });
      rail.addEventListener('scroll', update, { passive: true });
      window.addEventListener('resize', update);
      update();
      var down = false, startX = 0, startLeft = 0, moved = false;
      rail.addEventListener('pointerdown', function (e) {
        if (e.pointerType !== 'mouse' || e.button !== 0) return;
        down = true; moved = false; startX = e.clientX; startLeft = rail.scrollLeft;
      });
      window.addEventListener('pointermove', function (e) {
        if (!down) return;
        var dx = e.clientX - startX;
        if (Math.abs(dx) > 5) { moved = true; rail.classList.add('is-dragging'); }
        if (moved) rail.scrollLeft = startLeft - dx;
      });
      window.addEventListener('pointerup', function () { down = false; setTimeout(function () { rail.classList.remove('is-dragging'); }, 0); });
      rail.addEventListener('click', function (e) { if (moved) { e.preventDefault(); moved = false; } }, true);
      rail.addEventListener('dragstart', function (e) { e.preventDefault(); });
    });
  }

  function initMarquee() {
    $all('[data-marquee-toggle]').forEach(function (b) {
      var tour = b.closest('.tour');
      b.addEventListener('click', function () {
        var on = !tour.classList.contains('is-paused');
        tour.classList.toggle('is-paused', on);
        b.setAttribute('aria-pressed', on ? 'true' : 'false');
        b.textContent = on ? T('Spustiť pás', 'Play') : T('Zastaviť pás', 'Pause');
      });
    });
  }

  /* ---------- Reveal images and headings once, as they enter ---------- */
  function initReveal() {
    var items = $all('[data-reveal]');
    if (!items.length) return;
    if (reduceMotion || !('IntersectionObserver' in window)) { items.forEach(function (el) { el.classList.add('is-in'); }); return; }
    // Clipped elements report no visible area, so watch their parent instead.
    var targets = new Map();
    items.forEach(function (el) {
      var watch = el.getAttribute('data-reveal') === 'clip' ? el.parentElement : el;
      if (!targets.has(watch)) targets.set(watch, []);
      targets.get(watch).push(el);
    });
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        (targets.get(en.target) || []).forEach(function (el) { el.classList.add('is-in'); });
        io.unobserve(en.target);
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    targets.forEach(function (_, t) { io.observe(t); });
  }

  /* ---------- Shared element transition: concert card → concert page ---------- */
  function initViewTransitions() {
    document.addEventListener('click', function (e) {
      var card = e.target.closest('a.show');
      if (!card) return;
      var media = card.querySelector('.show-media');
      if (media) media.style.viewTransitionName = 'concert-hero';
    });
    window.addEventListener('pageshow', function () {
      $all('.show-media').forEach(function (m) { m.style.viewTransitionName = ''; });
    });
  }

  /* ---------- Lightbox for galleries ---------- */
  function initLightbox() {
    // Galleries written in the block editor (linked to the photo files) open in the same lightbox.
    $all('.wp-block-gallery').forEach(function (g) {
      var links = $all('a[href]', g).filter(function (a) { return /\.(jpe?g|png|webp|avif|gif)(\?|$)/i.test(a.getAttribute('href')); });
      if (!links.length) return;
      g.setAttribute('data-lightbox-group', '');
      links.forEach(function (a) { a.setAttribute('data-lightbox', ''); });
    });
    var groups = $all('[data-lightbox-group]');
    if (!groups.length || typeof HTMLDialogElement !== 'function') return;
    var dlg = document.createElement('dialog');
    dlg.className = 'lightbox';
    dlg.setAttribute('aria-label', 'Fotografia');
    dlg.innerHTML = '<div class="lightbox-top"><span class="lightbox-count" aria-live="polite"></span><button type="button" data-lb-close aria-label="' + T('Zavrieť', 'Close') + '">✕</button></div>'
      + '<div class="lightbox-stage"><img alt=""><button type="button" class="lightbox-prev" data-lb-prev aria-label="' + T('Predchádzajúca fotografia', 'Previous photo') + '">←</button><button type="button" class="lightbox-next" data-lb-next aria-label="' + T('Ďalšia fotografia', 'Next photo') + '">→</button></div>'
      + '<p class="lightbox-caption"></p>';
    document.body.appendChild(dlg);
    var img = $('img', dlg), count = $('.lightbox-count', dlg), cap = $('.lightbox-caption', dlg);
    var list = [], idx = 0, opener = null;
    function render() {
      var a = list[idx], thumb = a.querySelector('img');
      img.src = a.getAttribute('href');
      img.alt = thumb ? thumb.alt : '';
      cap.textContent = thumb ? thumb.alt : '';
      count.textContent = (idx + 1) + ' / ' + list.length;
      img.style.animation = 'none'; void img.offsetWidth; img.style.animation = '';
    }
    function go(d) { idx = (idx + d + list.length) % list.length; render(); }
    groups.forEach(function (g) {
      g.addEventListener('click', function (e) {
        var a = e.target.closest('a[data-lightbox]');
        if (!a || e.metaKey || e.ctrlKey || e.shiftKey) return;
        e.preventDefault();
        list = $all('a[data-lightbox]', g); idx = list.indexOf(a); opener = a;
        render(); dlg.showModal();
      });
    });
    $('[data-lb-close]', dlg).addEventListener('click', function () { dlg.close(); });
    $('[data-lb-prev]', dlg).addEventListener('click', function () { go(-1); });
    $('[data-lb-next]', dlg).addEventListener('click', function () { go(1); });
    dlg.addEventListener('keydown', function (e) { if (e.key === 'ArrowLeft') go(-1); if (e.key === 'ArrowRight') go(1); });
    dlg.addEventListener('close', function () { if (opener) opener.focus(); });
    dlg.addEventListener('click', function (e) { if (e.target === dlg || e.target.classList.contains('lightbox-stage')) dlg.close(); });
    var sx = null;
    dlg.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
    dlg.addEventListener('touchend', function (e) { if (sx === null) return; var dx = e.changedTouches[0].clientX - sx; if (Math.abs(dx) > 50) go(dx < 0 ? 1 : -1); sx = null; });
  }

  /* ---------- Small helpers ---------- */
  function initCopy() {
    $all('[data-copy]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var text = btn.getAttribute('data-copy');
        var original = btn.textContent;
        var done = function () {
          btn.textContent = T('Skopírované', 'Copied');
          setTimeout(function () { btn.textContent = original; }, 2000);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(text).then(done, function () {});
        }
      });
    });
  }

  function initPrint() {
    $all('[data-print]').forEach(function (btn) {
      btn.addEventListener('click', function () { window.print(); });
    });
  }

  function initQr() {
    if (typeof window.qrcode !== 'function') return;
    $all('.qr[data-qr]').forEach(function (el) {
      var q = window.qrcode(0, 'M');
      q.addData(el.getAttribute('data-qr'));
      q.make();
      el.innerHTML = q.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
    });
  }

  /* ---------- Countdown on checkout ---------- */
  function initTimer() {
    var box = $('#timer');
    var out = $('#timer-left');
    if (!box || !out) return;
    var expires = parseInt(box.getAttribute('data-expires'), 10);
    var offset = parseInt(box.getAttribute('data-now'), 10) - Math.floor(Date.now() / 1000);
    var reloaded = false;
    function pad(n) { return (n < 10 ? '0' : '') + n; }
    function tick() {
      var left = expires - (Math.floor(Date.now() / 1000) + offset);
      if (left <= 0) {
        out.textContent = '0:00';
        if (!reloaded) { reloaded = true; window.location.reload(); }
        return;
      }
      var h = Math.floor(left / 3600), m = Math.floor((left % 3600) / 60), s = left % 60;
      out.textContent = (h > 0 ? h + ':' + pad(m) : m) + ':' + pad(s);
      box.classList.toggle('is-low', left <= 300);
      setTimeout(tick, 1000);
    }
    tick();
  }

  /* Changing the ticket type recalculates the order on the server, so the price shown is always the real one. */
  function initTicketTypes() {
    $all('select.ticket-type').forEach(function (sel) {
      sel.addEventListener('change', function () {
        var form = sel.form;
        var a = document.createElement('input');
        a.type = 'hidden'; a.name = 'action'; a.value = 'recalc';
        form.appendChild(a);
        form.submit();
      });
    });
  }

  /* ---------- Seat map ---------- */
  function initSeatMap() {
    var form = $('#seat-form');
    if (!form) return;
    var inputs = $all('.seat-input', form);
    var max = parseInt(form.getAttribute('data-max'), 10) || 10;
    var noOrphan = form.getAttribute('data-noorphan') === '1';
    var price = parseInt(form.getAttribute('data-price'), 10) || 0;
    var api = form.getAttribute('data-api');
    var msg = $('#seat-message');
    var count = $('#sel-count');
    var list = $('#sel-list');
    var submit = $('#sel-submit');
    var scroller = $('#hall-scroll');
    var hall = $('.hall', form);

    // index: row -> pos -> input
    var rows = {};
    inputs.forEach(function (inp) {
      var r = inp.getAttribute('data-row');
      (rows[r] = rows[r] || {})[parseInt(inp.getAttribute('data-pos'), 10)] = inp;
    });

    function isFree(inp) { return !!inp && !inp.disabled; }

    // "R8-L5" -> groups like "Rad 8 vľavo: 5, 6, 7"
    function compactList(selected) {
      var groups = [], byKey = {};
      selected.forEach(function (i) {
        var m = /^R(\d+)-([LP])(\d+)$/.exec(i.value);
        if (!m) return;
        var key = m[1] + m[2];
        if (!byKey[key]) { byKey[key] = { row: +m[1], side: m[2] === 'L' ? T('vľavo', 'left') : T('vpravo', 'right'), nums: [] }; groups.push(byKey[key]); }
        byKey[key].nums.push(+m[3]);
      });
      groups.sort(function (a, b) { return a.row - b.row || (a.side < b.side ? 1 : -1); });
      return groups.map(function (g) {
        return T('Rad ', 'Row ') + g.row + ' ' + g.side + ': ' + g.nums.sort(function (a, b) { return a - b; }).join(', ');
      }).join(' · ');
    }

    function problem(selected) {
      if (!selected.length) return null;
      if (selected.length > max) return T('Naraz môžete kúpiť najviac ' + max + ' vstupeniek.', 'You can buy at most ' + max + ' tickets in one order.');
      var byRow = {};
      selected.forEach(function (inp) {
        var r = inp.getAttribute('data-row');
        (byRow[r] = byRow[r] || []).push(parseInt(inp.getAttribute('data-pos'), 10));
      });
      for (var r in byRow) {
        if (!Object.prototype.hasOwnProperty.call(byRow, r)) continue;
        var ps = byRow[r].sort(function (a, b) { return a - b; });
        var chosen = {};
        ps.forEach(function (p) { chosen[p] = true; });
        var lo = ps[0], hi = ps[ps.length - 1];
        for (var p = lo; p <= hi; p++) {
          if (!chosen[p] && isFree(rows[r][p])) {
            return T('V rade ' + r + ' ste medzi vybranými miestami nechali voľné miesto. Vyberte miesta vedľa seba.', 'In row ' + r + ' you left a free seat between the selected seats. Please choose seats next to each other.');
          }
        }
        if (noOrphan) {
          var occupied = function (pos) { var i = rows[r][pos]; return !i || chosen[pos] || !isFree(i); };
          var ends = [lo - 1, hi + 1];
          for (var k = 0; k < ends.length; k++) {
            var n = ends[k];
            if (rows[r][n] && !chosen[n] && isFree(rows[r][n]) && occupied(n - 1) && occupied(n + 1)) {
              return T('V rade ' + r + ' by po vašom výbere ostalo osamotené voľné miesto. Posuňte výber o jedno miesto.', 'Your selection would leave a single free seat in row ' + r + '. Please move it by one seat.');
            }
          }
        }
      }
      return null;
    }

    function update() {
      var selected = inputs.filter(function (i) { return i.checked && !i.disabled; });
      var err = problem(selected);
      msg.textContent = err || '';
      if (!selected.length) {
        count.textContent = T('Žiadne miesto', 'No seats');
        list.textContent = T('Kliknite na voľné miesto v pláne.', 'Click a free seat on the plan.');
      } else {
        count.textContent = seatsWord(selected.length) + (price ? T(' · od ', ' · from ') + money(price * selected.length) : '');
        list.textContent = compactList(selected);
      }
      submit.disabled = !selected.length || !!err;
    }

    form.addEventListener('change', function (e) {
      var t = e.target;
      if (!t.classList || !t.classList.contains('seat-input')) return;
      if (t.checked) {
        var n = inputs.filter(function (i) { return i.checked; }).length;
        if (n > max) {
          t.checked = false;
          msg.textContent = T('Naraz môžete kúpiť najviac ' + max + ' vstupeniek.', 'You can buy at most ' + max + ' tickets in one order.');
          return;
        }
      }
      update();
    });

    form.addEventListener('submit', function (e) {
      var selected = inputs.filter(function (i) { return i.checked && !i.disabled; });
      var err = problem(selected) || (selected.length ? null : T('Vyberte aspoň jedno miesto.', 'Please choose at least one seat.'));
      if (err) {
        e.preventDefault();
        msg.textContent = err;
        msg.scrollIntoView({ block: 'center', behavior: 'smooth' });
      } else {
        submit.disabled = true;
        submit.textContent = T('Rezervujem…', 'Reserving…');
      }
    });

    // Zoom
    var sizes = [20, 24, 28, 32, 38];
    var zi = 2;
    $all('[data-zoom]', form).forEach(function (b) {
      b.addEventListener('click', function () {
        zi = Math.max(0, Math.min(sizes.length - 1, zi + parseInt(b.getAttribute('data-zoom'), 10)));
        hall.style.setProperty('--seat', sizes[zi] + 'px');
        centre();
      });
    });

    function centre() {
      if (scroller && scroller.scrollWidth > scroller.clientWidth) {
        scroller.scrollLeft = (scroller.scrollWidth - scroller.clientWidth) / 2;
      }
    }
    centre();

    // Live refresh of taken seats
    var statusLabel = EN ? { free: 'free', mine: 'free', taken: 'taken', blocked: 'not for sale' } : { free: 'voľné', mine: 'voľné', taken: 'obsadené', blocked: 'nepredáva sa' };
    function refresh() {
      if (!api || document.hidden) return;
      fetch(api, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (data) {
          if (!data || !data.states) return;
          var lost = [];
          inputs.forEach(function (inp) {
            var st = data.states[inp.value];
            if (!st) return;
            var label = inp.nextElementSibling;
            var unavailable = st === 'taken' || st === 'blocked';
            if (unavailable && inp.checked) { inp.checked = false; lost.push(inp.getAttribute('data-label')); }
            inp.disabled = unavailable;
            label.className = 'seat seat--' + (st === 'mine' ? 'free' : st);
            var sr = label.querySelector('.sr-only');
            if (sr) sr.textContent = inp.getAttribute('data-label') + ', ' + statusLabel[st];
          });
          update();
          if (lost.length) {
            msg.textContent = T('Medzitým si niekto iný kúpil: ' + lost.join(', ') + '. Vyberte, prosím, iné miesto.', 'Meanwhile someone else bought: ' + lost.join(', ') + '. Please choose another seat.');
          }
          if (data.onSale === false) {
            submit.disabled = true;
            msg.textContent = T('Predaj na toto podujatie sa práve skončil.', 'Sales for this event have just ended.');
          }
        })
        .catch(function () {});
    }
    setInterval(refresh, 30000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) refresh(); });

    update();
  }

  document.addEventListener('DOMContentLoaded', function () {
    initNav();
    initTheme();
    initToTop();
    initPeople();
    initHashFallback();
    initHero();
    initRails();
    initMarquee();
    initReveal();
    initViewTransitions();
    initLightbox();
    initCopy();
    initPrint();
    initQr();
    initTimer();
    initTicketTypes();
    initSeatMap();
  });
})();
