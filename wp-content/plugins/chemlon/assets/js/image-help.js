/*
 * "Obrázky" in the top bar (only for signed-in editors): marks every picture on the page with its file name,
 * size, where it is set and links to change it, and warns when a photo is too small for its place.
 */
(function () {
  'use strict';
  var KEY = 'chemlon-obrazky';
  var layer = null;

  function on() { try { return localStorage.getItem(KEY) === '1'; } catch (e) { return false; } }
  function remember(v) { try { localStorage.setItem(KEY, v ? '1' : '0'); } catch (e) {} }

  function visible(el) {
    var r = el.getBoundingClientRect();
    if (r.width < 24 || r.height < 24) return false;
    if (el.checkVisibility && !el.checkVisibility({ opacityProperty: true, visibilityProperty: true })) return false;
    return true;
  }

  /* How many pixels the photo needs here: the box it fills (object-fit: cover crops), times the screen density. */
  function needed(img, w, h) {
    var r = img.getBoundingClientRect();
    var dpr = Math.min(window.devicePixelRatio || 1, 2);
    if (!w || !h) return Math.round(r.width * dpr);
    var scale = Math.max(r.width / w, r.height / h);
    return Math.round(w * scale * dpr);
  }

  function link(href, text) {
    var a = document.createElement('a');
    a.href = href; a.textContent = text; a.target = '_blank'; a.rel = 'noopener';
    return a;
  }

  function tag(x, y, parts) {
    var box = document.createElement('div');
    box.className = 'chemlon-img-tag' + (parts.bad ? ' is-bad' : '');
    box.style.left = Math.max(4, x) + 'px';
    box.style.top = Math.max(4, y) + 'px';
    var name = document.createElement('strong');
    name.textContent = parts.name;
    box.appendChild(name);
    if (parts.size) {
      var s = document.createElement('span');
      s.textContent = parts.size;
      box.appendChild(s);
    }
    if (parts.quality) {
      var q = document.createElement('span');
      q.className = 'chemlon-img-quality';
      q.textContent = parts.quality;
      box.appendChild(q);
    }
    var p = document.createElement('span');
    p.className = 'chemlon-img-place';
    p.textContent = parts.place;
    box.appendChild(p);
    var links = document.createElement('span');
    links.className = 'chemlon-img-links';
    parts.links.forEach(function (l) { links.appendChild(link(l[0], l[1])); });
    box.appendChild(links);
    return box;
  }

  function draw() {
    if (layer) layer.remove();
    layer = document.createElement('div');
    layer.className = 'chemlon-img-layer';
    var sx = window.scrollX, sy = window.scrollY;
    var count = 0, bad = 0;
    document.querySelectorAll('img[data-chemlon-img]').forEach(function (img) {
      if (!visible(img)) return;
      var r = img.getBoundingClientRect();
      var w = parseInt(img.getAttribute('data-img-w'), 10) || 0;
      var h = parseInt(img.getAttribute('data-img-h'), 10) || 0;
      var need = needed(img, w, h);
      var weak = w && w < need * 0.85;
      var links = [];
      if (img.getAttribute('data-img-edit')) links.push([img.getAttribute('data-img-edit'), 'Zmeniť']);
      if (img.getAttribute('data-img-media')) links.push([img.getAttribute('data-img-media'), 'V knižnici médií']);
      links.push([img.currentSrc || img.src, 'Otvoriť']);
      layer.appendChild(tag(r.left + sx + 8, r.top + sy + 8, {
        name: img.getAttribute('data-img-name') || 'obrázok',
        size: w ? w + ' × ' + h + ' px' : '',
        quality: weak ? 'Slabá kvalita: sem treba aspoň ' + need + ' px na šírku' : (w ? 'Kvalita v poriadku' : ''),
        bad: weak,
        place: img.getAttribute('data-img-place') || '',
        links: links
      }));
      var frame = document.createElement('div');
      frame.className = 'chemlon-img-frame' + (weak ? ' is-bad' : '');
      frame.style.cssText = 'left:' + (r.left + sx) + 'px;top:' + (r.top + sy) + 'px;width:' + r.width + 'px;height:' + r.height + 'px';
      layer.appendChild(frame);
      count++;
      if (weak) bad++;
    });
    document.querySelectorAll('.brand, .hero-logo, .footer-logo').forEach(function (el) {
      if (!visible(el) || !window.chemlonImageHelp) return;
      var r = el.getBoundingClientRect();
      layer.appendChild(tag(r.left + sx, r.bottom + sy + 4, { name: 'Logo', size: '', quality: '', bad: false, place: 'Vzhľad → Prispôsobiť → Identita webu → Logo', links: [[window.chemlonImageHelp.logo, 'Zmeniť']] }));
    });
    // Tags must not cover each other: a tag that would land on another one moves down below it.
    var tags = Array.prototype.slice.call(layer.querySelectorAll('.chemlon-img-tag'));
    document.body.appendChild(layer);
    var placed = [];
    tags.map(function (t) { return { el: t, top: t.offsetTop, left: t.offsetLeft, w: t.offsetWidth, h: t.offsetHeight }; })
      .sort(function (a, b) { return a.top - b.top || a.left - b.left; })
      .forEach(function (t) {
        var moved = true;
        while (moved) {
          moved = false;
          for (var i = 0; i < placed.length; i++) {
            var p = placed[i];
            if (t.left < p.left + p.w && p.left < t.left + t.w && t.top < p.top + p.h && p.top < t.top + t.h) {
              t.top = p.top + p.h + 6;
              moved = true;
            }
          }
        }
        t.el.style.top = t.top + 'px';
        placed.push(t);
      });
    var sum = document.createElement('div');
    sum.className = 'chemlon-img-summary';
    sum.setAttribute('role', 'status');
    sum.textContent = 'Obrázky na stránke: ' + count + (bad ? ', slabá kvalita: ' + bad + ' (červené)' : ', všetky v dobrej kvalite') + '. Vypnete ich v hornej lište.';
    layer.appendChild(sum);
  }

  function setState(v) {
    remember(v);
    document.documentElement.classList.toggle('chemlon-img-help', v);
    var item = document.getElementById('wp-admin-bar-chemlon-images');
    if (item) item.classList.toggle('is-active', v);
    if (v) {
      // Lazy photos and animations must be in place before measuring.
      document.querySelectorAll('img[data-chemlon-img][loading="lazy"]').forEach(function (img) { img.loading = 'eager'; });
      draw();
      setTimeout(draw, 800);
    } else if (layer) {
      layer.remove();
      layer = null;
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    var a = document.querySelector('#wp-admin-bar-chemlon-images > a');
    if (a) {
      a.setAttribute('role', 'button');
      a.addEventListener('click', function (e) { e.preventDefault(); setState(!on()); });
    }
    if (on()) setState(true);
    var t;
    window.addEventListener('resize', function () { clearTimeout(t); t = setTimeout(function () { if (on()) draw(); }, 200); });
    window.addEventListener('load', function () { if (on()) draw(); });
  });
})();
