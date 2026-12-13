/*
 * INDEGA nativo · script del DOCUMENTO de reporte (port literal del JS de reporte-html.ts).
 * No corre en el panel: panel-reportes.js lo inserta en el HTML autocontenido (vista previa, descarga y
 * PDF). Lee el modelo de <script id="datos" type="application/json"> (forma de ModeloReporte:
 * secciones[{id,titulo,sub,conclusion,bloques[]}]) y pinta portada, veredicto, índice, gráficas SVG,
 * tablas con búsqueda/orden/CSV (; + BOM + \r\n), plan con casillas, notas, presentación y tema.
 * No debe contener la secuencia de cierre de etiqueta script: se incrusta tal cual en el HTML.
 */
(function(){
var M=JSON.parse(document.getElementById('datos').textContent);
var NUM=function(v,d){if(v===null||v===undefined||isNaN(v))return '—';return Number(v).toLocaleString('es-CO',{minimumFractionDigits:d||0,maximumFractionDigits:d||0});};
var E=function(s){return String(s==null?'':s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');};
var MD=function(s){return E(s).replace(/\*\*(.+?)\*\*/g,'<b>$1</b>');};
var TONO={bien:{c:'var(--ok)',bg:'var(--okbg)',i:'✓',t:'Acierto'},atencion:{c:'var(--warn)',bg:'var(--warnbg)',i:'!',t:'Alerta'},riesgo:{c:'var(--bad)',bg:'var(--badbg)',i:'▲',t:'Riesgo'},info:{c:'var(--info)',bg:'var(--infobg)',i:'i',t:'Dato'}};
var FCOL=['#2a78d6','#1baf7a','#eb6834','#4a3aa7'];
var DIAS=['Lun','Mar','Mié','Jue','Vie','Sáb','Dom'];
var KEY='rep:'+M.tipo+':'+M.titulo+':'+M.periodo;
var LS={get:function(k){try{return localStorage.getItem(k);}catch(e){return null;}},set:function(k,v){try{localStorage.setItem(k,v);}catch(e){}}};
var ICO={
 share:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/></svg>',
 play:'<svg viewBox="0 0 24 24" fill="currentColor"><path d="M7 4.5v15a1 1 0 0 0 1.5.86l12-7.5a1 1 0 0 0 0-1.72l-12-7.5A1 1 0 0 0 7 4.5z"/></svg>',
 moon:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>',
 pdf:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M6 14h12v7H6z"/></svg>',
 copy:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v1"/></svg>',
 wa:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21l1.7-5A8.5 8.5 0 1 1 8 19.4z"/><path d="M9 10c.5 2 2.5 4 5 5l1.2-1.2 2 1-.4 1.7c-4 .5-8.5-4-8-8l1.7-.4 1 2z"/></svg>',
 mail:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>',
 csv:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m0 0 4-4m-4 4-4-4M4 17v3h16v-3"/></svg>',
 up:'<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 15 6-6 6 6"/></svg>'
};
var app=document.getElementById('app');
var tip=document.createElement('div');tip.className='tip';document.body.appendChild(tip);
function showTip(e,html){tip.innerHTML=html;tip.classList.add('on');var x=e.clientX+16,y=e.clientY+16;var r=tip.getBoundingClientRect();if(x+r.width>innerWidth-8)x=e.clientX-r.width-16;if(y+r.height>innerHeight-8)y=e.clientY-r.height-16;tip.style.left=x+'px';tip.style.top=y+'px';}
function hideTip(){tip.classList.remove('on');}
function bindTips(root){root.querySelectorAll('[data-tip]').forEach(function(r){r.addEventListener('mousemove',function(e){showTip(e,r.dataset.tip);});r.addEventListener('mouseleave',hideTip);});}
var toastEl=document.createElement('div');toastEl.className='toast';document.body.appendChild(toastEl);var tt;
function toast(m){toastEl.textContent=m;toastEl.classList.add('on');clearTimeout(tt);tt=setTimeout(function(){toastEl.classList.remove('on');},2400);}
function iniciales(n){return String(n||'?').split(/\s+/).filter(Boolean).slice(0,2).map(function(x){return x[0];}).join('').toUpperCase();}
function chipDelta(d,inv){if(!d||d.dif===null||d.dif===undefined)return '';if(d.dif===0)return '<span class="chip n">= igual</span>';var c=d.bueno===null?'n':d.bueno?'g':'r';return '<span class="chip '+c+'" title="Frente al período anterior">'+(d.dif>0?'▲ ':'▼ ')+(d.pct!==null&&d.pct!==undefined?NUM(Math.abs(d.pct),Math.abs(d.pct)<10?1:0)+'%':NUM(Math.abs(d.dif),1)+(d.u||''))+'</span>';}
function ring(pct,size,sw,col,track,cls){var r=(size-sw)/2,c=2*Math.PI*r;return '<svg viewBox="0 0 '+size+' '+size+'"><circle cx="'+size/2+'" cy="'+size/2+'" r="'+r+'" fill="none" stroke="'+track+'" stroke-width="'+sw+'"/><circle class="'+(cls||'rg')+'" cx="'+size/2+'" cy="'+size/2+'" r="'+r+'" fill="none" stroke="'+col+'" stroke-width="'+sw+'" stroke-linecap="round" stroke-dasharray="'+c+'" stroke-dashoffset="'+c+'" data-off="'+(c*(1-Math.max(0,Math.min(100,pct))/100))+'" transform="rotate(-90 '+size/2+' '+size/2+')" style="transition:stroke-dashoffset 1.6s cubic-bezier(.22,1,.36,1)"/></svg>';}
function spark(vals,col){if(!vals||vals.length<2)return '';var W=200,H=34,mx=Math.max.apply(null,vals.concat([1])),mn=Math.min.apply(null,vals.concat([0])),rg=mx-mn||1;var pts=vals.map(function(v,i){return [(i/(vals.length-1)*W).toFixed(1),(H-3-(v-mn)/rg*(H-8)).toFixed(1)];});var d='M'+pts.map(function(p){return p.join(' ');}).join(' L');var gid='s'+Math.random().toString(36).slice(2,7);var last=pts[pts.length-1];return '<svg class="sp" viewBox="0 0 '+W+' '+H+'" preserveAspectRatio="none"><defs><linearGradient id="'+gid+'" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="'+col+'" stop-opacity=".22"/><stop offset="1" stop-color="'+col+'" stop-opacity="0"/></linearGradient></defs><path d="'+d+' L'+W+' '+H+' L0 '+H+' Z" fill="url(#'+gid+')"/><path d="'+d+'" fill="none" stroke="'+col+'" stroke-width="1.8" vector-effect="non-scaling-stroke" stroke-linejoin="round"/><circle cx="'+last[0]+'" cy="'+last[1]+'" r="2.6" fill="'+col+'"/></svg>';}

// ── Portada ──
var TIPO=M.etiqueta||{ejecutivo:'Reporte ejecutivo',armador:'Reporte individual',familia:'Reporte de familia',incidencias:'Incidencias y despacho'}[M.tipo]||'Reporte';
function estCol(p){return p>=85?['var(--ok)','var(--okbg)']:p>=70?['var(--accent)','color-mix(in srgb,var(--accent) 10%,var(--panel))']:p>=55?['var(--warn)','var(--warnbg)']:['var(--bad)','var(--badbg)'];}
function portadaHTML(){var es=M.estrella,pct=es.pct==null?null:Math.max(0,Math.min(100,es.pct)),sc=estCol(pct==null?70:pct),num=String(es.valor),isPct=num.indexOf('%')>=0;
 var escala=M.tipo==='ejecutivo'||M.tipo==='armador';
 return '<header class="cover" id="portada"><div class="in">'+
 '<div class="cv-top"><div class="brand">'+(M.logo?'<img src="'+E(M.logo)+'" alt="">':'')+'<span>'+E(M.empresa)+'</span>'+(M.demo?'<span class="demo">DEMO</span>':'')+'</div><span class="conf">Documento interno · Gerencia y comité</span></div>'+
 '<div class="cv-main"><div>'+
 '<span class="eyebrow">'+E(TIPO)+'</span>'+
 '<h1>'+E(M.titulo.indexOf('·')>=0?M.titulo.split('·').slice(1).join('·').trim():M.titulo)+'</h1><div class="sub">'+E(M.subtitulo)+'</div>'+
 '<div class="tit">'+E(M.titular)+'</div>'+
 ((M.portada||[]).length?'<div class="cstats">'+M.portada.map(function(s){return '<div><div class="l">'+E(s.label)+'</div><div class="v num" data-count="'+(s.valor==null?'':s.valor)+'" data-dec="'+(s.dec||0)+'" data-pre="'+E(s.pre||'')+'" data-suf="'+E(s.suf||'')+'">'+(s.valor==null?'—':E(s.pre||'')+NUM(s.valor,s.dec)+E(s.suf||''))+'</div>'+chipDelta(s.delta)+'</div>';}).join('')+'</div>':'')+
 '</div><div class="ixc" style="--sc:'+sc[0]+';--sbg:'+sc[1]+'"><div class="l">'+E(es.label)+'</div><div class="row"><span class="v num" data-count="'+E(num.replace('%',''))+'" data-suf="'+(isPct?'%':'')+'" data-dec="'+(num.indexOf('.')>=0?1:0)+'">'+E(num)+'</span>'+(escala?'<span class="of">/100</span>':'')+(es.estado?'<span class="st">'+E(es.estado)+'</span>':'')+'</div>'+
 (escala&&pct!=null?'<div class="scale"><div class="sg"><i style="width:55%;background:color-mix(in srgb,var(--bad) 30%,var(--line))"></i><i style="width:15%;background:color-mix(in srgb,var(--warn) 35%,var(--line))"></i><i style="width:15%;background:color-mix(in srgb,var(--accent) 35%,var(--line))"></i><i style="width:15%;background:color-mix(in srgb,var(--ok) 40%,var(--line))"></i></div><span class="mk" style="left:'+pct+'%"></span><div class="lb"><span style="width:55%">Crítico</span><span style="width:15%">Atención</span><span style="width:15%">Bueno</span><span style="width:15%">Excelente</span></div></div>':'')+
 '<div class="d">'+E(es.detalle)+'</div></div></div>'+
 '<dl class="cv-meta"><div><dt>Período</dt><dd>'+E(M.periodo)+'</dd></div><div><dt>Comparado con</dt><dd>'+E(String(M.comparadoCon).replace(/^Comparado con /,''))+'</dd></div><div><dt>Preparado para</dt><dd>Gerencia y comité de operación</dd></div><div><dt>Generado</dt><dd>'+E(M.generado)+'</dd></div></dl>'+
 '</div></header>';}

function verdCnt(){var hb=null;M.secciones.some(function(s){return s.bloques.some(function(b){if(b.t==='hallazgos'){hb=b;return true;}return false;});});if(!hb)return '';var c={riesgo:0,atencion:0,bien:0};hb.items.forEach(function(h){if(c[h.tono]!==undefined)c[h.tono]++;});var lb={riesgo:['riesgo','riesgos'],atencion:['alerta','alertas'],bien:['acierto','aciertos']};return '<div class="tcnt">'+['riesgo','atencion','bien'].filter(function(k){return c[k];}).map(function(k){return '<span><i style="background:'+TONO[k].c+'"></i>'+c[k]+' '+lb[k][c[k]>1?1:0]+'</span>';}).join('')+'</div>';}
function veredictoHTML(){var v=M.veredicto||{tono:'info',titulo:'',texto:''},t=TONO[v.tono]||TONO.info;
 return '<div class="verd" id="veredicto" style="--tc:'+t.c+';--tbg:'+t.bg+'"><div class="box"><div class="v1"><div class="k"><i>'+t.i+'</i>Veredicto del período</div><h2>'+E(v.titulo)+'</h2><p>'+E(v.texto)+'</p>'+verdCnt()+'<div class="mini"><div class="rgw">'+ring(M.estrella.pct==null?0:M.estrella.pct,64,7,t.c,'var(--line)')+'<b class="num">'+E(M.estrella.valor)+'</b></div><div><b style="font-size:13.5px">'+E(M.estrella.label)+(M.estrella.estado?' · '+E(M.estrella.estado):'')+'</b><small>'+E(M.estrella.detalle)+'</small></div></div></div>'+
 '<div class="v2"><div class="hd">Las '+(M.claves||[]).length+' ideas clave</div>'+(M.claves||[]).map(function(c,i){var ct=TONO[c.tono]||TONO.info;return '<div class="clave" style="--tc:'+ct.c+'"><span class="n">'+String(i+1).padStart(2,'0')+'</span><div><div class="tt">'+E(c.titulo)+'</div><div class="dt">'+E(c.detalle)+'</div></div></div>';}).join('')+'</div></div></div>';}

var bar='<div class="prog" id="prog"></div><div class="bar" id="bar"><div class="t"><span class="lg">I</span><span>'+E(M.titulo)+' <small>· '+E(M.periodo)+'</small></span></div>'+
 '<div class="menu" id="mShare"><button class="b" id="bShare" title="Compartir el resumen">'+ICO.share+'<span class="lb">Compartir</span></button><div class="dd">'+
 '<button id="sCopy">'+ICO.copy+'<span>Copiar resumen<small>Texto listo para pegar</small></span></button>'+
 '<button id="sWa">'+ICO.wa+'<span>Enviar por WhatsApp<small>Abre WhatsApp con el resumen</small></span></button>'+
 '<button id="sMail">'+ICO.mail+'<span>Enviar por correo<small>Abre tu correo con el resumen</small></span></button></div></div>'+
 '<button class="b" id="bPres" title="Modo presentación (P)">'+ICO.play+'<span class="lb">Presentar</span></button>'+
 '<button class="b" id="bTema" title="Tema claro/oscuro (T)">'+ICO.moon+'</button>'+
 '<button class="b p" id="bPrint" title="Guardar como PDF">'+ICO.pdf+'<span class="lb">PDF</span></button></div>';

var nav='<nav class="idx"><div class="hd">Contenido</div><a href="#veredicto" data-id="veredicto"><i>00</i>Veredicto</a>'+M.secciones.map(function(s,i){return '<a href="#'+s.id+'" data-id="'+s.id+'"><i>'+String(i+1).padStart(2,'0')+'</i>'+E(s.titulo)+'</a>';}).join('')+'<a href="#notas" data-id="notas"><i>✎</i>Notas</a>'+
 '<div class="acts"><span><kbd>P</kbd> presentar</span><span><kbd>T</kbd> tema</span><span><kbd>?</kbd> atajos</span></div></nav>';

var uid=0;
function head(b,tools){return (b.titulo||tools)?'<div class="ch"><div>'+(b.titulo?'<h3>'+E(b.titulo)+'</h3>':'')+(b.sub?'<div class="cs">'+E(b.sub)+'</div>':'')+'</div>'+(tools?'<div class="tools">'+tools+'</div>':'')+'</div>':'';}
function card(b,inner,tools){return '<div class="card rv'+(b.span===2?' s2':'')+'">'+head(b,tools)+inner+'</div>';}
function seccion(s,i){
  return '<section class="s" id="'+s.id+'"><div class="sh rv"><div class="ey"><b>'+String(i+1).padStart(2,'0')+'</b>'+E(s.titulo)+'</div><h2>'+E(s.conclusion||s.titulo)+'</h2>'+(s.sub?'<div class="ss">'+E(s.sub)+'</div>':'')+'</div><div class="grid">'+s.bloques.map(bloque).join('')+'</div></section>';
}
function bloque(b){
  var id='b'+(uid++);
  switch(b.t){
  case 'kpis': return '<div class="kpis rv n'+b.items.length+'">'+b.items.map(function(k,ki){var col=k.delta&&k.delta.bueno===false?'var(--bad)':'var(--accent)';return '<div class="kpi"><div class="l"><span>'+E(k.label)+'</span>'+chipDelta(k.delta)+'</div><div class="v num" data-count="'+(k.valor==null?'':k.valor)+'" data-dec="'+(k.dec||0)+'" data-pre="'+E(k.pre||'')+'" data-suf="'+E(k.suf||'')+'">'+(k.valor==null?'—':E(k.pre||'')+NUM(k.valor,k.dec)+E(k.suf||''))+'</div>'+(k.hint?'<div class="h">'+E(k.hint)+'</div>':'')+(k.meta?'<div class="mt"><div class="tr"><span data-w="'+k.meta.pct+'" style="background:'+(k.meta.pct>=85?'var(--ok)':k.meta.pct>=60?'var(--accent)':'var(--warn)')+'"></span></div><div class="lb"><span>'+E(k.meta.label)+'</span><b>'+k.meta.pct+'%</b></div></div>':spark(k.spark,col))+'</div>';}).join('')+'</div>';
  case 'texto': return card(b,'<div class="txt">'+b.parrafos.map(function(p){return '<p>'+MD(p)+'</p>';}).join('')+'</div>');
  case 'hallazgos':
    var cnt={riesgo:0,atencion:0,bien:0,info:0};b.items.forEach(function(h){cnt[h.tono]=(cnt[h.tono]||0)+1;});
    var fl='<div class="fl" data-fl="'+id+'"><button class="tb on" data-f="*">Todos · '+b.items.length+'</button>'+['riesgo','atencion','bien','info'].filter(function(t){return cnt[t];}).map(function(t){return '<button class="tb" data-f="'+t+'">'+TONO[t].t+(cnt[t]>1?(t==='atencion'?'s':'s'):'')+' · '+cnt[t]+'</button>';}).join('')+'</div>';
    var ord={riesgo:0,atencion:1,bien:2,info:3};
    return card(b,b.items.length?fl+'<div class="hz" id="'+id+'">'+b.items.slice().sort(function(x,y){return ord[x.tono]-ord[y.tono];}).map(function(h){var t=TONO[h.tono]||TONO.info;return '<div class="hzi" data-t="'+h.tono+'" style="border-left:3px solid '+t.c+'"><span class="ic" style="background:'+t.c+'">'+t.i+'</span><div><div class="tg" style="color:'+t.c+'">'+t.t+'</div><div class="tt">'+E(h.titulo)+'</div><div class="dt">'+E(h.detalle)+'</div>'+(h.accion?'<div class="ac">→ '+E(h.accion)+'</div>':'')+'</div></div>';}).join('')+'</div>':'<div class="cs0">Sin hallazgos en el período.</div>');
  case 'factores':
    var gan=0;b.items.forEach(function(f){gan+=f.valor*f.peso/100;});
    return card(b,'<div class="fac"><div class="tot">'+ring(b.total,220,16,'var(--accent)','var(--line)')+'<div><div class="v num" data-count="'+b.total+'">'+b.total+'</div><div class="l">de 100 puntos</div></div></div><div>'+
      '<div style="font-size:12.5px;color:var(--mut);font-weight:600">Cómo se forman los '+b.total+' puntos</div><div class="stack">'+b.items.map(function(f,i){var pts=f.valor*f.peso/100;return '<span data-w="'+pts+'" style="background:'+FCOL[i]+'" data-tip="'+E('<div class=&quot;tl&quot;>'+E(f.label)+'</div><b>'+NUM(pts,1)+' pts</b> de '+f.peso)+'"></span>';}).join('')+'</div><div class="stk-l"><span>0</span><span>'+NUM(100-gan,0)+' pts por ganar</span><span>100</span></div>'+
      b.items.map(function(f,i){var pts=f.valor*f.peso/100;return '<div class="frow"><div class="nm"><i style="background:'+FCOL[i]+'"></i><div>'+E(f.label)+'<small>peso '+f.peso+' %</small></div></div><div><div class="tr"><span data-w="'+f.valor+'" style="background:'+FCOL[i]+'"></span></div><div class="ds">'+E(f.detalle)+'</div></div><div class="pt"><b class="num">'+f.valor+'</b>/100<div>'+NUM(pts,1)+' de '+f.peso+' pts</div></div></div>';}).join('')+'</div></div>');
  case 'podio':
    if(!b.items.length)return card(b,'<div class="cs0">Sin armadores con actividad.</div>');
    var ordP=b.items.length>=3?[1,0,2]:b.items.length===2?[1,0]:[0],alt={0:170,1:130,2:105},med={0:'#E2B33C',1:'#9AA6B8',2:'#C07A45'};
    return card(b,'<div class="podio" style="grid-template-columns:repeat('+ordP.length+',minmax(0,1fr))">'+ordP.map(function(ix){var p=b.items[ix];return '<div class="pd" style="--mc:'+med[ix]+'"><div class="av" style="background:'+E(p.color)+'">'+E(iniciales(p.nombre))+'<b>'+(ix+1)+'</b></div><div class="nm">'+E(p.nombre)+'</div><div class="dt">'+E(p.detalle)+'</div><div class="col" data-h="'+alt[ix]+'"><span class="sc num" data-count="'+p.valor+'">'+p.valor+'</span><small>score</small></div></div>';}).join('')+'</div>');
  case 'plan':
    var done={};try{done=JSON.parse(LS.get(KEY+':plan')||'{}');}catch(e){}
    return card(b,'<div class="plh"><b id="plTxt"></b><div class="pg"><span id="plBar"></span></div></div><div class="plan" id="plan">'+b.items.map(function(p,i){return '<label class="pl'+(done[i]?' done':'')+'"><input type="checkbox" class="ck" data-i="'+i+'"'+(done[i]?' checked':'')+' aria-label="Marcar como hecha"><div><div class="a">'+E(p.accion)+'</div><div class="w">'+E(p.porque)+'</div><div class="mt"><span class="tag"><b>Plazo</b> '+E(p.plazo)+'</span><span class="tag"><b>Responsable</b> '+E(p.responsable)+'</span><span class="tag"><b>Indicador</b> '+E(p.indicador)+'</span></div></div><span class="pr '+p.prioridad+'">'+p.prioridad+'</span></label>';}).join('')+'</div>');
  case 'comparativo': return card(b,'<div class="tw"><table class="cmp"><thead><tr><th>Indicador</th><th class="num">Este período</th><th class="num">Anterior</th><th class="num">Cambio</th></tr></thead><tbody>'+b.filas.map(function(f){var cl=f.bueno===true?'up':f.bueno===false?'dn':'eq';return '<tr><td>'+E(f.label)+'</td><td class="num c">'+E(f.actual)+'</td><td class="num" style="color:var(--faint)">'+E(f.anterior)+'</td><td class="num"><span class="arrow '+cl+'">'+(cl==='up'?'●':cl==='dn'?'●':'○')+' '+E(f.cambio)+'</span></td></tr>';}).join('')+'</tbody></table></div>');
  case 'barras':
    if(!b.items.length)return card(b,'<div class="cs0">Sin datos en el período.</div>');
    var max=Math.max.apply(null,b.items.map(function(x){return x.valor;}).concat([1]));
    var fila=function(it,ri){return '<div class="br'+(ri>=8?' xtra':'')+'"'+(ri>=8?' style="display:none"':'')+' data-tip="'+E('<div class=&quot;tl&quot;>'+E(it.label)+'</div><b>'+NUM(it.valor)+E(b.unidad||'')+'</b>'+(it.sub?'<div>'+E(it.sub)+'</div>':''))+'"><span class="rk">'+String(ri+1).padStart(2,'0')+'</span><span class="n">'+E(it.label)+'</span><span class="v num">'+NUM(it.valor)+'<small style="color:var(--faint);font-weight:500">'+E(b.unidad||'')+'</small></span><span class="tr"><span data-w="'+(it.valor/max*100)+'" style="background:'+(it.color||'var(--accent)')+'"></span></span>'+(it.sub?'<span class="sb">'+E(it.sub)+'</span>':'')+'</div>';};
    return card(b,'<div class="bars">'+b.items.map(fila).join('')+'</div>'+(b.items.length>8?'<button class="tb more" data-more>Ver todos ('+b.items.length+')</button>':''));
  case 'serie': return card(b,'<div id="'+id+'" class="chart" data-kind="serie"></div>',b.puntos.length>1?'<button class="tb" data-avg="'+id+'">Promedio</button>':'');
  case 'calor': return card(b,'<div id="'+id+'" class="chart" data-kind="calor"></div>');
  case 'dona': return card(b,'<div id="'+id+'" class="chart" data-kind="dona"></div>');
  case 'radar': return card(b,'<div id="'+id+'" class="chart" data-kind="radar"></div>');
  case 'tabla': return card(b,'<div class="tbar">'+(b.buscar?'<input class="srch" placeholder="Buscar…" data-srch="'+id+'" aria-label="Buscar en la tabla">':'')+'<span class="cnt" id="'+id+'-n">'+b.filas.length+' filas</span></div><div class="tw"><table id="'+id+'" data-tabla><thead><tr>'+b.columnas.map(function(c,ci){return '<th class="'+(c.num?'num':'')+'" data-ci="'+ci+'" title="Ordenar">'+E(c.label)+'</th>';}).join('')+'</tr></thead><tbody>'+(b.filas.length?b.filas.map(function(f){return '<tr>'+b.columnas.map(function(c){return '<td class="'+(c.num?'num':'')+'">'+E(f[c.k])+'</td>';}).join('')+'</tr>';}).join(''):'<tr><td colspan="'+b.columnas.length+'" style="text-align:center;color:var(--faint);padding:20px">Sin registros</td></tr>')+'</tbody></table></div>','<button class="tb" data-csv="'+id+'" data-name="'+E(b.titulo)+'" title="Descargar como CSV (Excel)">'+ICO.csv.replace('<svg','<svg width="13" height="13"')+' CSV</button>');
  }
  return '';
}

var notas='<section class="s" id="notas"><div class="sh rv"><div class="ey"><b>✎</b>Notas</div><h2>Notas y compromisos del equipo</h2><div class="ss">Se guardan en este navegador y salen en el PDF</div></div><div class="card rv notas"><textarea id="nt" placeholder="Escribe aquí acuerdos, responsables y fechas…"></textarea><div class="pn" id="ntp"></div><div class="st" id="nts">Sin notas todavía.</div></div></section>';

app.innerHTML=bar+portadaHTML()+veredictoHTML()+'<div class="wrap">'+nav+'<main>'+M.secciones.map(seccion).join('')+notas+'</main></div>'+
 '<footer class="foot"><span>'+E(M.empresa)+' · '+E(M.titulo)+' · '+E(M.periodo)+'</span><span>Generado el '+E(M.generado)+' con INDEGA · Uso interno</span></footer>'+
 '<button class="top noprint" id="top" aria-label="Volver arriba">'+ICO.up+'</button>'+
 '<div class="help" id="help"><div class="bx"><h4>Atajos de teclado</h4><div><div><span>Modo presentación</span><kbd>P</kbd></div><div><span>Cambiar tema</span><kbd>T</kbd></div><div><span>Imprimir / PDF</span><kbd>Ctrl + P</kbd></div><div><span>Siguiente / anterior (presentación)</span><kbd>→ ←</kbd></div><div><span>Salir</span><kbd>Esc</kbd></div></div></div></div>'+
 '<div id="pres"><div class="stage" id="stage"></div><div class="ctr"><button class="b" id="pPrev" aria-label="Anterior">←</button><span id="pNum" class="num" style="font-size:12px;color:var(--mut);min-width:48px"></span><div class="pg"><span id="pBar"></span></div><span class="ttl" id="pTtl"></span><button class="b" id="pNext" aria-label="Siguiente">→</button><button class="b" id="pExit">✕ Salir</button></div></div>';

function medidas(root){root.querySelectorAll('[data-w]').forEach(function(s){s.style.width=Math.max(0,Math.min(100,Number(s.dataset.w)))+'%';});root.querySelectorAll('.pd .col').forEach(function(c){c.style.height=c.dataset.h+'px';});}
medidas(document);

// Bloques con datos para las gráficas (en el mismo orden en que se pintaron).
var BL=[];M.secciones.forEach(function(s){s.bloques.forEach(function(b){BL.push(b);});});
function datosDe(id){return BL[Number(id.slice(1))];}

// ── Gráficas ──
function serieSVG(el,b){
  var W=760,H=260,p={t:26,r:16,b:30,l:48},pw=W-p.l-p.r,ph=H-p.t-p.b,n=b.puntos.length;
  if(!n||!b.puntos.some(function(x){return x.valor;})){el.innerHTML='<div class="cs0">Sin datos en el período.</div>';return;}
  var vals=b.puntos.map(function(x){return x.valor;});
  var max=Math.max.apply(null,vals.concat([b.meta||0,1]))*1.12;var st=Math.pow(10,Math.floor(Math.log10(max/4)));var stp=[1,2,2.5,5,10].map(function(f){return f*st;}).find(function(v){return v*4>=max;})||st*10;max=stp*4;
  var X=function(i){return b.tipo==='barras'?p.l+(i+.5)*(pw/n):p.l+(n<2?pw/2:i/(n-1)*pw);},Y=function(v){return p.t+ph-v/max*ph;};
  var col=b.color||'#2a78d6',s='<svg viewBox="0 0 '+W+' '+H+'" style="width:100%;height:auto;display:block;overflow:visible">';
  [0,.25,.5,.75,1].forEach(function(k){var v=max*k;s+='<line x1="'+p.l+'" x2="'+(W-p.r)+'" y1="'+Y(v)+'" y2="'+Y(v)+'" stroke="var(--line)" '+(k?'stroke-dasharray="2 4"':'')+'/><text x="'+(p.l-8)+'" y="'+(Y(v)+4)+'" text-anchor="end" font-size="10.5" fill="var(--faint)">'+NUM(v)+'</text>';});
  var nz=vals.filter(function(v){return v>0;}),avg=nz.length?nz.reduce(function(a,c){return a+c;},0)/nz.length:0;
  s+='<g class="avg" style="opacity:0;transition:opacity .3s"><line x1="'+p.l+'" x2="'+(W-p.r)+'" y1="'+Y(avg)+'" y2="'+Y(avg)+'" stroke="var(--accent2)" stroke-dasharray="6 4" stroke-width="1.4"/><rect x="'+(p.l+4)+'" y="'+(Y(avg)-19)+'" rx="6" width="'+(14+String('prom. '+NUM(avg,avg<10?1:0)).length*6.2)+'" height="16" fill="var(--accent2)"/><text x="'+(p.l+11)+'" y="'+(Y(avg)-7)+'" font-size="10.5" font-weight="700" fill="#fff">prom. '+NUM(avg,avg<10?1:0)+'</text></g>';
  if(b.meta){s+='<line x1="'+p.l+'" x2="'+(W-p.r)+'" y1="'+Y(b.meta)+'" y2="'+Y(b.meta)+'" stroke="var(--mut)" stroke-dasharray="5 4"/><text x="'+(W-p.r)+'" y="'+(Y(b.meta)-6)+'" text-anchor="end" font-size="10.5" font-weight="600" fill="var(--mut)">meta '+NUM(b.meta)+'</text>';}
  var gid='g'+Math.random().toString(36).slice(2,7),imax=vals.indexOf(Math.max.apply(null,vals));
  if(b.tipo==='barras'){var bw=Math.max(3,Math.min(34,pw/n*.62));s+='<defs><linearGradient id="'+gid+'" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="'+col+'"/><stop offset="1" stop-color="'+col+'" stop-opacity=".55"/></linearGradient></defs>';b.puntos.forEach(function(pt,i){var h=p.t+ph-Y(pt.valor);s+='<rect class="hit" data-i="'+i+'" x="'+(X(i)-bw/2)+'" y="'+(p.t+ph)+'" width="'+bw+'" height="0" rx="'+Math.min(5,bw/2)+'" fill="url(#'+gid+')" data-y="'+Y(pt.valor)+'" data-h="'+h+'" style="transition:opacity .15s"/>';});}
  else{var pts=b.puntos.map(function(pt,i){return [X(i),Y(pt.valor)];});var d='M'+pts[0][0].toFixed(1)+' '+pts[0][1].toFixed(1);for(var i=1;i<pts.length;i++){var p0=pts[i-1],p1=pts[i],cx=(p0[0]+p1[0])/2;d+=' C'+cx.toFixed(1)+' '+p0[1].toFixed(1)+' '+cx.toFixed(1)+' '+p1[1].toFixed(1)+' '+p1[0].toFixed(1)+' '+p1[1].toFixed(1);}
    s+='<defs><linearGradient id="'+gid+'" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="'+col+'" stop-opacity=".28"/><stop offset="1" stop-color="'+col+'" stop-opacity="0"/></linearGradient></defs><path class="ar" d="'+d+' L'+X(n-1)+' '+(p.t+ph)+' L'+X(0)+' '+(p.t+ph)+' Z" fill="url(#'+gid+')"/><path class="ln" d="'+d+'" fill="none" stroke="'+col+'" stroke-width="2.4" stroke-linejoin="round" stroke-linecap="round"/>';}
  // Anotación del pico
  var mx=X(imax),my=Y(vals[imax]),lbl='Pico '+NUM(vals[imax])+(b.unidad||''),lw=lbl.length*6.3+16,lx=Math.max(p.l,Math.min(W-p.r-lw,mx-lw/2));
  s+='<g class="pk" style="opacity:0;transition:opacity .5s .9s"><circle cx="'+mx+'" cy="'+my+'" r="4.5" fill="var(--panel)" stroke="'+col+'" stroke-width="2.4"/><rect x="'+lx+'" y="'+(my-30)+'" width="'+lw+'" height="19" rx="9.5" fill="var(--tx)"/><text x="'+(lx+lw/2)+'" y="'+(my-17)+'" text-anchor="middle" font-size="10.5" font-weight="700" fill="var(--panel)">'+E(lbl)+'</text></g>';
  var every=Math.max(1,Math.ceil(n/10));b.puntos.forEach(function(pt,i){if(i%every===0||i===n-1)s+='<text x="'+X(i)+'" y="'+(H-9)+'" text-anchor="'+(b.tipo!=='barras'&&n>1&&i===n-1?'end':b.tipo!=='barras'&&n>1&&i===0?'start':'middle')+'" font-size="10.5" fill="var(--faint)">'+E(pt.label)+'</text>';});
  s+='<line class="cross" x1="0" x2="0" y1="'+p.t+'" y2="'+(p.t+ph)+'" stroke="var(--line2)" stroke-dasharray="3 3" opacity="0"/><circle class="dot" r="5" fill="'+col+'" stroke="var(--panel)" stroke-width="2.5" opacity="0"/><rect class="ov" x="'+p.l+'" y="'+p.t+'" width="'+pw+'" height="'+ph+'" fill="transparent"/></svg>';
  el.innerHTML=s;
  var svg=el.querySelector('svg'),ov=svg.querySelector('.ov'),cr=svg.querySelector('.cross'),dot=svg.querySelector('.dot');
  ov.addEventListener('mousemove',function(e){var r=svg.getBoundingClientRect(),px=(e.clientX-r.left)/r.width*W;var i=b.tipo==='barras'?Math.floor((px-p.l)/pw*n):Math.round((px-p.l)/pw*(n-1));i=Math.max(0,Math.min(n-1,i));var pt=b.puntos[i];cr.setAttribute('x1',X(i));cr.setAttribute('x2',X(i));cr.setAttribute('opacity',1);if(b.tipo!=='barras'){dot.setAttribute('cx',X(i));dot.setAttribute('cy',Y(pt.valor));dot.setAttribute('opacity',1);}
    svg.querySelectorAll('rect.hit').forEach(function(rc){rc.style.opacity=(Number(rc.dataset.i)===i?1:.35);});
    var dv=avg?Math.round((pt.valor-avg)/avg*100):null;
    showTip(e,'<div class="tl">'+E(pt.label)+'</div><b>'+NUM(pt.valor,pt.valor%1?1:0)+E(b.unidad||'')+'</b>'+(dv!==null&&pt.valor?'<div style="color:'+(dv>=0?'#6EE7A8':'#FCA5AD')+';font-size:11px">'+(dv>=0?'+':'')+dv+'% vs. promedio</div>':'')+(pt.extra||[]).map(function(x){return '<div style="color:#C7D0DC">'+E(x)+'</div>';}).join(''));});
  ov.addEventListener('mouseleave',function(){hideTip();cr.setAttribute('opacity',0);dot.setAttribute('opacity',0);svg.querySelectorAll('rect.hit').forEach(function(rc){rc.style.opacity=1;});});
  el._anim=function(){var rs=svg.querySelectorAll('rect.hit');rs.forEach(function(rc,i){setTimeout(function(){rc.style.transition='y .7s cubic-bezier(.22,1,.36,1),height .7s cubic-bezier(.22,1,.36,1),opacity .15s';rc.setAttribute('y',rc.dataset.y);rc.setAttribute('height',rc.dataset.h);},i*22);});
    var ln=svg.querySelector('.ln');if(ln&&ln.getTotalLength){var L=ln.getTotalLength();ln.style.strokeDasharray=L;ln.style.strokeDashoffset=L;ln.getBoundingClientRect();ln.style.transition='stroke-dashoffset 1.6s ease';ln.style.strokeDashoffset=0;}
    var pk=svg.querySelector('.pk');if(pk)pk.style.opacity=1;};
  el._final=function(){svg.querySelectorAll('rect.hit').forEach(function(rc){rc.setAttribute('y',rc.dataset.y);rc.setAttribute('height',rc.dataset.h);});var ln=svg.querySelector('.ln');if(ln){ln.style.transition='none';ln.style.strokeDasharray='';ln.style.strokeDashoffset='';}var pk=svg.querySelector('.pk');if(pk){pk.style.transition='none';pk.style.opacity=1;}};
}
function calorSVG(el,b){
  var max=Math.max.apply(null,[].concat.apply([],b.data).concat([1]));var act=[];b.data.forEach(function(r){r.forEach(function(v,h){if(v>0&&act.indexOf(h)<0)act.push(h);});});
  if(!act.length){el.innerHTML='<div class="cs0">Sin datos en el período.</div>';return;}
  var lo=Math.max(0,Math.min.apply(null,act)-1),hi=Math.min(23,Math.max.apply(null,act)+1),hs=[];for(var h=lo;h<=hi;h++)hs.push(h);
  var cw=24,ch=22,g=4,W=42+hs.length*(cw+g),H=22+7*(ch+g),s='<svg viewBox="0 0 '+W+' '+H+'" style="width:100%;height:auto;display:block">';
  hs.forEach(function(h,i){s+='<text x="'+(42+i*(cw+g)+cw/2)+'" y="13" text-anchor="middle" font-size="9.5" fill="var(--faint)">'+h+'h</text>';});
  var best=[0,0,0];b.data.forEach(function(r,d){r.forEach(function(v,hh){if(v>best[0])best=[v,d,hh];});});
  b.data.forEach(function(r,d){s+='<text x="0" y="'+(22+d*(ch+g)+15)+'" font-size="10.5" font-weight="600" fill="var(--mut)">'+DIAS[d]+'</text>';hs.forEach(function(hh,i){var v=r[hh],k=v/max;var isB=v&&d===best[1]&&hh===best[2];s+='<rect class="hc" data-tip="'+E('<div class=&quot;tl&quot;>'+DIAS[d]+' · '+hh+':00</div><b>'+v+'</b> marbetes'+(isB?'<div style=&quot;color:#6EE7A8&quot;>Hora pico</div>':''))+'" x="'+(42+i*(cw+g))+'" y="'+(22+d*(ch+g))+'" width="'+cw+'" height="'+ch+'" rx="5" fill="'+(v?'color-mix(in srgb, var(--accent) '+Math.round(12+k*88)+'%, var(--panel2))':'var(--panel2)')+'"'+(isB?' stroke="var(--tx)" stroke-width="1.6"':'')+' style="opacity:0;transition:opacity .4s '+((d*hs.length+i)*6)+'ms"/>';});});
  s+='</svg><div class="leg"><span>menos</span>'+[.1,.35,.6,.85,1].map(function(k){return '<i style="background:color-mix(in srgb, var(--accent) '+Math.round(12+k*88)+'%, var(--panel2));margin:0"></i>';}).join('')+'<span>más</span><span style="margin-left:auto">Pico: <b style="color:var(--tx)">'+DIAS[best[1]]+' '+best[2]+':00</b> · '+best[0]+' marbetes</span></div>';
  el.innerHTML=s;bindTips(el);
  el._anim=function(){el.querySelectorAll('.hc').forEach(function(r){r.style.opacity=1;});};el._final=function(){el.querySelectorAll('.hc').forEach(function(r){r.style.transition='none';r.style.opacity=1;});};
}
function donaSVG(el,b){
  var tot=b.partes.reduce(function(s,x){return s+x.valor;},0),r=72,c=2*Math.PI*r,acc=0,s='<div style="display:flex;gap:26px;align-items:center;flex-wrap:wrap;justify-content:center"><svg viewBox="0 0 190 190" width="190" height="190"><circle cx="95" cy="95" r="'+r+'" fill="none" stroke="var(--line)" stroke-width="22"/>';
  if(tot)b.partes.forEach(function(pt){var len=pt.valor/tot*c;s+='<circle class="ds" data-tip="'+E('<div class=&quot;tl&quot;>'+E(pt.label)+'</div><b>'+NUM(pt.valor)+'</b> · '+Math.round(pt.valor/tot*100)+'%')+'" cx="95" cy="95" r="'+r+'" fill="none" stroke="'+pt.color+'" stroke-width="22" stroke-dasharray="0 '+c+'" data-len="'+Math.max(0,len-(b.partes.filter(function(x){return x.valor;}).length>1?3:0))+'" stroke-dashoffset="'+(-acc)+'" transform="rotate(-90 95 95)" style="transition:stroke-dasharray 1.2s cubic-bezier(.22,1,.36,1);cursor:pointer"/>';acc+=len;});
  s+='<text x="95" y="96" text-anchor="middle" font-size="30" font-weight="700" fill="var(--tx)" style="font-family:var(--serif)">'+E(b.centro||NUM(tot))+'</text><text x="95" y="117" text-anchor="middle" font-size="11" fill="var(--faint)">total '+NUM(tot)+'</text></svg><div style="display:grid;gap:10px;min-width:180px">'+b.partes.map(function(pt){var pc=tot?Math.round(pt.valor/tot*100):0;return '<div><div style="display:flex;gap:8px;align-items:center;font-size:13px"><i style="width:10px;height:10px;border-radius:3px;background:'+pt.color+'"></i><span style="color:var(--mut)">'+E(pt.label)+'</span><b class="num" style="margin-left:auto;padding-left:14px">'+NUM(pt.valor)+'</b><span style="color:var(--faint);font-size:11.5px;width:38px;text-align:right">'+pc+'%</span></div><div style="height:4px;border-radius:9px;background:var(--line);margin-top:5px;overflow:hidden"><div style="height:100%;width:'+pc+'%;background:'+pt.color+'"></div></div></div>';}).join('')+'</div></div>';
  el.innerHTML=s;bindTips(el);
  el._anim=function(){el.querySelectorAll('.ds').forEach(function(ci){ci.setAttribute('stroke-dasharray',ci.dataset.len+' '+c);});};el._final=function(){el.querySelectorAll('.ds').forEach(function(ci){ci.style.transition='none';});el._anim();};
}
function radarSVG(el,b){
  var S=320,cx=160,cy=160,R=108,n=b.ejes.length,ang=function(i){return -Math.PI/2+i/n*Math.PI*2;},pt=function(i,v){return [cx+Math.cos(ang(i))*R*v/100,cy+Math.sin(ang(i))*R*v/100];};
  var s='<svg viewBox="0 0 '+S+' '+S+'" style="width:100%;max-width:360px;display:block;margin:0 auto;overflow:visible">';
  [25,50,75,100].forEach(function(k){s+='<polygon points="'+b.ejes.map(function(_,i){return pt(i,k).join(',');}).join(' ')+'" fill="'+(k===100?'var(--panel2)':'none')+'" stroke="var(--line)"/>';});
  b.ejes.forEach(function(e,i){var a=pt(i,100),t=pt(i,124);s+='<line x1="'+cx+'" y1="'+cy+'" x2="'+a[0]+'" y2="'+a[1]+'" stroke="var(--line)"/><text x="'+t[0]+'" y="'+(t[1]+4)+'" text-anchor="middle" font-size="11.5" font-weight="600" fill="var(--mut)">'+E(e)+'</text>';});
  b.series.slice().reverse().forEach(function(se){s+='<polygon class="rp" points="'+se.valores.map(function(v,i){return pt(i,v).join(',');}).join(' ')+'" fill="'+se.color+'" fill-opacity=".16" stroke="'+se.color+'" stroke-width="2.4" stroke-linejoin="round" style="transform-origin:160px 160px;transform:scale(0);transition:transform 1.1s cubic-bezier(.22,1,.36,1)"/>';
    se.valores.forEach(function(v,i){var q=pt(i,v);s+='<circle cx="'+q[0]+'" cy="'+q[1]+'" r="4.5" fill="'+se.color+'" stroke="var(--panel)" stroke-width="2" data-tip="'+E('<div class=&quot;tl&quot;>'+E(se.label)+'</div><b>'+v+'</b>/100 · '+E(b.ejes[i]))+'"/>';});});
  s+='</svg><div class="leg" style="justify-content:center">'+b.series.map(function(se){return '<span><i style="background:'+se.color+'"></i>'+E(se.label)+'</span>';}).join('')+'</div>';
  el.innerHTML=s;bindTips(el);
  el._anim=function(){el.querySelectorAll('.rp').forEach(function(p){p.style.transform='scale(1)';});};el._final=function(){el.querySelectorAll('.rp').forEach(function(p){p.style.transition='none';});el._anim();};
}
var CH={serie:serieSVG,calor:calorSVG,dona:donaSVG,radar:radarSVG};
function pintarGraficas(root,srcRoot){root.querySelectorAll('.chart').forEach(function(el,i){var src=srcRoot?srcRoot.querySelectorAll('.chart')[i]:el;var b=datosDe(src.id);if(b)CH[src.dataset.kind](el,b);});}
pintarGraficas(document);
bindTips(document);

// ── Interacciones de los bloques ──
function bindBloques(root){
  root.querySelectorAll('[data-avg]').forEach(function(bt){bt.onclick=function(){var g=bt.closest('.card').querySelector('.avg');if(!g)return;var on=!bt.classList.contains('on');bt.classList.toggle('on',on);g.style.opacity=on?1:0;};});
  root.querySelectorAll('[data-more]').forEach(function(bt){bt.onclick=function(){var xs=bt.closest('.card').querySelectorAll('.br.xtra'),open=bt.dataset.open!=='1';xs.forEach(function(x){x.style.display=open?'':'none';if(open){var s=x.querySelector('.tr span');s.style.width=s.dataset.w+'%';requestAnimationFrame(function(){s.classList.add('in');});}});bt.dataset.open=open?'1':'0';bt.textContent=open?'Ver menos':'Ver todos ('+(xs.length+8)+')';};});
  root.querySelectorAll('[data-fl]').forEach(function(f){f.querySelectorAll('button').forEach(function(bt){bt.onclick=function(){f.querySelectorAll('button').forEach(function(x){x.classList.toggle('on',x===bt);});var t=bt.dataset.f;f.parentNode.querySelectorAll('.hzi').forEach(function(h){h.classList.toggle('hide',t!=='*'&&h.dataset.t!==t);});};});});
}
bindBloques(document);

// Tablas: búsqueda, orden y CSV
document.querySelectorAll('[data-srch]').forEach(function(inp){inp.addEventListener('input',function(){var q=inp.value.toLowerCase(),t=document.getElementById(inp.dataset.srch),n=0;t.querySelectorAll('tbody tr').forEach(function(tr){var ok=tr.textContent.toLowerCase().indexOf(q)>=0;tr.style.display=ok?'':'none';if(ok)n++;});var c=document.getElementById(inp.dataset.srch+'-n');if(c)c.textContent=n+' filas';});});
function numDe(x){var s=String(x).replace(/[^0-9,.-]/g,'');if(!s||s==='-')return NaN;return parseFloat(s.replace(/\./g,'').replace(',','.'));}
document.querySelectorAll('table[data-tabla] th').forEach(function(th){th.addEventListener('click',function(){var t=th.closest('table'),ci=Number(th.dataset.ci),asc=th.dataset.asc!=='1';t.querySelectorAll('th').forEach(function(x){x.dataset.asc='';x.textContent=x.textContent.replace(/ [▲▼]$/,'');});th.dataset.asc=asc?'1':'0';th.textContent+=asc?' ▲':' ▼';var tb=t.querySelector('tbody'),rows=[].slice.call(tb.querySelectorAll('tr'));rows.sort(function(a,b){var x=a.children[ci].textContent,y=b.children[ci].textContent,nx=numDe(x),ny=numDe(y);var r=(!isNaN(nx)&&!isNaN(ny))?nx-ny:x.localeCompare(y,'es');return asc?r:-r;});rows.forEach(function(r){tb.appendChild(r);});});});
function descargar(nombre,texto,tipo){var bl=new Blob([texto],{type:tipo});var u=URL.createObjectURL(bl);var a=document.createElement('a');a.href=u;a.download=nombre;document.body.appendChild(a);a.click();a.remove();setTimeout(function(){URL.revokeObjectURL(u);},3000);}
// CSV (Excel en español): separador ;, comillas si hay ; " o salto de línea, sin la flecha de orden, BOM y \r\n.
function csvCelda(v){v=String(v==null?'':v).replace(/ [▲▼]$/,'');return /[;"\r\n]/.test(v)?'"'+v.replace(/"/g,'""')+'"':v;}
// Auditoría 2026-12: texto que empiece por = + - @ tab o CR lleva ' delante (inyección de fórmulas); los números (-1.234,5 / -5%) no.
function csvSegura(v){v=String(v==null?'':v);return v.length>1&&/^[=+\-@\t\r]/.test(v)&&!/^[-+]?[\d.,\s]+%?$/.test(v)?"'"+v:v;}
function csvTexto(cab,filas){return '﻿'+[cab].concat(filas.map(function(f){return f.map(csvSegura);})).map(function(f){return f.map(csvCelda).join(';');}).join('\r\n');}
function csvNombre(t){return (String(t||'tabla').toLowerCase().replace(/[^a-z0-9áéíóúñ]+/gi,'-').replace(/^-+|-+$/g,'')||'tabla')+'.csv';}
document.querySelectorAll('[data-csv]').forEach(function(bt){bt.onclick=function(){var t=document.getElementById(bt.dataset.csv);var cab=[].map.call(t.querySelectorAll('th'),function(th){return th.textContent;});var filas=[];t.querySelectorAll('tbody tr').forEach(function(tr){if(tr.style.display==='none'||tr.querySelector('td[colspan]'))return;filas.push([].map.call(tr.children,function(td){return td.textContent;}));});descargar(csvNombre(bt.dataset.name),csvTexto(cab,filas),'text/csv;charset=utf-8');toast('Tabla descargada (se abre en Excel)');};});

// Plan de acción con casillas recordadas
function planEstado(){var cks=document.querySelectorAll('#plan .ck'),n=0,st={};cks.forEach(function(c){if(c.checked){n++;st[c.dataset.i]=1;}c.closest('.pl').classList.toggle('done',c.checked);});var t=document.getElementById('plTxt'),b=document.getElementById('plBar');if(t)t.textContent=n+' de '+cks.length+' acciones completadas';if(b)b.style.width=(cks.length?n/cks.length*100:0)+'%';return st;}
document.querySelectorAll('#plan .ck').forEach(function(c){c.addEventListener('change',function(){LS.set(KEY+':plan',JSON.stringify(planEstado()));if(c.checked)toast('Acción marcada como completada');});});
planEstado();

// Notas
var nt=document.getElementById('nt'),ntp=document.getElementById('ntp'),nts=document.getElementById('nts');
function notasPinta(g){ntp.textContent=nt.value||'—';nts.textContent=nt.value?(g?'Guardado en este navegador · ':'')+nt.value.length+' caracteres':'Sin notas todavía.';}
nt.value=LS.get(KEY+':notas')||'';notasPinta(false);var ntT;nt.addEventListener('input',function(){clearTimeout(ntT);ntT=setTimeout(function(){LS.set(KEY+':notas',nt.value);notasPinta(true);},400);});

// ── Animaciones al aparecer ──
function countUp(el){var raw=el.dataset.count;if(raw===''||raw===undefined)return;var to=parseFloat(raw);if(isNaN(to))return;var dec=Number(el.dataset.dec||0),pre=el.dataset.pre||'',suf=el.dataset.suf||'',t0=performance.now();(function f(t){var k=Math.min(1,(t-t0)/1300),e=1-Math.pow(1-k,4);el.textContent=pre+NUM(to*e,dec)+suf;if(k<1)requestAnimationFrame(f);})(t0);}
function llenar(root){root.querySelectorAll('[data-w]').forEach(function(s,i){if(s.closest('.xtra'))return;setTimeout(function(){s.classList.add('in');},i*30);});root.querySelectorAll('.rg').forEach(function(r){r.style.strokeDashoffset=r.dataset.off;});root.querySelectorAll('.pd .col').forEach(function(c,i){setTimeout(function(){c.classList.add('in');},i*90);});}
function animar(sec){if(sec._done)return;sec._done=1;sec.classList.add('vis');sec.querySelectorAll('[data-count]').forEach(countUp);llenar(sec);sec.querySelectorAll('.chart').forEach(function(c){c._anim&&c._anim();});}
function finalTodo(){document.querySelectorAll('section.s,.cover,.verd').forEach(function(s){s._done=1;s.classList.add('vis');s.querySelectorAll('[data-w]').forEach(function(x){x.style.transition='none';x.classList.add('in');});s.querySelectorAll('.rg').forEach(function(r){r.style.transition='none';r.style.strokeDashoffset=r.dataset.off;});s.querySelectorAll('.pd .col').forEach(function(c){c.style.transition='none';c.classList.add('in');});s.querySelectorAll('.chart').forEach(function(c){c._final&&c._final();});s.querySelectorAll('[data-count]').forEach(function(el){var v=parseFloat(el.dataset.count);if(!isNaN(v))el.textContent=(el.dataset.pre||'')+NUM(v,Number(el.dataset.dec||0))+(el.dataset.suf||'');});});document.querySelectorAll('.xtra').forEach(function(x){x.style.display='';x.querySelectorAll('[data-w]').forEach(function(w){w.style.transition='none';w.classList.add('in');});});}
var mqR=window.matchMedia?matchMedia('(prefers-reduced-motion: reduce)'):null,reduce=!!(mqR&&mqR.matches);if(mqR&&mqR.addEventListener)mqR.addEventListener('change',function(e){if(e.matches){reduce=true;finalTodo();}});
if('IntersectionObserver' in window&&!reduce){var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){animar(e.target);io.unobserve(e.target);}});},{threshold:.08});document.querySelectorAll('section.s').forEach(function(s){io.observe(s);});}else finalTodo();
var cov=document.querySelector('.cover'),verdEl=document.getElementById('veredicto');if(!reduce){setTimeout(function(){cov.querySelectorAll('[data-count]').forEach(countUp);llenar(cov);llenar(verdEl);},250);}else finalTodo();

// ── Barra, progreso, índice ──
var barEl=document.getElementById('bar'),prog=document.getElementById('prog'),topB=document.getElementById('top');
function onScroll(){var y=scrollY,h=document.documentElement.scrollHeight-innerHeight;prog.style.width=(h>0?y/h*100:0)+'%';barEl.classList.toggle('solid',y>cov.offsetHeight-80);topB.classList.toggle('on',y>innerHeight);}
addEventListener('scroll',onScroll,{passive:true});onScroll();
topB.onclick=function(){scrollTo({top:0,behavior:'smooth'});};
var links=[].slice.call(document.querySelectorAll('nav.idx a'));
var spy=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){links.forEach(function(a){var on=a.dataset.id===e.target.id;a.classList.toggle('on',on);if(on)a.classList.add('seen');});}});},{rootMargin:'-35% 0px -60% 0px'});
document.querySelectorAll('section.s,#veredicto').forEach(function(s){spy.observe(s);});

// ── Portada: constelación sutil ──
(function(){var cv=document.getElementById('fx');if(!cv||reduce)return;var ctx=cv.getContext('2d'),P=[],W,H,run=true;function rs(){W=cv.width=cv.offsetWidth;H=cv.height=cv.offsetHeight;}rs();addEventListener('resize',rs);for(var i=0;i<40;i++)P.push({x:Math.random()*W,y:Math.random()*H,vx:(Math.random()-.5)*.3,vy:(Math.random()-.5)*.3});
 new IntersectionObserver(function(es){run=es[0].isIntersecting;if(run)f();}).observe(cv);
 function f(){if(!run)return;ctx.clearRect(0,0,W,H);P.forEach(function(p){p.x+=p.vx;p.y+=p.vy;if(p.x<0||p.x>W)p.vx*=-1;if(p.y<0||p.y>H)p.vy*=-1;ctx.fillStyle='rgba(158,230,221,.7)';ctx.beginPath();ctx.arc(p.x,p.y,1.4,0,6.3);ctx.fill();});for(var i=0;i<P.length;i++)for(var j=i+1;j<P.length;j++){var dx=P[i].x-P[j].x,dy=P[i].y-P[j].y,d=Math.sqrt(dx*dx+dy*dy);if(d<120){ctx.strokeStyle='rgba(158,230,221,'+(1-d/120)*.28+')';ctx.beginPath();ctx.moveTo(P[i].x,P[i].y);ctx.lineTo(P[j].x,P[j].y);ctx.stroke();}}requestAnimationFrame(f);}})();

// ── Enlaces internos: desplazar sin navegar (en la vista previa el iframe usaría la URL de la app) ──
document.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('a[href^="#"]');if(!a)return;var t=document.getElementById(a.getAttribute('href').slice(1));e.preventDefault();if(t)t.scrollIntoView({behavior:reduce?'auto':'smooth',block:'start'});});

// ── Tema ──
function tema(d){document.body.dataset.theme=d;LS.set('rep-tema',d);}
if(LS.get('rep-tema')==='dark')document.body.dataset.theme='dark';
document.getElementById('bTema').onclick=function(){tema(document.body.dataset.theme==='dark'?'light':'dark');};

// ── Compartir ──
var mS=document.getElementById('mShare');
document.getElementById('bShare').onclick=function(e){e.stopPropagation();mS.classList.toggle('on');};
document.addEventListener('click',function(e){if(!mS.contains(e.target))mS.classList.remove('on');});
function copiar(t){function fb(){var ta=document.createElement('textarea');ta.value=t;ta.style.position='fixed';ta.style.opacity='0';document.body.appendChild(ta);ta.select();var ok=false;try{ok=document.execCommand('copy');}catch(e){}ta.remove();toast(ok?'Resumen copiado':'No se pudo copiar');}
 if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(t).then(function(){toast('Resumen copiado: pégalo donde quieras');},fb);}else fb();}
document.getElementById('sCopy').onclick=function(){mS.classList.remove('on');copiar(M.resumenTexto||M.titular);};
document.getElementById('sWa').onclick=function(){mS.classList.remove('on');window.open('https://wa.me/?text='+encodeURIComponent(M.resumenTexto||M.titular),'_blank');};
document.getElementById('sMail').onclick=function(){mS.classList.remove('on');location.href='mailto:?subject='+encodeURIComponent(M.titulo+' · '+M.periodo)+'&body='+encodeURIComponent((M.resumenTexto||M.titular).replace(/\*/g,''));};

// ── PDF ──
function imprimir(){var t=document.body.dataset.theme;document.body.dataset.theme='light';finalTodo();setTimeout(function(){window.print();document.body.dataset.theme=t;},400);}
document.getElementById('bPrint').onclick=imprimir;
addEventListener('beforeprint',finalTodo);

// ── Modo presentación ──
var pres=document.getElementById('pres'),stage=document.getElementById('stage');
var slides=[{t:'Portada',n:cov},{t:'Veredicto',n:document.getElementById('veredicto')}].concat([].slice.call(document.querySelectorAll('main section.s')).filter(function(s){return s.id!=='notas';}).map(function(s){return {t:s.querySelector('.ey').textContent.replace(/^\d+/,''),n:s};})),cur=0;
function pinta(){var sl=slides[cur],c=sl.n.cloneNode(true);c.removeAttribute('id');c._done=0;stage.innerHTML='';c.classList.add('slidein','vis');stage.appendChild(c);stage.scrollTop=0;
  var cv2=c.querySelector('canvas');if(cv2)cv2.remove();var cue=c.querySelector('.cue');if(cue)cue.remove();
  pintarGraficas(c,sl.n);bindTips(c);bindBloques(c);
  medidas(c);c.querySelectorAll('[data-w]').forEach(function(s){s.style.transition='none';s.classList.remove('in');});c.querySelectorAll('.rg').forEach(function(r){r.style.transition='none';r.style.strokeDashoffset=r.getAttribute('stroke-dasharray');});c.querySelectorAll('.pd .col').forEach(function(x){x.style.transition='none';x.classList.remove('in');});
  c.getBoundingClientRect();
  setTimeout(function(){c.querySelectorAll('[data-w],.rg,.pd .col').forEach(function(x){x.style.transition='';});c.querySelectorAll('[data-count]').forEach(countUp);llenar(c);c.querySelectorAll('.chart').forEach(function(ch){ch._anim&&ch._anim();});},80);
  document.getElementById('pNum').textContent=(cur+1)+' / '+slides.length;document.getElementById('pBar').style.width=((cur+1)/slides.length*100)+'%';document.getElementById('pTtl').textContent=sl.t;}
function abrirPres(){cur=0;pres.classList.add('on');document.body.style.overflow='hidden';pinta();try{pres.requestFullscreen&&pres.requestFullscreen().catch(function(){});}catch(e){}}
function cerrarPres(){pres.classList.remove('on');document.body.style.overflow='';hideTip();try{document.fullscreenElement&&document.exitFullscreen();}catch(e){}}
document.getElementById('bPres').onclick=abrirPres;document.getElementById('pExit').onclick=cerrarPres;
document.getElementById('pNext').onclick=function(){if(cur<slides.length-1){cur++;pinta();}};
document.getElementById('pPrev').onclick=function(){if(cur>0){cur--;pinta();}};
var help=document.getElementById('help');help.onclick=function(){help.classList.remove('on');};
addEventListener('keydown',function(e){var tg=(e.target&&e.target.tagName)||'';if(tg==='TEXTAREA'||(tg==='INPUT'&&e.target.type!=='checkbox'))return;
  if(pres.classList.contains('on')){if(e.key==='ArrowRight'||e.key===' '||e.key==='PageDown'){e.preventDefault();document.getElementById('pNext').click();}else if(e.key==='ArrowLeft'||e.key==='PageUp'){document.getElementById('pPrev').click();}else if(e.key==='Escape')cerrarPres();return;}
  if(e.ctrlKey||e.metaKey||e.altKey)return;
  if(e.key==='p'||e.key==='P')abrirPres();else if(e.key==='t'||e.key==='T')document.getElementById('bTema').click();else if(e.key==='?')help.classList.toggle('on');else if(e.key==='Escape'){help.classList.remove('on');mS.classList.remove('on');}});
document.addEventListener('fullscreenchange',function(){if(!document.fullscreenElement&&pres.classList.contains('on'))cerrarPres();});

// Abrir directamente en un modo (desde la app): #imprimir o #presentar
if(location.hash==='#imprimir')setTimeout(imprimir,800);
if(location.hash==='#presentar')setTimeout(abrirPres,300);
addEventListener('message',function(e){if(e.data==='imprimir')imprimir();else if(e.data==='presentar')abrirPres();else if(e.data==='tema-oscuro')tema('dark');else if(e.data==='tema-claro')tema('light');});
})();
