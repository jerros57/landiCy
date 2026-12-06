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
  if (inspector) { inspector.id ||= 'editor-tools-panel'; toggle.setAttribute('aria-controls',inspector.id); }
  const focusable = () => [...(inspector?.querySelectorAll('button,a[href],input,select,textarea,[tabindex]') || [])].filter(n=>!n.disabled&&n.tabIndex>=0&&n.getClientRects().length);
  function semantics(open) { toggle.setAttribute('aria-expanded',String(open)); if(inspector){ if(open){inspector.setAttribute('role','dialog');inspector.setAttribute('aria-modal','true');inspector.setAttribute('aria-label','Herramientas de la página');}else{inspector.removeAttribute('role');inspector.removeAttribute('aria-modal');inspector.removeAttribute('aria-label');} } }
  function showTools(value) { if(value)document.dispatchEvent(new Event('landicy-tools-opening'));document.body.classList.toggle('editor-tools-open', value); semantics(value); if (value) (inspector?.querySelector('[role=tab][aria-selected=true]')||close).focus(); else toggle.focus(); }
  toggle.addEventListener('click',()=>showTools(!document.body.classList.contains('editor-tools-open')));
  close.addEventListener('click',()=>showTools(false));
  bar.append(toggle);const site=new URL(location.href).searchParams.get('id');if(/^\d+$/.test(site||'')){const review=document.createElement('a');review.className='button';review.href='?action=ai&id='+encodeURIComponent(site);review.textContent='Revisión';bar.append(review);} document.body.append(bar); inspector?.prepend(close);
  function layout() { if (options) options.open = !mobile.matches; if (!mobile.matches) { document.body.classList.remove('editor-tools-open'); semantics(false); } }
  mobile.addEventListener('change', layout); layout();
  document.addEventListener('landicy-chat-opening',()=>{if(document.body.classList.contains('editor-tools-open'))showTools(false);});
  document.addEventListener('keydown',event=>{if(document.querySelector('.image-gallery-dialog[open]'))return;if(mobile.matches&&document.body.classList.contains('editor-tools-open')&&event.key==='Tab'){const nodes=focusable(),first=nodes[0],last=nodes.at(-1);if(!nodes.length){event.preventDefault();close.focus();return;}if(event.shiftKey&&(document.activeElement===first||!inspector.contains(document.activeElement))){event.preventDefault();last.focus();}else if(!event.shiftKey&&(document.activeElement===last||!inspector.contains(document.activeElement))){event.preventDefault();first.focus();}}if(event.key==='Escape'&&document.body.classList.contains('editor-tools-open')){event.preventDefault();showTools(false);}});
  // A selection reveals its inspector only when requested; inserting returns to the canvas.
  inspector?.addEventListener('click',event=>{if(mobile.matches&&event.target.closest('[data-add-imported],.insert-card'))setTimeout(()=>showTools(false),0);});
})();
