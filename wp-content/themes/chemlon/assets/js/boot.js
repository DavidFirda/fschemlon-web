/* Runs before first paint: marks JS as available and applies the remembered night theme without a flash.
   The site is light unless the visitor switched to the night theme on this device.
   The administration remembers its own choice (data-theme-key). The live preview passes ?tema=. */
(function () {
  var root = document.documentElement;
  root.classList.remove('no-js');
  root.classList.add('js');
  if (!root.hasAttribute('data-themeable')) return;
  var params = new URLSearchParams(window.location.search);
  var theme = params.get('tema');
  if (params.has('nahlad')) {
    root.classList.add('is-preview');
    // The admin preview reloads often and changes size; page transitions there only flicker.
    var skip = function (e) { if (e.viewTransition) e.viewTransition.skipTransition(); };
    window.addEventListener('pageswap', skip);
    window.addEventListener('pagereveal', skip);
  }
  if (!theme) {
    try { theme = window.localStorage.getItem(root.getAttribute('data-theme-key') || 'fsc-tema'); } catch (e) { /* storage blocked: stay light */ }
  }
  if (theme === 'tmava') root.setAttribute('data-theme', 'dark');
})();
