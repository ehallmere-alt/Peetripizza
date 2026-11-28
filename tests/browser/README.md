# Peetri Pizza — браузерные автотесты (только для разработки, НЕ загружать на сервер)

`fake-session.php` подделывает вход и работает только под встроенным сервером PHP (`php -S`).

```
./serve.sh /путь/к/распакованному/релизу       # поднимает копию на 127.0.0.1:8099
node run-tests.js http://127.0.0.1:8099/peetripizza/ 17.1.0
```
Нужны PHP 8.1+, Node 18+ и `npm i playwright` (+ `npx playwright install chromium`).
35 тестов (28.11.2026 переписаны под текущий интерфейс): ошибки JS, мигание при загрузке, меню и Boonused QR, запреты из handoff,
демо-заказы и таймеры, LIVE (подменённый ответ), печать, Seaded (скрытые блоки остаются в DOM), Statistika (#pp1800-dashboard
и синхронизация в kitchen-analytics.php), автообновление, ночной экран, аллергии, подсказка Ooteaeg.

Перед каждым тестом `run-tests.js` открывает `dashboard.php?__pp_test_reset=1`: `fake-session.php` чистит `private_data/`
копии под `php -S`, чтобы статусы и печати из прошлого теста или прогона не ломали следующий. Отдельный тест: `ONLY='Statistika' node run-tests.js ...`.
