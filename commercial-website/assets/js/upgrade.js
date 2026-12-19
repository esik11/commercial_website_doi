// Spotlight that follows the cursor on cards (cheap: only updates two CSS variables)
document.querySelectorAll('.service-card,.package,.testimonial,.why').forEach(c=>{
  c.classList.add('spot');
  c.addEventListener('pointermove',e=>{const r=c.getBoundingClientRect();c.style.setProperty('--mx',(e.clientX-r.left)+'px');c.style.setProperty('--my',(e.clientY-r.top)+'px')},{passive:true});
});
// Stagger every reveal inside its own row
document.querySelectorAll('.row').forEach(row=>[...row.querySelectorAll(':scope > .reveal')].forEach((el,i)=>el.style.transitionDelay=(i*80)+'ms'));

// Hero budget chips: prefill the quote form and jump to it
document.querySelectorAll('.chip[data-budget]').forEach(ch=>ch.addEventListener('click',()=>{
  const b=document.getElementById('budget'); if(b) b.value=Number(ch.dataset.budget).toLocaleString('en-PH');
  const q=document.getElementById('quote'); if(q) q.scrollIntoView({behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'});
  setTimeout(()=>{const n=document.getElementById('name'); if(n) n.focus({preventScroll:true})},700);
}));

// Hero case showcase: light pointer parallax (mouse only) + "Ask about this case" prefills the quote form
(()=>{
  const stage=document.getElementById('caseStage');
  if(!stage)return;
  if(matchMedia('(hover:hover) and (prefers-reduced-motion: no-preference)').matches){
    stage.addEventListener('pointermove',e=>{const r=stage.getBoundingClientRect();
      stage.style.setProperty('--px',((e.clientX-r.left)/r.width*2-1).toFixed(3));
      stage.style.setProperty('--py',((e.clientY-r.top)/r.height*2-1).toFixed(3));},{passive:true});
    stage.addEventListener('pointerleave',()=>{stage.style.setProperty('--px',0);stage.style.setProperty('--py',0)});
  }
  document.getElementById('rigQuote')?.addEventListener('click',()=>{
    const m=document.getElementById('message'),u=document.getElementById('usecase');
    if(u)u.value='Gaming';
    if(m&&!m.value.trim())m.value='I would like to ask about the '+(stage?.dataset.case||'Cougar FV270')+' case.';
  });
})();

// Jump chips: scroll to the matching set card and flash it
document.querySelectorAll('.chip[data-set]').forEach(ch=>ch.addEventListener('click',()=>{
  const c=document.getElementById('set-'+ch.dataset.set);if(!c)return;
  c.scrollIntoView({behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth',block:'center'});
  c.classList.remove('flash');void c.offsetWidth;c.classList.add('flash');
}));
// "Ask about this set" prefills the quote form
document.querySelectorAll('[data-ask]').forEach(a=>a.addEventListener('click',()=>{
  const m=document.getElementById('message');if(m)m.value='I would like to ask about the '+a.dataset.ask+'.';
}));

// Lightbox: clear the previous photo when closed so the next one never flashes the old image
(()=>{const m=document.getElementById('lightbox'),i=document.getElementById('lightboxImg');if(!m||!i)return;
  m.addEventListener('hidden.bs.modal',()=>{i.removeAttribute('src');i.alt='';});})();
