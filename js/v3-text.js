// v3: restrained text motion only. Headings rise line by line, eyebrows and text blocks fade in once.
(()=>{
 const root=document.documentElement;
 if(!window.gsap){root.classList.remove('js-anim');return}
 gsap.registerPlugin(ScrollTrigger,SplitText);
 gsap.matchMedia().add('(prefers-reduced-motion: no-preference)',()=>{
  const ease='power3.out',splits=[];
  const lines=el=>{const s=SplitText.create(el,{type:'lines',mask:'lines',linesClass:'tx-line'});splits.push(s);return s.lines};
  // hero: one short load sequence
  const h1=document.querySelector('.hero h1');
  gsap.set(['.hero .txt>h1','.hero .txt>.kick','.hero .txt>p'],{visibility:'visible'});
  gsap.timeline({defaults:{ease}})
   .from(lines(h1),{yPercent:105,duration:.85,stagger:.08})
   .from('.hero .kick',{autoAlpha:0,x:-12,duration:.6},.05)
   .from('.hero .txt > p',{autoAlpha:0,y:14,duration:.7},.35);
  // section headings: lines rise as the section arrives
  document.querySelectorAll('main section:not(.hero) h2').forEach(h=>{
   gsap.from(lines(h),{yPercent:105,duration:.8,stagger:.07,ease,scrollTrigger:{trigger:h,start:'top 88%',once:true}});
  });
  // eyebrows: the logo divider draws in, then the label
  document.querySelectorAll('main section:not(.hero) .kick').forEach(k=>{
   gsap.from(k,{autoAlpha:0,x:-10,duration:.6,ease,scrollTrigger:{trigger:k,start:'top 90%',once:true}});
  });
  // text blocks: a short fade-up, staggered within each block group
  document.querySelectorAll('main section:not(.hero) .wrap').forEach(w=>{
   const items=w.querySelectorAll(':scope .lead, :scope .quote p, :scope .opt h3, :scope .opt p, :scope .svc h3, :scope .svc p, :scope .info, :scope .why p, :scope .stxt p, :scope .simg');
   if(items.length)gsap.from(items,{autoAlpha:0,y:14,duration:.7,stagger:.06,ease,scrollTrigger:{trigger:items[0],start:'top 90%',once:true}});
  });
  return()=>{splits.forEach(s=>s.revert());root.classList.remove('js-anim')};
 });
})();
