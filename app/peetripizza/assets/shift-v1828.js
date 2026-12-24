(() => {
  'use strict';
  const byId = id => document.getElementById(id);
  const setup = byId('shift-setup');
  const invite = byId('shift-invite');
  const location = document.querySelector('meta[name="pp-location-id"]').content;
  const key = 'pp1828-setup:' + location;
  const role = byId('shift-role');
  const text = byId('shift-text');

  function refresh() {
    const station = byId('pp1822-station');
    const hub = byId('pp1822-hub');
    role.disabled = !(station && hub);
    role.value = station?.checked ? 'station' : hub?.checked ? 'hub' : 'local';
    byId('shift-print').disabled = role.disabled || !window.PPPrint169;
    text.value = byId('pp145-text-scale').value;
    byId('shift-enable-sound').checked = byId('soundToggle').checked;
  }
  function openSetup() {
    document.querySelector('#drawer [data-page="settings"]').click();
    setup.open = true;
    refresh();
    setup.scrollIntoView({block: 'start'});
    setup.querySelector('summary').focus();
  }
  setup.addEventListener('toggle', () => { if (setup.open) refresh(); });
  byId('shift-later').onclick = () => {
    invite.hidden = true;
    try { sessionStorage.setItem(key, 'later'); } catch {}
  };
  byId('shift-done').onclick = () => {
    try { localStorage.setItem(key, 'done'); } catch {}
    invite.hidden = true;
    setup.open = false;
  };
  // v20.12.0 (owner 24.12 «убери эту настройку планшета, раздражает»): the strip never shows by itself; the setup stays in Seaded.
  invite.hidden = true;
  document.querySelector('[data-open-setup]').onclick = openSetup;
  if (window.location.hash === '#seadistus') window.addEventListener('load', openSetup, {once:true});
  role.onchange = () => {
    const station = byId('pp1822-station'), hub = byId('pp1822-hub');
    const target = role.value === 'station' ? station : role.value === 'hub' ? hub : [station, hub].find(el => el.checked);
    if (target) target.click();
    refresh();
  };
  text.onchange = () => {
    const original = byId('pp145-text-scale');
    original.value = text.value;
    original.dispatchEvent(new Event('change', {bubbles:true}));
  };
  byId('shift-enable-sound').onchange = () => {
    byId('soundToggle').click();
    refresh();
  };
  byId('shift-sound').onclick = () => byId('pp141-test-sound').click();
  byId('shift-print').onclick = () => {
    const sample = {id:'demo-setup',number:'TEST',created:Date.now(),items:[['Printeri test',1]],note:'Töökoha seadistus'};
    if (window.PP1822.state().hub || (window.PP1862 && window.PP1862.on())) window.PP1822.send(sample,'test'); // v18.62: print agent
    else window.PPPrint169.print(sample,'test');
  };
  // The existing print module mounts after first paint.
  const mounted = new MutationObserver(() => {
    if (!byId('pp1822-station')) return;
    refresh();
    mounted.disconnect();
  });
  mounted.observe(byId('settingsPage'), {childList:true,subtree:true});
  document.addEventListener('load', e => {
    if (e.target instanceof HTMLScriptElement && e.target.src.includes('/print-v169.js')) refresh();
  }, true);
  document.addEventListener('change', e => {
    if (['pp1822-station','pp1822-hub','pp145-text-scale'].includes(e.target.id)) refresh();
  });
})();
