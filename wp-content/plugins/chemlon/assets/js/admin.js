/* FS Chemlon – administration: seat editor of a concert, hall plan, check-in at the door. */
(function () {
  'use strict';

  var cfg = window.chemlonAdmin || {};
  function $(sel, root) { return (root || document).querySelector(sel); }
  function $all(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
  function seatsWord(n) { return n === 1 ? '1 miesto' : (n >= 2 && n <= 4 ? n + ' miesta' : n + ' miest'); }

  function post(path, data) {
    var body = new FormData();
    Object.keys(data).forEach(function (k) { body.append(k, data[k]); });
    return fetch(cfg.rest + path, {
      method: 'POST',
      body: body,
      credentials: 'same-origin',
      headers: { 'X-WP-Nonce': cfg.nonce, Accept: 'application/json' }
    }).then(function (r) {
      if (!r.ok) throw new Error('HTTP ' + r.status);
      return r.json();
    });
  }

  /* Confirmation of dangerous forms, selects that submit themselves */
  function initConfirm() {
    $all('form[data-confirm]').forEach(function (f) {
      f.addEventListener('submit', function (e) {
        if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault();
      });
    });
    $all('select[data-autosubmit]').forEach(function (s) {
      s.addEventListener('change', function () { s.form.submit(); });
    });
  }

  /* ---------- Seat editor (per concert) and hall plan ---------- */
  var STATE_NAMES = { free: 'voľné', blocked: 'nepredáva sa', offline: 'predané mimo webu', held: 'čaká na platbu', sold: 'predané cez web' };

  function initSeatEditor() {
    var ed = $('#seat-editor');
    if (!ed) return;
    var mode = ed.getAttribute('data-mode');
    var saveUrl = mode === 'hall' ? 'admin/plan' : 'admin/miesta/' + ed.getAttribute('data-concert');
    var orderUrl = cfg.orderUrl;
    var seats = $all('.aseat[data-id]', ed);
    var info = $('#ed-info');
    var countOut = $('#ed-count');
    var listOut = $('#ed-list');
    var noteIn = $('#ed-note');
    var actionButtons = $all('[data-set], [data-clear]', ed);
    var last = null;
    var dirty = false;

    var scroller = $('#hall-scroll');
    if (scroller && scroller.scrollWidth > scroller.clientWidth) {
      scroller.scrollLeft = (scroller.scrollWidth - scroller.clientWidth) / 2;
    }

    function locked(btn) { var st = btn.getAttribute('data-state'); return st === 'sold' || st === 'held'; }
    function selected() { return seats.filter(function (b) { return b.classList.contains('is-selected'); }); }

    function setState(btn, st, note) {
      btn.setAttribute('data-state', st);
      btn.className = 'aseat aseat--' + st + (note ? ' has-note' : '') + (btn.classList.contains('is-selected') ? ' is-selected' : '');
      btn.setAttribute('data-note', note || '');
      btn.title = btn.getAttribute('data-label') + ' – ' + (STATE_NAMES[st] || st) + (note ? ' – ' + note : '');
    }

    function counts() {
      var c = {};
      seats.forEach(function (b) { var st = b.getAttribute('data-state'); c[st] = (c[st] || 0) + 1; });
      $all('[data-count]', ed).forEach(function (el) { el.textContent = c[el.getAttribute('data-count')] || 0; });
    }

    function refreshToolbar() {
      if (mode !== 'concert') return;
      var sel = selected();
      countOut.textContent = sel.length ? 'Vybraté: ' + sel.length : 'Nič nie je vybraté';
      listOut.textContent = sel.slice(0, 12).map(function (b) { return b.getAttribute('data-label').replace(/^Rad /, 'R'); }).join(', ') + (sel.length > 12 ? ' …' : '');
      actionButtons.forEach(function (b) { b.disabled = sel.length === 0; });
    }

    function describe(btn) {
      var st = btn.getAttribute('data-state');
      var text = btn.getAttribute('data-label') + ': ' + (STATE_NAMES[st] || st);
      var note = btn.getAttribute('data-note');
      if (note) text += ' – „' + note + '“';
      info.textContent = text;
      var oid = btn.getAttribute('data-order-id');
      if (oid) {
        info.textContent = text + '. Objednávka ';
        var a = document.createElement('a');
        a.href = orderUrl + oid;
        a.textContent = btn.getAttribute('data-order-number') + ' (' + (btn.getAttribute('data-order-name') || 'bez mena') + ')';
        info.appendChild(a);
      }
    }

    function toggle(btn, force) {
      var on = typeof force === 'boolean' ? force : !btn.classList.contains('is-selected');
      btn.classList.toggle('is-selected', on);
      btn.setAttribute('aria-pressed', on ? 'true' : 'false');
    }

    ed.addEventListener('click', function (e) {
      var btn = e.target.closest('.aseat[data-id]');
      var rowBtn = e.target.closest('.row-pick');
      if (mode === 'hall') {
        if (btn) {
          setState(btn, btn.getAttribute('data-state') === 'blocked' ? 'free' : 'blocked', '');
          dirty = true; counts();
          info.textContent = 'Neuložené zmeny – nezabudnite kliknúť na „Uložiť plán sály“.';
        } else if (rowBtn) {
          var rowSeats = seats.filter(function (b) { return b.getAttribute('data-row') === rowBtn.getAttribute('data-row'); });
          var allBlocked = rowSeats.every(function (b) { return b.getAttribute('data-state') === 'blocked'; });
          rowSeats.forEach(function (b) { setState(b, allBlocked ? 'free' : 'blocked', ''); });
          dirty = true; counts();
          info.textContent = 'Neuložené zmeny – nezabudnite kliknúť na „Uložiť plán sály“.';
        }
        return;
      }
      if (btn) {
        describe(btn);
        if (locked(btn)) return;
        if (e.shiftKey && last && last.getAttribute('data-row') === btn.getAttribute('data-row')) {
          var a = parseInt(last.getAttribute('data-pos'), 10), b2 = parseInt(btn.getAttribute('data-pos'), 10);
          var lo = Math.min(a, b2), hi = Math.max(a, b2);
          seats.forEach(function (s) {
            var p = parseInt(s.getAttribute('data-pos'), 10);
            if (s.getAttribute('data-row') === btn.getAttribute('data-row') && p >= lo && p <= hi && !locked(s)) toggle(s, true);
          });
        } else {
          toggle(btn);
        }
        last = btn;
        refreshToolbar();
      } else if (rowBtn) {
        var row = seats.filter(function (s) { return s.getAttribute('data-row') === rowBtn.getAttribute('data-row') && !locked(s); });
        var allOn = row.every(function (s) { return s.classList.contains('is-selected'); });
        row.forEach(function (s) { toggle(s, !allOn); });
        refreshToolbar();
      }
    });

    $all('[data-clear]', ed).forEach(function (b) {
      b.addEventListener('click', function () { seats.forEach(function (s) { toggle(s, false); }); refreshToolbar(); info.textContent = ''; });
    });

    $all('[data-set]', ed).forEach(function (b) {
      b.addEventListener('click', function () {
        var sel = selected();
        if (!sel.length) return;
        actionButtons.forEach(function (x) { x.disabled = true; });
        info.textContent = 'Ukladám…';
        post(saveUrl, { seats: sel.map(function (s) { return s.getAttribute('data-id'); }).join(','), state: b.getAttribute('data-set'), note: noteIn ? noteIn.value : '' })
          .then(function (res) {
            var byId = {};
            (res.seats || []).forEach(function (s) { byId[s.id] = s; });
            seats.forEach(function (btn) {
              var s = byId[btn.getAttribute('data-id')];
              if (!s) return;
              toggle(btn, false);
              setState(btn, s.state, s.note || '');
              if (s.order) {
                btn.setAttribute('data-order-id', s.order.id);
                btn.setAttribute('data-order-number', s.order.number || '');
                btn.setAttribute('data-order-name', s.order.name || '');
              } else {
                btn.removeAttribute('data-order-id');
              }
            });
            counts();
            refreshToolbar();
            info.textContent = 'Uložené: ' + seatsWord(res.changed) + '.' + (res.skipped ? ' ' + seatsWord(res.skipped) + ' sme nezmenili – sú predané alebo ich práve kupuje zákazník.' : '');
            if (noteIn) noteIn.value = '';
          })
          .catch(function () {
            info.textContent = 'Uloženie sa nepodarilo. Obnovte stránku a skúste znova.';
            refreshToolbar();
          });
      });
    });

    var saveHall = $('[data-save-hall]', ed);
    if (saveHall) {
      saveHall.addEventListener('click', function () {
        var blocked = seats.filter(function (s) { return s.getAttribute('data-state') === 'blocked'; }).map(function (s) { return s.getAttribute('data-id'); });
        saveHall.disabled = true;
        info.textContent = 'Ukladám…';
        post(saveUrl, { seats: blocked.join(',') })
          .then(function () { dirty = false; info.textContent = 'Plán sály je uložený. Nepredávaných miest: ' + blocked.length + '.'; })
          .catch(function () { info.textContent = 'Uloženie sa nepodarilo. Obnovte stránku a skúste znova.'; })
          .then(function () { saveHall.disabled = false; });
      });
      window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
    }

    counts();
    refreshToolbar();
  }

  /* ---------- Check-in at the door ---------- */
  function initCheckin() {
    var box = $('#checkin');
    if (!box) return;
    var verifyUrl = 'vstup';
    var concert = box.getAttribute('data-concert');
    var result = $('#ci-result');
    var video = $('#ci-video');
    var canvas = $('#ci-canvas');
    var placeholder = $('#ci-placeholder');
    var startBtn = $('#ci-start');
    var stopBtn = $('#ci-stop');
    var form = $('#ci-form');
    var codeIn = $('#ci-code');
    var inOut = $('#ci-in');
    var stream = null, busy = false, lastCode = '', lastAt = 0;

    var TITLES = { ok: 'Platná – vstup povolený', used: 'Už použitá', invalid: 'Neplatná', other: 'Iné podujatie' };

    function show(res) {
      result.setAttribute('data-result', res.result);
      result.innerHTML = '';
      var t = document.createElement('p'); t.className = 'ci-title'; t.textContent = TITLES[res.result] || res.message;
      var d = document.createElement('p'); d.className = 'ci-detail';
      d.textContent = [res.message, res.seat, res.type, res.name, res.order].filter(Boolean).join(' · ');
      result.appendChild(t); result.appendChild(d);
      if (navigator.vibrate) navigator.vibrate(res.result === 'ok' ? 80 : [60, 60, 60]);
      if (res.result === 'ok' && inOut) inOut.textContent = parseInt(inOut.textContent, 10) + 1;
    }

    function verify(code) {
      code = (code || '').trim();
      if (!code || busy) return;
      var now = Date.now();
      if (code === lastCode && now - lastAt < 4000) return;
      lastCode = code; lastAt = now; busy = true;
      post(verifyUrl, { code: code, concert: concert })
        .then(show)
        .catch(function () { show({ result: 'invalid', message: 'Spojenie zlyhalo – skúste znova alebo overte podľa zoznamu.' }); })
        .then(function () { busy = false; });
    }

    form.addEventListener('submit', function (e) { e.preventDefault(); verify(codeIn.value); codeIn.select(); });

    function tick() {
      if (!stream) return;
      if (video.readyState === video.HAVE_ENOUGH_DATA && typeof window.jsQR === 'function') {
        var w = video.videoWidth, h = video.videoHeight;
        var size = Math.min(w, h, 640);
        canvas.width = size; canvas.height = size;
        var ctx = canvas.getContext('2d', { willReadFrequently: true });
        ctx.drawImage(video, (w - Math.min(w, h)) / 2, (h - Math.min(w, h)) / 2, Math.min(w, h), Math.min(w, h), 0, 0, size, size);
        var img = ctx.getImageData(0, 0, size, size);
        var qr = window.jsQR(img.data, size, size, { inversionAttempts: 'dontInvert' });
        if (qr && qr.data) verify(qr.data);
      }
      requestAnimationFrame(tick);
    }

    function stop() {
      if (stream) stream.getTracks().forEach(function (t) { t.stop(); });
      stream = null;
      video.hidden = true; placeholder.hidden = false; placeholder.textContent = 'Kamera je vypnutá.';
      startBtn.hidden = false; stopBtn.hidden = true;
    }

    startBtn.addEventListener('click', function () {
      if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        placeholder.textContent = 'Tento prehliadač nepodporuje kameru. Zadajte kód ručne.';
        return;
      }
      navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false })
        .then(function (s) {
          stream = s;
          video.srcObject = s;
          video.hidden = false; placeholder.hidden = true;
          startBtn.hidden = true; stopBtn.hidden = false;
          video.play();
          requestAnimationFrame(tick);
        })
        .catch(function () { placeholder.textContent = 'Kameru sa nepodarilo zapnúť. Povoľte prístup ku kamere (web musí bežať na https).'; });
    });
    stopBtn.addEventListener('click', stop);
    document.addEventListener('visibilitychange', function () { if (document.hidden) stop(); });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initConfirm();
    initSeatEditor();
    initCheckin();
  });
})();
