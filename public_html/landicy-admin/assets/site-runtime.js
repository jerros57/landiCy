// SPDX-License-Identifier: AGPL-3.0-or-later
// Small first-party runtime for exported sites. Original imported scripts never run.
(() => {
  'use strict';
  document.querySelectorAll('[data-year]').forEach(node=>node.textContent=String(new Date().getFullYear()));
  document.querySelectorAll('[data-theme-toggle],#theme-toggle').forEach(button=>{
    if(!button.textContent.trim()&&!button.querySelector('[class*="fa-"]'))button.textContent='◐';
    button.setAttribute('aria-label','Alternar modo claro y oscuro');
    button.addEventListener('click',()=>{const dark=document.body.dataset.theme==='dark'||document.documentElement.dataset.landicyTheme==='dark'||(document.documentElement.dataset.landicyTheme==='auto'&&window.matchMedia('(prefers-color-scheme: dark)').matches);const mode=dark?'light':'dark';document.body.dataset.theme=mode;document.documentElement.dataset.landicyTheme=mode;document.querySelectorAll('[data-lcy-light-src][data-lcy-dark-src]').forEach(image=>image.src=mode==='dark'?image.dataset.lcyDarkSrc:image.dataset.lcyLightSrc);const icon=button.querySelector('.fa-moon,.fa-sun');if(icon){icon.classList.toggle('fa-sun',!dark);icon.classList.toggle('fa-moon',dark);}button.setAttribute('aria-pressed',String(!dark));});
  });
  const toggle=document.querySelector('#nav-toggle,[data-nav-toggle]'),menu=document.querySelector('#nav-menu,.nav-menu,[data-nav-menu]');
  if(toggle&&menu){toggle.setAttribute('aria-expanded','false');if(!toggle.textContent.trim()&&!toggle.querySelector('[class*="fa-"]'))toggle.textContent='☰';toggle.addEventListener('click',()=>{const active=menu.classList.toggle('active');toggle.setAttribute('aria-expanded',String(active));});const close=()=>{menu.classList.remove('active');toggle.setAttribute('aria-expanded','false');};menu.addEventListener('click',event=>{if(event.target.closest('a'))close();});document.addEventListener('keydown',event=>{if(event.key==='Escape'&&menu.classList.contains('active')){close();toggle.focus();}});document.addEventListener('click',event=>{if(!menu.contains(event.target)&&!toggle.contains(event.target))close();});}
  document.querySelectorAll('form[data-lcy-form-endpoint]').forEach(form=>{
    const endpoint=form.dataset.lcyFormEndpoint||'';
    if(!/^https:\/\/formsubmit\.co\/ajax\/[a-zA-Z0-9._+-]+@[a-zA-Z0-9.-]+$/.test(endpoint))return;
    let feedback=form.parentElement.querySelector('#form-feedback,.form-feedback');
    if(!feedback){feedback=document.createElement('p');feedback.className='form-feedback';form.append(feedback);}
    feedback.setAttribute('role','status');feedback.setAttribute('aria-live','polite');
    const status=(text,kind)=>{feedback.textContent=text;feedback.className='form-feedback '+kind;};
    form.addEventListener('submit',async event=>{
      event.preventDefault();if(form.dataset.lcySending==='1'||!form.reportValidity())return;
      const value=name=>(form.querySelector('[name="'+name+'"]')?.value||'').trim();
      const name=value('nombre')||value('name'),email=value('correo')||value('email'),message=value('mensaje')||value('message');
      if(!name||!email||!message||!/^\S+@\S+\.\S+$/.test(email)){status('Completa tu nombre, correo y mensaje.','error');return;}
      const submit=form.querySelector('[type=submit]');form.dataset.lcySending='1';form.setAttribute('aria-busy','true');if(submit)submit.disabled=true;status('Enviando mensaje…','info');
      try{const response=await fetch(endpoint,{method:'POST',credentials:'omit',headers:{'Content-Type':'application/json',Accept:'application/json'},body:JSON.stringify({name:name.slice(0,160),email:email.slice(0,254),message:message.slice(0,5000),_subject:'Nuevo mensaje desde la web'})});
        const result=await response.json();if(!response.ok||!(result.success===true||result.success==='true'))throw new Error('Not confirmed');
        status('¡Gracias! Tu mensaje se ha enviado correctamente.','success');form.reset();
      }catch{status('No se pudo confirmar el envío. Tus datos se conservan para que puedas intentarlo de nuevo.','error');}
      finally{delete form.dataset.lcySending;form.removeAttribute('aria-busy');if(submit)submit.disabled=false;}
    });
  });

})();
