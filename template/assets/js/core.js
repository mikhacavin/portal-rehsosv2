'use strict';
const $=s=>document.querySelector(s), I=(id,cls='ico')=>`<svg class="${cls}" aria-hidden="true"><use href="#i-${id}"/></svg>`, fmt=n=>n.toLocaleString('id-ID'), money=n=>'Rp'+fmt(n), date=s=>new Date(s+'T12:00:00+07:00'), dateLabel=s=>date(s).toLocaleDateString('id-ID',{day:'numeric',month:'long',year:'numeric',timeZone:'Asia/Jakarta'}), esc=s=>String(s).replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
// Calendar and dashboard share a live WIB clock. Reporting periods and sample agenda dates remain unchanged.
const PIT_TIME_ZONE='Asia/Jakarta';
const pitClockFormatter=new Intl.DateTimeFormat('en-GB',{timeZone:PIT_TIME_ZONE,year:'numeric',month:'2-digit',day:'2-digit',hour:'2-digit',hourCycle:'h23'});
function pitClock(now=new Date()){
  const parts=Object.fromEntries(pitClockFormatter.formatToParts(now).filter(p=>p.type!=='literal').map(p=>[p.type,p.value]));
  return {asOf:parts.year+'-'+parts.month+'-'+parts.day,hour:Number(parts.hour)};
}
// Each destination is a separate HTML document, not a hidden SPA panel.
const PIT_ROUTES={"dashboard": "index.html", "performance": "target-anggaran.html", "timeline": "timeline.html", "links": "direktori-tautan.html", "docs": "pusat-dokumen.html", "people": "direktori-pejabat.html"};
const PIT_PAGE=document.body.dataset.page || 'dashboard';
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
