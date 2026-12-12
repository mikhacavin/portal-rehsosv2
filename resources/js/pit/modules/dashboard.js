import { $, I, fmt, money, date, dateLabel, esc, pitAsset } from '../core.js';
import { DATA } from '../data/demo.js';
import { account, pitDB, until, pct, percent, sorted, upcoming } from '../state.js';
import { agendaItem, newsItem } from '../components.js';
import { lkQuickLinks } from './direktori-tautan.js';
import { ocReadPhoto } from './direktori-pejabat.js';

// Dashboard-only KPI cards: totals, realization and remaining amount are derived from account.
function dashKpi(label,v,t,blue=false){
 const p=pct(v,t),remaining=Math.max(0,t-v),r=blue?money: n=>fmt(n)+' PM';
 return `<article class="dash-kpi ${blue?'blue':''}">
 <div class="dash-kpi-head"><h3>${I(blue?'chart':'users','ico sm')} ${esc(label)}</h3><strong class="dash-kpi-rate">${percent(p)}</strong></div>
 <div class="dash-kpi-numbers"><div><span>${blue?'Total pagu':'Target penerima manfaat'}</span><strong>${r(t)}</strong></div><div class="dash-real"><span>${blue?'Realisasi belanja':'Realisasi penerima manfaat'}</span><strong>${r(v)}</strong></div></div>
 <progress class="dash-progress" value="${Math.max(0,Math.min(100,p))}" max="100" aria-label="${esc(label)}: ${percent(p)}"></progress>
 <div class="dash-progress-legend"><span><i class="dash-legend-dot"></i> Realisasi <strong>${percent(p)}</strong></span><span><i class="dash-legend-dot remainder"></i> ${blue?'Sisa pagu':'Sisa target'} <strong>${r(remaining)}</strong></span></div></article>`;
}
// Sample banners are embedded SVG illustrations, not actual announcements.
// Separate key prevents changes on existing PIT pages from overwriting the banner collection.
async function dashLoadBanners(){
 const db=await pitDB();if(!db)return;
 await new Promise(resolve=>{try{const req=db.transaction('sessions','readonly').objectStore('sessions').get('dashboard-banners');req.onsuccess=()=>{if(Array.isArray(req.result))DATA.banners=req.result;resolve()};req.onerror=()=>resolve()}catch{resolve()}});
}
async function dashPersistBanners(){
 const db=await pitDB();if(!db)return false;
 return new Promise(resolve=>{try{const tx=db.transaction('sessions','readwrite');tx.oncomplete=()=>resolve(true);tx.onerror=()=>resolve(false);tx.onabort=()=>resolve(false);tx.objectStore('sessions').put(DATA.banners,'dashboard-banners')}catch{resolve(false)}});
}
const BANNER={index:0,paused:typeof matchMedia==='function'&&matchMedia('(prefers-reduced-motion: reduce)').matches,hover:false,timer:null};
function dashBannerRender(){
 if(!$('#bannerImage'))return;
 const banners=DATA.banners;
 BANNER.index=banners.length?((BANNER.index%banners.length)+banners.length)%banners.length:0;
 const item=banners[BANNER.index];
 $('#bannerImage').src=pitAsset(item?item.image:'assets/media/banner/empty.svg');
 $('#bannerImage').alt=item?item.title:'Belum ada banner aktif';
 $('#bannerTitle').textContent=item?item.title:'Belum ada informasi';
 $('#bannerDescription').textContent=item?item.desc:'Banner dapat ditambahkan oleh pengelola.';
 $('#bannerCount').textContent=banners.length? (BANNER.index+1)+' / '+banners.length:'0 / 0';
 $('#bannerDots').innerHTML=banners.map((b,i)=>`<button type="button" class="dash-dot-btn ${i===BANNER.index?'active':''}" data-banner-index="${i}" aria-pressed="${i===BANNER.index}" aria-label="Banner ${i+1}"></button>`).join('');
 $('#bannerPrev').hidden=$('#bannerNext').hidden=banners.length<2;
 $('#bannerPause').textContent=BANNER.paused?'▶':'Ⅱ';
 $('#bannerPause').setAttribute('aria-label',BANNER.paused?'Putar slider':'Jeda slider');
 $('#bannerPause').title=BANNER.paused?'Putar slider':'Jeda slider';
 $('#bannerManage').hidden=account.role!=='Admin/PP';
}
function dashBannerStep(i){BANNER.index+=i;dashBannerRender()}
function dashBannerAdminList(){
 $('#bannerAdminList').innerHTML=DATA.banners.map((b,i)=>`<div class="dash-admin-row"><img src="${esc(pitAsset(b.image))}" alt=""><div class="grow flex-1 min-w-0"><strong class="small">${esc(b.title)}</strong><p class="tiny muted">Slide ${i+1}</p></div><button type="button" class="btn danger sm" data-banner-remove="${esc(b.id)}">Hapus</button></div>`).join('')||'<span class="muted small">Belum ada banner.</span>';
}
function dashBindBanner(){
 $('#bannerPrev').onclick=()=>dashBannerStep(-1);$('#bannerNext').onclick=()=>dashBannerStep(1);
 $('#bannerPause').onclick=()=>{BANNER.paused=!BANNER.paused;dashBannerRender()};
 $('#bannerCarousel').addEventListener('mouseenter',()=>BANNER.hover=true);
 $('#bannerCarousel').addEventListener('mouseleave',()=>BANNER.hover=false);
 $('#bannerCarousel').addEventListener('keydown',e=>{if(e.key==='ArrowLeft'||e.key==='ArrowRight'){e.preventDefault();dashBannerStep(e.key==='ArrowLeft'?-1:1)}});
 $('#bannerDots').addEventListener('click',e=>{let b=e.target.closest('[data-banner-index]');if(b){BANNER.index=Number(b.dataset.bannerIndex);dashBannerRender()}});
 $('#bannerManage').onclick=()=>{if(account.role!=='Admin/PP')return;$('#bannerStatus').textContent='';dashBannerAdminList();$('#bannerDialog').showModal()};
 $('#bannerForm').onsubmit=async e=>{
  e.preventDefault();if(account.role!=='Admin/PP')return;
  const f=$('#bannerFile').files[0],title=$('#bannerInputTitle').value.trim(),desc=$('#bannerInputDesc').value.trim();
  if(!f||!title)return;
  if(!['image/jpeg','image/png','image/webp'].includes(f.type)||f.size>2*1024*1024||!f.size){$('#bannerStatus').textContent='Pilih JPG, PNG, atau WebP hingga 2 MB.';return}
  $('#bannerSubmit').disabled=true;
  try{const image=await ocReadPhoto(f);DATA.banners.push({id:'b-'+Date.now(),title,desc,image});BANNER.index=DATA.banners.length-1;dashBannerRender();dashBannerAdminList();$('#bannerForm').reset();const saved=await dashPersistBanners();$('#bannerStatus').textContent=saved?'Banner berhasil ditambahkan.':'Banner ditambahkan; penyimpanan browser tidak tersedia.'}
  catch{$('#bannerStatus').textContent='Gambar tidak dapat dibaca.'}
  finally{$('#bannerSubmit').disabled=false}
 };
 $('#bannerAdminList').addEventListener('click',async e=>{const b=e.target.closest('[data-banner-remove]');if(!b||account.role!=='Admin/PP')return;DATA.banners=DATA.banners.filter(a=>a.id!==b.dataset.bannerRemove);dashBannerRender();dashBannerAdminList();const saved=await dashPersistBanners();$('#bannerStatus').textContent=saved?'Banner dihapus.':'Banner dihapus sementara.'});
 BANNER.timer=setInterval(()=>{if(!BANNER.paused&&!BANNER.hover&&!document.hidden&&!$('#bannerDialog').open&&!$('#bannerCarousel').contains(document.activeElement)&&DATA.banners.length>1)dashBannerStep(1)},5000);
}


function renderDashboard(){const central=account.role!=='Satker';$('#todayLabel').textContent=date(DATA.asOf).toLocaleDateString('id-ID',{weekday:'long',day:'numeric',month:'long',year:'numeric',timeZone:'Asia/Jakarta'});const greeting=DATA.hour<11?'pagi':DATA.hour<15?'siang':DATA.hour<18?'sore':'malam';$('#welcome').textContent=`Selamat ${greeting}, ${account.name}!`;const next=upcoming().find(a=>a.deadline);$('#deadlineSlot').innerHTML=next?`<div class="alert attention deadline">${I('clock')}<div class="grow flex-1 min-w-0 deadline-copy"><strong>Tenggat terdekat</strong><p>${esc(next.title)} · ${dateLabel(next.date)}</p></div><span class="pill attention" style="background:#E3D9E6">${until(next.date)}</span><button class="btn ghost sm" data-open="${next.id}">Detail ${I('chevron','ico sm')}</button></div>`:`<div class="alert">${I('check')}<div><strong>Tidak ada tenggat terdekat</strong></div></div>`;$('#quickLinks').innerHTML=lkQuickLinks();$('#agendaList').innerHTML=upcoming().slice(0,4).map(agendaItem).join('')||'<div class="empty">Tidak ada agenda mendatang</div>';$('#kpiTitle').textContent=central?'Ringkasan Kinerja Ditjen':'Ringkasan Kinerja Satker';$('#kpiSubtitle').textContent=central?'Agregat Ditjen Rehabilitasi Sosial':account.name;$('#kpiPair').innerHTML=dashKpi('Capaian Penerima Manfaat',account.pm,account.target,false)+dashKpi('Realisasi Anggaran',account.realisasi,account.pagu,true);$('#kpiDate').textContent='Data per '+dateLabel(DATA.period);$('#agendaCount').textContent=upcoming().length+' agenda';dashBannerRender();$('#newsList').innerHTML=sorted(DATA.news).slice(0,2).map(newsItem).join('');}


export { renderDashboard, dashLoadBanners, dashBindBanner };
