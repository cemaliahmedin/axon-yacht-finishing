{
const $=id=>document.getElementById(id);
// Shared behaviour (copied from main.js; keep FORM_KEY in sync)
const nav=$('nav'),menu=$('menu');
const setNav=o=>{nav.classList.toggle('open',o);menu.setAttribute('aria-expanded',o);document.documentElement.classList.toggle('lock',o)};
menu.addEventListener('click',()=>setNav(!nav.classList.contains('open')));
matchMedia('(min-width:961px)').addEventListener('change',e=>{if(e.matches)setNav(false)});
document.addEventListener('keydown',e=>{if(e.key==='Escape'&&nav.classList.contains('open')){setNav(false);menu.focus()}});
nav.addEventListener('click',e=>{if(e.target.closest('a'))setNav(false)});
$('yr').textContent=new Date().getFullYear();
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
 const grid=$('pgrid'),dlg=$('pdlg');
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

// ---- Motion (GSAP). One load sequence in the hero, one pinned scroll story in Services. ----
if(window.gsap){
 gsap.registerPlugin(ScrollTrigger,SplitText);
 const mm=gsap.matchMedia(),root=document.documentElement;
 mm.add('(prefers-reduced-motion: no-preference)',()=>{
  const split=SplitText.create('#h1',{type:'lines',mask:'lines',linesClass:'ln-line'});
  const tl=gsap.timeline({defaults:{ease:'power3.out'}});
  gsap.set(['#h1','.h2o [data-in]','.e-f','.e-t','.sea path'],{visibility:'visible'});
  tl.from(split.lines,{yPercent:110,duration:.9,stagger:.09})
    .from('.h2o [data-in]',{autoAlpha:0,y:18,duration:.7,stagger:.08},.35)
    .fromTo('.e-l',{strokeDashoffset:1},{strokeDashoffset:0,duration:1.3,ease:'power2.inOut',stagger:.01},.1)
    .from(['.e-f','.e-t'],{autoAlpha:0,duration:.7},1.15)
    .to('.e-l',{autoAlpha:0,duration:.5},1.4)
    .fromTo('.sea path',{strokeDasharray:'1600',strokeDashoffset:1600},{strokeDashoffset:0,duration:1.8,ease:'power2.out',stagger:.15},.5);
  return()=>{split.revert();root.classList.remove('js-anim')};
 });
 mm.add('(min-width: 961px) and (prefers-reduced-motion: no-preference)',()=>{
  const sec=document.querySelector('.layers'),steps=[...document.querySelectorAll('.lstep')];
  sec.classList.add('pinned');
  const mark=i=>steps.forEach((s,k)=>{s.classList.toggle('on',k===i);s.classList.toggle('done',k<i)});
  mark(0);
  gsap.set(['.L1','.L2','.L3','.L4'],{scaleX:0,transformOrigin:'0% 50%'});
  gsap.set(['.T1','.T2','.T3','.T4'],{autoAlpha:0});
  const tl=gsap.timeline({defaults:{ease:'none'},scrollTrigger:{trigger:sec,start:'top top',end:'+=320%',pin:true,scrub:.6,anticipatePin:1,
   onUpdate:s=>mark(Math.min(4,Math.floor(s.progress*5)))}});
  tl.fromTo('.sand',{opacity:0,y:-14},{opacity:1,y:0,duration:.4})
    .to('.sand',{y:34,duration:.5}).to('.sand',{opacity:0,duration:.1})
    .to('.L1',{scaleX:1,duration:1}).to('.T1',{autoAlpha:1,duration:.2},'<.6')
    .to('.L2',{scaleX:1,duration:1}).to('.T2',{autoAlpha:1,duration:.2},'<.6')
    .to('.L3',{scaleX:1,duration:1}).to('.T3',{autoAlpha:1,duration:.2},'<.6')
    .to('.L4',{scaleX:1,duration:.5}).to('.T4',{autoAlpha:1,duration:.2},'<.3')
    .fromTo('.shine',{x:0},{x:900,duration:.7,ease:'power1.inOut'});
  return()=>{sec.classList.remove('pinned');steps.forEach(s=>s.classList.remove('on','done'))};
 });
}else document.documentElement.classList.remove('js-anim');
}
