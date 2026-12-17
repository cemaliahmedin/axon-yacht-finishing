{
const ic={
 spray:'<path d="M9 9h7.5a1.5 1.5 0 0 1 1.5 1.5v1a1.5 1.5 0 0 1-1.5 1.5H13l-1.2 7H8.6l1-7H9a2 2 0 0 1-2-2v0a2 2 0 0 1 2-2z"/><path d="M11 9V6.5h3V9"/><path d="M10.5 4.5h4"/><path d="M18 11h1.5"/><path d="M21.5 8.5l.01 0M21.5 11l.01 0M21.5 13.5l.01 0M23 10l.01 0M23 12l.01 0" stroke-width="2"/><path d="M3.5 11.5c1-.6 2-.6 3 0"/>',
 sand:'<ellipse cx="12" cy="16.5" rx="8" ry="2.5"/><path d="M4 16.5v-1.2C4 13.5 7.6 12 12 12s8 1.5 8 3.3v1.2"/><path d="M9.5 12.3c0-2.5 1.1-4.8 2.5-4.8s2.5 2.3 2.5 4.8"/><path d="M12 7.5V4.5h5"/><path d="M3 21h2.5M8 21.5h2M14 21.5h2M18.5 21H21"/>',
 fair:'<path d="M2.5 20c5-2.6 14-2.6 19 0"/><path d="M5 17.6 8 11h7l1.5 6.4c-3.8-.9-7.6-.8-11.5.2z"/><path d="M10 11V8.5h3V11"/><rect x="9.5" y="3" width="4" height="5.5" rx="1.2"/>',
 layers:'<rect x="3" y="3.5" width="13" height="5" rx="1.5"/><path d="M16 6h2.5a1.5 1.5 0 0 1 1.5 1.5v2a1.5 1.5 0 0 1-1.5 1.5H10v3"/><rect x="8.5" y="14" width="3" height="7" rx="1"/><path d="M3 13.5h3M3 17h3M3 20.5h3" opacity=".55"/>',
 room:'<path d="M3 3h10v18H3z" opacity=".5"/><path d="M3 12.5h10" opacity=".5"/><g transform="translate(0 24) scale(1 -1)"><rect x="14" y="2.5" width="5.5" height="7" rx="1"/><path d="M14 7.5h5.5"/><path d="M15.5 9.5v1.5h2.5V9.5"/><path d="M16.75 11v4.5"/><path d="M15.6 15.5h2.3l-.3 6h-1.7z"/></g>',
 wood:'<rect x="3" y="6" width="18" height="12" rx="1.5"/><path d="M3 10c4 0 5-2 9-2s5 2 9 2"/><path d="M3 14.5c3 0 4.5-1.5 7.5-1.5 2 0 3 1 4.5 1"/><ellipse cx="16.5" cy="14.2" rx="1.6" ry="1"/><path d="M19 2.5v2.5M17.75 3.75h2.5" stroke-width="1.4"/>',
 check:'<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
 tick:'<path d="m5 12 5 5 9-10"/>'
};
const svg=(k,w=1.6)=>`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="${w}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ic[k]}</svg>`;
const $=id=>document.getElementById(id);
document.querySelectorAll('[data-ic]').forEach(e=>e.innerHTML=svg(e.dataset.ic));
const svcs=[
 ['spray','Yacht painting & finishing','Painting and finishing support for new-build, refit and maintenance projects.','Flawless finishes for new-build and refit.'],
 ['sand','Surface preparation & sanding','Preparation of surfaces and substrates to create a clean, consistent foundation for finishing.','The right foundation for every coating.'],
 ['fair','Fairing & filling','Fairing and filling work to achieve smooth surfaces, accurate contours and refined profiles.','Seamless surfaces, accurate contours.'],
 ['layers','Primer & topcoat applications','Professional application of primer systems and topcoats in line with project specifications.','High-performance coating systems.'],
 ['room','Interior painting','Professional interior painting solutions for a wide range of surfaces and environments, combining thorough surface preparation, precise application and high-quality finishes.','Refined finishes for living spaces.'],
 ['wood','Wood finishing & polishing','Professional wood finishing and polishing, enhancing natural textures and restoring surfaces through careful preparation, refined treatment and a smooth, durable finish.','Interior wood, polished to perfection.']
];
const svEl=$('svcs'),svNew=svEl&&svEl.dataset.copy==='2';
const svIds=['painting','preparation','fairing','primer','interior','wood'],svLink=svEl&&svEl.dataset.links;
if(svEl)svEl.innerHTML=svcs.map(([i,t,d,d2],n)=>{const tag=svLink?'a':'div',href=svLink?` href="${svLink}#${svIds[n]}"`:'';return `<${tag} class="svc"${href}><div class="ic">${svg(i)}</div><h3>${t}</h3><p>${svNew&&d2?d2:d}</p></${tag}>`}).join('');
if($('fsvc'))$('fsvc').innerHTML=svcs.map(s=>`<a href="#services">${s[1]}</a>`).join('');
const tkEl=$('ticks');if(tkEl)tkEl.innerHTML=(tkEl.dataset.items?tkEl.dataset.items.split('|'):['Skilled teams','International project support','Primer to topcoat']).map(t=>`<span>${svg('tick',2.4)}${t}</span>`).join('');
for(const li of document.querySelectorAll('.ck li'))li.insertAdjacentHTML('afterbegin',svg('tick',2.4));
const steps=[
 ['Scope review','Share the yacht, finishing scope and schedule.'],
 ['Team proposal','We agree specialists or team size, duration and terms.'],
 ['Mobilisation','AXON organises travel of the team to your yard.'],
 ['On-site finishing','Our people work to your specification and quality standards.']
];
const steps2=[
 ['Project assessment','We review your project’s scope, technical requirements, expected workload and schedule to understand exactly what the project demands.'],
 ['Dedicated team planning','We organise a professional AXON finishing team with the appropriate skills and experience, tailored to your project’s requirements and expected duration.'],
 ['International mobilisation','We coordinate the mobilisation and travel arrangements of our team, ensuring a planned and organised arrival at your shipyard or project location.'],
 ['Professional project execution','Our team carries out the agreed finishing scope with precision, coordination and a strong commitment to quality, safety and project standards.']
];
const stEl=$('steps'),st2=stEl&&stEl.dataset.copy==='2';
if(stEl)stEl.innerHTML=(st2?steps2:steps).map(([t,d],n)=>`<li><i>${st2?String(n+1).padStart(2,'0'):n+1}</i><div><b>${t}</b><span>${d}</span></div></li>`).join('');
const why=['More than 27 years of combined team experience','Experience gained at prestigious European shipyards','Capability from 15 metres to megayacht scale','Flexible supply of individual specialists or complete teams','Support for new-build, refit and maintenance projects','Commitment to precision, quality and dependable project support'];
const why2=['Experienced yacht finishing teams with proven industry expertise','Professional experience gained at prestigious European shipyards','Expertise across all yacht sizes, from new-build to complex refit projects','Dedicated teams organised around your project’s specific requirements','Comprehensive finishing capabilities, from surface preparation to final topcoat','International project mobilisation across Europe and Asia','Commitment to precision, consistency and the highest standards of workmanship'];
const whyEl=$('why');if(whyEl)whyEl.innerHTML=(whyEl.dataset.copy==='2'?why2:why).map(t=>`<div>${svg('check',1.4)}<p>${t}</p></div>`).join('');

const nav=$('nav'),menu=$('menu');
const setNav=o=>{nav.classList.toggle('open',o);menu.setAttribute('aria-expanded',o);document.documentElement.classList.toggle('lock',o)};
menu.addEventListener('click',()=>setNav(!nav.classList.contains('open')));
matchMedia('(min-width:961px)').addEventListener('change',e=>{if(e.matches)setNav(false)});
document.addEventListener('keydown',e=>{if(e.key==='Escape'&&nav.classList.contains('open')){setNav(false);menu.focus()}});
nav.addEventListener('click',e=>{if(e.target.closest('a'))setNav(false)});
if($('yr'))$('yr').textContent=new Date().getFullYear();
const tb=$('top-btn');let tk=false;
const onS=()=>{tb.classList.toggle('show',scrollY>700);tk=false};
addEventListener('scroll',()=>{if(!tk){tk=true;requestAnimationFrame(onS)}},{passive:true});onS();
tb.addEventListener('click',()=>{scrollTo({top:0,behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'});$('top').focus?.({preventScroll:true})});

// Projects: rendered from data/projects.json (managed in /admin)
(async()=>{
 let data;
 try{const r=await fetch('data/projects.json?'+Date.now());if(!r.ok)return;data=await r.json()}catch{return}
 const list=(data.projects||[]).filter(p=>p.published!==false&&p.title);
 if(!list.length)return;
 const grid=$('pgrid'),dlg=$('pdlg');if(!grid||!dlg)return;
 const el=(t,c,txt)=>{const e=document.createElement(t);if(c)e.className=c;if(txt!=null)e.textContent=txt;return e};
 const meta=p=>[p.vessel,p.location,p.year].filter(Boolean).join(' · ');
 const img=(src,alt)=>{const i=new Image();i.src=src;i.alt=alt;i.loading='lazy';i.decoding='async';return i};
 list.forEach(p=>{
  const b=el('button','pcard');b.type='button';
  const ph=el('div','ph');if(p.cover||(p.images||[])[0])ph.append(img(p.cover||p.images[0],p.title));
  const t=el('div','pt');t.append(el('p','pmeta',meta(p)),el('h3',null,p.title),el('p',null,p.summary||''));
  b.append(ph,t);
  b.addEventListener('click',()=>{
   const g=$('pdlg-g');g.replaceChildren(...[p.cover,...(p.images||[])].filter((v,i,a)=>v&&a.indexOf(v)===i).map(s=>img(s,p.title)));
   g.hidden=!g.children.length;
   $('pdlg-m').textContent=meta(p);$('pdlg-t').textContent=p.title;$('pdlg-d').textContent=p.description||p.summary||'';
   dlg.showModal();dlg.scrollTop=0;
  });
  grid.append(b);
 });
 $('pdlg-x').addEventListener('click',()=>dlg.close());
 dlg.addEventListener('click',e=>{if(e.target===dlg)dlg.close()});
 $('projects').hidden=false;document.querySelectorAll('[data-proj]').forEach(n=>n.hidden=false);
})();

// Form delivery: Web3Forms (works on GitHub Pages and any hosting).
// Paste the access key emailed by web3forms.com to info@axonyachtfinishing.com here:
const FORM_KEY='';
if($('f')){
const sent=$('sent'),f=$('f'),btn=f.querySelector('button[type=submit]');
const say=(t,ok)=>{sent.style.display='block';sent.className=ok?'ok':'bad';sent.textContent=t};
f.addEventListener('submit',async e=>{
 e.preventDefault();
 const v=id=>$(id).value.trim();
 let bad=null;
 for(const id of ['f-name','f-mail','f-msg']){const el=$(id),er=$(id+'-err');
  const ok=id==='f-mail'?/^\S+@\S+\.\S+$/.test(v(id)):!!v(id);
  el.setAttribute('aria-invalid',!ok);er.textContent=ok?'':er.dataset.msg;if(!ok&&!bad)bad=el}
 if(bad){bad.focus();sent.style.display='none';return}
 if($('f-hp').value)return;
 const body=`Name: ${v('f-name')}\nCompany: ${v('f-co')}\nEmail: ${v('f-mail')}\nProject type: ${v('f-type')}\nYacht length: ${v('f-len')} m\nLocation: ${v('f-loc')}\n\n${v('f-msg')}`;
 const subject='Project enquiry – '+v('f-type')+' – '+v('f-name');
 if(!FORM_KEY){
  location.href='mailto:info@axonyachtfinishing.com?subject='+encodeURIComponent(subject)+'&body='+encodeURIComponent(body);
  say('Your email app should open with the enquiry filled in. If it does not, write to info@axonyachtfinishing.com.',true);return}
 const label=btn.textContent;btn.disabled=true;btn.textContent='Sending…';sent.style.display='none';
 try{
  const r=await fetch('https://api.web3forms.com/submit',{method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json'},
   body:JSON.stringify({access_key:FORM_KEY,subject,from_name:'AXON website',replyto:v('f-mail'),name:v('f-name'),email:v('f-mail'),company:v('f-co'),project_type:v('f-type'),yacht_length_m:v('f-len'),location:v('f-loc'),message:v('f-msg')})});
  const j=await r.json().catch(()=>({}));
  if(!r.ok||j.success===false)throw new Error(j.message||r.status);
  f.reset();say('Thank you. Your enquiry has been sent and we will get back to you shortly.',true);
 }catch(err){
  say('Sorry, the message could not be sent. Please try again or email info@axonyachtfinishing.com.',false);
 }finally{btn.disabled=false;btn.textContent=label}
});
}
}

/* Parallax photo band: image moves slower than the page (transform only, rAF, off when reduced motion) */
(()=>{const bands=[...document.querySelectorAll('.pband')];if(!bands.length||matchMedia('(prefers-reduced-motion: reduce)').matches)return;
let ticking=false;const run=()=>{ticking=false;const vh=innerHeight;for(const b of bands){const r=b.getBoundingClientRect();if(r.bottom<0||r.top>vh)continue;
const p=(r.top+r.height/2-vh/2)/(vh/2+r.height/2);b.firstElementChild.style.transform=`translate3d(0,${(p*-16.5).toFixed(2)}%,0)`;}};
const req=()=>{if(!ticking){ticking=true;requestAnimationFrame(run)}};addEventListener('scroll',req,{passive:true});addEventListener('resize',req);run();})();

/* Home scrollspy: mark the nav link of the section in view (aria-current keeps its underline) */
(()=>{const links=[...document.querySelectorAll('#nav a:not(.btn)')];const map=new Map();
for(const a of links){const h=a.getAttribute('href');const id=h.startsWith('#')?h.slice(1):h==='services.html'?'services':null;const s=id&&document.getElementById(id);if(s&&!map.has(s))map.set(s,a);}
if(!map.size||document.querySelector('#nav a[aria-current="page"]'))return;
const secs=[...map.keys()];let cur=null;
const run=()=>{const y=innerHeight*0.35;let hit=null;for(const s of secs){const r=s.getBoundingClientRect();if(r.top<=y&&r.bottom>y){hit=s;break}}
const a=hit?map.get(hit):null;if(a===cur)return;if(cur)cur.removeAttribute('aria-current');if(a)a.setAttribute('aria-current','true');cur=a;};
let t=false;addEventListener('scroll',()=>{if(!t){t=true;requestAnimationFrame(()=>{t=false;run()})}},{passive:true});addEventListener('resize',run);run();})();
