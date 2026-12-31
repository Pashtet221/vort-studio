(() => {
 'use strict';
 const dialogs = [...document.querySelectorAll('[data-dialog]')];
 const motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
 const header = document.querySelector('.section-header');
 if (header) {
  const updateHeader = () => header.classList.toggle('is-scrolled', window.scrollY > 12);
  updateHeader();
  window.addEventListener('scroll', updateHeader, {passive:true});
  window.addEventListener('pageshow', updateHeader);
 }
 let opener = null, active = null;
 const focusable = el => [...el.querySelectorAll('a[href],button:not([disabled]),input:not([type=hidden]):not([disabled]),textarea:not([disabled]),select:not([disabled]),[tabindex="0"]')].filter(e => e.getClientRects().length && !e.closest('[aria-hidden="true"]'));
 document.querySelectorAll('.project-preview[data-scroll-preview]').forEach(preview => {
  if (!preview.dataset.scrollPreview) return;

  const image = new Image();
  image.className = 'project-scroll-image';
  image.alt = '';
  image.loading = 'lazy';
  image.decoding = 'async';
  image.addEventListener('load', () => {
   const toggle = document.createElement('button');
   toggle.type = 'button';
   toggle.className = 'project-scroll-toggle';
   toggle.innerHTML = '<span class="project-scroll-indicator" aria-hidden="true">↓</span>';
   preview.append(toggle);

   function setScrolling(scrolling) {
    preview.classList.toggle('is-preview-scrolling', scrolling);
    toggle.setAttribute('aria-label', scrolling ? 'Вернуться к началу проекта' : 'Прокрутить превью проекта');
    toggle.firstElementChild.textContent = scrolling ? '↑' : '↓';
   }

   function updateSize() {
    const distance = Math.max(0, preview.clientWidth * image.naturalHeight / image.naturalWidth - preview.clientHeight);
    const available = preview.clientWidth > 0 && distance > 12;
    preview.classList.toggle('has-scroll-preview', available);
    toggle.hidden = !available;
    if (!available) setScrolling(false);
    preview.style.setProperty('--preview-distance', `${distance}px`);
    preview.style.setProperty('--preview-duration', `${Math.min(18, Math.max(1.2, distance / 90))}s`);
   }

   setScrolling(false);
   updateSize();
   if ('ResizeObserver' in window) new ResizeObserver(updateSize).observe(preview);
   preview.addEventListener('pointerenter', event => {
    if (event.pointerType === 'mouse' && !toggle.hidden && !motionPreference.matches) setScrolling(true);
   });
   preview.addEventListener('pointerleave', event => {
    if (event.pointerType === 'mouse' && !motionPreference.matches) setScrolling(false);
   });
   toggle.addEventListener('click', event => {
    if (event.pointerType !== 'mouse' || motionPreference.matches) {
     setScrolling(!preview.classList.contains('is-preview-scrolling'));
    }
   });
  }, {once:true});
  preview.append(image);
  image.src = preview.dataset.scrollPreview;
 });
 const currentService = document.body.dataset.service || '';
 function close(restore = true) {
  if (!active) return;
  active.inert = true; active.hidden = true; active = null;
  document.documentElement.classList.remove('dialog-open');
  if (restore && opener && document.contains(opener)) { if(opener.getClientRects().length) opener.focus({preventScroll:true}); else document.querySelector('.mobile-menu')?.focus(); }
  if (restore) opener = null;
 }
 function open(name, trigger) {
  const d = dialogs.find(x => x.dataset.dialog === name);
  if (!d) return;
  if (!active) opener = trigger || document.activeElement;
  else close(false);
  active = d; active.hidden = false; active.inert = false;
  document.documentElement.classList.add('dialog-open');
  const service = active.querySelector('select[name=service]');
  const projectService = trigger?.dataset.projectService;
  const requested = projectService || currentService;
  if (service && requested && (projectService || !service.value)) {
   const option = [...service.options].find(o => (o.dataset.service || o.value) === requested);
   if (option) service.value = option.value;
  }
  const source = active.querySelector('input[name=source]'); if(source && currentService) source.value=currentService;
  (active.querySelector('[data-close]') || focusable(active)[0] || active).focus({preventScroll:true});
 }
 const faqAnimations = new WeakMap();
 function toggleFaq(toggle) {
  const answer = document.getElementById(toggle.getAttribute('aria-controls'));
  if (!answer) return;
  const opening = toggle.getAttribute('aria-expanded') !== 'true';
  toggle.setAttribute('aria-expanded', String(opening));
  answer.inert = !opening;

  const previous = faqAnimations.get(answer);
  if (motionPreference.matches || typeof answer.animate !== 'function') {
   previous?.cancel();
   answer.hidden = !opening;
   return;
  }

  const collapsed = {height:'0px',marginBlockStart:'0px',opacity:0};
  const from = answer.hidden ? collapsed : {
   height:`${answer.getBoundingClientRect().height}px`,
   marginBlockStart:getComputedStyle(answer).marginBlockStart,
   opacity:getComputedStyle(answer).opacity
  };
  previous?.cancel();
  answer.hidden = false;
  const to = opening ? {
   height:`${answer.getBoundingClientRect().height}px`,
   marginBlockStart:getComputedStyle(answer).marginBlockStart,
   opacity:1
  } : collapsed;

  const animation = answer.animate([from,to], {duration:280,easing:'cubic-bezier(.2,.7,.25,1)',fill:'both'});
  faqAnimations.set(answer, animation);
  animation.onfinish = () => {
   answer.hidden = !opening;
   animation.cancel();
   faqAnimations.delete(answer);
  };
 }
 const menu = document.querySelector('.mobile-menu');
 const nav = document.getElementById('site-nav');
 function setMenuExpanded(expanded) {
  nav?.classList.toggle('is-open', expanded);
  menu?.setAttribute('aria-expanded', String(expanded));
  menu?.setAttribute('aria-label', expanded ? 'Закрыть меню' : 'Открыть меню');
 }
 document.addEventListener('click', e => {
  const link = e.target.closest('[data-open]');
  if (link) {
   e.preventDefault();
   if (link.closest('.site-nav')) setMenuExpanded(false);
   open(link.dataset.open,link);
   return;
  }
  if (e.target.closest('[data-close]') || e.target === active) { close(); return; }
  if (menu && e.target.closest('.mobile-menu')) {
   if (nav) setMenuExpanded(!nav.classList.contains('is-open'));
   return;
  }
  if (e.target.closest('.site-nav a,.site-nav button')) setMenuExpanded(false);
  const faq = e.target.closest('.faq-toggle');
  if (faq) { toggleFaq(faq); return; }
  const filter = e.target.closest('.portfolio-filter');
  if (filter) {
   const all = [...document.querySelectorAll('.portfolio-filter')];
   all.forEach(btn=>btn.setAttribute('aria-pressed',String(btn===filter)));
   const f = filter.dataset.filter, cards = [...document.querySelectorAll('[data-project]')];
   document.querySelector('.portfolio-grid')?.classList.add('is-filtered');
   const norm = s=>s.toLowerCase().replace(/ы$/,'').replace(/и$/,'');
   const groups = {'Лендинги':['Лендинг'],'Сайты услуг':['Сайт услуг','Корпоративный сайт'],'Интернет-магазины':['Интернет-магазин'],'Сайты-каталоги':['Сайт-каталог'],'Спецпроекты':['Спецпроект'],'Дизайн-концепции':['Дизайн-концепция']};
   let count=0;
   cards.forEach(card=>{
    const visible=f==='Все работы'||(f==='Дизайн-концепции'?card.dataset.status.toLowerCase().includes('концепц'):(groups[f]||[f]).some(v=>norm(card.dataset.project)===norm(v)));
    card.hidden=!visible;if(visible)count++;
   });
   const ct = document.querySelector('.project-count');
   if(ct){const last=count%10, last2=count%100;ct.textContent=count+' '+(last===1&&last2!==11?'проект':last>=2&&last<=4&&!(last2>=12&&last2<=14)?'проекта':'проектов');} return;
  }
 });
 if (!motionPreference.matches && 'IntersectionObserver' in window) {
  const observer = new IntersectionObserver(entries=>{
   const counts = new Map();
   entries.forEach(({target,isIntersecting})=>{
    if (!isIntersecting) return;
    observer.unobserve(target);
    if (target.closest('.portfolio-grid.is-filtered')) return;

    const count = counts.get(target.parentElement) || 0;
    target.style.setProperty('--reveal-delay', `${Math.min(count, 3) * 45}ms`);
    target.classList.add('motion-enter');
    counts.set(target.parentElement, count + 1);
   });
  }, {rootMargin:'0px 0px -16px'});

  const cards = '.service-card,.project-card,.price-card,.faq-item';
  document.querySelectorAll('.design-main .design-section:not(.section-hero)').forEach(section=>{
   const targets = section.querySelector(cards) ? section.querySelectorAll(`.section-heading,${cards}`) : [section];
   targets.forEach(target=>{
    if (target.getBoundingClientRect().top >= window.innerHeight) observer.observe(target);
   });
  });
 }
 document.addEventListener('keydown',e=>{
  if (e.key === 'Escape' && !active && nav?.classList.contains('is-open') && menu?.getClientRects().length) {
   e.preventDefault();
   setMenuExpanded(false);
   menu.focus();
   return;
  }
  if(!active)return;
  if(e.key==='Escape'){e.preventDefault();close();return;}
  if(e.key==='Tab'){
   const els=focusable(active);
   if(!els.length){e.preventDefault();active.focus();return;}
   const first=els[0],last=els[els.length-1];
   if(e.shiftKey&&(document.activeElement===first||!active.contains(document.activeElement))){e.preventDefault();last.focus();}
   else if(!e.shiftKey&&(document.activeElement===last||!active.contains(document.activeElement))){e.preventDefault();first.focus();}
  }
 });
 function updateFileCaption(input) {
  let caption=input.closest('.file-control')?.querySelector(':scope > p:last-of-type');
  if(caption){if(!caption.dataset.initial)caption.dataset.initial=caption.textContent;caption.textContent=input.files.length?input.files[0].name:caption.dataset.initial;}
 }
 document.querySelectorAll('.file-input').forEach(input=>input.addEventListener('change',()=>updateFileCaption(input)));
 document.addEventListener('reset', e => {
  if (e.target.matches('.buro-cf7-application')) requestAnimationFrame(() => e.target.querySelectorAll('.file-input').forEach(updateFileCaption));
 });
 if (document.querySelector('.buro-cf7-posted')) open('application');
 document.querySelectorAll('.buro-form').forEach(form=>{
  form.addEventListener('submit',async e=>{
   if(!window.buroConfig?.ajaxUrl)return; // Standard admin-post fallback without JS.
   e.preventDefault();
   const btn=form.querySelector('button[type=submit]'), status=form.querySelector('.form-status');
   if(btn.disabled)return;
   btn.disabled=true; status.hidden=true; status.classList.remove('is-error');
   try{
    const body=new FormData(form);
    if (!body.get('service') && ['landing','shop','corporate','custom','maintenance'].includes(currentService)) body.set('service',currentService);
    const response=await fetch(window.buroConfig.ajaxUrl,{method:'POST',credentials:'same-origin',body});
    const result=await response.json();
    if(!response.ok||!result.success)throw new Error(result.data?.message||'Не удалось отправить заявку. Попробуйте ещё раз.');
    status.textContent=result.data.message||'Спасибо! Ваша заявка принята.';form.reset();
    form.querySelectorAll('.file-input').forEach(x=>x.dispatchEvent(new Event('change')));
   }catch(error){status.textContent=error.message||'Не удалось отправить заявку. Попробуйте позже.';status.classList.add('is-error');}
   finally{status.hidden=false;btn.disabled=false;status.scrollIntoView({block:'nearest',behavior:motionPreference.matches?'auto':'smooth'});}
  });
 });
})();
