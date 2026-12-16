/* AXON consent banner
   The site sets no tracking cookies. Only the visitor's choice is stored (localStorage).
   Optional third-party content (analytics, maps, video) must be added in a gated way:
     <script type="text/plain" data-consent="external" data-src="https://..."></script>
     <iframe data-consent="external" data-src="https://..."></iframe>
   It loads only after "Accept". Other scripts can check window.axonConsent.external
   or listen for the "axon:consent" event. */
(function(){
  var KEY="axon-consent",VERSION=1,banner;
  function read(){try{var c=JSON.parse(localStorage.getItem(KEY));return c&&c.v===VERSION?c:null}catch(e){return null}}
  function save(ok){var c={v:VERSION,external:ok,date:new Date().toISOString()};try{localStorage.setItem(KEY,JSON.stringify(c))}catch(e){}return c}
  function apply(c){
    window.axonConsent=c;
    if(c.external){
      document.querySelectorAll('[data-consent="external"][data-src]').forEach(function(el){
        if(el.tagName==="SCRIPT"){var s=document.createElement("script");s.src=el.dataset.src;s.async=true;el.replaceWith(s)}
        else{el.src=el.dataset.src;el.removeAttribute("data-src")}
      });
    }
    document.dispatchEvent(new CustomEvent("axon:consent",{detail:c}));
  }
  function hide(){if(!banner)return;var b=banner;banner=null;b.classList.remove("show");setTimeout(function(){b.remove()},400)}
  function choose(ok){var c=save(ok);hide();apply(c)}
  function show(){
    if(banner)return;
    banner=document.createElement("section");
    banner.className="cc";banner.setAttribute("role","dialog");banner.setAttribute("aria-label","Privacy settings");
    banner.innerHTML='<h2>Your privacy</h2><p>We do not use tracking or advertising cookies. This site only stores your choice in your browser. Optional third-party services are loaded only if you accept. Details in our <a href="privacy.html">Privacy Policy</a>.</p><div class="cc-btns"><button type="button" class="cc-no">Decline</button><button type="button" class="cc-yes">Accept</button></div>';
    banner.querySelector(".cc-yes").onclick=function(){choose(true)};
    banner.querySelector(".cc-no").onclick=function(){choose(false)};
    document.body.appendChild(banner);
    requestAnimationFrame(function(){requestAnimationFrame(function(){banner&&banner.classList.add("show")})});
  }
  function footerLinks(){
    var f=document.querySelector(".fbot");if(!f||f.querySelector(".cc-links"))return;
    var d=document.createElement("span");d.className="cc-links";
    d.innerHTML='<a href="legal.html">Legal Notice</a><a href="privacy.html">Privacy Policy</a><button type="button">Cookie settings</button>';
    d.querySelector("button").onclick=show;f.appendChild(d);
  }
  window.axonConsentOpen=show;
  function init(){footerLinks();var c=read();if(c)apply(c);else show()}
  if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",init);else init();
})();
