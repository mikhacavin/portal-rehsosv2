const $=s=>document.querySelector(s), I=(id,cls='ico')=>`<svg class="${cls}" aria-hidden="true"><use href="#i-${id}"/></svg>`, fmt=n=>n.toLocaleString('id-ID'), money=n=>'Rp'+fmt(n), date=s=>new Date(s+'T12:00:00+07:00'), dateLabel=s=>date(s).toLocaleDateString('id-ID',{day:'numeric',month:'long',year:'numeric',timeZone:'Asia/Jakarta'}), esc=s=>String(s).replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
// Calendar and dashboard share a live WIB clock. Reporting periods and sample agenda dates remain unchanged.
const PIT_TIME_ZONE='Asia/Jakarta';
const pitClockFormatter=new Intl.DateTimeFormat('en-GB',{timeZone:PIT_TIME_ZONE,year:'numeric',month:'2-digit',day:'2-digit',hour:'2-digit',hourCycle:'h23'});
function pitClock(now=new Date()){
  const parts=Object.fromEntries(pitClockFormatter.formatToParts(now).filter(p=>p.type!=='literal').map(p=>[p.type,p.value]));
  return {asOf:parts.year+'-'+parts.month+'-'+parts.day,hour:Number(parts.hour)};
}
// Each destination is a separate HTML document, not a hidden SPA panel.
const PIT_ROUTES = Object.fromEntries(
  [...document.querySelectorAll('#sidebar a[data-open]')].map(a => [a.dataset.open, a.href])
);
const PIT_PAGE=document.body.dataset.page || 'dashboard';

// Resolve public fixture assets using Laravel asset() — works with subdirectory hosting.
function pitAsset(value) {
  const path = String(value || '');
  if (path.startsWith('assets/')) {
    return document.body.dataset.assetBase.replace(/\/$/, '') + '/' + path;
  }
  return path;
}


export { $, I, fmt, money, date, dateLabel, esc, pitClock, PIT_ROUTES, PIT_PAGE, pitAsset };
