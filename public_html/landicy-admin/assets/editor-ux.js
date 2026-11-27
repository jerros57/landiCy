// SPDX-License-Identifier: AGPL-3.0-or-later
(() => {
  'use strict';
  if (!document.body.classList.contains('editor-route')) return;
  const mobile = matchMedia('(max-width:720px)'), controls = document.querySelector('.canvas-controls'), inspector = document.querySelector('.visual-controls');
  let options;
  if (controls) {
    options = document.createElement('details'); options.className = 'editor-options';
    const title = document.createElement('summary'); title.textContent = 'Ajustes del lienzo';
    controls.before(options); options.append(title, controls);
  }
  const bar = document.createElement('nav'); bar.className = 'editor-mobile-actions'; bar.setAttribute('aria-label','Herramientas del editor');
  const toggle = document.createElement('button'); toggle.type = 'button'; toggle.textContent = 'Herramientas'; toggle.setAttribute('aria-expanded','false');
  const close = document.createElement('button'); close.type = 'button'; close.className = 'editor-tools-close'; close.textContent = 'Volver al lienzo';
  function showTools(value) { if(value)document.dispatchEvent(new Event('landicy-tools-opening'));document.body.classList.toggle('editor-tools-open', value); toggle.setAttribute('aria-expanded',String(value)); if (value) inspector?.querySelector('[role=tab][aria-selected=true]')?.focus(); else toggle.focus(); }
  toggle.addEventListener('click',()=>showTools(!document.body.classList.contains('editor-tools-open')));
  close.addEventListener('click',()=>showTools(false));
  bar.append(toggle);const site=new URL(location.href).searchParams.get('id');if(/^\d+$/.test(site||'')){const review=document.createElement('a');review.className='button';review.href='?action=ai&id='+encodeURIComponent(site);review.textContent='Revisión';bar.append(review);} document.body.append(bar); inspector?.prepend(close);
  function layout() { if (options) options.open = !mobile.matches; if (!mobile.matches) document.body.classList.remove('editor-tools-open'); }
  mobile.addEventListener('change', layout); layout();
  document.addEventListener('landicy-chat-opening',()=>{if(document.body.classList.contains('editor-tools-open'))showTools(false);});
  document.addEventListener('keydown',event=>{if(event.key==='Escape'&&document.body.classList.contains('editor-tools-open')){event.preventDefault();showTools(false);}});
  // A selection reveals its inspector only when requested; inserting returns to the canvas.
  inspector?.addEventListener('click',event=>{if(mobile.matches&&event.target.closest('[data-add-imported],.insert-card'))setTimeout(()=>showTools(false),0);});
})();
