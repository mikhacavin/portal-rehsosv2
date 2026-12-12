import { $, I, fmt, money, date, dateLabel, esc } from './core.js';
import { until, pct, percent } from './state.js';

function agendaItem(a){return `<button class="agenda-item" data-open="${a.id}"><span class="date-block"><span>${date(a.date).toLocaleDateString('id-ID',{month:'short',timeZone:'Asia/Jakarta'}).toUpperCase()}</span><strong>${a.date.slice(-2)}</strong></span><span class="grow flex-1 min-w-0"><span class="pill ${a.category==='Pelaporan'?'success':'info'}">${esc(a.category)}</span><h4>${esc(a.title)}</h4><span class="small muted">${esc(a.where)} · ${a.deadline?until(a.date):esc(a.time)}</span></span>${I('chevron','ico sm')}</button>`}
function docItem(d){return `<button class="file-item" data-open="${d.id}"><span class="filetype ${d.type==='XLSX'?'xlsx':''}">${I('file','ico sm')}${d.type}</span><span class="grow flex-1 min-w-0"><h4>${esc(d.title)}</h4><span class="small muted">${esc(d.category)} · ${dateLabel(d.date)}</span></span>${I('chevron','ico sm')}</button>`}
function newsItem(n){return `<button class="notice-item" data-open="${n.id}"><span class="iconwrap ${n.category==='Informasi'?'blue':''}">${I(n.category==='Informasi'?'info':'bell','ico sm')}</span><span class="grow flex-1 min-w-0"><h4>${esc(n.title)}</h4><span class="small muted">${dateLabel(n.date)}</span></span>${I('chevron','ico sm')}</button>`}
function tile(id,icon,title,sub,blue=false){return `<button class="tile" data-open="${id}"><span class="iconwrap ${blue?'blue':''}">${I(icon)}</span><span class="grow flex-1 min-w-0"><strong>${esc(title)}</strong><small>${esc(sub)}</small></span>${I('chevron','ico sm')}</button>`}
function kpi(label,v,t,blue){const p=pct(v,t);return `<div class="kpi"><div class="ring ${blue?'blue':''}" style="--pct:${Math.min(100,Math.max(0,p))}" role="img" aria-label="${esc(label)} ${percent(p)}"><div class="ring-center"><strong>${percent(p)}</strong></div></div><h4>${label}</h4><div class="small muted">${blue?money(v):fmt(v)+' PM'}<br>dari ${blue?money(t):fmt(t)+' PM'}</div></div>`}


export { agendaItem, docItem, newsItem, tile, kpi };
