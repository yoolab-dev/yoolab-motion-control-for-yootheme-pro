/* Yoolab Motion Control for YOOtheme Pro — runtime, printed inline in <head>.
 * UIkit waits for <body>, so the mixins below are normally registered before its first component starts.
 * When an optimiser delays this script and UIkit is already running, the running components are adopted.
 * The visitor's own choice wins over the system preference. */
(function () {
  'use strict';
  var STOP = '@stop@'.split(' '); // kinds of motion the site owner lets us stop, filled in by Runtime.php
  var KEY = 'yoolab-motion'; // 'reduced' | 'full'; absent = follow the system
  var root = document.documentElement;
  var system = window.matchMedia('(prefers-reduced-motion: reduce)');
  var live = new Set();
  var U = null;

  function saved() {
    try { return localStorage.getItem(KEY); } catch (e) { return null; } // storage blocked: follow the system
  }
  var choice = saved();

  function reduced() { return choice === 'reduced' || (choice !== 'full' && system.matches); }
  function still(el, kind) { return reduced() && STOP.indexOf(kind) !== -1 && !el.closest('[data-motion-keep]'); }
  function isPlayer(el) { return el.tagName === 'VIDEO' || el.tagName === 'IFRAME'; }

  // Keeps the value a component was configured with, once, so motion can be given back later.
  function remember(c, key, value) {
    if (!c.yoolab) c.yoolab = {};
    if (!(key in c.yoolab)) c.yoolab[key] = value;
    return c.yoolab[key];
  }

  // Slides that change on their own must not be read out; slides the visitor changes should be.
  function announce(c) {
    if (c.list) c.list.setAttribute('aria-live', c.autoplay && !still(c.$el, 'slides') ? 'off' : 'polite');
  }

  function slides(name) {
    var methods = U.component(name).options.methods;
    var start = methods.startAutoplay;
    var indexAt = methods.getIndexAt;
    return {
      methods: {
        startAutoplay: function () { if (!still(this.$el, 'slides')) start.call(this); },
        // Scroll-driven slides keep changing with the scroll position, or they would be unreachable, but
        // each one appears whole instead of sliding in.
        getIndexAt: function (percent) {
          var at = indexAt.call(this, percent);
          return still(this.$el, 'parallax') ? [at[0] + (at[1] >= 0.5 ? 1 : 0), 0] : at;
        }
      },
      connected: announce,
      sync: function (c) {
        if (still(c.$el, 'slides')) c.stopAutoplay(); else if (c.autoplay) c.startAutoplay();
        announce(c);
        c.$emit('resize');
      }
    };
  }

  var video = {
    beforeConnect: function (c) {
      var own = remember(c, 'autoplay', c.autoplay);
      c.autoplay = still(c.$el, 'videos') ? false : own;
    },
    // Vimeo's background mode and the native autoplay attribute start by themselves, whatever UIkit does.
    connected: function (c) { if (c.yoolab.autoplay && isPlayer(c.$el) && still(c.$el, 'videos')) U.util.pause(c.$el); },
    sync: function (c) { if (c.yoolab.autoplay && isPlayer(c.$el)) c.$reset(); }
  };

  var parallax = {
    beforeConnect: function (c) {
      var own = remember(c, 'media', c.media);
      c.media = still(c.$el, 'parallax') ? 'not all' : own; // UIkit's own switch: back to the resting layout
    },
    sync: function (c) { c.$reset(); }
  };

  var grid = {
    beforeConnect: function (c) {
      var own = remember(c, 'grid', [c.parallax, c.parallaxJustify]);
      var stop = still(c.$el, 'parallax');
      c.parallax = stop ? 0 : own[0];
      c.parallaxJustify = stop ? false : own[1];
    },
    sync: function (c) {
      if (!c.yoolab.grid[0] && !c.yoolab.grid[1]) return;
      Array.prototype.forEach.call(c.$el.children, function (el) { el.style.transform = ''; });
      c.$reset();
    }
  };

  var scrollspy = {
    beforeConnect: function (c) { if (still(c.$el, 'entrance')) c.hidden = false; },
    sync: function (c) {
      if (!still(c.$el, 'entrance')) return; // what is already on screen stays
      c.elements.forEach(function (el) { el.style.opacity = ''; });
      c.$reset();
    }
  };

  // Turns one of the descriptions above into a UIkit mixin that also keeps the list of running instances.
  function mixin(part) {
    var out = {
      connected: function () { this.yoolabMotion = part; live.add(this); if (part.connected) part.connected(this); },
      disconnected: function () { live.delete(this); }
    };
    if (part.beforeConnect) out.beforeConnect = function () { part.beforeConnect(this); };
    if (part.methods) out.methods = part.methods;
    return out;
  }

  // UIkit started before this script: give one running component what the mixin gives to new ones.
  function adopt(c, added) {
    ['beforeConnect', 'connected', 'disconnected'].forEach(function (hook) {
      if (added[hook]) c.$options[hook] = (c.$options[hook] || []).concat(added[hook]);
    });
    Object.keys(added.methods || {}).forEach(function (key) { c[key] = added.methods[key].bind(c); });
    if (added.beforeConnect) added.beforeConnect.call(c);
    added.connected.call(c);
    if (reduced()) c.yoolabMotion.sync(c);
  }

  function install() {
    if (U || !window.UIkit) return;
    U = window.UIkit;
    var parts = {
      slideshow: slides('slideshow'), slider: slides('slider'),
      video: video, cover: video, // uk-cover contains the video behaviour
      parallax: parallax, 'slideshow-parallax': parallax, 'slider-parallax': parallax,
      grid: grid, scrollspy: scrollspy
    };
    Object.keys(parts).forEach(function (name) {
      var added = mixin(parts[name]);
      U.mixin(added, name);
      if (!U._initialized) return;
      document.querySelectorAll('[uk-' + name + '],[data-uk-' + name + ']').forEach(function (el) {
        var c = U.getComponent(el, name);
        if (c && c._connected) adopt(c, added);
      });
    });
  }

  function paint() {
    var on = reduced();
    root.setAttribute('data-motion', on ? 'reduced' : 'full');
    if (on) root.setAttribute('data-motion-still', STOP.join(' ')); else root.removeAttribute('data-motion-still');
    document.querySelectorAll('[data-motion-toggle]').forEach(function (box) {
      var button = box.querySelector('button');
      if (!button) return;
      var label = button.getAttribute(on ? 'data-play' : 'data-pause');
      var text = button.querySelector('[data-motion-label]');
      if (text) text.textContent = label;
      else { button.setAttribute('aria-label', label); button.title = label; }
      box.hidden = false;
    });
  }

  function update() {
    paint();
    Array.from(live).forEach(function (c) { c.yoolabMotion.sync(c); });
    document.dispatchEvent(new CustomEvent('yoolab:motion', { detail: { reduced: reduced() } }));
  }

  // 'reduced', 'full', or null to follow the system again.
  function set(next) {
    choice = next;
    try { if (next) localStorage.setItem(KEY, next); else localStorage.removeItem(KEY); } catch (e) { /* storage blocked: valid for this page only */ }
    update();
  }

  function reread() { var next = saved(); if (next !== choice) { choice = next; update(); } }

  document.addEventListener('uikit:init', install, { once: true });
  if (window.UIkit && window.UIkit._initialized) install();

  // Smooth scrolling becomes a jump. UIkit's own scroll then only corrects for a sticky header.
  document.addEventListener('beforescroll', function (e) {
    var c = e.detail && e.detail[0];
    var target = e.detail && e.detail[1];
    if (!U || !c || !c.$el || !target || !still(c.$el, 'scroll')) return;
    e.preventDefault();
    target.scrollIntoView({ behavior: 'instant', block: 'start' });
    U.util.scrollIntoView(target, { offset: c.offset }).then(function () {
      if (!U.util.isFocusable(target)) {
        target.setAttribute('tabindex', '-1');
        target.addEventListener('blur', function () { target.removeAttribute('tabindex'); }, { once: true });
      }
      target.focus({ preventScroll: true });
      U.util.trigger(c.$el, 'scrolled', [c, target]);
    });
  });

  document.addEventListener('click', function (e) {
    if (e.target.closest && e.target.closest('[data-motion-toggle] button')) set(reduced() ? 'full' : 'reduced');
  });
  system.addEventListener('change', function () { if (!choice) update(); });
  window.addEventListener('storage', function (e) { if (e.key === KEY || e.key === null) reread(); });
  window.addEventListener('pageshow', function (e) { if (e.persisted) reread(); }); // back button: the page kept its old state
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', paint);
  paint();
  window.yoolabMotion = { reduced: reduced, set: set };
})();
