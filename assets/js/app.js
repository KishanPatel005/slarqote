function fmt(n){ n = Math.round(Number(n)||0); return '₹' + n.toLocaleString('en-IN'); }
function numv(v){ return parseFloat(String(v).replace(/,/g,'')) || 0; }

/* ---------- item modal ---------- */
function openItemModal(){
  var m = document.getElementById('itemModal');
  if(!m) return;
  m.classList.add('on');
  fillProducts();
  setTimeout(function(){ var e=document.getElementById('m_desc'); if(e) e.focus(); }, 100);
}
function closeItemModal(){ var m=document.getElementById('itemModal'); if(m) m.classList.remove('on'); }
function fillProducts(){
  var cat = document.getElementById('m_cat').value;
  var sel = document.getElementById('m_prod');
  sel.innerHTML = '<option value="">— Custom / One-off item —</option>';
  PRODUCTS.forEach(function(p){
    if(cat && String(p.category_id) !== String(cat)) return;
    var o = document.createElement('option');
    o.value = p.id;
    o.textContent = p.cname + ' — ' + p.brand + ' ' + p.spec + ' — ₹' + p.base_price + '/' + p.unit;
    sel.appendChild(o);
  });
  sel.value = '';
  fillFromProduct();
}
function fillFromProduct(){
  var pid = document.getElementById('m_prod').value;
  var p = PRODUCTS.find(function(x){ return String(x.id) === String(pid); });
  if(pid && p){
    var c = PRODUCTS.find(function(x){ return x.id == p.id; });
    document.getElementById('m_desc').value = p.cname || '';
    document.getElementById('m_spec').value = p.spec || '';
    document.getElementById('m_brand').value = p.brand || '';
    document.getElementById('m_warranty').value = p.warranty || '';
    document.getElementById('m_unit').value = p.unit || 'Nos';
    document.getElementById('m_rate').value = p.base_price || 0;
  }
}
function addItemRow(){
  var body = document.getElementById('itemsBody');
  if(!body) return;
  var tr = document.createElement('tr');
  tr.className = 'item-row';
  var fields = [
    ['description', document.getElementById('m_desc').value],
    ['spec', document.getElementById('m_spec').value],
    ['qty', document.getElementById('m_qty').value || 1],
    ['unit', document.getElementById('m_unit').value || 'Nos'],
    ['brand', document.getElementById('m_brand').value],
    ['warranty', document.getElementById('m_warranty').value],
    ['rate', document.getElementById('m_rate').value || 0]
  ];
  var html = '<td class="sr"></td>';
  fields.forEach(function(f){
    var cls = f[0]==='qty'?'w60':(f[0]==='unit'?'w50':(f[0]==='rate'?'w80':''));
    html += '<td><input data-f="'+f[0]+'" class="'+cls+'" value="'+String(f[1]).replace(/"/g,'&quot;')+'"></td>';
  });
  html += '<td class="amt">0</td><td><button type="button" class="btn sm danger" onclick="this.closest(\'tr\').remove();recalc()">×</button></td>';
  tr.innerHTML = html;
  body.appendChild(tr);
  recalc();
  // reset modal for quick next entry
  document.getElementById('m_desc').value = '';
  document.getElementById('m_spec').value = '';
  document.getElementById('m_brand').value = '';
  document.getElementById('m_warranty').value = '';
  document.getElementById('m_rate').value = '0';
  document.getElementById('m_qty').value = '1';
  document.getElementById('m_prod').value = '';
  document.getElementById('m_desc').focus();
}
function addCleaningItem(){
  var pc = numv(document.getElementById('panel_count').value);
  var rate = numv(document.getElementById('cleaning_rate').value);
  var freq = document.querySelector('[name=cleaning_freq]');
  var freqv = freq ? freq.value : 'One-time';
  document.getElementById('m_cat').value = '';
  fillProducts();
  document.getElementById('m_desc').value = 'Solar Panel Cleaning (' + freqv + ')';
  document.getElementById('m_spec').value = pc + ' Panels';
  document.getElementById('m_brand').value = '';
  document.getElementById('m_warranty').value = '';
  document.getElementById('m_unit').value = 'Nos';
  document.getElementById('m_qty').value = pc || 1;
  document.getElementById('m_rate').value = rate;
  addItemRow();
}

/* ---------- kit load ---------- */
document.addEventListener('change', function(e){
  if(e.target && e.target.id === 'kitSelect'){
    var kid = e.target.value;
    if(!kid || !KITS[kid]) return;
    KITS[kid].items.forEach(function(it){
      document.getElementById('m_cat').value = '';
      fillProducts();
      document.getElementById('m_desc').value = it.description || '';
      document.getElementById('m_spec').value = it.spec || '';
      document.getElementById('m_brand').value = '';
      document.getElementById('m_warranty').value = it.warranty || '';
      document.getElementById('m_unit').value = it.unit || 'Nos';
      document.getElementById('m_qty').value = it.qty || 1;
      document.getElementById('m_rate').value = it.rate || 0;
      addItemRow();
    });
    e.target.value = '';
  }
});

/* ---------- live calc ---------- */
function recalc(){
  var body = document.getElementById('itemsBody');
  if(!body) return;
  var base = 0;
  var rows = body.querySelectorAll('tr.item-row');
  rows.forEach(function(tr, idx){
    tr.querySelector('.sr').textContent = idx + 1;
    var qty = numv(tr.querySelector('[data-f=qty]').value);
    var rate = numv(tr.querySelector('[data-f=rate]').value);
    var amt = Math.round(qty * rate);
    tr.querySelector('.amt').textContent = amt;
    base += amt;
  });
  var gmode = document.getElementById('gst_mode').value;
  var grate = numv(document.getElementById('gst_rate').value);
  var gst = 0, note = '';
  if(gmode === 'composite_8_9'){
    var g5 = Math.round(base * 0.70 * 0.05);
    var g18 = Math.round(base * 0.30 * 0.18);
    gst = g5 + g18;
    note = '(5% on 70% + 18% on 30%)';
  } else if(gmode === 'flat_5'){ gst = Math.round(base*5/100); }
  else if(gmode === 'flat_12'){ gst = Math.round(base*12/100); }
  else if(gmode === 'flat_18'){ gst = Math.round(base*18/100); }
  else if(gmode === 'custom'){ gst = Math.round(base*grate/100); }
  var mm = document.getElementById('meter_mode').value;
  var other = mm === 'extra' ? Math.round(numv(document.getElementById('meter_charge').value)) : 0;
  var disc = Math.round(numv(document.getElementById('discount').value));
  if(CALC.is_staff){
    var maxd = Math.round(base * CALC.max_disc_pct / 100);
    if(disc > maxd){ disc = maxd; document.getElementById('discount').value = maxd; }
  }
  var grand = Math.max(0, base + gst + other - disc);
  var kw = numv(document.getElementById('system_kw') ? document.getElementById('system_kw').value : 0);
  var cent = 0;
  if(document.getElementById('central_enabled') && document.getElementById('central_enabled').checked){
    var cov = numv(document.getElementById('central_amt').value);
    if(cov > 0) cent = cov;
    else { cent = kw * CALC.central_per_kw; if(CALC.central_cap > 0) cent = Math.min(cent, CALC.central_cap); cent = Math.max(0, cent); }
  }
  var state = 0;
  if(document.getElementById('state_enabled') && document.getElementById('state_enabled').checked){
    var sov = numv(document.getElementById('state_amt').value);
    if(sov > 0) state = sov;
    else {
      var slabs = (CALC.state_slabs || []).slice().sort(function(a,b){ return (a.up_to_kw||0)-(b.up_to_kw||0); });
      for(var i=0;i<slabs.length;i++){ if(kw <= (slabs[i].up_to_kw||0)){ state = slabs[i].amount||0; break; } }
    }
  }
  cent = Math.round(cent); state = Math.round(state);
  if(cent > grand) cent = grand;
  if(state > grand - cent) state = Math.max(0, grand - cent);
  var net = Math.max(0, grand - cent - state);

  var set = function(id, v){ var el=document.getElementById(id); if(el) el.textContent = v; };
  set('t_base', fmt(base));
  set('t_base2', fmt(base));
  set('t_gst', fmt(gst));
  if(document.getElementById('t_gstnote')) document.getElementById('t_gstnote').textContent = note;
  set('t_other', fmt(other));
  set('t_disc', '−' + fmt(disc));
  set('t_grand', fmt(grand));
  set('t_central', '−' + fmt(cent));
  set('t_state', '−' + fmt(state));
  set('t_net', fmt(net));
}

document.addEventListener('input', function(e){
  if(e.target && e.target.closest('#quoteForm')) recalc();
});
document.addEventListener('change', function(e){
  if(e.target && e.target.closest('#quoteForm')) recalc();
});

/* ---------- mode visibility ---------- */
function applyMode(){
  var m = document.getElementById('mode');
  if(!m) return;
  document.querySelectorAll('.mode-res').forEach(function(el){ el.style.display = (m.value === 'residential' || m.value === 'commercial') ? '' : 'none'; });
  document.querySelectorAll('.mode-com').forEach(function(el){ el.style.display = (m.value === 'commercial') ? '' : 'none'; });
  document.querySelectorAll('.mode-clean').forEach(function(el){ el.style.display = (m.value === 'cleaning') ? '' : 'none'; });
  applyPhotoMode();
}
function applyPhotoMode(){
  var m = document.getElementById('mode');
  if(!m) return;
  var allowed = m.value === 'residential' ? ['res'] : (m.value === 'commercial' ? ['com','ind'] : ['svg']);
  document.querySelectorAll('#photoGrid .ph').forEach(function(ph){
    var g = ph.getAttribute('data-grp');
    if(g === 'all' || g === null){ ph.classList.remove('hide'); return; }
    ph.classList.toggle('hide', allowed.indexOf(g) === -1);
  });
}

/* ---------- photos ---------- */
function togglePhoto(el){
  var chk = el.querySelector('.photo-chk');
  chk.checked = !chk.checked;
  el.classList.toggle('sel', chk.checked);
}

/* ---------- submit serialize items ---------- */
document.addEventListener('submit', function(e){
  var f = e.target;
  if(f.id === 'quoteForm'){
    var body = document.getElementById('itemsBody');
    var rows = body.querySelectorAll('tr.item-row');
    if(rows.length === 0){ /* allow empty? require at least 1 */ }
    var photoIds = [];
    document.querySelectorAll('.photo-chk').forEach(function(c){ if(c.checked && !c.closest('.ph').classList.contains('hide')) photoIds.push(c.value); });
    document.getElementById('photo_ids').value = photoIds.join(',');
    // remove old hidden item inputs
    f.querySelectorAll('.hidden-item').forEach(function(x){ x.remove(); });
    rows.forEach(function(tr, idx){
      tr.querySelectorAll('input[data-f]').forEach(function(inp){
        var h = document.createElement('input');
        h.type = 'hidden'; h.className = 'hidden-item';
        h.name = 'items[' + idx + '][' + inp.getAttribute('data-f') + ']';
        h.value = inp.value;
        f.appendChild(h);
      });
    });
  }
});

document.addEventListener('DOMContentLoaded', function(){
  var m = document.getElementById('mode');
  if(m){ m.addEventListener('change', applyMode); applyMode(); }
  recalc();
  initThemeUI();
  var modal = document.getElementById('itemModal');
  if(modal){
    modal.addEventListener('click', function(e){ if(e.target === modal) closeItemModal(); });
  }
});

/* ---------- quotation theme UI (admin settings) ---------- */
function rgbToHex(r,g,b){ return '#' + [r,g,b].map(function(v){ return ('0' + Math.max(0,Math.min(255,Math.round(v))).toString(16)).slice(-2); }).join(''); }
function hexToRgb(h){ h = (h||'').replace('#',''); if(h.length===3) h = h[0]+h[0]+h[1]+h[1]+h[2]+h[2]; return {r:parseInt(h.slice(0,2),16)||0,g:parseInt(h.slice(2,4),16)||0,b:parseInt(h.slice(4,6),16)||0}; }
function colorDist(a,b){ return Math.sqrt(Math.pow(a.r-b.r,2)+Math.pow(a.g-b.g,2)+Math.pow(a.b-b.b,2)); }
function rgbToHsl(r,g,b){ r/=255;g/=255;b/=255; var mx=Math.max(r,g,b),mn=Math.min(r,g,b),h=0,s=0,l=(mx+mn)/2; if(mx!==mn){ var d=mx-mn; s=l>0.5?d/(2-mx-mn):d/(mx+mn); if(mx===r) h=(g-b)/d+(g<b?6:0); else if(mx===g) h=(b-r)/d+2; else h=(r-g)/d+4; h/=6; } return {h:h,s:s,l:l}; }
function hslToRgb(h,s,l){ var r,g,b; if(s===0){ r=g=b=l; } else { function hue(p,q,t){ if(t<0)t+=1; if(t>1)t-=1; if(t<1/6)return p+(q-p)*6*t; if(t<1/2)return q; if(t<2/3)return p+(q-p)*(2/3-t)*6; return p; } var q=l<0.5?l*(1+s):l+s-l*s, p=2*l-q; r=hue(p,q,h+1/3); g=hue(p,q,h); b=hue(p,q,h-1/3); } return {r:r*255,g:g*255,b:b*255}; }
function complementColor(hex){ var c=hexToRgb(hex); var h=rgbToHsl(c.r,c.g,c.b); h.h=(h.h+0.5)%1; h.s=Math.max(0.55,h.s); h.l=Math.min(0.55,Math.max(0.36,h.l)); var o=hslToRgb(h.h,h.s,h.l); return rgbToHex(o.r,o.g,o.b); }
function extractLogoPalette(url, cb){
  if(!url) return cb([]);
  var img = new Image();
  img.crossOrigin = 'anonymous';
  img.onload = function(){
    try {
      var n = 90; var c = document.createElement('canvas'); c.width = n; c.height = n;
      var ctx = c.getContext('2d'); ctx.drawImage(img, 0, 0, n, n);
      var data = ctx.getImageData(0, 0, n, n).data;
      var buckets = {};
      for(var i=0;i<data.length;i+=4){
        var r=data[i],g=data[i+1],b=data[i+2],a=data[i+3];
        if(a<128) continue;
        if(Math.min(r,g,b)>238) continue;
        var key=(r>>4)+','+(g>>4)+','+(b>>4);
        if(!buckets[key]) buckets[key]={r:0,g:0,b:0,n:0};
        buckets[key].r+=r; buckets[key].g+=g; buckets[key].b+=b; buckets[key].n++;
      }
      var arr = Object.keys(buckets).map(function(k){
        var v=buckets[k], r=v.r/v.n, g=v.g/v.n, b=v.b/v.n;
        var mx=Math.max(r,g,b), mn=Math.min(r,g,b);
        var sat = mx ? (mx-mn)/mx : 0;
        var lum = (mx+mn)/2/255;
        return {r:r,g:g,b:b,n:v.n,sat:sat,lum:lum,score:v.n*(0.3+sat)*(lum>0.86?0.15:1)};
      }).sort(function(a,b){ return b.score-a.score; });
      var out=[];
      arr.forEach(function(col){
        if(out.length>=6) return;
        var tooClose = out.some(function(o){ return colorDist(o, col) < 65; });
        if(!tooClose) out.push(col);
      });
      cb(out);
    } catch(e){ cb([]); }
  };
  img.onerror = function(){ cb([]); };
  img.src = url;
}
function initThemeUI(){
  var box = document.getElementById('themeBox');
  if(!box) return;
  var tc = document.getElementById('theme_color'), ta = document.getElementById('theme_accent'), ff = document.getElementById('font_family');
  function upd(){
    var pv = document.getElementById('themePreview');
    if(!pv) return;
    pv.style.setProperty('--pv', tc.value);
    pv.querySelector('#pvHeader').style.background = tc.value;
    pv.querySelector('#pvBtn').style.background = ta.value;
    pv.querySelector('#pvTitle').style.color = tc.value;
    pv.style.fontFamily = "'" + ff.value + "', 'Segoe UI', Arial, sans-serif";
  }
  [tc, ta, ff].forEach(function(el){ if(el) el.addEventListener('input', upd); if(el) el.addEventListener('change', upd); });
  document.querySelectorAll('.theme-preset').forEach(function(b){
    b.addEventListener('click', function(){ tc.value = b.dataset.c; ta.value = b.dataset.a; upd(); });
  });
  upd();
  var logoUrl = box.getAttribute('data-logo');
  var auto = box.getAttribute('data-auto') === '1';
  if(logoUrl){
    extractLogoPalette(logoUrl, function(cols){
      if(!cols.length) return;
      var pal = document.getElementById('logoPalette');
      if(!pal) return;
      pal.style.display = '';
      pal.innerHTML = '<span class="small muted" style="width:100%;flex:0 0 100%;display:block;margin-bottom:2px">Detected colors from your logo (click to apply as primary):</span>';
      cols.forEach(function(col){
        var hex = rgbToHex(col.r, col.g, col.b);
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'btn sm';
        b.innerHTML = '<span style="display:inline-block;width:14px;height:14px;border-radius:3px;background:' + hex + ';border:1px solid #cbd5e1"></span>' + hex;
        b.addEventListener('click', function(){
          tc.value = hex;
          ta.value = complementColor(hex);
          upd();
        });
        pal.appendChild(b);
      });
      if(auto){
        var primary = cols[0];
        for(var i=0;i<cols.length;i++){ if(cols[i].lum < 0.78 && cols[i].sat > 0.25){ primary = cols[i]; break; } }
        var phex = rgbToHex(primary.r, primary.g, primary.b);
        var ahex = complementColor(phex);
        for(var j=0;j<cols.length;j++){
          if(colorDist(cols[j], primary) > 90 && cols[j].sat > 0.35){ ahex = rgbToHex(cols[j].r, cols[j].g, cols[j].b); break; }
        }
        tc.value = phex; ta.value = ahex; upd();
        var sec = document.getElementById('themeSection');
        if(sec) sec.scrollIntoView({behavior: 'smooth', block: 'start'});
      }
    });
  }
}

// Auto-compress image uploads in the browser so they fit server limits
(function(){
  var MAX = { logo: 600, signature_img: 600, upi_qr: 500, image: 1400 };
  function prepare(inp){
    return new Promise(function(resolve){
      var f = inp.files && inp.files[0];
      if(!f) return resolve();
      var name = inp.name || 'image';
      var maxDim = MAX[name] || 1200;
      var ext = (f.name || '').split('.').pop().toLowerCase();
      var isImg = /^image\//.test(f.type) || /^(jpe?g|png|webp|bmp)$/.test(ext);
      if(!isImg || /svg|gif/i.test((f.type || '') + ext)) return resolve();
      var url = URL.createObjectURL(f);
      var img = new Image();
      var done = false;
      var finish = function(){ if(!done){ done = true; resolve(); } };
      img.onload = function(){
        try {
          var w = img.naturalWidth, h = img.naturalHeight;
          if(!w || !h) return finish();
          var sc = Math.min(1, maxDim / Math.max(w, h));
          var cw = Math.max(1, Math.round(w * sc)), ch = Math.max(1, Math.round(h * sc));
          var c = document.createElement('canvas'); c.width = cw; c.height = ch;
          var ctx = c.getContext('2d');
          ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, cw, ch);
          ctx.drawImage(img, 0, 0, cw, ch);
          URL.revokeObjectURL(url);
          c.toBlob(function(blob){
            if(blob){
              try {
                var dt = new DataTransfer();
                var base = (f.name || 'image').replace(/\.[^.]+$/, '');
                dt.items.add(new File([blob], base + '.jpg', { type: 'image/jpeg' }));
                inp.files = dt.files;
              } catch(e){}
            }
            finish();
          }, 'image/jpeg', 0.86);
        } catch(e){ finish(); }
      };
      img.onerror = function(){ URL.revokeObjectURL(url); finish(); };
      img.src = url;
    });
  }
  function bind(){
    document.querySelectorAll('input[type=file][accept*="image"]').forEach(function(inp){
      if(inp.dataset.sqz) return;
      inp.dataset.sqz = '1';
      inp._sqz = null;
      inp.addEventListener('change', function(){
        inp._sqz = prepare(inp);
        inp._sqz.then(function(){ inp._sqz = null; });
      });
      var form = inp.form || inp.closest('form');
      if(form && !form.dataset.sqzForm){
        form.dataset.sqzForm = '1';
        form.addEventListener('submit', function(ev){
          var pend = Array.prototype.filter.call(form.querySelectorAll('input[type=file]'), function(i){ return i._sqz; });
          if(!pend.length) return;
          ev.preventDefault();
          Promise.all(pend.map(function(i){ return i._sqz; })).then(function(){
            if(form.requestSubmit) form.requestSubmit(); else form.submit();
          });
        });
      }
    });
  }
  if(document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bind); else bind();
})();

// PWA install button (topbar)
var deferredPrompt = null;
function installBtnEl(){ return document.getElementById('installBtn'); }
function showInstallBtn(){ var b = installBtnEl(); if(b) b.style.display = 'inline-flex'; }
function hideInstallBtn(){ var b = installBtnEl(); if(b) b.style.display = 'none'; }
window.addEventListener('beforeinstallprompt', function(e){
  e.preventDefault();
  deferredPrompt = e;
  showInstallBtn();
});
window.addEventListener('appinstalled', function(){
  deferredPrompt = null;
  hideInstallBtn();
});
function installApp(){
  if(deferredPrompt){
    deferredPrompt.prompt();
    deferredPrompt.userChoice.then(function(){
      deferredPrompt = null;
      hideInstallBtn();
    });
    return;
  }
  var ua = navigator.userAgent || '';
  if(/iPhone|iPad|iPod/i.test(ua)){
    alert('Install SolarQuot App:\n\n1. Tap Share button (bottom)\n2. Tap "Add to Home Screen"\n3. Tap Add');
  } else if(/Android/i.test(ua)){
    alert('Install SolarQuot App:\n\nTap browser menu (⋮) → "Install app" or "Add to Home screen"');
  } else {
    alert('Install SolarQuot App:\n\nUse the install icon in the browser address bar, or browser menu → Install app');
  }
}
(function(){
  function init(){
    var standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    if(!standalone) setTimeout(showInstallBtn, 800);
  }
  if(document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
