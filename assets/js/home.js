/* WHAT THIS FILE DOES: Home page: the days-together counter and opening photos in the viewer. */
/* Home: day counter and opening photos in the viewer. */
(function () {
  'use strict';
  var photos = window.HOME_PHOTOS || [];

  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-open]');
    if (!b) return;
    var id = +b.dataset.open;
    var i = photos.findIndex(function (p) { return p.id === id; });
    if (i >= 0) LVViewer.open(photos, i, {
      onUpdate: function () {},
      onDelete: function () { location.reload(); }
    });
  });

  // The day count rolls up once, unless motion is reduced.
  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var el = document.querySelector('.count');
  if (el && !reduce) {
    var target = +el.dataset.count, start = performance.now(), dur = 900;
    if (target > 0) {
      var fmt = new Intl.NumberFormat();
      var tick = function (t) {
        var k = Math.min(1, (t - start) / dur);
        var eased = 1 - Math.pow(1 - k, 3);
        el.textContent = fmt.format(Math.round(target * eased));
        if (k < 1) requestAnimationFrame(tick);
      };
      el.textContent = '0';
      requestAnimationFrame(tick);
    }
  }
})();

/* Home hero: a softer, livelier greeting (glow, shimmer, sparkles, floating hearts). */
(function () {
  'use strict';
  var hero = document.querySelector('.hero-copy');
  if (!hero) return;
  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;

  var css = document.createElement('style');
  css.textContent =
    '.hero-copy{position:relative;isolation:isolate}' +
    '.hero-copy>*{position:relative;z-index:1}' +
    /* soft glowing blobs behind the words */
    '.hero-copy::before,.hero-copy::after{content:"";position:absolute;z-index:0;border-radius:50%;pointer-events:none;filter:blur(34px);opacity:.5}' +
    '.hero-copy::before{width:240px;height:240px;left:-40px;top:-30px;background:radial-gradient(circle,var(--rose),transparent 68%)}' +
    '.hero-copy::after{width:200px;height:200px;right:0;bottom:-50px;background:radial-gradient(circle,hsl(calc(var(--h) + 24) 90% 78%),transparent 68%);opacity:.38}' +
    /* greeting */
    '.greet-em{display:inline-block;transform-origin:50% 60%}' +
    '.greet .greet-hi{background:linear-gradient(90deg,var(--ink-2),var(--rose-2),var(--ink-2));background-size:200% 100%;-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;color:transparent}' +
    /* the big number */
    '.count-wrap{position:relative;display:inline-block}' +
    '.count{display:inline-block;font-variant-numeric:tabular-nums;cursor:pointer;background:linear-gradient(100deg,var(--rose-2) 0%,hsl(calc(var(--h) + 22) 85% 52%) 50%,var(--rose-2) 100%);background-size:200% 100%;-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;color:transparent;transform-origin:50% 70%}' +
    '.lv-spark{position:absolute;pointer-events:none;color:var(--rose);font-style:normal;font-size:.3em;line-height:1;opacity:0}' +
    /* the words of the title */
    '.hero-name{position:relative;display:inline;color:hsl(338 78% 60%)}' +
    '.hero-name::after{content:"\\2665";content:"\\2665" / "";position:absolute;right:-.62em;top:-.12em;font-size:.42em;color:hsl(338 85% 64%);line-height:1}' +
    'html[data-theme="safelight"] .hero-name{color:hsl(338 95% 76%)}' +
    'html[data-theme="safelight"] .hero-name::after{color:hsl(338 95% 72%)}' +
    /* little pills for "5 months, 28 days since ..." */
    '.hero-sub .pill{display:inline-flex;align-items:center;padding:3px 13px;margin:0 6px 6px 0;border-radius:999px;background:var(--surface);border:1px solid var(--line);color:var(--ink-2);font-weight:600;font-size:.92em}' +
    '.hero-sub .since{display:inline-block;margin:0 0 6px 2px}' +
    /* floating hearts */
    '.lv-heart{position:fixed;z-index:60;pointer-events:none;color:var(--rose);line-height:1;will-change:transform,opacity}' +
    '.hero-copy .chip{position:relative;overflow:hidden}' +
    '.hero-copy .chip::after{content:"";position:absolute;inset:0;background:linear-gradient(105deg,transparent 35%,rgba(255,255,255,.55) 50%,transparent 65%);transform:translateX(-120%)}' +
    '@media (prefers-reduced-motion:no-preference){' +
      '.hero-copy::before{animation:lvBlobA 11s ease-in-out infinite alternate}' +
      '.hero-copy::after{animation:lvBlobB 13s ease-in-out infinite alternate}' +
      '.greet-em{animation:lvBeat 2.6s ease-in-out infinite}' +
      '.greet .greet-hi{animation:lvShine 6s linear infinite}' +
      '.count{animation:lvShine 5.5s linear infinite,lvBeat 3.2s ease-in-out 1.2s infinite}' +
      '.lv-spark{animation:lvTwinkle 3.2s ease-in-out infinite}' +
      '.hero-title .lv-in{display:inline-block;animation:lvWord .7s cubic-bezier(.2,.9,.3,1.2) backwards}' +
      '.hero-name{animation:lvWord .7s cubic-bezier(.2,.9,.3,1.2) .55s backwards}' +
      '.hero-name::after{animation:lvHeartPop 2.8s ease-in-out 1.4s infinite}' +
      '.hero-sub .pill{animation:lvPill .55s cubic-bezier(.2,.9,.3,1.4) backwards}' +
      '.hero-copy .chip{animation:lvWord .6s cubic-bezier(.2,.9,.3,1.2) backwards}' +
      '.hero-copy .chip:nth-child(1){animation-delay:.9s}.hero-copy .chip:nth-child(2){animation-delay:1.05s}' +
      '.hero-copy .chip::after{animation:lvSweep 5.5s ease-in-out 2s infinite}' +
      '.hero-copy .chip:nth-child(2)::after{animation-delay:3.2s}' +
      '.hero-copy .chip:nth-child(2) .ic{animation:lvBeat 2.2s ease-in-out infinite}' +
    '}' +
    '@keyframes lvBlobA{to{transform:translate(40px,26px) scale(1.18)}}' +
    '@keyframes lvBlobB{to{transform:translate(-34px,-22px) scale(1.15)}}' +
    '@keyframes lvBeat{0%,100%{transform:scale(1)}14%{transform:scale(1.09)}28%{transform:scale(1)}42%{transform:scale(1.05)}56%{transform:scale(1)}}' +
    '@keyframes lvShine{to{background-position:200% 0}}' +
    '@keyframes lvTwinkle{0%,100%{opacity:0;transform:scale(.3) rotate(0)}45%{opacity:1;transform:scale(1.15) rotate(40deg)}70%{opacity:.5;transform:scale(.8) rotate(80deg)}}' +
    '@keyframes lvWord{from{opacity:0;transform:translateY(14px)}}' +
    '@keyframes lvHeartPop{0%,100%{transform:scale(1) rotate(-8deg)}50%{transform:scale(1.35) rotate(10deg) translateY(-2px)}}' +
    '@keyframes lvPill{from{opacity:0;transform:scale(.6)}}' +
    '@keyframes lvSweep{0%,70%{transform:translateX(-120%)}100%{transform:translateX(120%)}}' +
    '@keyframes lvFloat{0%{opacity:0;transform:translate(0,0) scale(.5)}12%{opacity:.95}100%{opacity:0;transform:translate(var(--dx),var(--dy)) scale(var(--s)) rotate(var(--r))}}';
  document.head.appendChild(css);

  /* greeting: shimmer the words, make the emoji beat */
  var greet = hero.querySelector('.greet');
  if (greet && greet.childNodes.length) {
    var gt = greet.firstChild;
    if (gt.nodeType === 3) {
      var gm = gt.nodeValue.match(/^(.*?)(\s*)(\S+)(\s*)$/);
      if (gm) {
        var hi = document.createElement('span'); hi.className = 'greet-hi'; hi.textContent = gm[1];
        var em = document.createElement('span'); em.className = 'greet-em'; em.textContent = gm[3];
        gt.replaceWith(hi, document.createTextNode(gm[2] || ' '), em);
      }
    }
    // the emoji sits in its own text node after the name in the page markup
    greet.childNodes.forEach(function (n) {
      if (n.nodeType === 3 && /\S/.test(n.nodeValue) && !greet.querySelector('.greet-em')) {
        var e2 = document.createElement('span'); e2.className = 'greet-em'; e2.textContent = n.nodeValue.trim();
        n.replaceWith(document.createTextNode(' '), e2);
      }
    });
  }

  /* the title: count + "days of you and <name>" */
  var title = hero.querySelector('.hero-title');
  var count = title && title.querySelector('.count');
  if (count) {
    var wrap = document.createElement('span'); wrap.className = 'count-wrap';
    count.parentNode.insertBefore(wrap, count); wrap.appendChild(count);
    var spots = [[-14, -8], [102, -4], [96, 70], [-10, 78], [48, -18]];
    spots.forEach(function (sp, i) {
      var st = document.createElement('i'); st.className = 'lv-spark'; st.textContent = '\u2726'; st.setAttribute('aria-hidden', 'true');
      st.style.left = sp[0] + '%'; st.style.top = sp[1] + '%';
      st.style.animationDelay = (i * 0.65) + 's';
      wrap.appendChild(st);
    });
    var tn = wrap.nextSibling;
    if (tn && tn.nodeType === 3) {
      var m = tn.nodeValue.match(/^(\s*)days(\s+of you and\s+)([\s\S]*?)\s*$/);
      if (m) {
        var d = document.createElement('span'); d.className = 'lv-in'; d.textContent = 'days'; d.style.animationDelay = '.25s';
        var mid = document.createElement('span'); mid.className = 'lv-in'; mid.textContent = 'of you and'; mid.style.animationDelay = '.4s';
        var nm = document.createElement('span'); nm.className = 'hero-name'; nm.textContent = m[3];
        tn.replaceWith(document.createTextNode(' '), d, document.createTextNode(' '), mid, document.createTextNode(' '), nm);
      }
    }
  }

  /* "5 months, 28 days since June 23, 2026" becomes little pills */
  var sub = hero.querySelector('.hero-sub');
  if (sub && sub.children.length === 0) {
    var sm = sub.textContent.trim().match(/^(.+?)\s+since\s+(.+)$/);
    if (sm) {
      sub.textContent = '';
      sm[1].split(/\s*,\s*/).forEach(function (part, i) {
        var pl = document.createElement('span'); pl.className = 'pill'; pl.textContent = part;
        pl.style.animationDelay = (0.6 + i * 0.12) + 's'; sub.appendChild(pl);
      });
      var sc = document.createElement('span'); sc.className = 'since'; sc.textContent = 'since ' + sm[2];
      sub.appendChild(sc);
    }
  }

  if (reduce) return;

  /* floating hearts: a burst when you tap the number or the emoji, and a slow trickle now and then */
  function heart(x, y, spread, size) {
    var h = document.createElement('span'); h.className = 'lv-heart'; h.textContent = '\u2665';
    var s = size || (12 + Math.random() * 16);
    h.style.left = x + 'px'; h.style.top = y + 'px'; h.style.fontSize = s + 'px';
    h.style.setProperty('--dx', ((Math.random() - 0.5) * spread) + 'px');
    h.style.setProperty('--dy', (-60 - Math.random() * 90) + 'px');
    h.style.setProperty('--s', (0.9 + Math.random() * 0.8).toFixed(2));
    h.style.setProperty('--r', ((Math.random() - 0.5) * 50) + 'deg');
    var dur = 1.5 + Math.random() * 1.1;
    h.style.animation = 'lvFloat ' + dur + 's ease-out forwards';
    document.body.appendChild(h);
    setTimeout(function () { h.remove(); }, dur * 1000 + 100);
  }
  function burst(el) {
    var r = el.getBoundingClientRect(), cx = r.left + r.width / 2, cy = r.top + r.height / 2;
    for (var i = 0; i < 9; i++) setTimeout(function () { heart(cx + (Math.random() - 0.5) * r.width * 0.6, cy, 140); }, i * 55);
  }
  hero.addEventListener('click', function (e) {
    var t = e.target.closest('.count, .greet-em, .hero-name');
    if (t) burst(t);
  });
  var tick = setInterval(function () {
    if (document.hidden || !document.body.contains(hero)) return;
    var r = hero.getBoundingClientRect();
    if (r.bottom < 0 || r.top > innerHeight) return;
    heart(r.left + 30 + Math.random() * Math.max(40, r.width - 60), r.bottom - 10, 50, 11 + Math.random() * 8);
  }, 3400);
  window.addEventListener('pagehide', function () { clearInterval(tick); });
})();

/* Home: a real instant-photo (polaroid) with washi tape, a glossy film shine and little hearts around it. */
(function () {
  'use strict';
  var box = document.querySelector('.hero-print');
  var print = box && box.querySelector('.print');
  if (!print) return;

  var css = document.createElement('style');
  css.textContent =
    '.pf-wrap{position:relative;width:min(76%,300px);margin:32px 0 14px;isolation:isolate}' +
    '@media (min-width:820px){.pf-wrap{width:min(100%,370px)}}' +

    /* the card */
    '.hero-print .pf-wrap .print{position:relative;width:100%;z-index:2;padding:14px 14px 0;border-radius:6px;' +
      'background:linear-gradient(165deg,#fffefd 0%,var(--print) 55%,color-mix(in srgb,var(--print) 88%,#e9d9cf) 100%);' +
      'box-shadow:0 1px 0 #fff inset,0 2px 3px rgba(0,0,0,.18),0 12px 22px -8px rgba(120,30,70,.35),0 38px 60px -22px rgba(120,30,70,.55)}' +
    '.pf-wrap .print-photo{position:relative;border-radius:3px;box-shadow:0 0 0 1px rgba(0,0,0,.08),inset 0 0 22px rgba(60,20,40,.25),inset 0 2px 5px rgba(0,0,0,.2)}' +
    /* glossy shine + soft vignette on the photo, like instant film */
    '.pf-wrap .print-photo::after{content:"";position:absolute;inset:0;z-index:3;pointer-events:none;border-radius:inherit;' +
      'background:linear-gradient(125deg,rgba(255,255,255,.38) 0%,rgba(255,255,255,.08) 28%,transparent 42%),radial-gradient(120% 120% at 50% 45%,transparent 60%,rgba(60,20,40,.22) 100%)}' +
    '.pf-wrap .print-cap{position:relative;padding:16px 8px 20px;font-size:26px;line-height:1.05;color:var(--print-ink);text-shadow:0 1px 0 rgba(255,255,255,.7)}' +
    '.pf-wrap .print-cap::before,.pf-wrap .print-cap::after{content:"\\2665";font:700 .55em/1 sans-serif;color:hsl(340 82% 62%);margin:0 .5em;vertical-align:.2em;display:inline-block}' +

    /* washi tape on top */
    '.pf-tape{position:absolute;left:50%;top:-16px;width:42%;height:30px;z-index:4;pointer-events:none;transform:translateX(-50%) rotate(-3deg);' +
      'background:repeating-linear-gradient(135deg,rgba(255,255,255,.45) 0 6px,rgba(255,255,255,0) 6px 12px),linear-gradient(180deg,rgba(255,150,190,.88),rgba(255,120,170,.8));' +
      'box-shadow:0 3px 8px rgba(120,30,70,.25);' +
      '-webkit-mask:linear-gradient(90deg,transparent 0,#000 3%,#000 97%,transparent 100%);mask:linear-gradient(90deg,transparent 0,#000 3%,#000 97%,transparent 100%);' +
      'clip-path:polygon(0 8%,3% 0,6% 10%,9% 0,12% 8%,100% 0,97% 20%,100% 40%,97% 60%,100% 80%,97% 100%,0 92%,3% 75%,0 55%,3% 35%)}' +

    /* glow under the card + hearts that peek around it */
    '.pf-aura{position:absolute;inset:-8% -12%;z-index:0;pointer-events:none;border-radius:50%;background:radial-gradient(closest-side,rgba(255,120,170,.5),rgba(255,160,200,.22) 55%,transparent 75%)}' +
    '.pf-heart{position:absolute;z-index:3;display:block;line-height:1;pointer-events:none;transform:translate(-50%,-50%)}' +
    '.pf-heart>i{display:block;font-style:normal;transform:rotate(var(--rot))}' +
    '.pf-heart svg,.pf-rise svg{display:block;width:1em;height:1em;filter:drop-shadow(0 2px 4px rgba(214,60,120,.38))}' +
    '.pf-spark{position:absolute;z-index:5;pointer-events:none;color:#fff;transform:translate(-50%,-50%);text-shadow:0 0 6px #ff7eb0,0 0 12px #ff5c93}' +
    '.pf-pin{position:absolute;right:-5%;bottom:17%;width:17%;aspect-ratio:1/1;z-index:6;pointer-events:none;color:hsl(340 85% 60%);transform-origin:50% 60%}' +
    '.pf-pin svg{display:block;width:100%;height:100%;filter:drop-shadow(0 3px 7px rgba(214,60,120,.55))}' +
    '.pf-rise{position:absolute;z-index:7;pointer-events:none;line-height:1;transform:translate(-50%,-50%)}' +

    '@media (prefers-reduced-motion:no-preference){' +
      '.pf-aura{animation:pfGlow 1.5s ease-in-out infinite}' +
      '.pf-heart{animation:pfBob 4.2s ease-in-out infinite}' +
      '.pf-heart>i{animation:pfBeat 1.5s ease-in-out infinite}' +
      '.pf-spark{animation:pfTwinkle 2.6s ease-in-out infinite}' +
      '.pf-pin{animation:pfPin 1.5s ease-in-out infinite}' +
      '.pf-rise{animation:pfRise var(--dur) ease-out forwards}' +
    '}' +
    '@keyframes pfBob{0%,100%{margin-top:0}50%{margin-top:-7px}}' +
    '@keyframes pfBeat{0%,100%{transform:rotate(var(--rot)) scale(1)}15%{transform:rotate(var(--rot)) scale(1.4)}30%{transform:rotate(var(--rot)) scale(1)}45%{transform:rotate(var(--rot)) scale(1.22)}60%{transform:rotate(var(--rot)) scale(1)}}' +
    '@keyframes pfPin{0%,100%{transform:scale(1) rotate(12deg)}15%{transform:scale(1.28) rotate(12deg)}30%{transform:scale(1) rotate(12deg)}45%{transform:scale(1.14) rotate(12deg)}60%{transform:scale(1) rotate(12deg)}}' +
    '@keyframes pfGlow{0%,100%{opacity:.7;transform:scale(.97)}15%{opacity:1;transform:scale(1.05)}30%{opacity:.75;transform:scale(.99)}45%{opacity:.95;transform:scale(1.03)}60%{opacity:.7;transform:scale(.97)}}' +
    '@keyframes pfTwinkle{0%,100%{opacity:.1;transform:translate(-50%,-50%) scale(.4) rotate(0)}50%{opacity:1;transform:translate(-50%,-50%) scale(1.2) rotate(90deg)}}' +
    '@keyframes pfRise{0%{opacity:0;transform:translate(-50%,-50%) scale(.4)}15%{opacity:.95}100%{opacity:0;transform:translate(calc(-50% + var(--dx)),calc(-50% - var(--dy))) scale(1.1) rotate(var(--r))}}';
  document.head.appendChild(css);

  var HEART = '<svg viewBox="0 0 24 24" aria-hidden="true"><use href="#pf-h"/></svg>';

  var wrap = document.createElement('div');
  wrap.className = 'pf-wrap';
  print.parentNode.insertBefore(wrap, print);

  var defs = document.createElement('div');
  defs.setAttribute('aria-hidden', 'true');
  defs.style.cssText = 'position:absolute;width:0;height:0;overflow:hidden';
  var HP = 'M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z';
  defs.innerHTML =
    '<svg width="0" height="0"><defs>' +
    '<linearGradient id="pf-g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fff" stop-opacity=".55"/><stop offset=".5" stop-color="#fff" stop-opacity="0"/><stop offset="1" stop-color="#000" stop-opacity=".18"/></linearGradient>' +
    '<symbol id="pf-h" viewBox="0 0 24 24"><path fill="currentColor" d="' + HP + '"/><path fill="url(#pf-g)" d="' + HP + '"/>' +
    '<ellipse cx="7.3" cy="7.4" rx="2.3" ry="1.3" transform="rotate(-38 7.3 7.4)" fill="#fff" opacity=".55"/></symbol></defs></svg>';
  wrap.appendChild(defs);

  function el(cls) { var d = document.createElement('div'); d.className = cls; d.setAttribute('aria-hidden', 'true'); wrap.appendChild(d); return d; }
  el('pf-aura');
  wrap.appendChild(print);
  el('pf-tape');

  var pinks = ['hsl(338 80% 58%)', 'hsl(345 88% 66%)', 'hsl(330 74% 70%)', 'hsl(350 82% 60%)', 'hsl(336 92% 76%)', 'hsl(0 80% 68%)'];
  /* [left %, top %, size px] around the card, a few poking over the corners */
  var spots = [
    [-6, 6, 26], [8, -7, 17], [30, -9, 14], [70, -8, 19], [93, -6, 15], [106, 8, 24],
    [-9, 30, 15], [108, 32, 17], [-8, 56, 22], [-4, 80, 16], [105, 68, 14],
    [-5, 100, 25], [20, 106, 15], [44, 108, 19], [66, 107, 14], [88, 106, 20]
  ];
  spots.forEach(function (sp, k) {
    var h = document.createElement('span');
    h.className = 'pf-heart';
    h.setAttribute('aria-hidden', 'true');
    h.style.left = sp[0] + '%'; h.style.top = sp[1] + '%';
    h.style.fontSize = sp[2] + 'px';
    h.style.color = pinks[k % pinks.length];
    h.style.animationDelay = (k * 0.27) + 's';
    var i = document.createElement('i');
    i.style.setProperty('--rot', (((k * 37) % 41) - 20) + 'deg');
    i.style.animationDelay = (k * 0.11) + 's';
    i.innerHTML = HEART;
    h.appendChild(i); wrap.appendChild(h);
  });
  [[-10, 18], [112, 14], [4, 92], [98, 90], [50, -12], [112, 52], [-12, 66]].forEach(function (sp, k) {
    var s = document.createElement('span');
    s.className = 'pf-spark'; s.setAttribute('aria-hidden', 'true');
    s.textContent = '\u2726';
    s.style.left = sp[0] + '%'; s.style.top = sp[1] + '%';
    s.style.fontSize = (12 + (k % 3) * 4) + 'px';
    s.style.animationDelay = (k * 0.37) + 's';
    wrap.appendChild(s);
  });
  var pin = el('pf-pin'); pin.innerHTML = HEART;

  /* now and then a heart floats up from the card */
  var calm = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!calm) {
    var timer = setInterval(function () {
      if (document.hidden) return;
      var h = document.createElement('span');
      h.className = 'pf-rise';
      h.innerHTML = HEART;
      h.style.left = (15 + Math.random() * 70) + '%';
      h.style.top = (80 + Math.random() * 16) + '%';
      h.style.fontSize = (11 + Math.random() * 10) + 'px';
      h.style.color = pinks[Math.floor(Math.random() * pinks.length)];
      h.style.setProperty('--dx', (Math.random() * 70 - 35) + 'px');
      h.style.setProperty('--dy', (120 + Math.random() * 90) + 'px');
      h.style.setProperty('--r', (Math.random() * 50 - 25) + 'deg');
      var d = 3 + Math.random() * 1.6;
      h.style.setProperty('--dur', d + 's');
      wrap.appendChild(h);
      setTimeout(function () { if (h.parentNode) h.parentNode.removeChild(h); }, d * 1000 + 100);
    }, 1200);
    window.addEventListener('pagehide', function () { clearInterval(timer); });
  }
})();

/* Home: the photo circle plays a little slideshow of your pictures (crossfade + slow zoom). */
(function () {
  'use strict';
  var slides = window.HOME_SLIDES || [];
  var btn = document.querySelector('.hero-print button.print');
  var photo = btn && btn.querySelector('.print-photo');
  var cap = btn && btn.querySelector('.print-cap');
  var note = document.getElementById('hsNote');
  if (!photo) return;
  var kcss = document.createElement('style');
  kcss.textContent = '.hs-kicker{margin:0;padding:6px 16px;border-radius:999px;background:linear-gradient(135deg,#ff5c93,#ff8fb4);color:#fff;font-weight:700;font-size:12px;letter-spacing:.12em;text-transform:uppercase;box-shadow:0 6px 16px -6px rgba(214,60,120,.6)}';
  document.head.appendChild(kcss);
  if (slides.length < 2) return;

  var css = document.createElement('style');
  css.textContent =
    '.hs-img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:0;filter:sepia(.7) saturate(1.5) brightness(1.2) blur(7px);transition:opacity 1.2s ease,filter 2.4s ease;will-change:opacity,transform,filter}' +
    '.hs-img.on{opacity:1;z-index:1;filter:none}' +
    '.print-photo{position:relative}' +
    '.print-note{transition:opacity .35s ease}' +
    '.hs-swap{opacity:0!important}' +
    '@media (prefers-reduced-motion:no-preference){.hs-img.on,.hs-img.out{animation:hsZoom 6.5s ease-out forwards}}' +
    '@keyframes hsZoom{from{transform:scale(1)}to{transform:scale(1.09)}}';
  document.head.appendChild(css);

  var imgs = [photo.querySelector('.hs-img')];
  slides.forEach(function (s, k) {
    if (k === 0) return;
    var im = new Image();
    im.className = 'hs-img'; im.alt = ''; im.decoding = 'async';
    im.src = 'media.php?id=' + s.id + '&s=medium';
    photo.appendChild(im); imgs.push(im);
  });

  var i = 0, timer = null, DELAY = 4500;
  function show(next) {
    var prev = imgs[i];
    i = next;
    prev.classList.remove('on'); prev.classList.add('out');
    setTimeout(function () { prev.classList.remove('out'); }, 1300);
    imgs[i].classList.remove('out'); imgs[i].classList.add('on');
    var s = slides[i];
    btn.setAttribute('data-open', s.id);
    if (note) note.classList.add('hs-swap');
    setTimeout(function () {
      if (note) { note.textContent = (s.cap ? s.cap + ' \u00b7 ' : '') + s.date; note.classList.remove('hs-swap'); }
    }, 350);
  }
  function next() {
    var n = (i + 1) % imgs.length, im = imgs[n];
    if (im.complete && im.naturalWidth) show(n); else im.addEventListener('load', function () { show(n); }, { once: true });
  }
  function start() { stop(); timer = setInterval(next, DELAY); }
  function stop() { if (timer) { clearInterval(timer); timer = null; } }
  start();
  document.addEventListener('visibilitychange', function () { document.hidden ? stop() : start(); });
  btn.addEventListener('mouseenter', stop);
  btn.addEventListener('mouseleave', start);
  window.addEventListener('pagehide', stop);
})();