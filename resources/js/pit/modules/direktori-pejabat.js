import { $, I, dateLabel, esc, PIT_PAGE, pitAsset } from '../core.js';
import { DATA } from '../data/demo.js';
import { account, pitPersistEdit } from '../state.js';
import { showPage, showDetail } from '../app.js';

// Native HTML/CSS nodes + SVG connectors. No external scripts or remote photos.
const OC={tab:'org',collapsed:new Set(),query:'',sentraQuery:'',region:'all',type:'all',scale:1,fit:true,layout:null,editing:null};
const ocIsPP=()=>account.role==='Admin/PP';
const ocPeople=()=>DATA.people.filter(p=>p.group==='pusat');
const ocChildren=id=>ocPeople().filter(p=>pitOrgParent(p)===String(id)).sort((a,b)=>(a.sort_order||0)-(b.sort_order||0));
const ocMatch=(p,q)=>[p.name,p.role,p.unit,p.location].some(s=>String(s||'').toLowerCase().includes(q.trim().toLowerCase()));
// Supports embedded demo portraits and Laravel Storage::url() / HTTPS photo URLs.
function ocPhotoSrc(p){let v=String(p.photo_url||p.photo||'').trim();if(/^data:image\/(jpeg|png|webp);base64,[A-Za-z0-9+/=]+$/.test(v))return v;if(/^assets\/media\/pejabat\/p\d+\.(jpg|png|webp)$/.test(v)||/^\/(?!\/)/.test(v))return pitAsset(v);try{let u=new URL(v);return ['http:','https:'].includes(u.protocol)&&!u.username&&!u.password?u.href:''}catch{return ''}}
const ocPhoto=p=>{let src=ocPhotoSrc(p);return src?'<img class="oc-photo" alt="Foto '+esc(p.name)+'" src="'+esc(src)+'">':'<span class="oc-photo">'+I('users','ico lg')+'</span>'};
/**
 * PIT OrgChart Layout — standalone, dependency-free, database-friendly.
 *
 * Data: [{ id, parent_id: null|string|number, placement, sort_order, ...profile }]
 * placement: "below" (default), "side-right", or "side-left".
 * parent_id describes the real organizational reporting relationship; placement
 * describes only the visual arrangement. "parent" is accepted for old fixtures.
 *
 * Example: Dirjen id=1; Sekretaris parent_id=1 placement="side-right";
 * all direktorat parent_id=1 placement="below".
 */
const PIT_ORG_LAYOUT = Object.freeze({
  paddingX:22, paddingTop:48, paddingBottom:24,
  rootWidth:244, rootHeight:145,
  nodeWidth:184, nodeHeight:166,
  sideWidth:224, sideHeight:142,
  siblingGap:16, levelGap:88,
  sideGapX:105, sideGapY:42, afterSideGap:68,
  avatarOverlap:31, rootAvatarOverlap:36
});

function pitOrgParent(person) {
  const value=person.parent_id !== undefined ? person.parent_id : person.parent;
  return value===null || value===undefined || value==='' ? null : String(value);
}

/** Pure layout calculation: outputs nodes, SVG path strings, width and height. */
function pitOrgLayout(people, collapsed = new Set(), options = {}) {
  const c={...PIT_ORG_LAYOUT,...options};
  const data=people.map(p=>({...p,id:String(p.id),parent_id:pitOrgParent(p)}));
  const hidden=new Set([...collapsed].map(String));
  const children=new Map();
  for(const p of data) {
    if(!children.has(p.parent_id))children.set(p.parent_id,[]);
    children.get(p.parent_id).push(p);
  }
  const order=(a,b)=>(Number(a.sort_order)||0)-(Number(b.sort_order)||0);
  for(const list of children.values())list.sort(order);
  const root=(children.get(null)||[])[0];
  if(!root)return {nodes:[],paths:[],width:0,height:0};
  const visited=new Set();
  function tree(p,depth=0,side=false){
    // Prevent malformed or circular input from recursing indefinitely.
    if(visited.has(p.id))return null;
    visited.add(p.id);
    const w=depth===0?c.rootWidth:side?c.sideWidth:c.nodeWidth;
    const h=depth===0?c.rootHeight:side?c.sideHeight:c.nodeHeight;
    const n={...p,x:-w/2,y:0,w,h,depth,side};
    const nodes=[n],paths=[];
    let left=n.x,right=n.x+w,bottom=h;
    function merge(t,dx,dy){
      for(const x of t.nodes)nodes.push({...x,x:x.x+dx,y:x.y+dy});
      for(const seg of t.paths)paths.push(seg.map(([x,y])=>[x+dx,y+dy]));
      left=Math.min(left,t.left+dx);right=Math.max(right,t.right+dx);
      bottom=Math.max(bottom,t.bottom+dy);
    }
    const sub=hidden.has(p.id)?[]:(children.get(p.id)||[]);
    const aside=[],below=[];
    for(const child of sub){
      const placement=child.placement||'below';
      const sideChild=placement==='side-right'||placement==='side-left';
      const t=tree(child,depth+1,sideChild);
      if(t)(sideChild?aside:below).push({t,placement});
    }
    let spineEnd=h;
    // Side branches attach to the parent's vertical spine, not to the row of siblings.
    let cursor=h+c.sideGapY;
    for(const {t,placement} of aside){
      const sideRight=placement==='side-right';
      const dx=sideRight?Math.max(c.sideGapX,w/2+25)-t.left: -Math.max(c.sideGapX,w/2+25)-t.right;
      const dy=cursor,attachment=dy+t.root.h/2;
      merge(t,dx,dy);
      const edge=dx+(sideRight?t.root.x:t.root.x+t.root.w);
      paths.push([[0,attachment],[edge,attachment]]);
      spineEnd=Math.max(spineEnd,attachment);
      cursor=dy+t.bottom+c.sideGapY;
    }
    if(below.length){
      const total=below.reduce((s,{t})=>s+t.right-t.left,0)+c.siblingGap*(below.length-1);
      let x=-total/2;
      const top=Math.max(h+c.levelGap,aside.length?bottom+c.afterSideGap:0);
      const topOfAvatar=top-c.avatarOverlap;
      const bar=(Math.max(h,aside.length?bottom:h)+topOfAvatar)/2;
      const centers=[];
      for(const {t} of below){
        const dx=x-t.left;
        merge(t,dx,top);
        centers.push(dx);
        paths.push([[dx,bar],[dx,topOfAvatar]]);
        x+=t.right-t.left+c.siblingGap;
      }
      paths.push([[Math.min(0,...centers),bar],[Math.max(0,...centers),bar]]);
      spineEnd=Math.max(spineEnd,bar);
    }
    if(spineEnd>h)paths.push([[0,h],[0,spineEnd]]);
    return {root:n,nodes,paths,left,right,bottom};
  }
  const t=tree(root);const shiftX=c.paddingX-t.left,shiftY=c.paddingTop;
  const nodes=t.nodes.map(n=>({...n,x:n.x+shiftX,y:n.y+shiftY}));
  const paths=t.paths.map(seg=>seg.map(([x,y],index)=>(index?'L':'M')+' '+(x+shiftX)+' '+(y+shiftY)).join(' '));
  return {nodes,paths,width:Math.ceil(t.right-t.left+2*c.paddingX),height:Math.ceil(t.bottom+c.paddingTop+c.paddingBottom)};
}


function ocLayout(){return pitOrgLayout(ocPeople(),OC.collapsed)}
function ocApplyScale(center=true){let vp=$('#ocViewport'),stage=$('#ocStage'),world=$('#ocWorld'),l=OC.layout;if(!l)return;let oldWidth=stage.offsetWidth||1,oldHeight=stage.offsetHeight||1,cx=(vp.scrollLeft+vp.clientWidth/2)/oldWidth,cy=(vp.scrollTop+vp.clientHeight/2)/oldHeight;if(OC.fit&&l.width&&l.height)OC.scale=Math.min(1,Math.max(.25,Math.min((vp.clientWidth-16)/l.width,(vp.clientHeight-12)/l.height)));let w=Math.ceil(l.width*OC.scale),h=Math.ceil(l.height*OC.scale);stage.style.width=w+'px';stage.style.height=h+'px';world.style.width=l.width+'px';world.style.height=l.height+'px';world.style.transform='scale('+OC.scale+')';$('#ocZoomValue').textContent=Math.round(OC.scale*100)+'%';if(center){vp.scrollLeft=Math.max(0,cx*w-vp.clientWidth/2);vp.scrollTop=Math.max(0,cy*h-vp.clientHeight/2)}}
function ocOrgRender(){let l=OC.layout=ocLayout(),q=OC.query.trim(),matched=ocPeople().filter(p=>ocMatch(p,q));$('#ocWorld').innerHTML='<svg class="oc-lines" width="'+l.width+'" height="'+l.height+'" viewBox="0 0 '+l.width+' '+l.height+'" aria-hidden="true">'+l.paths.map(p=>'<path d="'+p+'" fill="none" stroke="#A1B3A5" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>').join('')+'</svg>'+l.nodes.map((n,i)=>{let children=ocChildren(n.id),closed=OC.collapsed.has(n.id);return '<article id="ocNode-'+n.id+'" class="oc-node '+(n.depth===0?'root':n.side?'side-node':i%2===0?'blue-node':'')+(q?(ocMatch(n,q)?' match':' dim'):'')+'" style="left:'+n.x+'px;top:'+n.y+'px;width:'+n.w+'px;height:'+n.h+'px"><button class="oc-node-main" data-open="'+n.id+'" title="'+esc(n.role)+' · '+esc(n.name)+'"><span class="oc-photo-wrap">'+ocPhoto(n)+'</span><span class="oc-role">'+esc(n.shortRole||n.role)+'</span><span class="oc-name">'+esc(n.name)+'</span></button>'+(children.length?'<button class="oc-toggle" data-oc-toggle="'+n.id+'" aria-expanded="'+!closed+'" aria-label="'+(closed?'Perluas':'Ciutkan')+' cabang '+esc(n.role)+'" title="'+(closed?'Perluas cabang':'Ciutkan cabang')+'">'+(closed?'+':'−')+'</button>':'')+'</article>'}).join('');$('#ocOrgCount').textContent=q?matched.length+' hasil pencarian · '+l.nodes.length+' pejabat terlihat':l.nodes.length+' dari '+ocPeople().length+' pejabat pusat';ocApplyScale(false)}
function ocZoom(step){OC.fit=false;OC.scale=Math.min(2,Math.max(.30,OC.scale+step));ocApplyScale(true)}
function ocFocusMatch(){let q=OC.query.trim(),p=q&&ocPeople().find(p=>ocMatch(p,q));if(!p)return;OC.collapsed.clear();OC.fit=false;OC.scale=Math.max(.85,OC.scale);ocOrgRender();let node=$('#ocNode-'+p.id);if(node)node.scrollIntoView({behavior:'smooth',block:'center',inline:'center'})}
const ocSentra=()=>DATA.people.filter(p=>p.group==='sentra');
const ocSentraFiltered=()=>ocSentra().filter(p=>(OC.region==='all'||p.region===OC.region)&&(OC.type==='all'||p.type===OC.type)&&ocMatch(p,OC.sentraQuery));
function ocSentraRender(){let regions=[...new Set(ocSentra().map(p=>p.region).filter(Boolean))].sort();if(!regions.includes(OC.region)&&OC.region!=='all')OC.region='all';let list=ocSentraFiltered();$('#ocRegion').innerHTML='<option value="all">Seluruh wilayah</option>'+regions.map(r=>'<option value="'+esc(r)+'">'+esc(r)+'</option>').join('');$('#ocRegion').value=OC.region;$('#ocType').value=OC.type;$('#ocSentraSearch').value=OC.sentraQuery;$('#ocSentraCount').textContent=list.length+' dari '+ocSentra().length+' Kepala Sentra';$('#ocSentraGrid').innerHTML=list.length?list.map(p=>'<article class="card oc-sentra"><div class="oc-sentra-top"><div class="oc-sentra-profile">'+ocPhoto(p)+'</div><div class="grow flex-1 min-w-0"><h3>'+esc(p.name)+'</h3><div class="oc-unit">'+esc(p.role)+'</div></div></div><div class="oc-loc">'+I('logo','ico sm')+esc(p.location||'Lokasi belum diisi')+'</div><div class="oc-sentra-actions"><button class="btn ghost sm" data-open="'+p.id+'">Lihat profil '+I('chevron','ico sm')+'</button><span class="pill '+(p.type==='Sentra Terpadu'?'success':'info')+'">'+esc(p.type)+'</span></div></article>').join(''):'<div class="card empty" style="grid-column:1/-1;padding:44px">'+I('users','ico lg')+'<strong>Tidak ada pejabat ditemukan</strong><p class="small muted">Coba kata kunci atau filter lain.</p></div>'}
function ocRender(){let org=OC.tab==='org';$('#ocRoleLabel').textContent='Akun '+account.role+' · '+(ocIsPP()?'Kelola':'Baca');$('#ocOrgPanel').hidden=!org;$('#ocSentraPanel').hidden=org;document.querySelectorAll('[data-oc-tab]').forEach(b=>{let a=b.dataset.ocTab===OC.tab;b.classList.toggle('active',a);b.setAttribute('aria-selected',String(a))});if(org)ocOrgRender();else ocSentraRender()}
function ocDetail(p){return '<div class="oc-profile"><div class="oc-profile-photo">'+ocPhoto(p)+'</div><div class="grow flex-1 min-w-0"><h3>'+esc(p.name)+'</h3><p>'+esc(p.role)+'</p><span class="pill outline" style="margin-top:9px">'+(p.sample?'Profil ilustratif':'Profil simulasi lokal')+'</span></div></div><div class="oc-detail-grid"><div><span>Satuan kerja</span><strong>'+esc(p.unit)+'</strong></div><div><span>Kelompok jabatan</span><strong>'+(p.group==='pusat'?'Pejabat pusat':'Kepala Sentra')+'</strong></div>'+(p.group==='sentra'?'<div><span>Lokasi</span><strong>'+esc(p.location||'Belum diisi')+'</strong></div><div><span>Jenis UPT</span><strong>'+esc(p.type)+'</strong></div>':'')+'<div><span>Mulai menjabat</span><strong>'+(p.start?dateLabel(p.start):'Belum diisi')+'</strong></div><div><span>Data diperbarui</span><strong>'+dateLabel(p.updated)+'</strong></div></div>'+(ocIsPP()?'<button class="btn primary" data-oc-edit="'+p.id+'">'+I('edit','ico sm')+' Edit profil</button>':'')}
function ocOpenForm(id){if(!ocIsPP())return;let p=DATA.people.find(x=>x.id===id);if(!p)return;OC.editing=id;$('#ocForm').reset();$('#ocUpload').setCustomValidity('');$('#ocFormPhoto').innerHTML=ocPhoto(p);$('#ocName').value=p.name;$('#ocOfficialRole').value=p.role;$('#ocUnit').value=p.unit;$('#ocStart').value=p.start||'';$('#ocUpdated').value=DATA.asOf;$('#ocSentraFields').hidden=p.group!=='sentra';$('#ocPlacementFields').hidden=p.group!=='pusat'||pitOrgParent(p)===null;$('#ocPlacement').value=p.placement||'below';$('#ocSortOrder').value=p.sort_order||0;$('#ocLocation').value=p.location||'';$('#ocRegionEdit').value=p.region||'';$('#ocTypeEdit').value=p.type||'Sentra';if($('#detailDialog').open)$('#detailDialog').close();$('#ocFormDialog').showModal();$('#ocName').focus()}
const ocValidPhoto=f=>!f||(['image/jpeg','image/png','image/webp'].includes(f.type)&&f.size>0&&f.size<=2*1024*1024);
function ocReadPhoto(f){return new Promise((resolve,reject)=>{let reader=new FileReader();reader.onload=()=>resolve(String(reader.result));reader.onerror=reject;reader.readAsDataURL(f)})}
async function ocSave(e){e.preventDefault();if(!ocIsPP())return;let p=DATA.people.find(x=>x.id===OC.editing),name=$('#ocName').value.trim(),role=$('#ocOfficialRole').value.trim(),unit=$('#ocUnit').value.trim(),updated=$('#ocUpdated').value,f=$('#ocUpload').files[0];if(!p||!name||!role||!unit||!updated)return;if(!ocValidPhoto(f)){$('#ocUpload').setCustomValidity('Gunakan JPG, PNG, atau WEBP berukuran maksimal 2 MB.');$('#ocUpload').reportValidity();return}let next={...p,name,role,shortRole:role===p.role?p.shortRole:role,unit,updated,start:$('#ocStart').value};if(p.group==='pusat'&&pitOrgParent(p)!==null){next.placement=['below','side-right','side-left'].includes($('#ocPlacement').value)?$('#ocPlacement').value:'below';next.sort_order=Math.max(0,Math.min(9999,Math.floor(Number($('#ocSortOrder').value)||0)))}if(p.group==='sentra')Object.assign(next,{location:$('#ocLocation').value.trim(),region:$('#ocRegionEdit').value.trim(),type:$('#ocTypeEdit').value});$('#ocSaveBtn').disabled=true;try{if(f){next.photo=await ocReadPhoto(f);next.photo_url='';next.sample=false}if(!ocIsPP())return;Object.assign(p,next);$('#ocFormDialog').close();await pitPersistEdit();if(PIT_PAGE==='people'){ocRender();showDetail(p.id)}else showPage('people',p.id)}catch{$('#ocUpload').setCustomValidity('Foto tidak dapat dibaca. Pilih file lain.');$('#ocUpload').reportValidity()}finally{$('#ocSaveBtn').disabled=false}}
function ocBind(){
 document.querySelectorAll('[data-oc-tab]').forEach(b=>b.onclick=()=>{OC.tab=b.dataset.ocTab;ocRender()});
 if(PIT_PAGE==='people'){
 $('#ocOrgSearch').oninput=e=>{OC.query=e.target.value;if(OC.query.trim())OC.collapsed.clear();ocOrgRender()};$('#ocOrgSearch').onkeydown=e=>{if(e.key==='Enter'){e.preventDefault();ocFocusMatch()}};
 $('#ocZoomIn').onclick=()=>ocZoom(.12);$('#ocZoomOut').onclick=()=>ocZoom(-.12);$('#ocFit').onclick=()=>{OC.fit=true;ocApplyScale(false);$('#ocViewport').scrollTo(0,0)};$('#ocExpand').onclick=()=>{OC.collapsed.clear();ocOrgRender()};
 $('#ocSentraSearch').oninput=e=>{OC.sentraQuery=e.target.value;ocSentraRender()};$('#ocRegion').onchange=e=>{OC.region=e.target.value;ocSentraRender()};$('#ocType').onchange=e=>{OC.type=e.target.value;ocSentraRender()};$('#ocReset').onclick=()=>{OC.sentraQuery='';OC.region='all';OC.type='all';ocSentraRender()};
 }
 $('#ocUpload').onchange=e=>{let f=e.target.files[0];e.target.setCustomValidity(ocValidPhoto(f)?'':'Gunakan JPG, PNG atau WEBP maksimal 2 MB.')};$('#ocForm').onsubmit=ocSave;
 document.addEventListener('click',e=>{let toggle=e.target.closest('[data-oc-toggle]'),edit=e.target.closest('[data-oc-edit]');if(toggle){let id=toggle.dataset.ocToggle;OC.collapsed.has(id)?OC.collapsed.delete(id):OC.collapsed.add(id);ocOrgRender()}if(edit)ocOpenForm(edit.dataset.ocEdit)});
 if(PIT_PAGE!=='people')return;
 let vp=$('#ocViewport'),drag=null;vp.addEventListener('pointerdown',e=>{if(e.pointerType!=='mouse'||e.button!==0||e.target.closest('button'))return;drag={x:e.clientX,y:e.clientY,left:vp.scrollLeft,top:vp.scrollTop};vp.setPointerCapture(e.pointerId);vp.classList.add('dragging')});vp.addEventListener('pointermove',e=>{if(drag){vp.scrollLeft=drag.left-(e.clientX-drag.x);vp.scrollTop=drag.top-(e.clientY-drag.y)}});let end=()=>{drag=null;vp.classList.remove('dragging')};vp.addEventListener('pointerup',end);vp.addEventListener('pointercancel',end);vp.addEventListener('lostpointercapture',end);
 window.addEventListener('resize',()=>{if(!$('#peoplePage').hidden&&OC.tab==='org'&&OC.fit)ocApplyScale(false)});if(typeof ResizeObserver!=='undefined')new ResizeObserver(()=>{if(!$('#peoplePage').hidden&&OC.tab==='org'&&OC.fit)ocApplyScale(false)}).observe(vp);
}


export { OC, ocRender, ocBind, ocDetail, ocPhotoSrc, ocReadPhoto, pitOrgLayout };
