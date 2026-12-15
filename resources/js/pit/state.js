import { date } from './core.js';
import { DATA } from './data/demo.js';

// Demo-only browser state. In Laravel replace this with database/controller actions.
function pitSessionGet(key){try{return sessionStorage.getItem(key)}catch{return null}}
function pitSessionSet(key,value){try{sessionStorage.setItem(key,value)}catch{}}
const PIT_SESSION=pitSessionGet('pit.multi.session') || (Date.now()+'-'+Math.random().toString(36).slice(2));
pitSessionSet('pit.multi.session',PIT_SESSION);
let account=DATA.accounts.find(a=>a.id===pitSessionGet('pit.multi.account'))||DATA.accounts[0], unread=new Set(DATA.news.map(x=>x.id)), history=[];
try{const stored=JSON.parse(pitSessionGet('pit.multi.unread'));if(Array.isArray(stored))unread=new Set(stored)}catch{}
function pitSetAccount(id) {
  const selected = DATA.accounts.find(a => a.id === id);
  if (selected) { account = selected; pitSessionSet('pit.multi.account', id); }
}
function pitSetUnread(){pitSessionSet('pit.multi.unread',JSON.stringify([...unread]))}
function pitUnreadDelete(id){unread.delete(id);pitSetUnread()}
function pitClearUnread(){unread.clear();pitSetUnread()}
function pitReplaceUnread(ids){unread=new Set(ids);pitSetUnread()}
let pitDBPromise;
function pitDB(){
 if(!pitDBPromise)pitDBPromise=new Promise(resolve=>{
  if(!window.indexedDB){resolve(null);return}
  try{
   const req=indexedDB.open('pit-multipage-demo',1);
   req.onupgradeneeded=()=>req.result.createObjectStore('sessions');
   req.onsuccess=()=>resolve(req.result);req.onerror=()=>resolve(null);req.onblocked=()=>resolve(null);
  }catch{resolve(null)}
 });
 return pitDBPromise;
}
async function pitLoad(){
 const db=await pitDB();if(!db)return;
 await new Promise(resolve=>{try{
  const req=db.transaction('sessions','readonly').objectStore('sessions').get(PIT_SESSION);
  req.onsuccess=()=>{if(req.result)for(const key of ['agendas','links','docs','people'])if(Array.isArray(req.result[key]))DATA[key]=req.result[key];resolve()};
  req.onerror=()=>resolve();
 }catch{resolve()}});
}
async function pitSave(){
 const db=await pitDB();if(!db)return false;
 return new Promise(resolve=>{try{
  const tx=db.transaction('sessions','readwrite');
  tx.oncomplete=()=>resolve(true);tx.onerror=()=>resolve(false);tx.onabort=()=>resolve(false);
  tx.objectStore('sessions').put({agendas:DATA.agendas,links:DATA.links,docs:DATA.docs,people:DATA.people},PIT_SESSION);
 }catch{resolve(false)}});
}
async function pitPersistEdit(){
 if(!await pitSave())console.warn('PIT: perubahan hanya tersedia pada halaman ini karena penyimpanan browser tidak tersedia.');
}

const days=s=>Math.round((date(s)-date(DATA.asOf))/86400000), until=s=>days(s)===0?'Hari ini':days(s)>0?'H-'+days(s):'Lewat tenggat', pct=(v,t)=>t>0?v/t*100:0, percent=n=>n.toLocaleString('id-ID',{maximumFractionDigits:1})+'%', sorted=(rows)=>[...rows].sort((a,b)=>b.date.localeCompare(a.date)), upcoming=()=>DATA.agendas.filter(a=>days(a.date)>=0).sort((a,b)=>a.date.localeCompare(b.date));


export { account, unread, history, pitSessionGet, pitSetAccount, pitSetUnread, pitUnreadDelete, pitClearUnread, pitReplaceUnread, pitDB, pitLoad, pitSave, pitPersistEdit, days, until, pct, percent, sorted, upcoming };
