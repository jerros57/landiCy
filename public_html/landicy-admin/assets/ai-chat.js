// SPDX-License-Identifier: AGPL-3.0-or-later
(() => {
  'use strict';
  const root = document.querySelector('[data-chat-root]');
  if (root?.dataset.embedded === '1') document.body.classList.add('lcy-chat-frame');
  const messages = document.querySelector('.lcy-chat-messages');
  const scrollToLatest = () => { if (messages) messages.scrollTop = messages.scrollHeight; };
  requestAnimationFrame(scrollToLatest);
  window.addEventListener('load', scrollToLatest, {once:true});
  document.querySelectorAll('.lcy-chat-message time[datetime]').forEach(node => {
    const date = new Date(node.dateTime);
    if (!Number.isNaN(date.getTime())) node.textContent = new Intl.DateTimeFormat('es', {dateStyle:'short', timeStyle:'short'}).format(date);
  });
  document.querySelector('[data-chat-compose]')?.addEventListener('submit', event => {
    const form = event.currentTarget;
    if (form.dataset.sending === '1') { event.preventDefault(); return; }
    form.dataset.sending = '1';
    form.querySelector('[data-chat-send]').disabled = true;
    form.querySelector('[data-chat-status]').textContent = 'LandiCy está preparando la respuesta…';
    form.setAttribute('aria-busy', 'true');
  });
  const site = document.body.dataset.chatSite;
  if (!site || !/^\d+$/.test(site)) return;
  const launch = document.createElement('button');
  launch.type = 'button'; launch.className = 'lcy-chat-launch';
  launch.setAttribute('aria-label', 'Abrir chat de LandiCy'); launch.title = 'Chat de LandiCy';
  const icon = document.createElement('span'); icon.className = 'lcy-chat-launch-icon'; icon.textContent = '◈'; icon.setAttribute('aria-hidden', 'true');
  launch.append(icon); launch.setAttribute('aria-expanded', 'false'); launch.setAttribute('aria-controls', 'lcy-chat-drawer');
  let drawer, unavailable = false, checking = false;
  const removeChat = () => { unavailable = true; drawer?.remove(); launch.remove(); clearInterval(timer); };
  const checkAccess = async () => {
    try {
      const response = await fetch('?action=ai-chat-status&id=' + encodeURIComponent(site), {credentials:'same-origin', cache:'no-store', headers:{Accept:'application/json'}});
      if (!response.ok || !(await response.json()).enabled) { removeChat(); return false; }
      return true;
    } catch { removeChat(); return false; }
  };
  const closeChat = () => { drawer?.close(); launch.setAttribute('aria-expanded', 'false'); launch.focus(); };
  launch.addEventListener('click', async () => {
    if (checking || unavailable) return;
    if (drawer?.open) { closeChat(); return; }
    checking = true; launch.disabled = true;
    const allowed = await checkAccess(); checking = false; launch.disabled = false;
    if (!allowed) return;
    if (!drawer) {
      drawer = document.createElement('dialog'); drawer.id = 'lcy-chat-drawer'; drawer.className = 'lcy-chat-drawer';
      drawer.setAttribute('aria-label', 'Chat de LandiCy');
      const bar = document.createElement('div'); bar.className = 'lcy-chat-drawer-bar';
      const brand = document.createElement('div'); brand.className = 'lcy-chat-brand';
      const mark = document.createElement('span'); mark.className = 'lcy-chat-avatar'; mark.textContent = '◈'; mark.setAttribute('aria-hidden', 'true');
      const title = document.createElement('strong'); title.textContent = 'LandiCy';
      const caption = document.createElement('small'); caption.textContent = 'Asistente de tu sitio';
      const names = document.createElement('div'); names.append(title, caption); brand.append(mark, names);
      const close = document.createElement('button'); close.type = 'button'; close.textContent = '×'; close.setAttribute('aria-label', 'Cerrar chat');
      close.addEventListener('click', closeChat); bar.append(brand, close);
      const frame = document.createElement('iframe'); frame.title = 'Conversación con LandiCy';
      frame.src = '?action=ai-chat&id=' + encodeURIComponent(site) + '&embedded=1';
      drawer.append(bar, frame); document.body.append(drawer);
      drawer.addEventListener('cancel', () => launch.setAttribute('aria-expanded', 'false'));
    }
    document.dispatchEvent(new Event('landicy-chat-opening'));
    drawer.show(); launch.setAttribute('aria-expanded', 'true');
  });
  document.addEventListener('landicy-tools-opening',()=>{if(drawer?.open)closeChat();});
  document.addEventListener('keydown', event => { if (event.key === 'Escape' && drawer?.open) { event.preventDefault(); closeChat(); } });
  const timer = setInterval(() => { if (!document.hidden && !unavailable && !checking) void checkAccess(); }, 30000);
  window.addEventListener('focus', () => { if (!unavailable && !checking) void checkAccess(); });
  document.body.append(launch);
})();
