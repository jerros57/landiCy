// SPDX-License-Identifier: AGPL-3.0-or-later
(() => {
 'use strict';
 const site=new URL(location.href).searchParams.get('id');if(!/^\d+$/.test(site||''))return;
 const imported=!!document.getElementById('imported-form');
 const source=value=>imported?'?action=import-file&id='+site+'&file='+encodeURIComponent(value):'?action=media&id='+site+'&file='+encodeURIComponent(value.split('/').pop());
 function open({items,current,onSelect,title='Elegir imagen'}) {
  if(document.querySelector('.image-gallery-dialog[open]'))return;
  const origin=document.activeElement,d=document.createElement('dialog');d.className='image-gallery-dialog';d.setAttribute('aria-label',title);
  const heading=document.createElement('h2');heading.textContent=title;const close=document.createElement('button');close.type='button';close.textContent='Cerrar';
  const top=document.createElement('div');top.className='image-gallery-top';top.append(heading,close);
  const search=document.createElement('input');search.type='search';search.placeholder='Buscar imágenes';search.setAttribute('aria-label','Buscar imágenes');
  const count=document.createElement('p');count.setAttribute('role','status');
  const grid=document.createElement('div');grid.className='image-gallery-grid';grid.setAttribute('aria-label','Imágenes del sitio');
  const preview=document.createElement('img');preview.className='image-gallery-preview';preview.alt='Vista previa de la imagen seleccionada';preview.hidden=true;
  const caption=document.createElement('p');caption.className='image-gallery-caption';
  const apply=document.createElement('button');apply.type='button';apply.className='primary';apply.textContent='Usar esta imagen';apply.disabled=true;
  let selected=items.find(i=>i.value===current);
  function pick(item){selected=item;preview.hidden=!item.src;if(item.src)preview.src=item.src;else preview.removeAttribute('src');caption.textContent=item.label;apply.disabled=false;grid.querySelectorAll('button').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.value===item.value)));}
  function render(){grid.replaceChildren();const term=search.value.trim().toLocaleLowerCase('es');const visible=items.filter(i=>i.label.toLocaleLowerCase('es').includes(term));count.textContent=visible.length+' de '+items.length+' imágenes';for(const item of visible){const b=document.createElement('button');b.type='button';b.dataset.value=item.value;b.setAttribute('aria-pressed',String(item===selected));if(item.src){const img=document.createElement('img');img.src=item.src;img.alt='';img.loading='lazy';b.append(img);}const label=document.createElement('span');label.textContent=item.label;b.append(label);b.onclick=()=>pick(item);grid.append(b);}if(!visible.length){const p=document.createElement('p');p.textContent=items.length?'No hay imágenes con ese nombre.':'Todavía no hay imágenes en este sitio. Usa la opción de subir imagen del editor.';grid.append(p);}}
  const footer=document.createElement('div');footer.className='image-gallery-actions';const cancel=document.createElement('button');cancel.type='button';cancel.textContent='Cancelar';footer.append(cancel,apply);
  close.onclick=cancel.onclick=()=>d.close();search.oninput=render;apply.onclick=()=>{const item=selected;d.close();if(item)onSelect(item.value);};
  d.addEventListener('close',()=>{d.remove();if(origin?.isConnected)origin.focus();});d.append(top,search,count,grid,preview,caption,footer);document.body.append(d);render();if(selected)pick(selected);d.showModal();search.focus();
 }
 window.LandiCyImageGallery={open,source};
 function scan(){for(const select of document.querySelectorAll('select')){if(select.dataset.galleryBound)continue;const imageOptions=[...select.options].filter(o=>/\.(?:jpe?g|png|gif|webp|ico)$/i.test(o.value));if(!imageOptions.length&&!select.classList.contains('image-picker'))continue;select.dataset.galleryBound='1';const b=document.createElement('button');b.type='button';b.className='image-gallery-open';b.textContent='Ver imágenes ('+imageOptions.length+')';b.onclick=()=>{const items=[...select.options].filter(o=>/\.(?:jpe?g|png|gif|webp|ico)$/i.test(o.value)||(!o.value&&/quitar|sin imagen/i.test(o.text))).map(o=>({value:o.value,label:o.text,src:o.value?source(o.value):''}));open({items,current:select.value,onSelect:value=>{select.value=value;select.dispatchEvent(new Event('change',{bubbles:true}));}});};select.addEventListener('pointerdown',e=>{e.preventDefault();b.click();});select.addEventListener('keydown',e=>{if(['Enter',' '].includes(e.key)){e.preventDefault();b.click();}});select.after(b);}}
 new MutationObserver(scan).observe(document.body,{childList:true,subtree:true});scan();
})();
