# HANDOFF — Peetri Pizza OS (актуально для 19.8.0, сверено 16.12.2026)

Техническая карта для следующего разработчика (Claude, ChatGPT/Codex или человека). Правила работы — в `AGENTS.md` / `CLAUDE.md` в корне репозитория, текущее состояние и непроверенное — в `docs/PEETRI-SHARED-STATUS.md`, история по версиям — в `CHANGELOG.md` рядом.

Ниже, в разделе «Исторический снимок v17.0», оставлен исходный документ ChatGPT без изменений. Его правила про ZIP-деплой, read-only LIVE и «Boonused = только ссылка» устарели; где они расходятся с этим разделом, верен этот раздел.

## Что это

- PHP + vanilla JS + CSS без фреймворка и без базы данных. Данные — JSON-файлы в `private_data/` по каждой пиццерии (`*-<id>.json`).
- Хостинг crestudio.ee (Apache), приложение в папке `peetripizza/`. Пароли и ключи — файлы на уровень выше папки сайта, в репозитории их нет.
- Компания Robinsoni Restoranid, бренды Peetri Pizza и Pappa Pizza. Все точки работают через peetripizza.ee и его логины.

## Страницы

| Файл | Что |
| --- | --- |
| `index.php` | Вход кухни: выбор пиццерии, «свои точки сначала», запоминание планшета 90 дней (`auth/remember-v1846.php`, AES-GCM, ключ только в cookie устройства) |
| `dashboard.php` | Кухонный экран: Tellimused, Tooted, Statistika, Taigna tellimine (встроен), Boonused QR, Seaded, Halduskeskus |
| `os/index.php` → `omanik.php` | Robinsoni OS: сессия `PEETRI_OS`, владелец и Juhataja (`auth/os-v1894.php`), вкладки Täna, Aruanne, Tooted, Tainas, Pitseeriad, Seaded, Bränd, Video; `?v=koht&id=N` — страница пиццерии |
| `settings-pro-v1795.php` | Halduskeskus (плитки состояния, Minu pitseeria, Teated ja kontaktid) |
| `dough.php` | Taigna tellimine (пн/ср/пт, jahutatud до 15:05) |
| `juhend.php`, `juhend-pappa-v1862.php`, `abi.php` | Памятка кухни ET/RU/EN и «Kui midagi ei tööta» |
| `seadistus.php` | Удалённая настройка новой точки по ссылке/QR |
| `sw.js` | Офлайн-оболочка (network-first, `api/` не кеширует) |

## Поток заказа

1. `api/live.php` читает `GET /api/orders` peetripizza.ee с x-session-id точки (при истечении сессии перелогинивается через запомненный планшет).
2. `api/live-normalize-v150.php` приводит заказ к своему виду: номер YYMMDD-N, `customerPhone`, `customerAddress` (только курьер), добавки по `isOriginal=false`, удаления EN→ET (`pp1846_et_name`), `preorder`/`startAt`, `wolt` {pickup, drop, eta}, `siteHanded`, оценки.
3. `assets/app-core-v141.js` `card()` рисует карточку, десятки слоёв-декораторов дорисовывают её, `assets/settle-v1873.js` сводит их в один кадр.
4. Кнопки пишут в `api/kitchen-status.php` и `api/pickup.php` (наш сервер). Если выключатель `status` точки включён, шлюз `api/official-status-gateway-v1768.php` дублирует статус на сайт.
5. Отданные заказы копятся в `private_data/handed-<id>.json` (31 день, без телефона и адреса) — блок Valmis · üle antud.

## Запись на сайт Peetri (всё за выключателями по точке, по умолчанию ВЫКЛ)

Выключатели — `auth/official-v1843.php` (`pp1843_set_switch`), управляются из Robinsoni OS.

| Ключ | Что делает | Файлы |
| --- | --- | --- |
| `wait` | Ooteaeg → `PUT /api/pizzeria` (10–60) | `api/official-wait-v1852.php` |
| `status` | Võta vastu / Valmis / Üle antud / Keeldu → `PUT /api/orders/{id}/…` | `api/official-status-gateway-v1768.php`, `assets/decline-v1860.js` |
| `wolt` | Подтверждение курьерских через Wolt Drive | тот же шлюз |
| `pause` | KINNI/avatud, своё расписание, KINNI из OS → `PUT /api/pizzeria is_temporarily_closed` | `api/site-control-v1884.php`, `api/schedule-v1898.php`, `auth/os-remote-v1970.php` |
| `otsas` | «Нет в наличии» → `PUT /api/missing-toppings`, `/api/missing-simple-products`; с 19.38 также «Ei müü» из OS (action `notsold`), после записи сайт перечитывается | `api/site-control-v1884.php`, `auth/sell-v19360.php` |
| `dough` | Заказ теста → `POST /api/internal-orders` | `api/dough-send-v1843.php` |
| `bonus` | Бонусы → `/api/bonus/…` | `api/bonus-v1843.php` |
| `notify` | SMS клиенту (Messente), ссылка на статус, «✓ SMS» на кухне | `auth/notify-v1875.php`, `t.php`, `api/notify-state-v1929.php`, `assets/notify-v1929.js` |

## Печать

- Один источник чека: `assets/print-v169.js` `html()` (58 мм, POS-58).
- Очередь `api/print-queue-v1822.php`. Порядок: Windows-агент на кухонном ПК (`print-agent/agent.ps1`, ключ точки, `api/print-agent-v1862.php`; версию `PP1862_AGENT_VERSION` и `$AgentVersion` менять вместе) → Chrome-станция с `--kiosk-printing` → окно печати планшета.
- Автопечать один раз при Võta vastu (`assets/launch-v1833.js`). Планшет перед печатью переспрашивает сервер, жив ли агент (`PP1862.fresh()`, 19.6.1).

## Robinsoni OS

- Данные: от планшетов (`assets/live-push-v1894.js`, не чаще раза в 20 с) и сама с сайта без планшета (`auth/os-feed-v1901.php`, ≤1 раз в минуту на точку, только GET, токен точки из последнего LIVE). Опционально cron: `php tools/os-feed.php -q`.
- Управление точкой из Pitseeriad (19.7): команды в `private_data/os-remote-<id>.json`, планшет забирает каждые 30 с (`assets/os-remote-v1970.js`).
- Live-обновление страницы каждые 20 с (`assets/os-live-v1894.js` меняет `<main>`).

## Выпуск версии

- Версия = `<meta name="peetri-release">` в `dashboard.php`. После мержа в `main` workflow `ssh-patch.yml` собирает `patches/update-<old>-to-<new>-ssh.txt`, `update-any`, `update-latest-ssh.txt`, тег и Release. `.md` в патч не попадают.
- `tools/release-manifest.php` — SHA-256 всех файлов. Пересчитывать при любом изменении файла в `app/` (иначе падает workflow release-check).
- Сервер с ручными правками: `tools/gen_full.py` (установщик целыми файлами).
- Тесты: `tests/run-all.sh`, ручной запуск — `tests/browser/serve.sh app/peetripizza` (порт 8099) и `tests/api/setup.sh app/peetripizza`.

## Известные ловушки

- Теги внутри HTML-комментария в `dashboard.php` не выполняются.
- CSS, скрывающий блоки Valmis, однажды спрятал все готовые заказы (18.33.1). Проверять `#pp1711-pickup`.
- Каскад: `app-v1767.css` содержит тысячи `!important`, перебивать усиленным селектором в новом файле.
- CSP на страницах (кроме кухни) запрещает `style=""` — только классы.
- Лимит входов хранится в системном tmp (`pp-login-*.json`), общий для тестов.

---

# Исторический снимок v17.0 (исходный документ, не менялся)

# HANDOFF TO CLAUDE — Peetri Pizza Service App v17.0

You are receiving the existing Peetri Pizza kitchen application. **Preserve behavior and the approved homepage exactly.** The user works in Russian; the UI is in Estonian. Build on the supplied files; do not redesign the kitchen homepage without explicit approval.

## Stack and deployment
- PHP + vanilla JavaScript + CSS, hosted at `www.crestudio.ee`, real project dir: `/www/apache/domains/www.crestudio.ee/htdocs/peetripizza/`.
- User uploads ZIP to `/www/apache/domains/www.crestudio.ee`, then installs using `unzip -o <archive> -d htdocs/peetripizza/`.
- Release `17.0.0`; directory for bundled code includes `dashboard.php`, `index.php`, `auth/`, `api/`, `assets/`, `tools/`, `dough.php`.
- Authentication: `auth/bootstrap.php`; actual credentials are external to document root, not included in archive. Never embed passwords or API secrets.

## Product contract (non-negotiable)
1. Homepage design is frozen, including original logo, light palette, existing order cards and timers. No new hero, statistics panels, diagnostic badges, green summary panel, or kitchen search. `Ooteaeg` stays **only in the header**.
2. Removed `LIVE Engine 3.0` / `4.0` diagnostic badges must not reappear; actual LIVE error warnings can remain. Keep a functional LIVE button.
3. Navigation `Tellimused`, `Tooted`, `Statistika`, `Taigna tellimine`, `Boonused`, `Seaded`: selecting other sections MUST hide order queue completely. Sidebar must scroll on tablets.
4. `Tarnekalender` block and `Köögimeeskond` module must remain removed, and no shift-management functionality.
5. `Boonused` links to existing customer program https://peetripizza.ee/bonus/ — do not create employee bonuses or duplicate loyalty service.
6. `Tooted` has `Saadaval / Otsas` local state; no inventory ledger, purchase lists, or low-stock inventory alerts.
7. `Taigna tellimine` is a separate local dough-order feature. Do not claim it sends data to supplier without implementation.
8. The official LIVE feed is read-only. Local kitchen status changes use internal API; do not imply upstream orders are updated.
9. Customer data, authentication, authorization, and live order IDs are sensitive. No logs or archives should leak secrets/private_data.

## Architecture and critical dependencies
- `dashboard.php` contains initial server-rendered layout. Home v15.7 `assets/home-v157.js` reparents existing controls into `.pp157-home-shell`. `assets/home-v158.js`, `assets/peetri-v160.js` to `peetri-v164.js` customize behavior. Avoid disabling any script without dependency analysis.
- `assets/kitchen-release-v166.css` is an ordered consolidated legacy stylesheet. CSS includes many `!important` rules. Avoid global selector changes that break `.page.active` navigation.
- `assets/boot-v170.js` prevents the legacy PHP dashboard flashing before hydration, with a 3s fail-safe. Appending it as a deferred script at the end preserves the order of previous scripts.
- `assets/menu-live-v1692.js` moves the actual LIVE button to the visible header area; keep its original click handler.
- `assets/operations-v168.js` augments order history and status UI; `assets/print-v169.js` handles browser-based 80mm printing; `assets/health-v169.js` manages diagnostics.
- `api/kitchen-status.php`, `api/kitchen-history.php`, `api/live.php`, `api/live-health.php`, `api/dough.php` implement server actions. Auth/CSRF and pizzeria isolation are important.
- `tools/release-manifest.php` (SHA256 map), `tools/release-check.php`, `tools/v17-smoke-check.php` are read-only deployment checks.

## Current status / verification caveats
- v17.0 is built from the last attached server archive plus the v16.9.3 stabilization patch; the **production server has not been changed by ChatGPT**.
- Local syntactic and link/static checks can be performed, but LIVE API, real printer hardware, authenticated sessions and real dough supplier integration need onsite tests.
- Last report: old UI flashed on refresh. v16.9.3 added boot gate; v17.0 refines and standardizes that. Verify actual result with user before claiming issue resolved in production.
- Old CSS and JavaScript artifacts were moved by user to quarantine using cleanup tool: 143 files moved, 17 referenced legacy files preserved. Do not delete those remaining on the server without mapping references.

## Immediate priorities after deployment
1. Confirm live `meta[name="peetri-release"]` is 17.0.0; run release checker and smoke checker.
2. Verify initial page paint on iOS Safari and Android tablet, then navigate through every menu item with queue hidden on other pages; check browser console for errors.
3. Confirm demo and real LIVE toggling (read-only), audible alerts, timer transitions, return to `Tellimused`, local kitchen statuses, 80mm printing, and `Taigna tellimine` history.
4. Only then plan source modularization. Avoid risky mass refactors of 35+ layered JS files before establishing a repeatable browser test suite.
5. Provide exactly **six** numbered proposals for future upgrades; user chooses options before implementing.

## Developer acceptance criteria
- No old flash or duplicated order components on refresh and navigation.
- Same accepted homepage presentation and clean Estonian UI; no search on kitchen.
- No regression in LIVE read-only, statuses, Tooted, dough, settings or auth.
- Updater preserves data and offers rollback.
- Document all changes and supply full deploy ZIP with exact SSH command.
