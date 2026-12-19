<?php
/**
 * Portal para Verificados X — Parlamento (verificadosx-app v1.6.0)
 * parlamento.php        → composition: the active list as a hemicycle of seats, colored by trend (reads data.php)
 * parlamento.php?v=ID   → a votación on the seats it was opened with (reads votos.php)
 * Same login as the portal. Admins and moderators open and close votaciones; members of the list vote.
 */
define('VXP', true);
require __DIR__ . '/lib.php';
cfg(); // clear message if config.php is missing or incomplete
$u = require_user();
log_seen($u);
$votes = votes_index();
$vid = (string)($_GET['v'] ?? '');
$cur = $vid !== '' ? vote_read($vid) : null;
if (!$cur) $vid = '';
$manage = can_manage_votes($u);
$fmt = fn($t) => $t ? date('d/m H:i', strtotime($t)) : '';
header('Content-Type: text/html; charset=utf-8');
header('X-Frame-Options: DENY');
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= $cur ? h($cur['title']) . ' · ' : '' ?>Parlamento · Portal para Verificados X</title>
<?= theme_head() ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Inter+Tight:wght@600;700&display=swap" rel="stylesheet">
<style>
/* Light or dark (browser, or the theme switch). Dark mode looks like the Diputados screen; the seat card is always light. */
:root{color-scheme:light dark;--bg:light-dark(#f5f7fa,#17212b);--band:light-dark(#e8edf2,#223140);--head:light-dark(#ffffff,#0f1419);--ink:light-dark(#0f1419,#e7ecf0);--ink2:light-dark(#2c3640,#dbe3ea);
  --mute:light-dark(#4f5b66,#a9b7c4);--hmute:light-dark(#4f5b66,#9fb0bf);--hsoft:light-dark(#334155,#cbd5e1);--hline:light-dark(#c3ccd5,#334155);--on:light-dark(#d3dde7,#33475a);--acc:#1d9bf0;--thm-line:var(--hline);
  --yes:light-dark(#15803d,#4ade80);--no:light-dark(#dc2626,#ff7b7b);--abs:light-dark(#0284c7,#7dd3fc)}
:root[data-theme=light]{color-scheme:light}:root[data-theme=dark]{color-scheme:dark}
*{box-sizing:border-box;min-width:0}
[hidden]{display:none!important}
body{margin:0;background:var(--bg);color:var(--ink);font:15px/1.5 Inter,system-ui,sans-serif;overflow-x:clip}
a{color:inherit}
.wrap{max-width:1280px;margin:0 auto;padding:0 max(3vw,16px)}
button:focus-visible,a:focus-visible,input:focus-visible{outline:2px solid var(--acc);outline-offset:3px}
.tt{font-family:"Inter Tight",Inter,sans-serif;font-weight:700}
@media (prefers-reduced-motion:reduce){*,*::before,*::after{animation:none!important;transition:none!important}}

header{background:var(--head);border-bottom:1px solid light-dark(#dde3e9,transparent)}
header .wrap{min-height:64px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:6px 24px;padding-top:8px;padding-bottom:8px}
.brand{display:flex;align-items:baseline;gap:14px;flex-wrap:wrap}.brand h1{margin:0;font-size:24px;color:var(--ink)}
.brand a{font-size:14px;color:var(--hmute);text-decoration:none}.brand a:hover{color:var(--ink)}
.userbar{display:flex;align-items:center;gap:16px;flex-wrap:wrap;font-size:14px;color:var(--hmute)}
.userbar b{color:var(--ink);font-weight:600}.userbar a{color:var(--hsoft);text-decoration:none;border-bottom:1px solid var(--hline);display:inline-flex;align-items:center;min-height:44px}.userbar a:hover{color:var(--ink)}
.role{font-size:11px;font-weight:600;padding:2px 8px;border-radius:999px;background:light-dark(#e2e8f0,#1e293b);color:var(--hsoft)}

/* sessions: composition + each votación */
.ses{background:var(--head);border-bottom:1px solid light-dark(#dde3e9,#26313c)}
.ses .wrap{display:flex;align-items:center;gap:8px;padding-top:10px;padding-bottom:10px;overflow-x:auto}
.ses a,.ses summary{position:relative;flex:none;display:inline-flex;align-items:center;gap:8px;min-height:40px;padding:0 14px;border-radius:999px;border:1px solid var(--hline);text-decoration:none;font-size:14px;color:var(--ink2);white-space:nowrap;cursor:pointer}
.ses a[aria-current=page]{background:var(--ink);border-color:var(--ink);color:var(--bg);font-weight:600}
.ses .dot{width:8px;height:8px;border-radius:50%;background:var(--yes)}.ses .dot.c{background:var(--mute)}
.ses details{flex:none;margin-left:auto}.ses summary{list-style:none;font-weight:600;color:var(--ink)}.ses summary::-webkit-details-marker{display:none}
.newv{background:var(--band);padding:14px 0;border-bottom:1px solid var(--hline)}.newv form{display:flex;flex-wrap:wrap;gap:10px;align-items:center}
.newv input{flex:1 1 320px;font:inherit;font-size:16px;height:44px;border-radius:10px;border:1px solid var(--hline);background:var(--head);color:var(--ink);padding:0 12px}
.pill{font:inherit;font-weight:600;min-height:44px;padding:0 20px;border-radius:999px;border:1px solid var(--ink);background:var(--ink);color:var(--bg);cursor:pointer}
.pill.ghost{background:none;color:var(--ink);border-color:var(--hline)}.pill.danger{background:none;color:var(--no);border-color:var(--no)}
.newv small,.err{color:var(--no);font-size:14px}

.pg{display:flex;flex-direction:column}
.sb{background:var(--band);padding:20px 0}
.sb .wrap{display:flex;flex-wrap:wrap;gap:20px 32px}
.sbh{flex:1 1 100%;display:flex;flex-wrap:wrap;align-items:center;gap:8px 14px}
.sbh h2{margin:0 auto 0 0;font-size:15px;font-weight:600;color:var(--ink)}
.sbt{font:inherit;font-size:14px;font-weight:600;min-height:40px;padding:0 14px;border-radius:999px;border:1px solid var(--hline);background:none;color:var(--ink);cursor:pointer}
.fs{all:unset;cursor:pointer;display:inline-flex;align-items:center;gap:6px;min-height:36px;padding:0 10px;border-radius:999px;font-size:14px;color:var(--ink2)}
.fs i{width:10px;height:10px;border-radius:50%}.fs b{color:var(--ink)}.fs[aria-pressed=true]{background:var(--on)}.fs:focus-visible{outline:2px solid var(--acc)}
.sb.shut{padding:10px 0}
.fam{display:flex;flex-direction:column;gap:8px}
.fam>button{all:unset;cursor:pointer;display:flex;align-items:baseline;gap:8px;color:var(--ink);border-radius:8px;padding:2px 8px;margin:0 -8px}
.fam>button b{font-size:30px;line-height:1.1}.fam>button span{font-size:14px;font-weight:600}
.cats{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(190px,100%),1fr));gap:0 28px}
.cat{all:unset;cursor:pointer;display:grid;grid-template-columns:12px minmax(0,1fr) auto;align-items:center;gap:8px;min-height:36px;padding:4px 8px;margin:0 -8px;border-radius:8px;font-size:14px;line-height:1.25;color:var(--ink2)}
.cat i,.fc i{width:12px;height:12px;border-radius:50%;display:block}
.cat b{font-weight:600;color:var(--ink)}
.fam>button[aria-pressed=true],.cat[aria-pressed=true],.tl[aria-pressed=true]{background:var(--on)}
.fam>button:focus-visible,.cat:focus-visible,.tl:focus-visible{outline:2px solid var(--acc)}

/* scoreboard of a votación */
.vs{flex:1 1 320px}.vs h2{margin:0;font-size:22px;line-height:1.2;color:var(--ink)}.vs p{margin:4px 0 0;font-size:14px;color:var(--mute)}
.tls{display:flex;flex-wrap:wrap;align-items:center;gap:8px 12px}
.res{font-size:34px;margin-right:8px}.res.a{color:var(--yes)}.res.n{color:var(--no)}.res.none{color:var(--mute)}
.tl{all:unset;cursor:pointer;text-align:center;border-radius:10px;padding:6px 12px;min-width:76px}
.tl b{display:block;font-size:32px;line-height:1.1}.tl span{font-size:13px;font-weight:600;color:var(--ink2)}
.tl.a b{color:var(--yes)}.tl.n b{color:var(--no)}.tl.b b{color:var(--abs)}
.tl.box{background:light-dark(#d9e1e9,#3b5166);cursor:default}.tl.box.on{background:#15803d}.tl.box.off{background:#b91c1c}.tl.box.on b,.tl.box.on span,.tl.box.off b,.tl.box.off span{color:#fff}

main{padding:28px 0 8px}
main .wrap{display:flex;flex-wrap:wrap;align-items:center;gap:24px 32px}
.hw{flex:999 1 560px}
.hemi{position:relative;width:100%;max-width:880px;aspect-ratio:2/1.04;margin:0 auto}
main.solo .hemi{max-width:1100px}
.seat{position:absolute;transform:translate(-50%,-50%);aspect-ratio:1;padding:0;border:0;border-radius:50%;background:var(--c);cursor:pointer;transition:opacity .15s}
.seat.nv{background:none;border:2px solid var(--mute)}
.seat img{position:absolute;inset:13%;width:74%;height:74%;border-radius:50%;object-fit:cover;background:#0f1419}
.seat.dim{opacity:.14}
/* open votación: a faint wave leaves each seat that already voted (staggered via --d); none with reduced motion */
.seat.vd::after{content:"";position:absolute;inset:-1px;border-radius:50%;border:2px solid var(--c);opacity:0;pointer-events:none;will-change:transform,opacity;animation:wave 2.6s cubic-bezier(.22,.61,.36,1) var(--d,0s) infinite}
@keyframes wave{0%{transform:scale(.96);opacity:0}12%{opacity:.5}100%{transform:scale(1.8);opacity:0}}
.seat.me{box-shadow:0 0 0 2px var(--bg),0 0 0 4px var(--acc)}
.seat[aria-pressed=true]{box-shadow:0 0 0 2px var(--bg),0 0 0 5px var(--ink);z-index:1}
.center{position:absolute;left:50%;bottom:2%;transform:translateX(-50%);text-align:center;pointer-events:none;color:var(--ink)}
.center b{display:block;font-size:clamp(28px,6vw,54px);line-height:1}.center span{font-size:14px;color:var(--mute)}
.note{margin:14px 0 0;font-size:13px;color:var(--mute)}

.side{flex:1 1 290px;display:flex;flex-direction:column;gap:16px}
.card{background:#fff;color:#0f1419;border:1px solid light-dark(#d5dbe1,#fff);border-radius:14px;padding:18px;display:flex;flex-direction:column;gap:14px}
.card h3{margin:0;font-size:20px}
.fh{display:flex;align-items:center;gap:12px}
.x{flex:none;align-self:flex-start;width:44px;height:44px;margin:-8px -8px 0 0;border:0;border-radius:10px;background:none;color:#4f5b66;font-size:22px;line-height:1;cursor:pointer}.x:hover{background:#eef2f6;color:#0f1419}
.fav{position:relative;flex:none;width:56px;height:56px;border-radius:50%;display:grid;place-items:center;font-weight:600;font-size:24px;text-transform:uppercase;overflow:hidden}
.fav img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.ft{flex:1}.ft a{font-family:"Inter Tight",Inter,sans-serif;font-weight:700;font-size:19px;text-decoration:none;color:#0f1419;overflow-wrap:anywhere}.ft a:hover{text-decoration:underline}
.ft small{display:block;color:#5b6670;font-size:14px}
.nav{display:flex;gap:8px;margin-left:auto;flex:none}.nav button{width:44px;height:44px;border-radius:10px;border:1px solid #d5dbe1;background:#fff;color:#0f1419;font-size:20px;cursor:pointer}
.fc{display:flex;align-items:center;gap:8px;font-weight:600}.fc i{width:14px;height:14px;flex:none;box-shadow:0 0 0 1px #5b6670}
.card dl{margin:0;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;font-size:14px}
.card dt{color:#5b6670}.card dd{margin:0;font-weight:600}
.card p{margin:0;font-size:15px}.card .base{color:#5b6670;font-size:13px;font-style:italic}.card .small{font-size:14px;color:#4f5b66}
.xbtn{display:flex;align-items:center;justify-content:center;min-height:44px;border-radius:999px;background:#0f1419;color:#fff;font-weight:600;text-decoration:none}
.card .empty{color:#5b6670;margin:0}
.vrow{display:flex;align-items:center;justify-content:space-between;gap:12px;border-top:1px solid #e6eaee;padding-top:14px;font-size:14px;color:#5b6670}
.vrow b{display:inline-flex;align-items:center;gap:8px;font-size:17px;color:#0f1419}.vrow i{width:14px;height:14px;border-radius:50%;box-shadow:0 0 0 1px #5b6670}
.vb{display:grid;gap:10px}
.vb button{min-height:52px;border-radius:12px;border:2px solid transparent;font:600 17px Inter,system-ui,sans-serif;cursor:pointer}
.vb .a{background:#15803d;color:#fff}.vb .n{background:#b91c1c;color:#fff}.vb .b{background:#bae6fd;color:#0c3350}
.vb button[aria-pressed=true]{border-color:#0f1419;box-shadow:inset 0 0 0 2px #fff}
.vb button:disabled{opacity:.6;cursor:wait}
.mg{display:flex;flex-wrap:wrap;gap:10px}.mg .pill{border-color:#0f1419;background:#0f1419;color:#fff}.mg .pill.danger{background:#fff;color:#b91c1c;border-color:#b91c1c}

.strip{padding:12px 0 28px}
.strip .tag{display:inline-block;background:#0a0e12;color:#fff;font-size:14px;font-weight:600;padding:6px 14px}
.strip .bar{background:#2c3160;padding:14px 18px;display:flex;flex-wrap:wrap;align-items:baseline;justify-content:space-between;gap:4px 24px}
.strip h2{margin:0;font-size:28px;line-height:1.15;color:#fff;overflow-wrap:anywhere}.strip .bar span{font-size:15px;color:#d5d9f5}
footer{color:var(--mute);font-size:13px;padding:0 0 32px}
@media(max-width:700px){.sb{order:4}.sb.vt{order:0}.strip h2{font-size:22px}.card dl{grid-template-columns:repeat(2,minmax(0,1fr))}.cat{min-height:44px}.res{font-size:28px}.tl b{font-size:26px}}
</style>
</head>
<body>
<header><div class="wrap">
  <div class="brand"><h1 class="tt">Parlamento</h1><a href="./">← Portal para Verificados X</a></div>
  <div class="userbar">
    <span>Sesión: <b>@<?= h($u['handle']) ?></b> <span class="role"><?= h($u['role']) ?></span></span>
    <?php if ($u['role'] === 'admin'): ?><a href="admin.php">Admin</a><?php endif; ?>
    <a href="logout.php">Salir</a>
    <?= theme_button() ?>
  </div>
</div></header>

<nav class="ses" aria-label="Sesiones"><div class="wrap">
  <a href="parlamento.php"<?= $cur ? '' : ' aria-current="page"' ?>>Composición</a>
  <?php foreach ($votes as $v): ?>
  <a href="parlamento.php?v=<?= h($v['id']) ?>"<?= $vid === $v['id'] ? ' aria-current="page"' : '' ?> title="<?= h($v['title']) ?>"><span class="dot<?= $v['status'] === 'open' ? '' : ' c' ?>" aria-hidden="true"></span><?= h(mb_strimwidth($v['title'], 0, 34, '…')) ?><span class="sr"><?= $v['status'] === 'open' ? ' (abierta)' : ' (cerrada)' ?></span></a>
  <?php endforeach; ?>
  <?php if ($manage): ?><details id="nvd"><summary>+ Nueva votación</summary></details><?php endif; ?>
</div></nav>
<?php if ($manage): ?>
<div class="newv" id="newv" hidden><div class="wrap">
  <form id="nf"><input id="nt" name="title" maxlength="140" required placeholder="Tema a votar, por ejemplo: ¿Hacemos un Space semanal del grupo?" aria-label="Tema de la votación">
  <button class="pill">Abrir votación</button><button type="button" class="pill ghost" id="ncancel">Cancelar</button><small id="nerr" role="alert"></small></form>
</div></div>
<?php endif; ?>

<div class="pg">
  <section class="sb<?= $cur ? ' vt' : '' ?>" aria-label="<?= $cur ? 'Resultado' : 'Bancas por bloque' ?>"><div class="wrap" id="sb"></div></section>
  <main id="main" class="solo"><div class="wrap">
    <div class="hw">
      <div class="hemi" id="hemi" role="group" aria-label="Recinto"></div>
      <p class="note" id="note">Cargando…</p>
    </div>
    <div class="side" id="side" hidden>
      <section class="card" id="vbox" hidden aria-live="polite"></section>
      <aside class="card" id="card" aria-label="Ficha del miembro" hidden></aside>
    </div>
  </div></main>
  <div class="strip"><div class="wrap">
    <span class="tag" id="stag"><?= $cur ? ($cur['status'] === 'open' ? 'En votación' : 'Resultado') : 'Sesión' ?></span>
    <div class="bar"><h2 class="tt"><?= $cur ? h($cur['title']) : 'Composición del recinto' ?></h2><span id="when"></span></div>
  </div></div>
</div>
<footer><div class="wrap">Portal para Verificados X · v<?= h(VXP_VERSION) ?> · <?= $cur ? 'Bancas de la lista del día en que se abrió la votación.' : 'Una banca por cuenta de la lista actual (sin bajas).' ?></div></footer>
<style>.sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)}</style>

<script>
{
// [category, seat color on the dark chamber, seat color on the light chamber, family]
// Light mode mirrors the dark one: the palest tones on dark become the deepest on light, so every seat stands out from the ground.
const CATS=[['Mileista','#8b5cf6','#8b5cf6','m'],['Mileista militante (LLA / VLLC)','#eee8ff','#3b0764','m'],['Mileista anti-K','#6a35d8','#a78bfa','m'],['Mileista anti-izquierda','#a98af0','#7c3aed','m'],['Mileista liberal / libertario','#cdbdff','#5b21b6','m'],['Mileista humor / irónico','#54309c','#c4b5fd','m'],
  ['Anti-K','#3b82f6','#3b82f6','d'],['Derecha anti-izquierda','#9ccbff','#1d4ed8','d'],['Derecha conservadora / nacionalista','#dcebff','#1e3a8a','d'],['Derecha internacional','#1f55d6','#93c5fd','d'],
  ['Liberal clásico','#14b8a6','#2dd4bf','l'],['Libertario / ancap','#9df2e4','#0f766e','l'],['Crítico de Milei','#f59e0b','#d97706','c'],['Neutral / apolítico','#94a3b8','#94a3b8','n'],['Sin datos / señal débil','#56657a','#475569','n']];
const FAM={m:'Mileista',d:'Derecha',l:'Liberal / libertario',c:'Crítico de Milei',n:'Neutral / sin datos'}, FORDER='mdlcn';
const CAT=Object.fromEntries(CATS.map((c,i)=>[c[0],{n:c[0],dk:c[1],lt:c[2],f:c[3],i}]));
const isDark=()=>{const t=document.documentElement.dataset.theme;return t?t==='dark':matchMedia('(prefers-color-scheme: dark)').matches};
const colOf=n=>isDark()?CAT[n].dk:CAT[n].lt;
// votes: [label, dark, light]
const VK={a:['Afirmativo','#4ade80','#16a34a'],n:['Negativo','#ef4444','#dc2626'],b:['Abstención','#7dd3fc','#0ea5e9']};
const vcol=k=>VK[k][isDark()?1:2];
const FALLBACK='Sin datos / señal débil';
const ME=<?= json_encode(lc($u['handle'])) ?>, VID=<?= json_encode($vid) ?>, CSRF=<?= json_encode(csrf_token($u, 'votos')) ?>;
const $=id=>document.getElementById(id);
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const light=hex=>{const n=parseInt(hex.slice(1),16);return (.299*(n>>16)+.587*(n>>8&255)+.114*(n&255))>160};
const when=t=>{if(!t)return'';const d=new Date(t);return d.toLocaleDateString('es-AR',{day:'numeric',month:'numeric'})+' a las '+d.toLocaleTimeString('es-AR',{hour:'2-digit',minute:'2-digit',hour12:false})};
const st={cat:'',fam:'',vf:'',sel:-1,big:null};
let M=[],FS=[],AV={},S=0,seatEls=[],V=null;

/** Seat centers (x, y in % of the box) for n seats, numbered left to right; S = seat size in % of the width. */
function layout(n){
  if(!n)return[];
  const R=Math.max(1,Math.min(14,Math.round(Math.sqrt(n/3)))), rin=.175, rout=.465, cy=.497, H=.52;
  const rs=Array.from({length:R},(_,i)=>R===1?rout:rin+(rout-rin)*i/(R-1));
  const sum=rs.reduce((a,b)=>a+b,0), q=rs.map(r=>Math.floor(n*r/sum));
  for(let left=n-q.reduce((a,b)=>a+b,0),i=R-1;left>0;left--,i=(i+R-1)%R)q[i]++;
  let gap=R>1?(rout-rin)/(R-1):.06;
  rs.forEach((r,i)=>{if(q[i]>1)gap=Math.min(gap,Math.PI*r/(q[i]-1))});
  S=Math.min(gap*.86,.06)*100;
  const pts=[];
  rs.forEach((r,i)=>{for(let k=0;k<q[i];k++){const a=q[i]===1?Math.PI/2:Math.PI*(1-k/(q[i]-1));pts.push({a,r})}});
  pts.sort((p,s)=>s.a-p.a||s.r-p.r);
  return pts.map(p=>({x:+(50+100*p.r*Math.cos(p.a)).toFixed(3),y:+((cy-p.r*Math.sin(p.a))/H*100).toFixed(3)}));
}

/** Families by size; inside each, categories by size; seats filled in that order, left to right. */
function build(rows){
  const by={};
  rows.filter(r=>r.s!=='bajas').forEach(r=>{const c=CAT[r.t]||CAT[FALLBACK];(by[c.n]=by[c.n]||[]).push({...r,cat:c.n,fam:c.f})});
  FS=[...FORDER].map(f=>{
    const cats=CATS.filter(c=>c[3]===f&&by[c[0]]).map(c=>({n:c[0],t:by[c[0]].length})).sort((a,b)=>b.t-a.t||CAT[a.n].i-CAT[b.n].i);
    return {f,n:FAM[f],t:cats.reduce((a,c)=>a+c.t,0),cats};
  }).filter(f=>f.t).sort((a,b)=>b.t-a.t||FORDER.indexOf(a.f)-FORDER.indexOf(b.f));
  const list=FS.flatMap(f=>f.cats.flatMap(c=>by[c.n]));
  const pts=layout(list.length);
  M=list.map((m,i)=>({...m,...pts[i]}));
}

const ballot=m=>V&&V.ballots?V.ballots[m.h.toLowerCase()]||'':'';
const hasVoted=m=>!!(V&&V.voted_seats&&V.voted_seats.includes(m.h.toLowerCase()));
const isOpen=()=>V&&V.vote.status==='open';

function avatarImg(m){const v=AV[m.h.toLowerCase()];return v?`<img src="avatar.php?h=${encodeURIComponent(m.h)}&amp;v=${encodeURIComponent(v)}" alt="" loading="lazy" decoding="async" onerror="this.remove()">`:''}

const FCOL={m:'#8b5cf6',d:'#3b82f6',l:'#14b8a6',c:'#f59e0b',n:'#94a3b8'};
const boardOpen=()=>{try{return localStorage.getItem('vxp_bloques')!=='0'}catch(e){return true}};
function drawBoard(){
  if(V){drawVoteBoard();return}
  const open=boardOpen();
  $('sb').closest('.sb').classList.toggle('shut',!open);
  const head=`<div class="sbh"><h2>Bancas por bloque</h2>${open?'':FS.map(f=>`<button type="button" class="fs" data-f="${f.f}" aria-pressed="false"><i style="background:${FCOL[f.f]}"></i><b>${f.t}</b>${esc(f.n)}</button>`).join('')}<button type="button" class="sbt" data-sbt aria-expanded="${open}">${open?'Ocultar ▴':'Mostrar ▾'}</button></div>`;
  if(!open){$('sb').innerHTML=head;return}
  $('sb').innerHTML=head+FS.map(f=>`<div class="fam" style="flex:${f.cats.length>4?2:1} 1 ${f.cats.length>4?'412px':'160px'}">
<button type="button" data-f="${f.f}" aria-pressed="false"><b class="tt">${f.t}</b><span>${esc(f.n)}</span></button>
<div class="cats">${f.cats.map(c=>`<button type="button" class="cat" data-c="${esc(c.n)}" aria-pressed="false"><i style="background:${colOf(c.n)}"></i><span>${esc(c.n)}</span><b>${c.t}</b></button>`).join('')}</div></div>`).join('');
}

function drawVoteBoard(){
  const v=V.vote, n=M.length;
  const head=`<div class="vs"><h2 class="tt">${esc(v.title)}</h2><p>Se aprueba con más de la mitad de los votos emitidos (las abstenciones no cuentan). Abrió @${esc(v.created_by)} el ${when(v.created_at)}.</p></div>`;
  let tiles;
  if(isOpen()){
    tiles=`<div class="tl box"><b class="tt">${V.voted}</b><span>de ${n} votaron</span></div>`;
  }else{
    const t=V.totals, r=t.result==='none'?['none','Sin votos']:[t.result,t.result==='a'?'Afirmativo':'Negativo'];
    const tl=(k,num,lab)=>`<button type="button" class="tl ${k}" data-vf="${k}" aria-pressed="false"><b class="tt">${num}</b><span>${lab}</span></button>`;
    tiles=`<span class="res tt ${r[0]}">${r[1]}</span>${tl('a',t.a,'Afirmativos')}${tl('n',t.n,'Negativos')}${tl('b',t.b,'Abstenciones')}
<div class="tl box on"><b class="tt">${t.voted}</b><span>Votaron</span></div><button type="button" class="tl box off" data-vf="-" aria-pressed="false"><b class="tt">${t.absent}</b><span>No votaron</span></button>`;
  }
  $('sb').innerHTML=head+`<div class="tls">${tiles}</div>`;
}

function seatStyle(m){
  if(!V)return{c:colOf(m.cat),nv:false};
  if(isOpen())return{c:hasVoted(m)?(isDark()?'#f1f5f9':'#0f1419'):(isDark()?'#4a5d70':'#c3ccd5'),nv:false};
  const b=ballot(m);return b?{c:vcol(b),nv:false}:{c:'transparent',nv:true};
}

function drawSeats(){
  $('hemi').innerHTML=M.map((m,i)=>{const s=seatStyle(m),b=ballot(m);
    const lab=`@${esc(m.h)}, ${esc(m.cat)}${V?', '+(isOpen()?(hasVoted(m)?'ya votó':'todavía no votó'):(b?VK[b][0]:'no votó')):''}`;
    return `<button type="button" class="seat${m.h.toLowerCase()===ME?' me':''}${s.nv?' nv':''}${isOpen()&&hasVoted(m)?' vd':''}" data-i="${i}" style="left:${m.x}%;top:${m.y}%;width:${S}%;--c:${s.c};--d:-${(i*0.37%2.6).toFixed(2)}s" aria-pressed="false" aria-label="${lab}" title="${lab}">${st.big?avatarImg(m):''}</button>`}).join('')
    +`<div class="center"><b class="tt">${V&&isOpen()?V.voted:M.length}</b><span>${V&&isOpen()?'de '+M.length+' votaron':'bancas'}</span></div>`;
  seatEls=[...$('hemi').querySelectorAll('.seat')];
  paint();
}

const shown=m=>(!st.cat||m.cat===st.cat)&&(!st.fam||m.fam===st.fam)&&(!st.vf||(st.vf==='-'?!ballot(m):ballot(m)===st.vf));

function paint(){
  seatEls.forEach((el,i)=>{el.classList.toggle('dim',!shown(M[i]));el.setAttribute('aria-pressed',i===st.sel)});
  $('sb').querySelectorAll('[data-c]').forEach(b=>b.setAttribute('aria-pressed',b.dataset.c===st.cat));
  $('sb').querySelectorAll('[data-f]').forEach(b=>b.setAttribute('aria-pressed',b.dataset.f===st.fam));
  $('sb').querySelectorAll('[data-vf]').forEach(b=>b.setAttribute('aria-pressed',b.dataset.vf===st.vf));
  card();
}

function card(){
  const m=M[st.sel];
  if(!m){$('card').innerHTML='';side();return}
  const sec=m.s==='nuevos'?'Nuevo ingreso':'En la lista', col=colOf(m.cat), b=ballot(m);
  const vrow=V&&isOpen()?`<div class="vrow">Voto<b>${hasVoted(m)?'Ya votó':'Todavía no votó'}</b></div>`:V?`<div class="vrow">Voto<b>${b?`<i style="background:${vcol(b)}"></i>${VK[b][0]}`:'No votó'}</b></div>`:'';
  $('card').innerHTML=`<div class="fh"><span class="fav" style="background:${col};color:${light(col)?'#0f1419':'#fff'}" aria-hidden="true">${esc(m.h.charAt(0))}${avatarImg(m)}</span>
<div class="ft"><a href="${esc(m.u)}" target="_blank" rel="noopener">@${esc(m.h)}</a><small>${esc(m.n)}</small></div><button type="button" class="x" data-close aria-label="Cerrar ficha" title="Cerrar (Esc)">✕</button></div>
<div class="fc"><i style="background:${col}"></i><span>${esc(m.cat)}${m.cat!==m.t?` <small style="font-weight:400;color:#5b6670">(en la planilla: ${esc(m.t)||'vacío'})</small>`:''}</span>
<div class="nav"><button type="button" data-go="-1" aria-label="Banca anterior">‹</button><button type="button" data-go="1" aria-label="Banca siguiente">›</button></div></div>
${vrow}
<dl><div><dt>Ámbito</dt><dd>${m.a&&m.a!=='—'?esc(m.a):'—'}</dd></div><div><dt>Fiabilidad</dt><dd>${esc(m.f)||'—'}</dd></div><div><dt>Sección</dt><dd>${sec}</dd></div></dl>
<p>${esc(m.d)||'Sin análisis.'}</p>${m.b?`<p class="base">${esc(m.b)}</p>`:''}
<a class="xbtn" href="${esc(m.u)}" target="_blank" rel="noopener">Ver perfil en X</a>`;
  side();
}

/** "Tu voto" while open, and the admin / moderator buttons. */
function voteBox(){
  if(!V){$('vbox').hidden=true;side();return}
  let h='';
  if(isOpen()){
    if(V.can_vote){
      h+=`<h3 class="tt">Tu voto</h3><div class="vb">${['a','n','b'].map(k=>`<button type="button" class="${k}" data-v="${k}" aria-pressed="${V.mine===k}">${VK[k][0]}</button>`).join('')}</div>
<p class="small">${V.mine?`Votaste <b>${VK[V.mine][0]}</b>. Tu banca ya figura como votada; qué votaste se ve recién al cerrar. Podés cambiarlo hasta entonces.`:'Todavía no votaste.'}</p>`;
    }else{
      h+=`<h3 class="tt">Tu voto</h3><p class="small">${V.has_seat?'Tu banca ya votó desde otra cuenta de X.':'No tenés banca en esta votación: solo votan los miembros de la lista del día en que se abrió.'}</p>`;
    }
  }
  if(V.manage||V.can_delete){
    h+=`<div class="mg">${V.manage&&isOpen()?'<button type="button" class="pill" data-act="close">Cerrar votación</button>':''}${V.can_delete?'<button type="button" class="pill danger" data-act="delete">Borrar votación</button>':''}</div>`;
  }
  h+='<p class="err" id="verr" role="alert"></p>';
  $('vbox').innerHTML=h;$('vbox').hidden=!h.replace('<p class="err" id="verr" role="alert"></p>','');side();
}

function post(body){
  const f=new FormData();Object.entries({...body,csrf:CSRF}).forEach(([k,v])=>f.append(k,v));
  return fetch('votos.php',{method:'POST',body:f,credentials:'same-origin'}).then(r=>r.json().then(j=>{if(!r.ok)throw new Error(j.error||'Error '+r.status);return j}));
}

/** Previous / next seat among the ones the current filter shows. */
function step(d){
  const ix=M.map((m,i)=>i).filter(i=>shown(M[i]));
  if(!ix.length)return;
  const p=ix.indexOf(st.sel);
  st.sel=p<0?ix[0]:ix[(p+d+ix.length)%ix.length];
  paint();
}

$('hemi').addEventListener('click',e=>{const b=e.target.closest('.seat');if(!b)return;st.sel=+b.dataset.i;paint();$('card').scrollIntoView({block:'nearest'})});

/** Side column only when it has something (the card, or "Tu voto" / admin buttons); otherwise the chamber takes the width. */
function side(){
  const c=$('card').innerHTML==='';$('card').hidden=c;
  const none=c&&$('vbox').hidden;$('side').hidden=none;$('main').classList.toggle('solo',none);
}
/** Close the card: ✕, Esc, or a tap on an empty part of the chamber area. Focus goes back to the seat it showed. */
function closeCard(){
  if(st.sel<0)return;
  const el=seatEls[st.sel];st.sel=-1;paint();
  if(el&&document.activeElement&&(document.activeElement===document.body||!document.activeElement.isConnected||$('card').contains(document.activeElement)))el.focus({preventScroll:true});
}
$('card').addEventListener('click',e=>{if(e.target.closest('[data-close]'))closeCard()});
$('main').addEventListener('click',e=>{if(!e.target.closest('.seat,.side,a,button,input,summary'))closeCard()});
document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!e.target.closest('input,textarea')&&st.sel>=0)closeCard()});
$('card').addEventListener('click',e=>{const b=e.target.closest('[data-go]');if(b)step(+b.dataset.go)});
$('sb').addEventListener('click',e=>{
  const t=e.target.closest('[data-sbt]');
  if(t){try{localStorage.setItem('vxp_bloques',boardOpen()?'0':'1')}catch(x){}st.cat='';if(M[st.sel]&&!shown(M[st.sel]))st.sel=-1;drawBoard();paint();$('sb').querySelector('[data-sbt]').focus();return}
  const c=e.target.closest('[data-c]'),f=e.target.closest('[data-f]'),v=e.target.closest('[data-vf]');
  if(c){st.cat=st.cat===c.dataset.c?'':c.dataset.c;st.fam=''}
  else if(f){st.fam=st.fam===f.dataset.f?'':f.dataset.f;st.cat=''}
  else if(v){st.vf=st.vf===v.dataset.vf?'':v.dataset.vf}
  else return;
  if(M[st.sel]&&!shown(M[st.sel]))st.sel=-1;
  paint();
});
$('vbox').addEventListener('click',e=>{
  const b=e.target.closest('[data-v],[data-act]');if(!b)return;
  const err=m=>{const x=$('verr');if(x)x.textContent=m};
  if(b.dataset.v){
    $('vbox').querySelectorAll('[data-v]').forEach(x=>x.disabled=true);
    post({action:'vote',id:VID,v:b.dataset.v}).then(j=>{apply(j)}).catch(x=>{voteBox();err(x.message)});
  }else if(b.dataset.act==='close'){
    if(!confirm('¿Cerrar la votación? Ya nadie va a poder votar y se va a mostrar el voto de cada banca.'))return;
    post({action:'close',id:VID}).then(()=>location.reload()).catch(x=>err(x.message));
  }else if(b.dataset.act==='delete'){
    if(!confirm('¿Borrar esta votación y todos sus votos? No se puede deshacer.'))return;
    post({action:'delete',id:VID}).then(()=>location.href='parlamento.php').catch(x=>err(x.message));
  }
});
<?php if ($manage): ?>
$('nvd').addEventListener('toggle',e=>{$('newv').hidden=!e.target.open;if(e.target.open)$('nt').focus()});
const cancelNew=()=>{$('nvd').open=false;$('newv').hidden=true;$('nt').value='';$('nerr').textContent='';$('nvd').querySelector('summary').focus()};
$('ncancel').addEventListener('click',cancelNew);
$('nt').addEventListener('keydown',e=>{if(e.key==='Escape')cancelNew()});
$('nf').addEventListener('submit',e=>{
  e.preventDefault();const btn=e.target.querySelector('button');btn.disabled=true;$('nerr').textContent='';
  post({action:'create',title:$('nt').value}).then(j=>location.href='parlamento.php?v='+encodeURIComponent(j.id)).catch(x=>{btn.disabled=false;$('nerr').textContent=x.message});
});
<?php endif; ?>

// Theme changes (switch or browser): repaint the seat and scoreboard colors.
const retheme=()=>{if(M.length){drawBoard();drawSeats()}};
new MutationObserver(retheme).observe(document.documentElement,{attributes:true,attributeFilter:['data-theme']});
matchMedia('(prefers-color-scheme: dark)').addEventListener('change',retheme);
// Photos only where a seat is big enough to show them (about 22 px); smaller screens get plain colored seats.
const ro=new ResizeObserver(()=>{const big=$('hemi').clientWidth*S/100>=22;if(big!==st.big){st.big=big;if(M.length)drawSeats()}});

function fecha(tab){const[y,m,d]=String(tab).split('-').map(Number);return y&&m&&d?new Date(y,m-1,d).toLocaleDateString('es-AR',{day:'numeric',month:'long',year:'numeric'}):tab}

/** New state of a votación from votos.php (first load, after voting, and every 30 s while open). */
function apply(j){
  const wasOpen=V?isOpen():null;
  V=j;AV=j.av||{};
  if(wasOpen===true&&!isOpen()){location.reload();return}
  drawBoard();voteBox();
  if(isOpen()){const c=$('hemi').querySelector('.center b');if(c)c.textContent=V.voted;recolor()}
}

/** Seat colors and labels in place (keeps the photos and the focus), e.g. after a vote or the 30-second refresh. */
function recolor(){
  seatEls.forEach((el,i)=>{const m=M[i],s=seatStyle(m);el.style.setProperty('--c',s.c);el.classList.toggle('nv',s.nv);el.classList.toggle('vd',isOpen()&&hasVoted(m));
    const lab=`@${m.h}, ${m.cat}, ${hasVoted(m)?'ya votó':'todavía no votó'}`;el.setAttribute('aria-label',lab);el.title=lab});
  card();
}

function start(rows){
  build(rows);
  st.sel=-1;
  st.big=$('hemi').clientWidth*S/100>=22;
  drawBoard();drawSeats();voteBox();ro.observe($('hemi'));
}

if(VID){
  fetch('votos.php?id='+encodeURIComponent(VID),{cache:'no-store',credentials:'same-origin'}).then(r=>{if(r.status===401){location.reload();throw 0}return r.json()}).then(j=>{
    if(j.error){$('note').textContent=j.error;return}
    V=j;AV=j.av||{};start(j.seats||[]);
    $('when').textContent=isOpen()?'Abierta desde el '+when(j.vote.created_at):'Cerrada el '+when(j.vote.closed_at)+(j.vote.closed_by?' por @'+j.vote.closed_by:'');
    $('note').textContent=isOpen()
      ?'Bancas en gris: falta votar. Bancas resaltadas: ya votaron. Qué votó cada una se ve al cerrar. Se actualiza sola cada 30 segundos.'
      :'Tocá Afirmativos, Negativos, Abstenciones o No votaron para resaltar esas bancas. Aro celeste: tu banca.';
    if(isOpen())setInterval(()=>{if(document.hidden)return;fetch('votos.php?id='+encodeURIComponent(VID),{cache:'no-store',credentials:'same-origin'}).then(r=>r.ok?r.json():null).then(x=>{if(x&&!x.error)apply(x)}).catch(()=>{})},30000);
  }).catch(e=>{if(e!==0)$('note').textContent='No se pudo cargar la votación.'});
}else{
  fetch('data.php',{cache:'no-store',credentials:'same-origin'}).then(r=>{if(r.status===401){location.reload();throw 0}return r.json()}).then(j=>{
    if(j.error){$('note').textContent='No se pudo cargar la lista: '+j.error;return}
    AV=j.av||{};start(j.rows||[]);
    $('when').textContent='Lista del '+fecha(j.tab||'');
    $('note').textContent=(st.sel>=0?'Aro celeste: tu banca. ':'Tu cuenta no tiene banca en la lista de esta semana. ')+'Tocá un bloque o una categoría para resaltar sus bancas.'+(j.stale?' No se pudo actualizar la planilla ('+j.stale+'); se muestra la última copia.':'');
    if(!M.length)$('note').textContent='La lista no tiene miembros activos.';
  }).catch(e=>{if(e!==0)$('note').textContent='No se pudo cargar la lista.'});
}
}
</script>
</body>
</html>
