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
  const toolbar = document.querySelector('.editor-toolbar');
  if (!toolbar) return;
  const launch = document.createElement('button');
  launch.type = 'button'; launch.className = 'button lcy-chat-launch'; launch.textContent = 'Chat IA';
  launch.setAttribute('aria-expanded', 'false'); launch.setAttribute('aria-controls', 'lcy-chat-drawer');
  let drawer;
  launch.addEventListener('click', () => {
    if (!drawer) {
      drawer = document.createElement('dialog'); drawer.id = 'lcy-chat-drawer'; drawer.className = 'lcy-chat-drawer';
      drawer.setAttribute('aria-label', 'Chat de LandiCy');
      const bar = document.createElement('div'); bar.className = 'lcy-chat-drawer-bar';
      const title = document.createElement('strong'); title.textContent = 'Asistente de LandiCy';
      const close = document.createElement('button'); close.type = 'button'; close.textContent = 'Cerrar';
      close.addEventListener('click', () => { drawer.close(); launch.setAttribute('aria-expanded', 'false'); launch.focus(); });
      bar.append(title, close);
      const frame = document.createElement('iframe'); frame.title = 'Conversación con LandiCy';
      frame.src = '?action=ai-chat&id=' + encodeURIComponent(site) + '&embedded=1';
      drawer.append(bar, frame); document.body.append(drawer);
      drawer.addEventListener('cancel', () => launch.setAttribute('aria-expanded', 'false'));
    }
    if (drawer.open) { drawer.close(); launch.setAttribute('aria-expanded', 'false'); }
    else { drawer.show(); launch.setAttribute('aria-expanded', 'true'); }
  });
  toolbar.append(launch);
})();
