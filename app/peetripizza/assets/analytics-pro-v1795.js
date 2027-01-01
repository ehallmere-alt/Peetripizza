(() => {
'use strict';

const $ = id => document.getElementById(id);
const euro = cents => Number.isFinite(Number(cents))
  ? (Number(cents)/100).toLocaleString('et-EE',{style:'currency',currency:'EUR'})
  : '—';

let active = 'today';
let requestId = 0;

let good = null; // 21.0.37: {period, day, at} of the numbers on the screen
const clock = ms => new Date(ms).toLocaleTimeString('et-EE',{hour:'2-digit',minute:'2-digit',timeZone:'Europe/Tallinn'});
const dayKey = () => new Date().toLocaleDateString('en-CA',{timeZone:'Europe/Tallinn'});
const short = ymd => String(ymd).split('-').slice(1).reverse().map(Number).join('.');

async function load(quiet) {
  const id = ++requestId;
  const period = active;
  if (!quiet) $('message').textContent = 'Andmeid laaditakse…';

  try {
    const results = await Promise.all([period].map(async period => {
      const res = await fetch('api/kitchen-analytics.php?period=' +
        encodeURIComponent(period), {
          credentials:'same-origin',
          cache:'no-store'
        });

      if (!res.ok) throw Error('HTTP ' + res.status);
      const json = await res.json();
      if (!json.ok || !json.report) throw Error('Vigased andmed');
      return json;
    }));

    if (id !== requestId) return;

    const report = results[0].report;
    const orders = Number(report.orders) || 0;
    const amountOrders = Number(report.amount_orders) || 0;

    $('orders').textContent = orders.toLocaleString('et-EE');
    $('revenue').textContent = amountOrders > 0
      ? euro(report.amount_cents) : '—';
    $('average').textContent = report.avg_check_cents !== null &&
      report.avg_check_cents !== undefined
      ? euro(report.avg_check_cents) : '—';
    $('pizzas').textContent = (Number(report.pizzas)||0).toLocaleString('et-EE');

    $('coverage').textContent = orders > amountOrders ? (orders - amountOrders === 1 ? '1 tellimusel pole summat' : (orders - amountOrders) + ' tellimusel pole summat') : ''; // 21.0.50: only when something is missing

    // 21.0.37: today up to now against yesterday up to the same minute, not against the whole yesterday
    const prev = results[0].yesterday_sofar;
    if (period === 'today') {
      const diff = orders - Number(prev);
      $('comparison').textContent = prev === null || prev === undefined ? ''
        : diff === 0 ? 'Sama palju kui eile sel ajal'
        : Math.abs(diff) + (diff > 0 ? ' rohkem' : ' vähem') + ' kui eile sel ajal';
    } else {
      $('comparison').textContent = '';
    }

    const hours = Array.isArray(report.hours) ? report.hours : [];
    const max = Math.max(0,...hours.map(x=>Number(x)||0));
    const chart = $('chart');
    chart.replaceChildren();

    for (let h = 0; h < 24; h++) {
      const n = Math.max(0,Number(hours[h])||0);
      const outer = document.createElement('div');
      outer.className = 'bar';
      outer.title = 'Kell ' + h + ': ' + n +
        (n === 1 ? ' tellimus' : ' tellimust');
      outer.setAttribute('role','img');outer.setAttribute('aria-label',outer.title);

      const bar = document.createElement('div');
      bar.className = 'bar-inner' +
        (max > 0 && n === max ? ' peak' : '');
      bar.style.height = (max ? 100*n/max : 0) + '%';

      outer.append(bar);
      chart.append(outer);
    }

    const peakHour = max ? hours.findIndex(x => Number(x) === max) : -1;
    $('peak').textContent = peakHour >= 0
      ? 'Tipp kell ' + peakHour
      : 'Tellimusi pole';

    $('message').textContent =
      (results[0].from === results[0].to ? short(results[0].from)
        : short(results[0].from) + '–' + short(results[0].to)) +
      ' · Uuendatud kell ' + clock(Date.now());
    good = {period, day: dayKey(), at: Date.now()};

  } catch(e) {
    if (id === requestId) {
      if (good && good.period === period && good.day === dayKey()) {
        $('message').textContent = 'Ühendust pole. Numbrid on kella ' + clock(good.at) + ' seisuga.';
        return;
      }
      // 21.0.37: the numbers of the period chosen before stayed under the new name
      good = null;
      for (const k of ['orders','revenue','average','pizzas','comparison','coverage','peak']) $(k).textContent = '—';
      $('chart').replaceChildren();
      $('message').textContent = 'Andmeid ei saanud laadida. Kontrolli internetti, leht proovib ise uuesti.';
    }
  }
}

document.querySelectorAll('[data-period]').forEach(button => {
  button.addEventListener('click', () => {
    active = button.dataset.period;
    document.querySelectorAll('[data-period]').forEach(b => {
      b.classList.toggle('selected',b === button);
      b.setAttribute('aria-pressed',b === button ? 'true' : 'false');
    });
    load();
  });
});

load();
// 21.0.37: the page was read only once and stood still all day
let last = Date.now();
const again = () => { if (!document.hidden && Date.now() - last > 60000) { last = Date.now(); load(true); } };
setInterval(again, 5000);
document.addEventListener('visibilitychange', again);
})();
