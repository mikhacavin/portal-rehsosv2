import { $, I, date, dateLabel, esc, pitClock, PIT_ROUTES, PIT_PAGE } from './core.js';
import { DATA } from './data/demo.js';
import { account, unread, history, pitSessionGet, pitSetAccount, pitSetUnread, pitLoad, until, sorted } from './state.js';
import { newsItem, tile } from './components.js';
import { TL, renderTL, bindTL, tlIsPP, tlMonthKey, tlResetDate } from './modules/timeline.js';
import { LK, lkStoredView, renderLK, bindLK, lkDetail } from './modules/direktori-tautan.js';
import { DC, dcRender, dcBind, dcReadable, dcVisible, dcDetail } from './modules/pusat-dokumen.js';
import { OC, ocRender, ocBind, ocDetail } from './modules/direktori-pejabat.js';
import { renderDashboard, dashLoadBanners, dashBindBanner } from './modules/dashboard.js';
import { renderTA, bindTA } from './modules/target-anggaran.js';

function renderCurrentPage(){
 if(PIT_PAGE==='performance')renderTA();
 if(PIT_PAGE==='timeline')renderTL();
 if(PIT_PAGE==='links')renderLK();
 if(PIT_PAGE==='docs')dcRender();
 if(PIT_PAGE==='people')ocRender();
}
function showPage(id,detail=null){
 if(!PIT_ROUTES[id])return;
 if(id!==PIT_PAGE){
  window.location.href=PIT_ROUTES[id]+(detail?'#detail='+encodeURIComponent(detail):'');
  return;
 }
 if($('#searchDialog').open)$('#searchDialog').close();
 if($('#detailDialog').open)$('#detailDialog').close();
 renderCurrentPage();closeSide();window.scrollTo({top:0,behavior:'instant'});
 if(detail)showDetail(detail);
}

function render(){$('#avatar').textContent=account.short;$('#profileName').textContent=account.name;$('#profileRole').textContent='Akun '+account.role;$('#workspaceNav').classList.toggle('hide',account.role!=='Admin/PP');if(PIT_PAGE==='dashboard')renderDashboard();$('#profileMenu').innerHTML='<div class="small muted" style="padding:7px 8px">Simulasi akun · bukan autentikasi</div>'+DATA.accounts.map(a=>`<button data-account="${a.id}"><span class="avatar" style="width:28px;height:28px">${a.short}</span><span class="grow flex-1 min-w-0"><b>${esc(a.name)}</b><br><span class="muted tiny">${a.role}</span></span>${a===account?I('check','ico sm'):''}</button>`).join('');$('#bellCount').textContent=unread.size;$('#bellCount').classList.toggle('hide',!unread.size)}
const menuLabels={dashboard:'Dashboard',performance:'Target dan Anggaran',timeline:'Timeline',links:'Direktori Tautan',docs:'Pusat Dokumen',people:'Direktori Pejabat',workspace:'Workspace Pengelola',news:'Informasi Portal',notifications:'Notifikasi'};
function showDetail(id,push=true){if(id==='dashboard'||id==='performance'||id==='timeline'||id==='links'||id==='docs'||id==='people'){showPage(id);return}if(push){if(!$('#detailDialog').open)history.length=0;history.push(id)}$('#backDetail').hidden=history.length<2;let title=menuLabels[id]||'',html='',sub='Pratinjau · Data ilustrasi';let a=DATA.agendas.find(x=>x.id===id),d=DATA.docs.find(x=>x.id===id),n=DATA.news.find(x=>x.id===id),l=DATA.links.find(x=>x.id===id);if(a){title=a.title;sub=a.category+' · '+dateLabel(a.date);html=`<p>${esc(a.desc)}</p><hr class="rule"><p><b>Tanggal:</b> ${dateLabel(a.date)}</p><p><b>Waktu:</b> ${esc(a.time)}</p><p><b>Lokasi/cakupan:</b> ${esc(a.where)}</p>${a.deadline?`<span class="pill attention">${until(a.date)}</span>`:''}`;if(tlIsPP())html+='<div style="margin-top:16px"><button class="btn outline sm" data-tl-edit="'+a.id+'">'+I('edit','ico sm')+' Edit agenda</button></div>'}
else if(d){if(dcReadable(d)){title=d.title;sub=d.category+' · '+dateLabel(d.date);html=dcDetail(d)}else{title='Akses ditolak';sub='Dokumen belum terbit';html='<div class="alert danger">Dokumen ini belum tersedia untuk akun pembaca.</div>'}}
else if(n){title=n.title;sub=n.category+' · '+dateLabel(n.date);html=`<p>${esc(n.desc)}</p>`;unread.delete(n.id);pitSetUnread();render()}
else if(l){title=l.title;sub=l.category;html=lkDetail(l)}
else if(DATA.people.some(p=>p.id===id)){let p=DATA.people.find(p=>p.id===id);title='Profil pejabat';sub=p.unit;html=ocDetail(p)}
else if(id==='news'||id==='notifications'){html=sorted(DATA.news).map(newsItem).join('');if(id==='notifications')html+='<button class="btn outline" id="markRead" style="margin-top:12px">Tandai semua dibaca</button>'}else if(id==='workspace'){html=account.role==='Admin/PP'?'<div class="empty">'+I('settings','ico lg')+'<strong>Workspace Pengelola</strong><p class="small muted">Pengelolaan agenda, dokumen, dan publikasi data belum diimplementasikan.</p></div>':'<div class="alert danger">Akses khusus Admin/PP.</div>'}else return;$('#detailTitle').textContent=title;$('#detailSubtitle').textContent=sub;$('#detailBody').innerHTML=html;if($('#searchDialog').open)$('#searchDialog').close();if(!$('#detailDialog').open)$('#detailDialog').showModal();closeSide()}
const mobile=()=>matchMedia('(max-width:850px)').matches;function syncSide(){const isOpen=mobile()?$('#sidebar').classList.contains('open'):!$('#shell').classList.contains('collapsed');$('#sidebarToggle').setAttribute('aria-expanded',String(isOpen));$('#sidebarToggle').setAttribute('aria-label',isOpen?'Ciutkan navigasi':'Buka navigasi')};function closeSide(){$('#sidebar').classList.remove('open');$('#mobileShade').classList.remove('show');syncSide()};$('#sidebarToggle').onclick=()=>{if(mobile()){const open=$('#sidebar').classList.toggle('open');$('#mobileShade').classList.toggle('show',open)}else $('#shell').classList.toggle('collapsed');syncSide()};$('#mobileShade').onclick=closeSide;matchMedia('(max-width:850px)').addEventListener('change',closeSide);
function toggleProfile(open){$('#profileMenu').classList.toggle('hide',!open);$('#profileButton').setAttribute('aria-expanded',String(open))}$('#profileButton').onclick=()=>toggleProfile($('#profileMenu').classList.contains('hide'));
function search(){let q=$('#searchInput').value.trim().toLowerCase();const items=[...Object.entries(menuLabels).filter(([id])=>id!=='workspace'||account.role==='Admin/PP').map(([id,title])=>({id,title,sub:'Menu'})),...DATA.agendas.map(x=>({...x,sub:'Agenda'})),...dcVisible().map(x=>({...x,sub:'Dokumen'})),...DATA.links.map(x=>({...x,sub:'Tautan'})),...DATA.news.map(x=>({...x,sub:'Informasi'})),...DATA.people.map(x=>({id:x.id,title:x.name,desc:x.role+' '+x.unit,sub:'Pejabat'}))];let found=items.filter(x=>(x.title+' '+x.sub+' '+(x.desc||'')).toLowerCase().includes(q)).slice(0,12);$('#searchResults').innerHTML=found.map(x=>tile(x.id,'search',x.title,x.sub)).join('')||'<p class="muted small" style="margin-top:14px">Tidak ada hasil pencarian.</p>'}function openSearch(){search();$('#searchDialog').showModal();$('#searchInput').focus()};$('#openSearch').onclick=openSearch;$('#searchInput').oninput=search;$('#bellButton').onclick=()=>showDetail('notifications');$('#backDetail').onclick=()=>{history.pop();showDetail(history.at(-1),false)};
document.addEventListener('click',e=>{let op=e.target.closest('[data-open]'),cl=e.target.closest('[data-close]'),ac=e.target.closest('[data-account]');if(op&&!op.matches('a[href]'))showDetail(op.dataset.open);if(cl)document.getElementById(cl.dataset.close).close();if(ac){pitSetAccount(ac.dataset.account);toggleProfile(false);render();renderCurrentPage()}if(e.target.id==='markRead'){unread.clear();pitSetUnread();render();showDetail('notifications',false)}if(!e.target.closest('.popover'))toggleProfile(false)});document.addEventListener('keydown',e=>{if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'){e.preventDefault();if(!$('#searchDialog').open)openSearch()}if(e.key==='Escape'){toggleProfile(false);closeSide()}});// Also update when the browser stays open across midnight or returns from sleep.
function pitRefreshClock(now=new Date()){
  const next=pitClock(now),previous=DATA.asOf,dayChanged=next.asOf!==previous;
  if(!dayChanged&&next.hour===DATA.hour)return false;
  const followedCurrentMonth=tlMonthKey()===previous.slice(0,7);
  DATA.asOf=next.asOf;DATA.hour=next.hour;
  if(dayChanged&&followedCurrentMonth)tlResetDate();
  render();
  if(dayChanged&&PIT_PAGE==='timeline')renderTL();
  return true;
}

async function pitInit(){
 await pitLoad();if(PIT_PAGE==='dashboard')await dashLoadBanners();
 render();syncSide();if(PIT_PAGE==='dashboard')dashBindBanner();if(PIT_PAGE==='performance')bindTA();bindTL();bindLK();dcBind();ocBind();
 const hash=new URLSearchParams(window.location.hash.slice(1)),detail=hash.get('detail');
 if(detail){
  if(PIT_PAGE==='timeline'){
   const item=DATA.agendas.find(a=>a.id===detail);
   if(item){TL.year=Number(item.date.slice(0,4));TL.month=Number(item.date.slice(5,7))-1}
  }
  if(PIT_PAGE==='docs'){const item=DATA.docs.find(d=>d.id===detail);if(item)DC.scope=item.scope}
  if(PIT_PAGE==='people'&&DATA.people.some(p=>p.id===detail&&p.group==='sentra'))OC.tab='sentra';
 }
 showPage(PIT_PAGE,detail);
 if(detail)window.history.replaceState(null,'',window.location.pathname+window.location.search);
}
pitInit().catch(console.error);window.addEventListener('pageshow',async e=>{if(e.persisted){await pitLoad();if(PIT_PAGE==='dashboard')await dashLoadBanners();pitSetAccount(pitSessionGet('pit.multi.account')||account.id);try{const saved=JSON.parse(pitSessionGet('pit.multi.unread'));if(Array.isArray(saved))unread=new Set(saved)}catch{}LK.view=lkStoredView();render();renderCurrentPage()}});setInterval(pitRefreshClock,30000);window.addEventListener('focus',()=>pitRefreshClock());document.addEventListener('visibilitychange',()=>{if(!document.hidden)pitRefreshClock()});


export { render, showPage, renderCurrentPage, showDetail, pitRefreshClock, pitInit };
