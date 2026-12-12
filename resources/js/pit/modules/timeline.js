import { $, I, date, dateLabel, esc, PIT_PAGE } from '../core.js';
import { DATA } from '../data/demo.js';
import { account, pitPersistEdit, days, until, upcoming } from '../state.js';
import { render, showPage, pitRefreshClock } from '../app.js';

const TL={year:Number(DATA.asOf.slice(0,4)),month:Number(DATA.asOf.slice(5,7))-1,view:'calendar',category:'all',editing:null};
const tlNames=['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
const tlCat=a=>['Pelaporan','Anggaran','Agenda','Deadline'].includes(a.category)?a.category:'Agenda';
const tlClass=a=>'tl-'+tlCat(a).toLowerCase();
const tlDate=(y,m,d)=>String(y).padStart(4,'0')+'-'+String(m+1).padStart(2,'0')+'-'+String(d).padStart(2,'0');
const tlMonthKey=()=>tlDate(TL.year,TL.month,1).slice(0,7);
const tlTag=a=>'<span class="tl-cat '+tlClass(a)+'">'+tlCat(a)+'</span>';
const tlOrder=(a,b)=>a.date.localeCompare(b.date)||Number(b.deadline)-Number(a.deadline)||a.title.localeCompare(b.title);
const tlFiltered=()=>DATA.agendas.filter(a=>TL.category==='all'||tlCat(a)===TL.category).sort(tlOrder);
const tlMonthEvents=()=>tlFiltered().filter(a=>a.date.startsWith(tlMonthKey()));
const tlUpcoming=()=>tlFiltered().filter(a=>days(a.date)>=0);
const tlIsPP=()=>account.role==='Admin/PP';
function tlCells(y,m){let first=new Date(Date.UTC(y,m,1)),offset=(first.getUTCDay()+6)%7,daysInMonth=new Date(Date.UTC(y,m+1,0)).getUTCDate(),count=Math.ceil((offset+daysInMonth)/7)*7;return Array.from({length:count},(_,i)=>{let day=i-offset+1;return{day,inMonth:day>=1&&day<=daysInMonth,iso:day>=1&&day<=daysInMonth?tlDate(y,m,day):null,last:i>=count-7}})}
function tlMonthStep(delta){let d=new Date(Date.UTC(TL.year,TL.month+delta,1));TL.year=d.getUTCFullYear();TL.month=d.getUTCMonth();renderTL()}
function tlResetDate(){TL.year=Number(DATA.asOf.slice(0,4));TL.month=Number(DATA.asOf.slice(5,7))-1;}
function tlDateBlock(a){return '<span class="date-block"><strong>'+Number(a.date.slice(-2))+'</strong><span>'+date(a.date).toLocaleDateString('id-ID',{month:'short',timeZone:'Asia/Jakarta'})+'</span></span>'}
function tlCountdown(a){if(!a.deadline)return '';return '<span class="pill tl-count '+(days(a.date)<0?'danger':days(a.date)<=3?'attention':'outline')+'">'+until(a.date)+'</span>'}
function renderTL(){
 $('#tlRoleLabel').textContent='Akun '+account.role+' · '+(tlIsPP()?'Kelola':'Baca');$('#tlAdd').hidden=!tlIsPP();
 $('#tlMonth').textContent=tlNames[TL.month]+' '+TL.year;$('#tlTodayLabel').textContent='Hari ini: '+dateLabel(DATA.asOf)+' (WIB)';
 $('#tlCategory').value=TL.category;
 document.querySelectorAll('[data-tl-view]').forEach(b=>{let active=b.dataset.tlView===TL.view;b.classList.toggle('active',active);b.setAttribute('aria-pressed',String(active))});
 let events=tlMonthEvents();
 $('#tlCalendar').hidden=TL.view!=='calendar';$('#tlList').hidden=TL.view!=='list';
 if(TL.view==='calendar'){
 let cells=tlCells(TL.year,TL.month);let head=['Sen','Sel','Rab','Kam','Jum','Sab','Min'].map(d=>'<div class="tl-weekday">'+d+'</div>').join('');
 $('#tlCalendar').innerHTML='<div class="tl-calendar" aria-label="Kalender '+tlNames[TL.month]+' '+TL.year+'">'+head+cells.map(c=>{
  if(!c.inMonth)return '<div class="tl-day outside '+(c.last?'last-week':'')+'" aria-hidden="true"></div>';
  let es=events.filter(e=>e.date===c.iso),today=c.iso===DATA.asOf;return '<div class="tl-day '+(today?'is-today ':'')+(es.length?'has-event ':'')+(c.last?'last-week':'')+'"><div class="tl-day-top"><span class="tl-date-num" '+(today?'aria-current="date" aria-label="Hari ini"':'')+'>'+c.day+'</span>'+(tlIsPP()?'<button class="tl-day-add" data-tl-add="'+c.iso+'" aria-label="Tambah agenda '+dateLabel(c.iso)+'">'+I('plus','ico sm')+'</button>':'')+'</div>'+es.map(e=>'<button class="tl-event '+tlClass(e)+'" data-open="'+e.id+'" title="'+esc(e.title)+'">'+esc(e.short||e.title)+'</button>').join('')+'</div>'
 }).join('')+'</div>';
 }else{$('#tlList').innerHTML='<div class="card-title"><h3>Daftar Agenda · '+tlNames[TL.month]+' '+TL.year+'</h3><span class="pill outline">'+events.length+' agenda</span></div>'+(events.length?events.map(e=>'<button class="tl-list-row" data-open="'+e.id+'">'+tlDateBlock(e)+'<span class="grow flex-1 min-w-0">'+tlTag(e)+'<h4>'+esc(e.title)+'</h4><small>'+esc(e.where)+' · '+esc(e.time)+'</small></span>'+tlCountdown(e)+I('chevron','ico sm')+'</button>').join(''):'<div class="empty">'+I('calendar','ico lg')+'<strong>Belum ada agenda</strong><p class="small muted">Tidak ada agenda pada bulan atau kategori yang dipilih.</p></div>')}
 let next=tlUpcoming(), visible=next.slice(0,4);
 $('#tlUpcoming').innerHTML=visible.length?visible.map(e=>'<button class="tl-upcoming" data-open="'+e.id+'">'+tlDateBlock(e)+'<span class="grow flex-1 min-w-0">'+tlTag(e)+'<h4>'+esc(e.title)+'</h4><small>'+esc(e.where)+'</small></span>'+tlCountdown(e)+'</button>').join(''):'<div class="empty">'+I('calendar','ico lg')+'<strong>Tidak ada agenda mendatang</strong><p class="small muted">Coba pilih kategori lain.</p></div>';
 $('#tlUpcomingMeta').textContent=next.length?'Menampilkan '+visible.length+' dari '+next.length+' agenda':'0 agenda mendatang';
}
function tlOpenForm(iso,editId=null){if(!tlIsPP())return;let e=editId?DATA.agendas.find(a=>a.id===editId):null;TL.editing=e?e.id:null;$('#tlForm').reset();$('#tlFormTitle').textContent=e?'Edit agenda':'Tambah agenda';$('#tlFormDate').value=e?e.date:(iso||((tlMonthKey()===DATA.asOf.slice(0,7))?DATA.asOf:tlMonthKey()+'-01'));if(e){$('#tlTitle').value=e.title;$('#tlFormCat').value=tlCat(e);$('#tlFormTime').value=(e.time.match(/^(\d\d)\.(\d\d)/)||[]).slice(1).join(':');$('#tlWhere').value=e.where;$('#tlDescription').value=e.desc;$('#tlIsDeadline').checked=e.deadline;}if($('#detailDialog').open)$('#detailDialog').close();$('#tlFormDialog').showModal();$('#tlTitle').focus()}
async function tlSave(e){e.preventDefault();if(!tlIsPP())return;let title=$('#tlTitle').value.trim(),iso=$('#tlFormDate').value,where=$('#tlWhere').value.trim(),time=$('#tlFormTime').value,category=$('#tlFormCat').value,desc=$('#tlDescription').value.trim();if(!title||!iso||!where)return;let record={id:TL.editing||'tl-'+Date.now(),date:iso,title,short:title,category,where,time:time?time.replace(':','.')+' WIB':'Waktu belum ditentukan',desc:desc||'Tidak ada keterangan tambahan.',deadline:category==='Deadline'||$('#tlIsDeadline').checked};let i=DATA.agendas.findIndex(x=>x.id===record.id);if(i>=0)DATA.agendas[i]=record;else DATA.agendas.push(record);$('#tlFormDialog').close();TL.year=Number(iso.slice(0,4));TL.month=Number(iso.slice(5,7))-1;TL.category='all';await pitPersistEdit();render();showPage('timeline',record.id)}
function bindTL(){document.querySelectorAll('[data-tl-view]').forEach(b=>b.onclick=()=>{TL.view=b.dataset.tlView;renderTL()});if(PIT_PAGE==='timeline'){$('#tlPrev').onclick=()=>tlMonthStep(-1);$('#tlNext').onclick=()=>tlMonthStep(1);$('#tlToday').onclick=()=>{pitRefreshClock();tlResetDate();renderTL()};$('#tlCategory').onchange=e=>{TL.category=e.target.value;renderTL()};$('#tlAdd').onclick=()=>tlOpenForm();$('#tlUpcomingAll').onclick=()=>{let n=tlUpcoming()[0];if(n){TL.year=Number(n.date.slice(0,4));TL.month=Number(n.date.slice(5,7))-1}TL.view='list';renderTL()}}$('#tlForm').onsubmit=tlSave;$('#tlFormCat').onchange=e=>{if(e.target.value==='Deadline')$('#tlIsDeadline').checked=true};document.addEventListener('click',e=>{let add=e.target.closest('[data-tl-add]'),edit=e.target.closest('[data-tl-edit]');if(add)tlOpenForm(add.dataset.tlAdd);if(edit)tlOpenForm(null,edit.dataset.tlEdit)})}


export { TL, renderTL, bindTL, tlIsPP, tlMonthKey, tlResetDate };
