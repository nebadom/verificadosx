<?php if (!defined('VXP')) { http_response_code(404); exit; } ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Portal para Verificados X</title>
<?= theme_head() ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Inter+Tight:wght@600;700&display=swap" rel="stylesheet">
<style>
/* VOICE: clear, quick, a working directory — not a report.
   IDEA: a roster of X accounts, like a membership register with colored tabs.
   PICTURE: the composition bar — the whole list as one colored strip by family.
   COLOUR and TYPE: ink #0F1419 header, white ground, family colors (violet, blue, teal, amber, gray); Inter Tight + Inter.
   LAYOUT: dark header band with title + Grok button, composition strip, sticky filters, then the list. */
:root{color-scheme:light dark;--bg:light-dark(#ffffff,#0c1116);--panel:light-dark(#f5f7fa,#151c23);--ink:light-dark(#0f1419,#e7ecf0);--mute:light-dark(#5b6670,#93a0ab);--line:light-dark(#e6eaee,#232c35);--acc:#1d9bf0;
  --head:light-dark(#eef2f6,#0f1419);--hink:light-dark(#0f1419,#f1f5f9);--hmute:light-dark(#4a5560,#9fb0bf);--hsoft:light-dark(#334155,#cbd5e1);--hline:light-dark(#c3ccd5,#334155);--hhover:light-dark(#dde4ea,#1e293b);--thm-line:var(--hline)}
:root[data-theme=light]{color-scheme:light}:root[data-theme=dark]{color-scheme:dark}
*{box-sizing:border-box;min-width:0}
body{margin:0;background:var(--bg);color:var(--ink);font:15px/1.5 Inter,system-ui,sans-serif;overflow-x:clip}
a{color:inherit}
.wrap{max-width:1240px;margin:0 auto;padding:0 max(4vw,16px)}
@media (prefers-reduced-motion:reduce){*,*::before,*::after{animation:none!important;transition:none!important}}
</style>
</head>
<body>

<style>
header{background:var(--head);color:var(--hink);border-bottom:1px solid light-dark(#dde3e9,transparent);padding:clamp(24px,4vw,44px) 0 0}
.top{display:flex;gap:20px;align-items:flex-end;justify-content:space-between;flex-wrap:wrap}
h1{font:700 clamp(30px,4.6vw,48px)/1.05 "Inter Tight",Inter,sans-serif;margin:0 0 8px;text-wrap:balance;letter-spacing:-.01em}
h1 .ck{display:inline-grid;place-items:center;width:.72em;height:.72em;border-radius:50%;background:var(--acc);vertical-align:.08em;margin-left:.15em}
.sub{color:var(--hmute);margin:0;font-size:15px}
.acts{display:flex;gap:10px;flex-wrap:wrap}
.btn{display:inline-flex;align-items:center;gap:8px;min-height:44px;padding:0 18px;border-radius:999px;font-weight:600;text-decoration:none;white-space:nowrap}
.grok{background:light-dark(#0f1419,#fff);color:light-dark(#fff,#0f1419)}
.grok:hover{background:light-dark(#1e2a36,#dbeafe)}
.ghost{border:1px solid var(--hline);color:var(--hink)}
.ghost:hover{background:var(--hhover)}
.btn:focus-visible,input:focus-visible,select:focus-visible,button:focus-visible{outline:2px solid var(--acc);outline-offset:2px}
.comp{margin-top:28px;padding-bottom:22px}
.bar{display:flex;height:22px;border-radius:6px;overflow:hidden;gap:2px}
.bar span{display:block;height:100%}
.legend{display:flex;flex-wrap:wrap;gap:6px 18px;margin-top:12px;font-size:13px;color:var(--hsoft)}
.legend button{all:unset;cursor:pointer;display:inline-flex;align-items:center;gap:7px;padding:4px 0;border-bottom:2px solid transparent}
.legend button[aria-pressed=true]{border-color:var(--hink);color:var(--hink)}
.legend i{width:11px;height:11px;border-radius:3px;display:inline-block}
.legend b{font-weight:600;color:var(--hink)}
.userbar{display:flex;justify-content:flex-end;align-items:center;gap:14px;font-size:14px;color:var(--hmute);margin-bottom:18px;flex-wrap:wrap}
.userbar b{color:var(--hink);font-weight:600}.userbar a{color:var(--hsoft);text-decoration:none;border-bottom:1px solid var(--hline)}.userbar a:hover{color:var(--hink)}
.role{font-size:11px;font-weight:600;padding:2px 8px;border-radius:999px;background:light-dark(#dde4ea,#1e293b);color:var(--hsoft)}
.ficha{margin-top:20px;background:var(--panel);border:1px solid var(--line);border-radius:14px}
.ficha summary{list-style:none;cursor:pointer;display:flex;flex-wrap:wrap;align-items:center;gap:8px 12px;padding:14px 20px;min-height:52px;border-radius:14px}
.ficha summary::-webkit-details-marker{display:none}
.ficha summary:focus-visible{outline:2px solid var(--acc);outline-offset:2px}
.ficha h2{font:600 18px/1.3 "Inter Tight",Inter,sans-serif;margin:0}
.ficha .sumr{display:flex;flex-wrap:wrap;gap:8px;align-items:center;flex:1}
.ficha .tw{margin-left:auto;color:var(--mute);font-size:18px;transition:transform .15s}
.ficha[open] .tw{transform:rotate(90deg)}
.ficha .body{padding:0 20px 18px}
.ficha .fr{color:var(--mute);font-size:13.5px;margin-bottom:8px}
.ficha p{margin:0 0 4px;max-width:75ch}.ficha small{color:var(--mute)}
</style>
<header>
  <div class="wrap">
    <div class="userbar">
      <span>Sesión: <b>@<?= h($u['handle']) ?></b> <span class="role"><?= h($u['role']) ?></span></span>
      <?php if ($u['role'] === 'admin'): ?><a href="admin.php">Admin</a><?php endif; ?>
      <a href="logout.php">Salir</a>
      <?= theme_button() ?>
    </div>
    <div class="top">
      <div>
        <h1>Portal para Verificados X<span class="ck" aria-hidden="true"><svg width="60%" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span></h1>
        <p class="sub" id="meta">Cargando la lista…</p>
      </div>
      <div class="acts">
        <a class="btn ghost" href="parlamento.php">Parlamento</a>
        <a class="btn grok" id="grok" href="#" target="_blank" rel="noopener">Procesar en Grok ↗</a>
      </div>
    </div>
    <div class="comp">
      <div class="bar" id="bar" role="img" aria-label="Composición de la lista por familia de tendencia"></div>
      <div class="legend" id="legend"></div>
    </div>
  </div>
</header>
<div class="wrap" id="ficha"></div>

<style>
.ctl{position:sticky;top:0;z-index:2;background:var(--bg);border-bottom:1px solid var(--line)}
.ctl .wrap{display:flex;gap:10px;flex-wrap:wrap;align-items:center;padding-top:12px;padding-bottom:12px}
.ctl input,.ctl select{font:inherit;font-size:16px;height:44px;border-radius:10px;border:1px solid var(--line);background:var(--panel);color:var(--ink);padding:0 12px}
.ctl input{flex:1 1 240px}
.seg{display:flex;background:var(--panel);border:1px solid var(--line);border-radius:10px;padding:3px}
.seg button{font:inherit;font-size:14px;border:0;background:none;color:var(--mute);min-height:36px;padding:0 12px;border-radius:7px;cursor:pointer;white-space:nowrap}
.seg button[aria-pressed=true]{background:var(--bg);color:var(--ink);font-weight:600;box-shadow:0 1px 2px rgba(0,0,0,.12)}
.count{font-size:13px;color:var(--mute);margin-left:auto;white-space:nowrap}
@media(max-width:900px){.ctl{position:static}}
</style>
<div class="ctl">
  <div class="wrap">
    <input id="q" type="search" placeholder="Buscar handle, nombre o análisis" aria-label="Buscar">
    <select id="cat" aria-label="Categoría"><option value="">Todas las categorías</option></select>
    <select id="fiab" aria-label="Fiabilidad"><option value="">Toda fiabilidad</option><option>Alta</option><option>Media</option><option>Baja</option></select>
    <div class="seg" id="sec" role="group" aria-label="Sección">
      <button data-s="" aria-pressed="true">Todos</button>
      <button data-s="nuevos" aria-pressed="false">Nuevos</button>
      <button data-s="bajas" aria-pressed="false">Bajas</button>
    </div>
    <span class="count" id="count"></span>
  </div>
</div>

<style>
main{padding:8px 0 48px}
.row{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(0,1.2fr) minmax(0,.8fr) 70px 24px;gap:14px;align-items:center;padding:11px 0;border-bottom:1px solid var(--line);cursor:pointer}
.row:hover{background:var(--panel)}
.who a{font-weight:600;color:var(--acc);text-decoration:none}
.who a:hover{text-decoration:underline}
.who small{display:block;color:var(--mute);font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.who{display:flex;align-items:center;gap:12px}.who .wt{min-width:0}
.av{position:relative;flex:none;width:42px;height:42px;border-radius:50%;display:grid;place-items:center;color:#fff;font-weight:600;font-size:16px;overflow:hidden;text-transform:uppercase}
.av img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.chip{display:inline-block;padding:3px 10px;border-radius:999px;font-size:12.5px;font-weight:600;line-height:1.35}
.amb{font-size:13.5px;color:var(--mute)}
.fb{font-size:12px;font-weight:600;text-align:center;padding:3px 0;border-radius:6px}
.fb.Alta{background:light-dark(#dcfce7,#14351f);color:light-dark(#166534,#86efac)}
.fb.Media{background:light-dark(#fef9c3,#3a3410);color:light-dark(#854d0e,#fde68a)}
.fb.Baja{background:light-dark(#fee2e2,#3d1717);color:light-dark(#991b1b,#fca5a5)}
.tg{color:var(--mute);transition:transform .15s}
.row[aria-expanded=true] .tg{transform:rotate(90deg)}
.det{grid-column:1/-1;font-size:14.5px;max-width:70ch;padding:2px 0 6px}
.det p{margin:0 0 4px}.det small{color:var(--mute);font-style:italic}
.tag{display:inline-block;margin-left:8px;font-size:11px;font-weight:600;padding:1px 7px;border-radius:5px;vertical-align:1px}
.tag.nuevos{background:#fef3c7;color:#92400e}.tag.bajas{background:#fee2e2;color:#991b1b}
.empty{padding:48px 0;text-align:center;color:var(--mute)}
.more{display:block;margin:20px auto 0;font:inherit;font-weight:600;min-height:44px;padding:0 22px;border-radius:999px;border:1px solid var(--line);background:var(--panel);color:var(--ink);cursor:pointer}
@media(max-width:700px){.row{grid-template-columns:minmax(0,1fr) 62px 20px;row-gap:6px}.row .catc{grid-column:1/2;grid-row:2;padding-left:54px}.row .amb{display:none}.row .fb{grid-row:1;grid-column:2}.row .tg{grid-row:1;grid-column:3}}
footer{border-top:1px solid var(--line);padding:22px 0 40px;color:var(--mute);font-size:13px}
</style>
<main>
  <div class="wrap" id="list" aria-live="polite"></div>
</main>
<footer><div class="wrap" id="foot">Instantánea de la primera pestaña de la planilla “Verificados X”. Los cambios en la planilla aparecen acá cuando se actualiza el portal.</div></footer>

<script>
{
const CATS=[['Mileista','#DDD6FE','#4C1D95','#3b2a6b','#ddd6fe','m'],['Mileista militante (LLA / VLLC)','#C4B5FD','#3B0764','#4c3488','#ede9fe','m'],['Mileista anti-K','#E9D5FF','#6B21A8','#3d2558','#e9d5ff','m'],['Mileista anti-izquierda','#EDE9FE','#5B21B6','#332a55','#ddd6fe','m'],['Mileista liberal / libertario','#F3E8FF','#7E22CE','#36254d','#e9d5ff','m'],['Mileista humor / irónico','#F5F3FF','#7C3AED','#2c2645','#c4b5fd','m'],['Anti-K','#BFDBFE','#1E3A8A','#1e3a5f','#bfdbfe','d'],['Derecha anti-izquierda','#DBEAFE','#1E40AF','#1a3050','#bfdbfe','d'],['Derecha conservadora / nacionalista','#E0E7FF','#3730A3','#24284f','#c7d2fe','d'],['Derecha internacional','#E0F2FE','#075985','#13324a','#bae6fd','d'],['Liberal clásico','#CCFBF1','#115E59','#12393a','#99f6e4','l'],['Libertario / ancap','#D1FAE5','#065F46','#123a2e','#a7f3d0','l'],['Crítico de Milei','#FEF3C7','#92400E','#3d2e10','#fde68a','c'],['Neutral / apolítico','#F1F5F9','#475569','#222a33','#cbd5e1','n'],['Sin datos / señal débil','#F8FAFC','#94A3B8','#1b2128','#94a3b8','n']];
const FAM={m:['Mileista','#8b5cf6'],d:['Derecha','#3b82f6'],l:['Liberal / libertario','#14b8a6'],c:['Crítico de Milei','#f59e0b'],n:['Neutral / sin datos','#94a3b8']};
const CAT=Object.fromEntries(CATS.map(c=>[c[0],c]));
const SHEET=<?= json_encode('https://docs.google.com/spreadsheets/d/' . cfg('sheet_id') . '/edit') ?>;
const ME=<?= json_encode(lc($u['handle'])) ?>;
const PROMPT=`Procesá este Google Spreadsheet:
${SHEET}
Instrucciones:

1. Tomá solo el primer tab/sheet (el más reciente, el que cambia semanalmente).
2. Extraé todas las cuentas (handles de X) que estén antes de la línea que diga "BAJAS".
3. Ignorá todo lo que esté después de esa línea.
4. Compará esa lista con las cuentas que yo ya sigo. (Si no tenés forma de saber cuáles sigo, generá el Excel igual con todas las cuentas antes de BAJAS y marcá una columna "Estado" vacía o con "Revisar si ya sigo").
5. Generá un archivo Excel (.xlsx) con las siguientes columnas:
   * Handle
   * Nombre
   * URL
   * Tendencia
   * Estado (a seguir / ya sigo / revisar)
6. Guardá el archivo y dame el link o adjuntámelo para descargar.
7. En el mensaje final decime cuántas cuentas quedaron "a seguir".

Usá las herramientas de Google Drive para leer el sheet directamente. No inventes datos.`;
document.getElementById('grok').href='https://grok.com/?q='+encodeURIComponent(PROMPT);

const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const dark=()=>{const t=document.documentElement.dataset.theme;return t?t==='dark':matchMedia('(prefers-color-scheme: dark)').matches};
const st={q:'',cat:'',fam:'',fiab:'',sec:'',open:new Set(),shown:120};
let rows=[],AV={};
const $=id=>document.getElementById(id);

function chip(t){const c=CAT[t];if(!c)return t?`<span class="chip" style="background:var(--panel);color:var(--mute)">${esc(t)}</span>`:'';const d=dark();return `<span class="chip" style="background:${d?c[3]:c[1]};color:${d?c[4]:c[2]}">${esc(t)}</span>`}

function header(tab){
  const [y,m,d]=tab.split('-').map(Number);
  const f=(y&&m&&d)?new Date(y,m-1,d).toLocaleDateString('es-AR',{day:'numeric',month:'long',year:'numeric'}):tab;
  const n=rows.filter(r=>r.s!=='bajas').length,nu=rows.filter(r=>r.s==='nuevos').length,b=rows.filter(r=>r.s==='bajas').length;
  $('meta').textContent=`Lista del ${f} · ${n} cuentas · ${nu} nuevos ingresos · ${b} ${b===1?'baja':'bajas'}`;
  const act=rows.filter(r=>r.s!=='bajas'),fc={};
  act.forEach(r=>{const k=(CAT[r.t]||[0,0,0,0,0,'n'])[5];fc[k]=(fc[k]||0)+1});
  const cc={};act.forEach(r=>{cc[r.t]=(cc[r.t]||0)+1});
  $('bar').innerHTML=CATS.filter(c=>cc[c[0]]).map(c=>`<span title="${esc(c[0])}: ${cc[c[0]]}" style="flex:${cc[c[0]]};background:${FAM[c[5]][1]};opacity:${.55+.45*(1-CATS.filter(x=>x[5]===c[5]).indexOf(c)/6)}"></span>`).join('');
  $('legend').innerHTML=Object.entries(FAM).filter(([k])=>fc[k]).map(([k,[n,col]])=>`<button data-f="${k}" aria-pressed="false"><i style="background:${col}"></i>${esc(n)} <b>${fc[k]}</b> <span>${Math.round(fc[k]/act.length*100)}%</span></button>`).join('');
  $('cat').insertAdjacentHTML('beforeend',CATS.filter(c=>cc[c[0]]||rows.some(r=>r.t===c[0])).map(c=>`<option>${esc(c[0])}</option>`).join(''));
}

function avatar(r){
  const k=r.h.toLowerCase(), col=FAM[(CAT[r.t]||[0,0,0,0,0,'n'])[5]][1], v=AV[k];
  return `<span class="av" style="background:${col}" aria-hidden="true">${esc(r.h.charAt(0))}${v?`<img src="avatar.php?h=${encodeURIComponent(r.h)}&v=${v}" alt="" loading="lazy" decoding="async" onerror="this.remove()">`:''}</span>`;
}
function ficha(){
  const r=rows.find(x=>x.h.toLowerCase()===ME), el=$('ficha');
  let open=true; try{open=localStorage.getItem('vxp_ficha')!=='0'}catch(e){}
  const sec=r?({lista:'En la lista',nuevos:'Nuevo ingreso',bajas:'Baja'}[r.s]||''):'';
  const sum=r?`${chip(r.t)}<span class="fb ${esc(r.f)}" style="padding:3px 10px">Fiabilidad ${esc(r.f)}</span>`:'<span class="amb">No figurás en la lista de esta semana</span>';
  const body=r?`<div class="fr">${esc(sec)}${r.a&&r.a!=='—'?' · '+esc(r.a):''}</div><p>${esc(r.d)||'Sin análisis.'}</p><small>${esc(r.b)}</small>`
              :'<p>Tu cuenta no figura en la lista de esta semana.</p>';
  el.innerHTML=`<details class="ficha"${open?' open':''}><summary><h2>Mi ficha</h2><span class="sumr">${sum}</span><span class="tw" aria-hidden="true">›</span></summary><div class="body">${body}</div></details>`;
  el.querySelector('details').addEventListener('toggle',e=>{try{localStorage.setItem('vxp_ficha',e.target.open?'1':'0')}catch(x){}});
}
function render(){
  const q=st.q.toLowerCase();
  const f=rows.filter(r=>(!st.sec||r.s===st.sec)&&(!st.cat||r.t===st.cat)&&(!st.fam||(CAT[r.t]||[0,0,0,0,0,'n'])[5]===st.fam)&&(!st.fiab||r.f===st.fiab)&&(!q||(r.h+' '+r.n+' '+r.d+' '+r.a).toLowerCase().includes(q)));
  $('count').textContent=f.length===rows.length?`${f.length} cuentas`:`${f.length} de ${rows.length}`;
  if(!f.length){$('list').innerHTML='<div class="empty">Ninguna cuenta coincide con estos filtros.</div>';return}
  $('list').innerHTML=f.slice(0,st.shown).map(r=>{const o=st.open.has(r.h);return `<div class="row" role="button" tabindex="0" data-h="${esc(r.h)}" aria-expanded="${o}">
<div class="who">${avatar(r)}<div class="wt"><a href="${esc(r.u)}" target="_blank" rel="noopener">@${esc(r.h)}</a>${r.s!=='lista'?`<span class="tag ${r.s}">${r.s==='nuevos'?'Nuevo':'Baja'}</span>`:''}<small>${esc(r.n)}</small></div></div>
<div class="catc">${chip(r.t)}</div><div class="amb">${r.a&&r.a!=='—'?esc(r.a):'—'}</div>
<div class="fb ${esc(r.f)}">${esc(r.f)}</div><div class="tg" aria-hidden="true">›</div>
${o?`<div class="det"><p>${esc(r.d)||'Sin análisis.'}</p><small>${esc(r.b)}</small></div>`:''}</div>`}).join('')+(f.length>st.shown?`<button class="more" id="more">Mostrar ${Math.min(120,f.length-st.shown)} más</button>`:'');
}

$('q').addEventListener('input',e=>{st.q=e.target.value;st.shown=120;render()});
$('cat').addEventListener('change',e=>{st.cat=e.target.value;st.shown=120;render()});
$('fiab').addEventListener('change',e=>{st.fiab=e.target.value;st.shown=120;render()});
$('sec').addEventListener('click',e=>{const b=e.target.closest('button');if(!b)return;st.sec=b.dataset.s;st.shown=120;$('sec').querySelectorAll('button').forEach(x=>x.setAttribute('aria-pressed',x===b));render()});
$('legend').addEventListener('click',e=>{const b=e.target.closest('button');if(!b)return;st.fam=st.fam===b.dataset.f?'':b.dataset.f;$('legend').querySelectorAll('button').forEach(x=>x.setAttribute('aria-pressed',x.dataset.f===st.fam));st.shown=120;render()});
const toggle=el=>{const h=el.dataset.h;st.open.has(h)?st.open.delete(h):st.open.add(h);render()};
$('list').addEventListener('click',e=>{if(e.target.closest('a'))return;if(e.target.id==='more'){st.shown+=120;render();return}const r=e.target.closest('.row');if(r)toggle(r)});
$('list').addEventListener('keydown',e=>{const r=e.target.closest('.row');if(r&&(e.key==='Enter'||e.key===' ')){e.preventDefault();toggle(r)}});
new MutationObserver(render).observe(document.documentElement,{attributes:true,attributeFilter:['data-theme']});
matchMedia('(prefers-color-scheme: dark)').addEventListener('change',render);

fetch('data.php',{cache:'no-store',credentials:'same-origin'}).then(r=>{if(r.status===401){location.reload();throw 0}return r.json()}).then(j=>{
  if(j.error){$('meta').textContent='No se pudo cargar la lista: '+j.error;return}
  rows=j.rows||[];AV=j.av||{};header(j.tab||'');render();ficha();
  const t=j.updated?new Date(j.updated).toLocaleTimeString('es-AR',{hour:'2-digit',minute:'2-digit'}):'';
  $('foot').textContent='Datos de la primera pestaña de la planilla “Verificados X”'+(t?' · leídos a las '+t:'')+(j.stale?' · no se pudo actualizar ('+j.stale+'), se muestra la última copia':'')+'.';
}).catch(()=>{$('meta').textContent='No se pudo cargar la lista.'});
}
</script>
</body>
</html>
