(() => {
 const calm = matchMedia('(prefers-reduced-motion: reduce)');
 const hero = document.querySelector('.motor');
 const ease = 'cubic-bezier(.22,.75,.18,1)';
 if (hero && hero.querySelector('.motor-play')) {
  const slides = [...hero.querySelectorAll('.motor-slide')];
  const dots = [...hero.querySelectorAll('[aria-current]')];
  const play = hero.querySelector('.motor-play');
  const vip = hero.querySelector('[data-apex-vip-trigger]');
  let index = 0, paused = calm.matches, timer, visible = true, start;
  function schedule(){
   clearTimeout(timer);
   play.textContent = paused ? '▶' : 'Ⅱ';
   play.setAttribute('aria-label', paused ? 'Play slideshow' : 'Pause slideshow');
   if (!paused && visible && !document.hidden) timer = setTimeout(() => {
    if (!document.querySelector('[role=dialog]:not([hidden])') && !hero.querySelector('.motor-actions:hover')) move(index+1);
    else schedule();
   }, 5100);
  }
  function move(n, dir = n > index ? 1 : -1){
   n = (n+slides.length)%slides.length;
   if(n===index) return schedule();
   const old = slides[index], next = slides[n];
   slides.forEach((s,i) => {
    s.getAnimations({subtree:true}).forEach(a=>a.cancel());
    s.hidden = i!==n;
    dots[i].setAttribute('aria-current',String(i===n));
   });
   index=n;
   const {paint,id,title,url}=next.dataset;
   hero.style.setProperty('--paint',paint);
   vip.dataset.productId=id;
   vip.dataset.productTitle=title;
   hero.querySelector('.motor-actions a').href=url;
   if(!calm.matches){
    old.hidden=false;
    const run=(s,selector,axis,offset,enter,duration)=>{
     const frames=[{opacity:axis==='Y'?0:1,transform:'translate'+axis+'('+offset+')'},{transform:'none'}];
     return s.querySelector(selector).animate(enter?frames:frames.reverse(),{duration,delay:enter?230:0,easing:enter?ease:'cubic-bezier(.45,0,.85,.5)',fill:'both'});
    };
    const exit=run(old,'img','X',-dir*100+'vw',false,480);
    run(old,'.motor-name','Y',-dir*125+'%',false,370);
    run(next,'img','X',dir*114+'vw',true,1080);
    run(next,'.motor-name','Y',dir*140+'%',true,850);
    exit.onfinish=()=>{if(slides[index]!==old)old.hidden=true;};
   }
   schedule();
  }
  hero.querySelector('.motor-prev').onclick=()=>move(index-1);
  hero.querySelector('.motor-next').onclick=()=>move(index+1);
  dots.forEach((dot,i)=>dot.onclick=()=>move(i));
  play.onclick=()=>{paused=!paused;schedule();};
  hero.addEventListener('keydown',e=>{
   if(['ArrowRight','ArrowLeft'].includes(e.key)){e.preventDefault();move(index+(e.key==='ArrowRight'?1:-1));}
  });
  hero.addEventListener('touchstart',e=>{start=e.touches[0];clearTimeout(timer);},{passive:true});
  hero.addEventListener('touchend',e=>{
   const t=e.changedTouches[0], dx=start.clientX-t.clientX;
   if(Math.abs(dx)>45 && Math.abs(dx)>Math.abs(start.clientY-t.clientY))move(index+Math.sign(dx));
   else schedule();
  });
  hero.addEventListener('touchcancel',schedule);
  hero.addEventListener('focusin',e=>{if(e.target.matches(':focus-visible') && e.target!==play){paused=true;schedule();}});
  document.addEventListener('visibilitychange',schedule);
  calm.addEventListener('change',()=>{paused=calm.matches;schedule();});
  new IntersectionObserver(([entry])=>{visible=entry.isIntersecting;schedule();}).observe(hero);
  schedule();
 }
 const observer=new IntersectionObserver(entries=>{
  let order=0;
  entries.forEach(({target,isIntersecting})=>{
   if(!isIntersecting)return;
   observer.unobserve(target);
   if(calm.matches)return;
   const card=target.matches('.apex-card,.apex-discipline-card');
   target.animate([{opacity:0,transform:card?'translateX(45px)':'translateY(26px)'},{opacity:1,transform:'none'}],
    {duration:620,delay:Math.min(order++,4)*65,easing:ease,fill:'backwards'});
  });
 },{threshold:0.01});
 const scan=()=>document.querySelectorAll('main :is(.apex-section__header,.apex-card:not(.apex-card--skeleton),.apex-discipline-card,.apex-pdp-panel,.apex-showroom-header,.woocommerce,h1:not(.apex-sr-only),.apex-compare-wrap):not([data-enter])').forEach(el=>{
  el.dataset.enter='';observer.observe(el);
 });
 scan();
 window.addEventListener('apex:cards-rendered',scan);
 const matrix=document.querySelector('[data-apex-compare-root]');
 if(matrix)new MutationObserver(scan).observe(matrix,{childList:true});
})();
