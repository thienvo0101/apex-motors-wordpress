(() => {
 const gallery=document.querySelector('.apex-pdp-gallery');
 const dialog=gallery?.querySelector('.angle-view');
 if(!dialog)return;
 const main=gallery.querySelector('[data-apex-stage-img]');
 const full=dialog.querySelector('img');
 const title=main.alt;
 const buttons=[...gallery.querySelectorAll('[data-angle]')];
 const video=gallery.querySelector('video');
 const open=gallery.querySelector('[data-expand]');
 let current=0;
 const move=delta=>choose(current+delta);
 function choose(i){
  current=(i+buttons.length)%buttons.length;
  const selected=buttons[current], angle=selected.textContent.trim();
  if(video && !video.hidden)gallery.querySelector('[data-apex-video-toggle]')?.click();
  buttons.forEach((b,n)=>b.setAttribute('aria-pressed',String(n===current)));
  for(const img of [main,full]){
   if(img.src!==selected.dataset.angle)img.src=selected.dataset.angle;
   img.alt=title+' — '+angle;
  }
  gallery.querySelectorAll('.angle-count').forEach(el=>el.textContent=(current+1)+' / '+buttons.length+'   ·   '+angle);
  if(!matchMedia('(prefers-reduced-motion: reduce)').matches)
   (dialog.open?full:main).animate([{opacity:.45},{opacity:1}],{duration:260});
 }
 buttons.forEach((b,i)=>b.onclick=()=>choose(i));
 const stage=main.parentElement;
 for(const b of dialog.querySelectorAll('[data-step]')){
  const twin=b.cloneNode(true);
  twin.className='angle-arrow';
  stage.append(twin);
  twin.onclick=b.onclick=()=>move(Number(b.dataset.step));
 }
 gallery.addEventListener('keydown',e=>{
  if(!['ArrowLeft','ArrowRight'].includes(e.key))return;
  e.preventDefault();
  move(e.key==='ArrowRight'?1:-1);
  if(buttons.includes(e.target))buttons[current].focus({preventScroll:true});
 });
 open.onclick=()=>dialog.showModal();
 dialog.querySelector('.angle-close').onclick=()=>dialog.close();
 dialog.onclick=e=>{if(e.target===dialog)dialog.close();};
 for(const img of [main,full]){
  img.draggable=false;
  let start,swiped=false;
  img.onpointerdown=e=>{if(e.isPrimary){start=e.clientX;swiped=false;img.setPointerCapture(e.pointerId);}};
  img.onpointercancel=()=>{start=null;};
  img.onpointerup=e=>{
   if(start==null||!e.isPrimary)return;
   const dx=e.clientX-start;
   start=null;
   if(Math.abs(dx)>38){swiped=true;move(dx<0?1:-1);}
  };
  img.onclick=()=>{if(!swiped){if(img===main)open.click();else dialog.close();}swiped=false;};
 }
 choose(0);
})();
