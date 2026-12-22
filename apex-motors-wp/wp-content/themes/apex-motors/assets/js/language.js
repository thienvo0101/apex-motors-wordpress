(() => {
 const dict = window.apexVI;
 const button = document.querySelector('.apex-lang');
 button?.addEventListener('click', e => {
  if(!e.target.dataset.lang || e.target.getAttribute('aria-pressed')==='true')return;
  document.cookie = 'apex_language='+e.target.dataset.lang+'; Path=/; Max-Age=31536000; SameSite=Lax'+(location.protocol==='https:'?'; Secure':'');
  if(location.hash) history.replaceState(history.state,'',location.pathname+location.search);
  location.assign(location.href);
 });
 if (!dict) return;
 const rules = [
  [/^(.+) quantity$/, 'Số lượng $1'],
  [/^(.+ · \d{4} · )(Supercar|Superbike)$/i,(_,prefix,type)=>prefix+(type.toLowerCase()==='supercar'?'Siêu xe':'Mô tô')],
  [/^Your VIP appointment request (.+) has been received\. Our concierge will confirm shortly\.$/,'Đã nhận yêu cầu đặt lịch VIP $1. Chuyên viên sẽ sớm xác nhận với bạn.'],
  [/^Showing (\d+) of (\d+) (?:vehicles|brand-new allocations?)$/, 'Hiển thị $1 trên $2 xe'],
  [/^Compare Now (.+)$/, 'So sánh $1'],
  [/^Add 1 More (.+)$/, 'Thêm 1 xe $1'],
  [/^Slot (\d+) open$/, 'Vị trí $1 còn trống'],
  [/^Vehicle of Interest: (.+)$/, 'Xe bạn quan tâm: $1'],
  [/^Added (.+) to comparison (.+)$/, 'Đã thêm $1 vào so sánh $2'],
  [/^Synced (\d+) saved vehicles? to your account\.$/, 'Đã đồng bộ $1 xe vào tài khoản.'],
  [/^Save (.+) to wishlist$/i,'Lưu $1 vào yêu thích'],
  [/^Compare (.+)$/,'So sánh $1'],
  [/^Remove (.+)$/,(_,v)=>'Bỏ '+(dict[v]||v)],
  [/^(Brand|Fuel|Type|Min MSRP|Max MSRP|Min HP|Max HP|Search): (.+)$/,(_,k,v)=>dict[k]+': '+v],
  [/^(\d+) Allocations?$/,'$1 mẫu xe'],
  [/^(.+) Deposit$/, 'Cọc $1'],
 ];
 function translate(raw){
  const s=raw.trim();
  if (!s || !/[a-z]/i.test(s)) return raw;
  let out=Object.hasOwn(dict,s)?dict[s]:s;
  if (out===s) for (const [pattern,repl] of rules) {
   if (pattern.test(s)) { out=s.replace(pattern,repl);break; }
  }
  return out===s?raw:raw.replace(s,()=>out);
 }
 const attrs=['aria-label','placeholder','title','alt'];
 const skip='script,style,noscript,textarea,code,pre,[contenteditable=true],.apex-lang,#wpadminbar';
 function localize(node){
  if(node.nodeType===3){
   const value=translate(node.data);
   if(value!==node.data) node.data=value;
   return;
  }
  if(node.nodeType!==1||node.matches(skip))return;
  for(const key of attrs){
   const raw=node.getAttribute(key);
   if(raw && translate(raw)!==raw)node.setAttribute(key,translate(raw));
  }
  if(node.tagName==='INPUT' && node.type==='submit' && node.value!==translate(node.value)) node.value=translate(node.value);
  node.childNodes.forEach(localize);
 }
 localize(document.body);
 new MutationObserver(records=>{
  for(const r of records){
   if(r.type==='childList'){
    if(!r.target.closest(skip)) r.addedNodes.forEach(localize);
   }else if (!(r.target.parentElement?.closest(skip))) localize(r.target);
  }
 }).observe(document.body,{subtree:true,childList:true,characterData:true,attributes:true,attributeFilter:attrs});
})();
