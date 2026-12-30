# Changelog

## 21.0.45 — 2026-12-30 (price and cost side by side, a menu for kids; items 260 and 279)
k8n 30.12 «Берём: 259–262, 265–267, 278, 279, 289, 291, 292». The other ten are in the program since 20.77–20.83. Kitchen code is not changed, nothing is sent to the sites.
- 260 Menüü → Hinnad (owner): every pizza of the chosen pizzeria shows in one row the price on the site, what it costs us and what is left. Small thin pizza (VÕ), without VAT. No grams or no price of an ingredient = «puudub». Without a single cost the list is as before, with one line how to get it. A Juhataja sees prices only.
- 260 The tab Omahind is gone, its page (ingredient prices, other sizes) opens from Hinnad and from Kõik lehed.
- 279 Menu behind the QR on a table: the button «Lastele». Children's meals of the site first, then pizzas with nothing spicy, nothing strong in taste and at most two toppings besides sauce and cheese. Three languages, no script, no cookie. Nothing simple on the menu = no button.
- New: `auth/os-hind-v214500.php`, `auth/menu-laps-v214500.php`, `assets/os-hind-v214500.css`. Test: `tests/api/v214500.py`.
## 21.0.40 — кнопки кухни не отказывают после долгой работы
Владелец 30.12: «Улучшай, пока не скажу стоп», четвёртый пакет. Вид экранов не менялся.
1. Планшет вошёл заново в фоне, а страница осталась старой: каждая кнопка отвечала «invalid_csrf», пока страницу не откроют заново. Теперь страница сама берёт новый ключ и повторяет нажатие, только если точка та же.
2. Вход кухни больше не обрывается посреди смены на 14-й день: у работающей кухни он продлевается раз в день.
3. «Üleandmist ei salvestatud» показывалось окном, которое останавливало планшет до нажатия OK. Теперь это красная строка, как у других кнопок, и причина по-эстонски, а не «invalid_transition».
4. «Tagasi»: ответ потерялся, хотя сервер сохранил. Раньше писало «ebaõnnestus», теперь планшет сверяется с сервером.
5. Valmis за 31 день: после каждого открытия страницы число и сумма прошлых дней росли на те же заказы до следующего обновления. Файл больше не переписывается без причины.
6. Повреждённый файл отданных заказов откладывается в сторону, а не стирается новым. «Üle antud» на сайт повторяется, если сервер временно отказал во входе.

## 21.0.39 — печать чеков, вход, страница клиента
Владелец 30.12: «Улучшай, пока не скажу стоп», третий пакет. Вид экранов не менялся.
1. Чек не потеряется молча: если компьютер кухни не печатал 30 минут, строка «Tšekk ootab» раньше просто исчезала. Теперь на карточке «Tšekk printimata» и та же кнопка «Prindi uuesti».
2. Ответ на «Prindi» потерялся: планшет сам отправляет ещё раз с тем же ключом, выходит один чек, а не два.
3. Чек через программу Windows теперь записан в журнал печати: второе нажатие спрашивает «Juba prinditud», на чеке «KOOPIA». Раньше кухня получала два одинаковых чека.
4. Автоматический чек при «Võta vastu» не ушёл: журнал больше не считает его напечатанным, и кухня видит номер заказа.
5. Вход: 8 попыток за 15 минут считались на весь интернет-адрес, вместе с удачными. Девятый планшет той же пиццерии слышал «Liiga palju katseid». Теперь считаются только неудачные.
6. Страница клиента `t.php`: не замирает без ответа, не обещает время, которое прошло, и пишет «Tellimus on tühistatud» вместо «Valmistame sinu tellimust».

## 21.0.38 — кухня: слабый Wi-Fi
Владелец 30.12: «Улучшай, пока не скажу стоп», второй пакет. Вид экранов не менялся.
1. Boonused: отсканировали одного клиента, потом другого, а ответ по первому пришёл позже. Открывался первый, и куски могли уйти не тому. Теперь виден только тот, кого отсканировали последним.
2. Boonused: пока бонус отправляется, другие кнопки не нажимаются, и в сообщении имя того, кому начислили.
3. Любой запрос кухни сам заканчивается через 60 секунд (статусы на сайт через 90). Раньше без ответа кнопка могла остаться на «Salvestan…» до перезагрузки.
4. Otsas: пропал интернет, и кухня не узнавала, что сайт ответа не дал. Теперь «kodulehelt ei tulnud vastust. Vaata, kas seal muutus».
5. Keeldu tellimusest: при потерянном ответе «Vastust ei tulnud. Kontrolli Peetri paneelis» вместо «Proovi uuesti»: отказ мог уже дойти.
6. Taigna tellimine: ответ потерялся, нажали «Salvesta» ещё раз, и заказ сохранялся дважды. Теперь один. Ошибки связи по-эстонски.

## 21.0.37 — кухня: праздник в день заказа теста, Statistika не теряет цифры
Владелец 30.12: «Улучшай, пока не скажу стоп». Главный экран кухни не менялся.
1. Taigna tellimine: если тесто заказывают в пн/ср/пт, а это праздник, вверху стоит «Reede 1.1 on uusaasta. Küsi üle, kas siis saab tellida». Видно и за день-два до праздника. Ничего не запрещается: куда сдвинется заказ, приложение не знает.
2. Halduskeskus → Tainas пишет то же. На следующий день после праздника «Eilset taignatellimust pole näha» не жёлтая тревога.
3. Statistika на кухне: пропал интернет, и раз в минуту все цифры становились «—». Теперь остаются прежние с подписью «Ühendust pole. Numbrid on kella 14:20 seisuga.».
4. Halduskeskus → Statistika: сегодня сравнивается со вчера до той же минуты («3 rohkem kui eile sel ajal»), а не с целым вчерашним днём. Даты по-эстонски.
5. Там же: страница обновляется сама раз в минуту. Если период не загрузился, под ним больше не стоят цифры прошлого периода.
6. Телефон 320 px: «Kui midagi ei tööta» и Seaded больше не шире экрана.

## 21.0.36 — админка: главная страница сайта 3.0 выбирается в «Koduleht»
Eddyk 30.12: «Продолжим с сайтом», «Улучшай пока не скажу стоп».
1. На карточке «Uus koduleht 3.0» строка «Avaleht», отдельно для Peetri и Pappa. «Kampaania riba»: сама берёт идущую кампанию из Kampaaniad, можно выбрать одну или не показывать. Нажатие открывает пиццу кампании, если она в ней указана. Корзина макета считает по ценам сайта, это написано в форме.
2. «Esimene pitsa»: с какой пиццы открывается сайт. Если она Otsas или её нет в этой точке, открывается следующая.
3. «Teade klientidele»: короткое объявление на трёх языках с последним днём, потом пропадает само.
4. Цены 20 см, напитков, еды и комбо берутся из копии меню сайта. Сайт отдаёт только цену маленькой пиццы, поэтому 28 и 38 см сдвигаются на ту же сумму. Новые пиццы сайта, которых нет в макете, названы на карточке, сами не добавляются: нет фото и цен размеров.
Загружать файл заново не надо. На peetripizza.ee ничего не пишется.

## 21.0.35 — админка: сайт 3.0 показывает настоящее состояние пиццерий
Eddyk 29.12: «и управление в дальнейшем тоже», «Загрузил». Первый шаг управления новым сайтом.
1. Когда владелец открывает «Ava sait 3.0», OS сама вписывает в макет: открыта ли точка и до скольки, KINNI, Ooteaeg и Otsas (пиццы, добавки, напитки). Что поменял в «Koduleht» или что кухня отметила на планшете, видно при следующем открытии. Заново загружать файл не надо.
2. Часы в макете теперь настоящие (были всегда 18:05 вторника). Закрытая точка пишет, когда откроется: «täna», «homme» или день недели.
3. Точка, о которой сайт сейчас ничего не сказал, остаётся с примером, это написано на карточке и в самом макете.
4. Только в одну сторону: макет ничего не меняет, заказов не принимает, в сеть не ходит. Данных клиентов в нём нет.

## 21.0.34 — админка: новый сайт 3.0 открывается из «Koduleht»
Eddyk 29.12: «А сам сайт где ?», «Да хочу , и управление в дальнейшем тоже».
1. Вверху раздела «Koduleht» карточка «Uus koduleht 3.0» с кнопкой «Ava sait 3.0». Макет открывается на всё окно, «‹ OS» возвращает в админку. Только владелец после входа.
2. Самого макета в коде нет: репозиторий публичный, бренд чужой. Владелец один раз загружает файл `.html` в этой карточке, там же меняет на новую версию или убирает. Лежит в `private_data/sait-v213400/`.
3. Макет работает в песочнице: ни данных OS, ни сети у него нет. С peetripizza.ee и заказами не связан.

## 21.0.33 — админка, пакет 53: «Kõik lehed» с подписью и раздел «Koduleht»
Eddyk 29.12, фото кассы: «Это надо сделать заметнее кнопку или добавить раздел ! И с админки управление сайтом , что мы делали».
1. В шапке на компьютере и планшете кнопки с подписями «Kõik lehed» и «Seaded» (была одна иконка). На телефоне «Kõik lehed» стоит внизу каждой страницы.
2. Раздел «Koduleht» в меню (только владелец): «Pane kinni või ava», «Ooteaeg», «Otsas kodulehel» для нескольких пиццерий сразу. Видно, в скольких точках выключатель включён и проверено ли это вживую, ниже что стало с последними изменениями. Блок «Mitu pitseeriat korraga» переехал сюда из Pitseeriad, второй копии нет.
3. Новое: Ooteaeg сразу нескольким точкам, только там, где включён «Ooteaeg kodulehele», с подтверждением.
4. На странице написано, чего OS менять не может: цены, меню, акции, часы работы на сайте.
5. На кассе уже 1240 точек вместо вкладки Kalender стоит Koduleht (Kalender в «Kõik lehed»). Слово в «Kõik lehed» больше не рвётся. В шапке полные названия «Partneri teekond» и «Standardite raamat».

## 21.0.32 — админка, пакет 52: пройдена с датой показа, 6 января
38 страниц просмотрены так, как они будут выглядеть 6.01.2027 в 13:00.
1. Suur ekraan: точка «сейчас» на графике стоит на своей минуте, а не в конце часа (в 13:00 стояла на 14:00). Правка 21.0.30 до этого экрана не дошла.
2. Kuu aruanne: под сравнением написано, какие праздники попали в месяц и в то, с чем он сравнивается («Pühad: 1.1»), как уже было в Aruanne.
3. Тесто словами: «täistera 20 cm», «GO pitsapõhjad» вместо кодов сайта «taistera-20», «go-pitsapohjad-6».
4. Aasta: под заказами «keskm. 214 päevas»; без слова «keskm.» читалось как «за 214 дней».
5. Kaart: фраза «Teised on väikese ringiga» только когда OS видит продажи не всех точек.

## 21.0.31 — админка, пакет 51: страница, открытая весь день, и одинаковые слова
Täna, Aruanne, Tooted, Tainas, Pitseeriad, Tervis и Suur ekraan обновляют себя сами каждые 20 секунд.
1. Набранный и не сохранённый текст или время больше не пропадает, когда приходит заказ и страница обновляется: форма остаётся, цифры вокруг меняются.
2. После установки новой версии открытая страница сама один раз загружается заново. Раньше она показывала новое содержимое со старыми стилями, пока её не обновят руками.
3. Если ответ сервера завис, через 15 секунд страница пробует снова, а не молчит до перезагрузки.
4. Раскрытые блоки остаются раскрытыми, даже если выше появился новый блок. Выделенный для копирования текст не сбрасывается.
5. Возврат на место и таблицы карточками на телефоне снова досчитываются после загрузки картинок (не работало с 21.0.24).
6. Слова: тесто везде «tainas», кавычки „ ”, «Balbiino» с двумя i, в уроке «Tellimus tahvlis» настоящие названия кнопок, в примере коробок нет выдуманных сантиметров, опечатка в Kaebuste seaded.

## 21.0.30 — админка, пакет 50: сегодня сравнивается до минуты, в январе отчёт за прошедший год
Сегодня до 18:05 сравнивалось с прошлой неделей до 19:00, поэтому в начале каждого часа ▼ был больше настоящего, а прогноз ниже.
1. Идущий час прошлой недели считается только по прошедшим минутам: Täna, страница точки, «See nädal», Suur ekraan, Päeva pilt, прогноз и точка на графике. Пока набежало меньше 3 заказов для сравнения, ▲▼ не пишется.
6 января Aasta и Aasta pilt открывались на 2027 годе, где данных за шесть дней.
2. Весь январь обе страницы открывают прошедший год, новый стоит рядом кнопкой. Плакат «Aitäh!» уже так умел.
3. Вся админка пройдена заново: 301 адрес и все кнопки на телефоне и на компьютере, и ещё раз 312 адресов с датой 6 января. Мёртвых кнопок и ошибок нет.

## 21.0.29 — админка, пакет 49: страница пиццерии без повторов
В понедельник выручка и заказы дня стояли на странице точки по три раза.
1. В понедельник блок недели показывает всю прошлую неделю против позапрошлой, со столбиками по дням. Со вторника как было.
2. Под графиком «Päev kella kaupa» нет «Kokku», когда то же число уже есть на зелёной карточке.
3. На зелёной карточке ▲▼ и у числа заказов; у оценки подписано, что она за 7 дней (ниже в «Kliendid» за 30).
4. На компьютере «Helista» стоит рядом с «Seaded», а не отдельной строкой.

## 21.0.28 — админка, пакет 48: тесто в праздники
1 января 2027 это пятница, день заказа теста, но в праздники эти дни сдвигаются.
1. Tainas, блок Tainas на Täna и Kalender в такой день пишут «küsi, kas saab tellida», а не «Täna saab tellida kuni 15:05».
2. «Meenuta köögile» в праздник просит кухню спросить, а не заказать.
3. «Tavaliselt» считается без заказов, сделанных в праздники.
4. «Mitu inimest köögis» убран со страницы пиццерии (Eddyk 28.12).

## 21.0.27 — админка, пакет 47: праздники это не обычные дни
1 января сравнивалось с 25 декабря, а 7 января с 31 декабря: прогноз и ▲▼ в эти дни ни о чём не говорили.
1. Täna и страница точки: в праздник и через неделю после него прогноза нет, строка под графиком говорит почему («Täna on uusaasta, eelmine R oli esimene jõulupüha»).
2. Nädal, Kuu и Aruanne: одна строка, какие праздники попали в период и в то, с чем он сравнивается.
3. «Mitu inimest köögis», «Vaikseim päev» и «4 nädala keskm.» считаются без праздников.
4. Та же строка в «Päeva kokkuvõte» и в письме по понедельникам.

## 21.0.26 — админка, пакет 46: две вкладки больше не затирают друг друга
Форма отправляет все свои поля, поэтому старая вкладка (например, на кассе) возвращала назад то, что уже изменили с телефона. Так было в Esitlus, Kontaktid, Küsimused, Raske olukord, Arved (данные продавца) и текстах Kaebused.
1. Если странице больше 15 секунд, перед сохранением OS перечитывает её: чего здесь не трогали, берётся новое, что изменили здесь, остаётся.
2. Если одно и то же поле изменили в двух местах, OS говорит, какое, и сохраняет только после второго нажатия.
3. Там, где кнопка подтверждает текст (Küsimused, Raske olukord, Allergeenid), сначала показывается новый текст.

## 21.0.25 — админка, пакет 45: рецепты, договоры и кампании больше не потерять
1. Всё, что владелец ввёл в OS, теперь копируется: последняя версия и по одной копии на день, 14 дней. Раньше копии были только у кухни.
2. Если файл повредился (обрыв записи, кончилось место), OS сама возвращает последнюю копию и говорит об этом. Раньше страница становилась пустой, а следующее сохранение стирало остальное.
3. Seaded → Andmed → «Võta varukoopiast tagasi»: вернуть рецепты, кампании, экраны, франшизу или данные точек на выбранный день. Нынешнее состояние сохраняется, его тоже можно вернуть.
4. Договоры, подтверждения, расписание и «что продаёт точка» пишутся так, что при нехватке места остаётся старый текст.

## 21.0.24 — админка, пакет 44: вход кончился или пропал интернет, а работа не потеряна
1. Вход кончился: страница входа говорит «Sisselogimine aegus. Viimane muudatus ei salvestunud», после пароля открывается та же страница, а не Täna. Набранный текст снова стоит в форме (он остаётся в браузере, на сервер не уходит).
2. Ссылка, открытая без входа, после пароля открывает нужную страницу.
3. Старая вкладка с прошлого входа: раньше нажатие молча пропадало, теперь пишет «Ei salvestunud: sisselogimine oli aegunud».
4. Нет интернета: форма не уходит на страницу ошибки браузера, текст остаётся, внизу «Internetti pole, ei salvestunud».
5. Плашка «Pooleli jäänud» больше не сжимает поле ввода в коротких формах (Meelespea).

## 21.0.23 — «Pool ja pool» вместо «Pooleks»
Пицца из двух половин на карточке, на готовом заказе, на чеке и в Köögi juhend называется «Pool ja pool», как на сайте. Поведение не менялось.

## 21.0.22 — админка, пакет 43: быстрее, когда точек много
OS читает историю продаж каждой точки один раз на страницу (раньше 2–4 раза): `pp1847_days()`. На стенде с 30 точками и 400 днями страницы открываются примерно вдвое быстрее, Pitseeriad берёт 56 МБ памяти вместо 112.

## 21.0.21 — Tainas: видно, что куда едет
Eddyk 28.12 (фото кассового экрана): «Как-то не понятно что куда».
1. Список разделён по дню привоза: «Täna tuleb», «Homme tuleb» с датой и общим итогом, ниже «Uut tellimust pole näha» с датой последнего заказа. Раньше сегодняшние заказы и заказы двухнедельной давности стояли подряд.
2. Ванны (Jahutatud), замороженные ящики (Külmutatud) и шары (Kokku) в своих столбцах. Раньше ящик был спрятан в мелкой строке.
3. «Enne seda» ушло в свёртку «Varasemad tellimused».

## 21.0.20 — админка, пакет 42: недостающие пароли точек в одном месте
1. Pitseeriad: строка «N pitseeriat vajab parooli» открывается списком, у каждой точки своё поле, одна кнопка Salvesta. Пустое поле пропускается.
2. «N vajab parooli» на Täna ведёт туда, а не к первой точке.
3. Точка попадает в список и до открытия, по утрам, а не только в рабочие часы.
4. Пароль пишет владелец точки или тот, кому он разрешил. Хранится как раньше: зашифрован, только чтение, видит только владелец.

## 21.0.19 — админка, пакет 41: «0 €» только там, где правда ноль
1. Täna: точка, чьи заказы сегодня никто не читал (ни планшет, ни OS), показывает «–» и «pole näha», а не «0 €» и «0 tell.».
2. «eile»: заказов не видели = «–», читали последний раз посреди дня = «≥ 44 €», прочитали до конца = точная сумма, в том числе 0 €.
3. Страница точки: Täna и Tellimusi по тому же правилу.

## 21.0.18 — телефоны пиццерий не пропадают
1. Täna: трубка стоит у каждой точки, чей номер известен, открыта она или нет. Раньше она появлялась только у «невидимых» точек и пропадала вместе со статусом. На странице точки так же.
2. Последний номер с сайта запоминается: список сайта сбрасывается после каждой нашей отправки, а без ответа pappapizza.ee точки Pappa оставались без телефона.
3. Пока OS входит на сайт заново по сохранённому паролю, причина «OS logib sisse», а не «koduleht ei vasta».

## 21.0.17 — админка, пакет 40: глазами Pappa
Для входа, у которого все точки Pappa. У кого оба бренда или только Peetri, всё как было.
1. Frantsiis: логотип Pappa вместо Peetri.
2. Kuu aruanne и Excel пишут сайт, с которого пришли заказы: pappapizza.ee (раньше всегда peetripizza.ee; у кого оба бренда, там оба сайта).
3. Фото пицц с одинаковым названием (Margherita, Pepperoni) сначала берутся из меню Pappa.
4. Trükised без плаката «Boonused»: программа только у Peetri Pizza.
5. Brand book у Juhataja одного бренда показывает логотипы его бренда.
6. Тексты «peetripizza.ee» в оценках и выключателях заменены на «koduleht».

## 21.0.16 — админка, пакет 39: точка в шапке говорит правду
1. Никто не открыт и ничего не сломано (ночь) = серая точка в шапке, а не зелёная.
2. Одна точка: в шапке просто «Online» или «Offline», без «0/1 online».
3. «Pilt ekraanile» у Juhataja только если в его точке есть экран.
4. Tervis у Juhataja без строки Bolt, «Kõik lehed» без строки про подсчёт открытий.
5. Страница точки: «Kokku» и «Tipptund» во всю ширину, без дырки справа.
6. Kampaaniad на компьютере: одна строка «Tulemused» во всю ширину, стрелка у края.

## 21.0.15 — админка, пакет 38: глазами Juhataja
1. Разделы, которые владелец ещё не заполнил (Koolitus, Eksam, Lepingud, Tarnijad, Pakkumised, Ekraanid, Kuu pitsa), у Juhataja не стоят в меню: сам он их заполнить не может. Появятся сами с первой записью, во Frantsiis об этом одна строка. У владельца всё как было.
2. После входа Juhataja видит Frantsiis, только пока есть что подтвердить. Всё подтверждено = сразу Täna.
3. У кого одна точка: та же сумма и «Online 1» не пишутся по два раза, в праздниках «lahti» вместо «kõik lahti».
4. Тексты: «Omanik pole siia veel midagi lisanud» вместо обещания «varsti», папка Fotod не просит загрузить фото того, кто не может, «1 pitseeria töös».

## 21.0.14 — карточки на кухне чуть ниже
Eddyk 27.12 (фото планшета Kolde): «Реально карточки сделать чуть чуть по меньше?».
1. Карточки новых, в работе и готовых заказов ниже на 8–16 %: меньше пустого места, имя и минуты 28 px вместо 36, кнопки 52 px вместо 60–64.
2. Названия пицц, коды размеров, «+ / −» и текст клиента остались прежнего размера.
3. Новый слой `assets/kitchen-v210900.css`. Вернуть как было: убрать слово `pp-k7` в классе `<html>` (dashboard.php).

## 21.0.13 — админка, пакет 37: утро и новая точка
1. Страница пиццерии: «Online» / «Offline» и причина на зелёной карточке снова читаются. С 21.0.9 они были тёмными на тёмном.
2. Aruanne за период без заказов: сообщение было белым на белом, теперь видно.
3. Suur ekraan утром, пока заказов нет, показывает вчерашние пиццерии и пиццы с подписью «eile», а не пустое место.
4. Пока ни одна точка не начала: в шапке «Offline», а не зелёное «Online»; Täna пишет, что делать; Tooted не утверждает «Kodulehel saab kõike tellida»; Tervis не пишет «kõik korras».

## 21.0.11 — админка, пакет 36: слайды и печать к показу
1. Esitlus «Näita slaididena»: на проекторе и телевизоре значки растут вместе с буквами, буквы в «Mida partner saab» и «Kuidas avada» крупнее, текст «Meist» занимает весь слайд. Проверено от 1024×768 до 4K.
2. Suur ekraan: подписи графика читаются издалека.
3. Täna печатается на один лист A4. Meelespea и закрытые строки на бумагу не попадают.
4. Kaart и Karbid получили «Prindi A4», карта на двух листах вместо трёх.
5. Allergeenid, Grammid, Küsimused, Kontroll, Teekond по Ctrl+P: заголовок с датой вместо бледной шапки, «Salvesta» больше не ложится поверх строк.

## 21.0.9 — админка, пакет 35: проверка форм и Нового года
1. «Miks käive muutus» убран из Aruanne (Eddyk 27.12 «Miks käive muutus уберем»).
2. Очень длинное слово или ссылка без дефисов в заметке, задании, имени партнёра или пиццы больше не растягивает страницу на телефоне: переносится, когда строка кончилась.
3. Kuu aruanne 1–3 числа открывается за прошлый месяц: новый в эти дни ещё пустой. Новый месяц рядом, одним нажатием.
4. «Salvestatud» с временем показывается один раз, а не вверху и внизу сразу, и выглядит одинаково на всех страницах.
5. Бледные подписи темнее: доли и числа в Aruanne, «Tahvel pole võrgus» на Täna, прошедшие дни в Kalender, «Printer ei vasta» в Pitseeriad.
6. Uus pitsa: календарь сразу не даёт выбрать дату, которую OS не примет.

## 21.0.8 — админка, пакет 34: планшет и крупный текст
Просмотрены 52 страницы OS в ширине 360, 390, 768, 1024 и 1280 точек, обычный и самый крупный текст (Seaded → Teksti suurus).
1. Крупный текст на телефоне: слова не рвутся посередине (Margheri-ta, Per-e), подписи не налезают друг на друга и не вылезают из плиток, поля форм во всю ширину, шаги столбиком.
2. Планшет с крупным текстом: страницы Reklaam были шире экрана, теперь помещаются.
3. Планшет: Frantsiis карточками, Grammid и Allergeenid в две колонки, Trükised по четыре в ряд, «+ Uus pitseeria» в одной строке со счётчиками, пять цифр Esitlus в ряд.
4. Узкий телефон (360): заголовок страницы целиком.
5. Полоски в отчётах с ровными концами, сообщения в Tulemused и Kaebused не слипаются.

## 21.0.7 — переключатель Peetri / Pappa на странице входа
Eddyk 27.12: «Сделаем на главной странице входа в точку переключатель Peetri /Pappa».
1. Над формой входа две кнопки: Peetri Pizza и Pappa Pizza. Одно нажатие меняет логотип, цвет и список: видны точки только этого бренда.
2. Выбор помнит устройство (cookie `PEETRI_BRAND`, только слово peetri или pappa). Вход и выход точки тоже запоминают её бренд. Устройство, которое раньше входило в точку Pappa на общей странице, один раз открывается сразу на Pappa.
3. Введённый пароль при переключении стирается. Куда уходит пароль, решает, как и раньше, только номер выбранной точки.
4. Ссылка /pappa/ работает как раньше. Вошедшие планшеты и запомненные входы не тронуты.
5. «Kui midagi ei tööta»: строка про переключатель на трёх языках.

## 21.0.6 — нажатие на логотип с точкой включает и выключает LIVE
Eddyk 27.12: «Там где у нас значок онлайн на кухне сделай кликабельным», «Нажатие включает и выключает».
1. На экране Tellimused нажатие на логотип с точкой = тот же переключатель, что Seaded → Köök → «Päris tellimused (LIVE)». Оба места всегда показывают одно и то же.
2. Включается сразу. Перед выключением один вопрос, потому что без LIVE новые заказы на планшет не приходят.
3. Точка: зелёная = на связи, красная = включено, но связи нет, серая = выключено. Раньше выключенное и обрыв были одинаково красными.
4. С других страниц логотип, как и раньше, возвращает на Tellimused и ничего не переключает.
5. Köögi juhend и «Kui midagi ei tööta» дополнены на трёх языках.

## 21.0.5 — админка, пакет 33: страницы под кассовый экран
Все страницы OS просмотрены в размере кассового компьютера (1280×720). Изменения только от 1020 px, телефон и планшет прежние.
1. Frantsiis: четыре группы карточками по две в ряд, страница короче на четверть.
2. Grammid и Allergeenid: пиццы в две колонки, открытая занимает всю ширину.
3. Partnerid, Partneri teekond, Üleandmine, Arved: форма и пример на всю карточку, справа не пусто.
4. Kampaaniad: «Mida sa vajad?» в два столбца, Kuu pitsa / Uus pitsa / Tulemused в ряд.
5. Kalender: длинное название праздника переносится на вторую строку, без «…».

## 21.0.4 — 2026-12-27 (Robinsoni OS: pizza boxes by orders, supplier Kulukaubandus)
Owner 27.12 «Добавим еще kulukaubandus. Доставляют коробки, будем считать коробки», then «коробки считать по заказам, вводить ничего не буду». Nothing is typed in, ordered or sent; the kitchen screen is not changed.
1. Tainas → «Karbid»: small, large and family boxes used in a period, in all and by pizzeria. One box for a pizza, none for orders eaten in the pizzeria, none for kebab rolls and pasta.
2. What is left on the shelf is not shown: without deliveries it cannot be known. The page says that OS does not see all sales. Pizzas without a plain size (gluten-free, whole grain) are named apart.
3. The day totals (`analytics-days-<id>.json`) get `b` with four numbers; sizes are read since 20.30, earlier days are not made up.
4. Kulukaubandus is added to Tarnijad once, with its logo, phone, e-mail and website; a deleted one does not come back.

## 21.0.3 — текст клиента виден и на готовом заказе, несколько пицц оранжевым и сверху
Eddyk 27.12, фото с планшета: «Не вижу клиента текст».
1. Готовая карточка (этап «Üle antud») показывает текст клиента так же, как карточка в работе: под именем, над пиццами. Раньше у неё этого блока не было совсем, показывалось только слово об аллергии.
2. Длинный текст целиком: предел 1000 знаков вместо 400 на карточках, в чеке, в очереди печати и в Valmis · üle antud.
3. В новых, в работе и на чеке текст был и раньше, вид не менялся.

Eddyk 27.12: «если больше одной пиццы то оранжевым подсвечивай, сначала по списку там где много потом по одной».
4. Количество больше одной пиццы на оранжевой плашке, на всех карточках. Напитки и соусы не подсвечиваются, у сделанной пиццы остаётся зелёная галочка.
5. Сверху строки, где пицц больше всего, потом по одной. При равном числе порядок прежний: большие раньше маленьких, потом по имени. Одинаково в новых, в работе, на готовых, отданных и на чеке. На чеке «2×» белым на чёрном, как и было.

## 21.0.2 — Juhataja: нет кнопок, которые ничего не делают
Продолжение проверки всех кнопок (Eddyk 27.12), теперь под входом Juhataja.
1. «Lisa päevale märge», «Meenuta köögile», «Meenuta köökidele» и «Saada kööki» у оценок Juhataja видел, но сервер такие нажатия не принимает: открывалась страница Täna, и ничего не сохранялось. Теперь у Juhataja этих кнопок нет, у владельца всё как было.
2. Права Juhataja не изменились.
3. Тест проверяет: каждая форма на страницах Juhataja это та, которую сервер принимает.

## 20.99.9 — админка, пакет 32: проверка всех кнопок, без дублей
Eddyk 27.12: «Пробегись по всей админки и сам по нажимай на все кнопки, проверь чтобы все работало, дубли удалим. И организуй все».
1. Меню для печати одно: Reklaam → Trükised → Menüü. Старая страница «Menüükaart» убрана (была без цен), её адрес открывает Trükised, `paber=a3` открывает Suur menüü.
2. «Lisa pitseeriad» переехало из Seaded в Uus pitseeria (свёртка «Lisa mitu korraga»), там же «Peidetud» с кнопкой вернуть.
3. Kampaaniad: одна кнопка новой кампании вместо двух; «Valmis postitus ilma kampaaniata» убрано, посты делает Reklaam → Tee ise.
4. Tooted: у вкладок Pitsad / Joogid / Muu нет числа, оно не совпадало с Tootegrupid (часть строк там не входит в сумму).
5. Aruanne: в списке пиццерий десять первых, остальные в свёртке «Veel N pitseeriat».
6. Kõik lehed на компьютере колонками без дыр. На Täna от 1020 px нет второй ссылки на Kalender, она есть в меню.
7. Пустые страницы: у Juhataja на Eksam, Ekraanid и Kuu pitsa был чистый фон без единого слова, старый слой прятал фразу «ещё ничего нет». Теперь она видна.
8. Проверено на копии: все адреса OS владельца и Juhataja, кнопки на компьютере и на телефоне.

## 20.99.8 — Aruanne на компьютере: воздух вместо «слиплось»
Eddyk 27.12, фото с кассового компьютера 4:3: «Aruanne что-то совсем слиплась».
1. Блок выручки по-прежнему во всю ширину окна, но это отдельная карточка: между ней и шапкой есть отступ, внутри шире поля.
2. От 1020 px сумма, среднее, лучший день и бренды стоят слева, периоды и график справа. График крупнее, весь блок помещается на экран 1280×720.
3. «Vali kuupäevad» это кнопка рядом с периодами, форма открывается поверх графика и ничего не сдвигает.
4. Сумма над столбиком, через которую шёл бы пунктир среднего, поднимается над ним (Täna и Aruanne).
5. «?» стоит рядом с логотипом, а не на нём, на всех страницах OS.
6. «Mitu pitseeriat korraga»: если часть точек пропущена из-за выключателя, а остальным отправлено, OS больше не пишет «Ei salvestunud».

## 20.99.6 — админка, пакет 31: расход продуктов и две группы точек
Eddyk 27.12: «Тут надо добавить больше продуктов, сыр, ветчина и так далее. И выровнять отдел а то пустого места много» и «Сделай раздельно те которые онлайн и оффлайн».
1. Tooted → «Tooraine kulu» показывает все продукты проданных за 7 дней пицц: на скольких пиццах продукт был. Состав берётся из Retseptid, а если там пусто, из списка сайта.
2. Килограммы стоят рядом, где в рецепте есть граммы. «≥» значит, что часть этих пицц ещё без граммов или без размера и на деле ушло больше. Штуки («14 tk») остаются штуками, вес не выдуман.
3. Примеры рецептов (Näidis) в расчёт и в Ostunimekiri больше не идут. Раньше «Mozzarella 43 kg» считалось по граммам из примеров Margherita и Pepperoni, а не по нашим рецептам.
4. Тесто в этом списке не считается (оно в Tainas, по настоящим заказам).
5. Tooted на компьютере: две колонки одной высоты, справа от Lisandid больше не пусто. Список продуктов длиннее, когда рядом есть место.
6. Täna и Pitseeriad: сначала группа Online, потом Offline, у каждой число. На Täna слово в строке не повторяется, «N vajab parooli» стоит у Offline.
7. Ключ шифрования создаётся один раз, даже если первые запросы пришли одновременно (`link()` вместо `rename()`). На сервере ключ уже есть, там ничего не меняется; на чистой копии вход изредка отвечал «Vigane päring», из-за этого тест v19210 иногда падал в GitHub.

## 20.99.3 — админка, пакет 30: одна страница вместо двух, больше вкладок на компьютере
Eddyk 27.12: «Вкладки pitseriiiad и Koduleht не одно и тоже ?» → «Объединить»; «Когда на компьютере может добавить вкладок в меню а то мало там»; «Окошко 3 kaebust … уберем».
1. Вкладки Koduleht больше нет, всё в Pitseeriad. Старый адрес `?v=koduleht` открывает Pitseeriad.
2. В строке точки видно «N otsas», «OS: parool puudub» и что сайт не принял изменение. Внутри строки: кто отправляет на сайт, Ooteaeg на сайте, что именно otsas.
3. Под списком «Mitu pitseeriat korraga»: закрыть или открыть несколько и Otsas в нескольких, две свёртки. Действие то же (`r86`), только у владельца.
4. На компьютере в верхнем меню ещё Tainas и Frantsiis, от 1020 px и Kaebused с Kalender. Горит вкладка самой страницы.
5. Второй ряд вкладок у Pitseeriad на компьютере убран (повторял верхний). На телефоне меню прежнее, в шапке три вкладки вместо четырёх.
6. На Täna убрано окошко «N kaebust ootavad vastust». Число осталось в колокольчике.

Eddyk «Надо чтобы были или онлайн или оффлайн проверь в чем дело»: только два состояния, Online и Offline, в шапке, на Täna, в Pitseeriad, на странице точки и на карте. Рядом всегда причина.
- Online = сайт принимает заказы, рабочее время, и точку видно: включён планшет, сегодня был заказ или OS сама прочитала её заказы за последние 15 минут. В праздник без заказов одного чтения мало.
- Offline: по часам закрыта, «Kodulehel kinni», «Tahvel väljas, parool puudub / sisselogimine aegunud / parool on vale / koduleht ei vasta», «Koduleht ei vasta».
- Почему было «15 pole kindel»: планшет точки выключен, а вход на сайт, который он оставил, истёк или его нет. Лечит пароль точки в «OS loeb ise»; на Täna ссылка «N vajab parooli» открывает первую такую точку.
- Точка, которую OS читает, но заказов ещё нет, раньше была «pole kindel», теперь Online. Шапка считала точки до чтения заказов и отставала на один заход, исправлено.

Eddyk «Aruanne на весь экран»: на компьютере зелёный блок во всю ширину и целиком помещается по высоте.

## 20.99.2 — 2026-12-27 (Robinsoni OS: recipes from a file)
Owner 27.12 sent photos of the recipe sheets of the kitchen. The repository is public, so the recipes themselves are not in the release.
1. Retseptid → «Lisa retseptid failist»: the owner picks a file, OS shows every recipe and what would change, nothing is saved before «Lisa retseptid».
2. Own numbers stay: only empty cells and missing rows are filled. Where the file differs, both numbers are shown and the file wins only with a tick.
3. «Muud retseptid»: sauces, salads and bruschettas, kept apart from the pizzas (not on menus, posters or in prices). The kitchen sees them in ☰ → Retseptid.
4. Allergens are not confirmed by the file.
5. Kitchen: dough is not counted as an ingredient in «Sarnased pitsad» and «Mis vahe on?».

## 20.99.1 — 2026-12-27 (Ticket: the ready time is never cut on 58 mm)
Owner 27.12, photo of a POS-58 ticket: «KULLERIGA Valmis 13:1». Only `assets/print-v169.js`.
1. Windows prints the heaviest weight as Arial Black, wider than the font of our tests, and the box could not wrap. Now it wraps: on 58 mm KULLERIGA and KOHAPEAL get «Valmis 13:15» on their own line, KAASA and 80 mm paper stay on one line.
2. Pre-order: «ETTETELLIMUS · Alusta 13:05» was 2 px too wide for the same reason, now a little smaller and it may wrap.

## 20.98.0 — 2026-12-27 (Tooted: how a pizza leaves the website)
Owner 27.12 «Напитки уходят с сайта а пиццы нет когда меняю в товарах» (Kolde, Margherita and Americana), picked «Подсказка и письмо».
- Cause: the panel of Peetri Pizza has a switch for toppings and simple products only, there is no request for one pizza. The kitchen marked the pizza on the tablet only.
- A pizza with a switched-off topping is not on the public menu: 0 of 1115 pizzas at 45 pizzerias on 27.12. So an Otsas pizza in Tooted has «Kuidas kodulehelt ära võtta?»: the toppings that take it off and the pizzas that go with it, at most 5 others. Margherita (Juust, Kaste) says honestly that it cannot be done from here.
- The first tap on a pizza says «ainult tahvlis»; the tile says when the pizza is already gone from the site.
- Nothing new is sent to the site: the worker switches the topping with the usual two taps, switch `otsas` as before. The button is shown only while that switch is on.
- New: `api/pitsa-otsas-v209800.php` (read only, the kept copy of the public menu), `assets/pitsa-otsas-v209800.js/.css`; the copy of the menu keeps the site ids of the toppings (`ti`). Tests: `tests/api/v209800.py`, browser test v20.98.0.

## 20.97.0 — 2026-12-27 (Robinsoni OS, Reklaam: Facebook, Instagram, TikTok)
Owner 27.12 «Добавим еще рекламу в фб инстаграм и тикток». Only Robinsoni OS; nothing is published or sent, the kitchen is not changed.
1. «Kuhu postitad?» under the form: Facebook, Instagram or TikTok, with the files that network takes, each with its size and «Salvesta».
2. New size `reels` (1080 × 1920): words stay out of the lower 35 % and off the right side, where Reels and TikTok put their own text and buttons. The phone video uses it too, and TikTok gets a picture.
3. The text follows the network: more # words for Instagram and TikTok, no phone number on TikTok.
4. On a phone «Jaga» hands the file to the app and copies the text. A browser that cannot make H.264 says so for Instagram, which takes nothing else.

## 20.95.0 — 2026-12-27 (Robinsoni OS: Tainas in one list, only real orders)
Owner 27.12 «Тут вообще не понятно что за ванны». Only Robinsoni OS and the text of the dough reminder; nothing is sent to the sites.
1. Tainas is one list «Taigna tellimused»: the last order of every pizzeria («26 vanni», E 21.12, 390 palli), the ones before it, «tuleb homme» / «tuleb täna». On top: 1 vann = 15 taignapalli.
2. Gone: «Kui palju tellida». It counted from the pizzas of the kitchen app only and advised 2 tubs where 15–26 are ordered. Instead «Tavaliselt esmaspäeval …»: the mean of real orders on that weekday, only when there are two of them. The same in «Meenuta köögile», under Pühad no amounts any more.
3. Gone: «1,5 pitsat vannist» and «Ei tellinud». A pizzeria whose order we have not seen is «Tellimust pole näha», with the reason.
4. OS reads today's dough orders (GET) twice an hour on any of its pages and in tools/os-feed.php, before only while Tainas was open.

## 20.94.0 — 2026-12-27 (Robinsoni OS, pack 29: icons with a meaning)
Owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп», 26.12 «Добавь или иконки или эскизы». Only Robinsoni OS; nothing is sent to the sites, the kitchen is not changed.
1. Esitlus partnerile: every benefit and every step has its own icon instead of ten equal ticks, also on the slides and on paper. The icon follows the words of the line. The menu strip shows eight different pizzas of both brands (it was the first eight of the ABC, four of them cheese pizzas). On paper there is no menu of the OS and the contact is not cut in two.
2. Kalender: the kind of an event is an icon (campaign, post, holiday, new pizza, contract, handover) in the list, in the weeks and in the legend.
3. Aruanne, «Miks käive muutus»: icon of the reason, logo of the pizzeria.
4. Tarnijad: logos of Nõo, Pepsi and Balbiino on «Lisa need kolm», one empty text instead of two, icons in the example.
5. Bränd on the phone: logos as tiles, two in a row.
6. Tervis: icon of the tablet, the printer and the website in the card of a pizzeria.

## 20.93.0 — 2026-12-27 (Robinsoni OS, Reklaam → Profiil: own words, pizzas and photo)
Owner 27.12 «А тут как менять содержимое и текст?». Only Robinsoni OS; nothing is published or sent to the sites, the kitchen is not changed.
1. Pictures for Facebook and Google: the big and the small text and the headline of the opening hours can be written over, the pictures change at once.
2. A touch on a small pizza changes it; «Oma foto» puts a photo from the folder Fotod, or a new one, on both covers instead of the pizzas.
3. The changes are kept in this browser for every pizzeria; «Taasta algne» takes them off.

## 20.92.0 — 2026-12-27 (Taigna tellimine: how much dough is coming)
Owner 27.12 with a photo of the Kolde tablet: «Надо чтобы было видно сколько должно прийти теста, чтоб другая смена знала», «Заказали и на след день везут».
- On top of the page: «Homme tuleb tainas» after ordering, «Täna tuleb tainas» the day after, with every product, tubs and balls. From the real orders at Peetri Pizza, not from rows saved only here.
- No order seen: the page says so and until what time the site was read yesterday (`seen` in `dough-site-<id>.json`, 7 days). It never says «nothing comes»: owner 27.12 «Вчера заказывали 15 ванн», and that Saturday order was not in our history.
- Fixed: an empty answer of the site later the same day wiped the order already kept in `dough-site-days-<id>.json`.
- «Kodulehel tellitud täna» is hidden when the new card says the same and on days without ordering.
- Köögi juhend: one sentence in three languages.
- New (files are named v208800): `auth/dough-tuleb-v208800.php`, `assets/dough-tuleb-v208800.css/.js`, field `coming` in `api/dough.php`. Tests: `tests/api/v208800.py`, browser test v20.88.0.

## 20.91.0 — 2026-12-27 (Robinsoni OS, pack 28: icons and pictures on the pages of a pizzeria and Frantsiis)
Owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп», 26.12 «Добавь или иконки или эскизы». Only Robinsoni OS; nothing is sent to the sites, the kitchen is not changed.
1. Pitseeriad, an opened pizzeria: icons by Ooteaeg, Köök, Tahvel, OS loeb ise, Seaded and on the buttons.
2. Kuu aruanne on the screen: photos of the pizzas, brand logos, icons of Kaasa / Kuller / Kohapeal. The paper is as before.
3. Hinnad: links to Kampaaniad, Pitsad, Joogid… on top, photos of the drinks; «Kampaaniad» instead of «Pakkumised».
4. Partneri teekond, Eksam, Üleandmine: what happens in four or five pictures.
5. Standardite raamat: an icon by everything that is still missing.
6. Tervis: icons on Bolt, Server, Programmi failid, Andmed.

## 20.89.0 — 2026-12-27 (Robinsoni OS, pack 27: groups instead of repeats, pictures instead of words)
Owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп», 26.12 «Добавь или иконки или эскизы». Only Robinsoni OS; nothing is sent to the sites, the kitchen is not changed.
1. Allergeenid: three groups (Vaata hoolega, Kodulehe tabelis pole, Küsimusi pole) with their numbers instead of the same yellow line under many pizzas.
2. Grammid on the phone: the size (VÕ, SÕ, …) stands in every empty cell.
3. Kirjad: an icon by every letter, drafts and confirmed under two headings. Uue pitseeria pakk: pictures of the sheets before a pizzeria is chosen.
4. Frantsiis: there were two tiles «Partnerid», the suppliers are now «Tarnijad». Logos by the pizzerias in the form of a partner.
5. Päeva pilt and Aasta pilt: even buttons with icons on the phone, a way back to Täna / Aruanne.
6. Tellimus trükikojale: a small poster (brand colour, the pizza of the campaign) by every campaign. Video: «Suur tekst» instead of «Pakkumine (suurelt)».

## 20.87.0 — 2026-12-27 (Robinsoni OS, pack 26: nothing is confirmed unread)
Owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп», 26.12 «Добавь или иконки или эскизы». Robinsoni OS and one row of the kitchen menu; nothing is sent to the sites.
1. Fixed: on the phone the button at the bottom of the screen could belong to a closed question in Küsimused (or a closed card in Raske olukord); a tap confirmed an answer nobody had opened. Now only what is open. What waits and what is shown stand under two headings instead of «Kinnitamata» in every row.
2. Omahind on the phone: photo, name, what is left, the prices of the sizes in one row. At 360 px the page was wider than the screen.
3. Aasta: icons on the buttons, photos of the pizzas (not on paper). Partnerid: icons on the buttons.
4. Retseptid: icons on Kinnitused, Grammid and Allergeenid, no logo in every row when the list is of one brand.
5. Koduleht: the key «✓ = …» only when there are marks; the opening time on one line on the computer.
6. Tulemused: an icon on each number, a campaign is a row on the phone.
- Kitchen, owner 27.12 «уберем raske olukord пока из меню»: the row Raske olukord is not in ☰ for now. The cards, the page and the section in Seaded stay.

## 20.86.0 — 2026-12-26 (экраны в залах: без белых плашек)
Owner 26.12 with a photo of the preview: white photos and text on white boxes do not look good on the yellow. Only the look of `tv.php`; programmes, times, prices and the kitchen are not changed.
- Pizzas lie on the yellow (Pappa: red) ground itself: the cut-out photos of `assets/reklaam-v203700/` instead of the small ones with a white square, bigger; the price is a label on the edge of the pizza. A last page with four or fewer pizzas shows them in one big row.
- Kombod: panels in the colour of the brand with photos of the pizzas the combo names. The old price stands above the new one (with three combos it ran out of the box).
- Joogid ja muu: lines on the ground; a single column gets a big pizza next to it.
- «Praegu umbes N min» no longer covers the last line on an upright screen.
- Owner 26.12 «хочу чтоб можно было добавлять что хочу, любое видео или фото»: own files straight from the card of a screen, several at once, «Lisa menüü vahele» or «Näita ainult minu faile» (a programme of its own for that screen; the menu programme stays in the list). No new screen is needed.
- A .mov from an iPhone with H.264 inside is taken (before: refused). HEVC is still refused, now with a hint what to choose on the iPhone.

## 20.85.0 — 2026-12-26 (pack 25: the last three finished pull requests of the second project in one)
PR #307 (20.70.2, kitchen: dot on the logo, Boonused and Statistika always in the header), #309 (20.77, three pizzas for a company in the QR menu) and #317 (20.76, how two pizzas differ, on the kitchen recipe) on top of 20.83; what each does is in its own part below.
- «Alusta valmistamist» was cut at both ends on an upright tablet 761–899 px wide; the letters are smaller there. Wider screens as before.


## 20.83.0 — 2026-12-26 (Robinsoni OS, pack 24: four finished pull requests in one)
PR #312 (20.72), #313 (20.71), #314 (20.73) and #315 (20.74) of the second project, put together on top of 20.80; what each does is in its own part below.
- At the seams: icons for Aasta pilt and the three new Partnerid pages, the new data rows in their groups in Andmed, «Partnerid» everywhere, Kõik lehed / Mida müüdi / the Reklaam tabs with the largest text without broken words.


## 20.80.0 — 2026-12-26 (Robinsoni OS, pack 23: settings and pages that said too much at once)
Owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп». Robinsoni OS only; kitchen code is not changed; nothing is sent to the sites.
- Seaded → Andmed: what we store is in five groups (customers, passwords, partners, menu and ads, logs) instead of one list of 39 rows.
- Hinnad on the phone: photo, name and price; what is on the pizza with one tap «Näita koostist».
- Kampaania: Kasum and Plakat are shown only when there is something in them, one hint instead of three, sums from 1000 € without cents.
- Kaebuste seaded: Gmail, Koodid, AI and Mallid are rows with their state; only what is not connected or was just saved is open.
- Raske olukord: a picture for every card.
- Aruanne on the phone: the arrow of a popular pizza stays in its row.
- New: `auth/os-selge-v208000.php`, `assets/os-selge-v208000.css`. Test: `tests/api/v208000.py`; v20400 follows the new Kampaania.


## 20.78.0 — 2026-12-26 (Robinsoni OS, pack 22: long lists become short)
Owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп». Robinsoni OS only; kitchen code is not changed; nothing is sent to the sites.
- Grammid: a pizza is one row with its photo and the sizes already filled, only the first empty one is open. On the phone the page was 22 screens long, now about 4. Enter at the end of a pizza opens the next one.
- Omahind: pizzas with a cost first, those that wait for a price under one tap; the page says how many pizzas the three most used prices would finish. The ten most used ingredients first, the others under one tap.
- Allergeenid: photos, pizzas with a question first, confirmed ones under one tap.
- Retseptid: the photo of the pizza or a plain pizza instead of an empty sheet; «0 sammu» is gone, «grammid puudu» is said.
- Ekraanid: «Valmis kavad» and «Kava seaded» are two closed rows.
- Tainas: when all pizzerias ordered last on the same day, it is said once.
- New: `auth/os-lyhike-v207800.php`, `assets/os-lyhike-v207800.css`. Test: `tests/api/v207800.py`.


## 20.76.0 — 2026-12-26 (Robinsoni OS, pack 21: the other pages that were only words)
Owner 26.12 «Добавь или иконки или эскизы а то не понятно что где». Robinsoni OS only; kitchen code is not changed; nothing is sent to the sites.
- Kalender on the phone: the whole month as a grid with coloured dots, dough days underlined; a tap goes to that day in the list. The computer keeps its big calendar.
- Page of a pizzeria (Populaarsemad pitsad), Aruanne by pizzerias and Suur ekraan (Täna enim tellitud): the photo of the pizza.
- Lülitite kontroll: one short row with an icon per switch, only the first one that waits for a test is open.
- Frantsiis on the phone: rows instead of half-empty tiles; Arved and the tab itself have their own icons.
- Küsimused: an icon by every question. Seaded: «Raske olukord» and «Kui midagi ei tööta» no longer share one icon.
- New: `auth/os-margid-v207600.php`, `assets/os-margid-v207600.css`. Test: `tests/api/v207600.py`.
## 20.70.2 — 2026-12-26 (кухня: точка связи на логотипе, бонусы и статистика всегда в шапке)
Owner 26.12: «Надо чтоб помещалось и бонусы и статистика. Онлайн … так сохраним место», then «Давай точку на лого».
- The connection dot moved from the clock to the corner of the logo, Peetri and Pappa alike: green = real orders come in, red = no connection (same rule as 19.64). The old dot is hidden, not removed.
- Boonused and Statistika stand side by side on every screen from 320 px; the logo is never covered. Before, a phone had only Boonused and below 375 px no logo.
- 761–799 px: the menu button and the logo stand together again.
- Köögi juhend and «Kui midagi ei tööta»: «the dot on the logo», three languages.
- New: `assets/head-v20630.css`; changed `bonus-head-v19240.js`, `dot-v19640.js`. Test: browser «v19.64/v20.63».
## 20.76.0 — 2026-12-26 (рецепты на кухне: чем отличаются две пиццы)
Owner 26.12 picked 272 of «36 идей, пункты 259–294». The main screen of the kitchen is not changed; nothing is stored or sent.
- Under a recipe: «Sarnased pitsad», up to three pizzas of this pizzeria that are easy to mix up (at least half of the ingredients are the same).
- A tap puts the two side by side, «Mis vahe on?»: what only one of them has is blue or yellow, what both have is one line below.
- Opened from an order, it also shows ingredients both have in a different amount, for the ordered size. From the picture list no size is known, so no grams are compared.
- Test: browser «v20.76».


## 20.70.1 — 2026-12-26 (рецепты на кухне: только пиццы своей точки)
Owner 26.12: «На кухне в рецептах чтобы были только товары именно этой точки».
- ☰ → Retseptid on the kitchen shows only the pizzas on the menu of that pizzeria (its public page on the site, Peetri and Pappa). Kolde Selver: 30 instead of 61 website pizzas.
- A recipe the owner added himself that no website menu knows (a sauce, the dough) stays everywhere. No menu from the site: the whole list, as before.
- A tap on the name of a pizza on an order works as before, also for a pizza that has just left the menu. Robinsoni OS → Retseptid is not changed.
- The site is only read, from the same saved copies as «Menüü ja hinnad»: at most one new copy an hour per pizzeria, after the tablet has its answer.
- New: `auth/retseptid-koht-v206200.php`. Tests: `tests/api/v206200.py`, browser «v20.31».
## 20.77.0 — 2026-12-26 («Три пиццы на компанию» в меню по QR)
Owner 26.12 picked 278 of «36 идей, пункты 259–294». Kitchen code is not changed; nothing is sent to the Peetri site.
- Menu behind the QR (`m.php`): «Kolm pitsat seltskonnale» above the menu: one pizza with meat, one spicy, one with vegetables, with photo, price and the sum «Kokku alates». Estonian, Russian, English.
- All three from the menu of this pizzeria, in each kind the one it sold most in 30 days. Prices are those of the site, no own discount.
- One of the three missing, without a price or with an unknown topping: the whole block is not shown.
- New: `auth/menu-kolm-v206800.php`. Test: `tests/api/v206800.py`. The rules «never suggest» and «spicy» are now shared with the three questions (`pp205000_toppings()`, `pp205000_hot()`).

## 20.70.0 — 2026-12-26 (Robinsoni OS, pack 20: a picture where there were only words)
Owner 26.12 «Добавь или иконки или эскизы а то не понятно что где». Robinsoni OS only; kitchen code is not changed; nothing is sent to the sites.
- Kõik lehed: an icon for every page, two in a row, the page is half as long.
- Hinnad, Tooted → Mida müüdi, Aruanne → Populaarsemad pitsad, Omahind: the photo of the pizza (from the website, already in the app) by its name. No photo = a plain pizza, never a photo of another one.
- Ekraanid → Lisa kavasse: a small drawing of what the screen will show.
- Kampaaniad (Kuu pitsa, Uus pitsa, Tulemused) and the pages of Postitused: icons.
- Menüükaart: «back» goes to Retseptid, not to Frantsiis. Omahind: the € sign stays with its number.
- New: `auth/os-piltidega-v207000.php`, `assets/os-piltidega-v207000.css`. Test: `tests/api/v207000.py`.
## 20.74.0 — 2026-12-26 (Reklaam с вопроса, итоги года, календарь на стену)
Owner 26.12 picked 261, 289 and 290 of «36 идей, пункты 259–294». The kitchen is not changed; nothing is stored, nothing is sent to the sites.
- 261 Reklaam starts with «Mida sa vajad?»: Uus kampaania, Postitus Facebooki, Plakat või menüü, Pilt ekraanile. Each row opens the right page; posters of live and coming campaigns are there by name. Every other block of the page stays; the second button «+ Uus kampaania» right under the row is gone. The maker opens at the right format by `&tab=a3|ekraan|film|stend`.
- 289 «Aasta pilt» (`?v=aastapilt`, from Aasta and «Kõik lehed»): pizzas, the favourite, the busiest day; a brand, everybody or one pizzeria; 1080 × 1350 and 1920 × 1080. No money. When our data starts later than 7 January the picture says from which day; the owner can write the own number of the year.
- 290 Trükised → Kalender A3: twelve months for one pizzeria, this year or the next: holidays, days to order dough (E, K, R), first days of campaigns. Also in «Fail trükikojale» and «Tellimus trükikojale».

## 20.73.0 — 2026-12-26 (Robinsoni OS: одна страница на пиццу, только нужные отчёты и страницы, одно слово для одного)
Owner 26.12 picked 259, 262, 263 and 264 of «36 идей, пункты 259–294» and approved the list of words. Nothing new is written to the sites; the kitchen screen looks and works as before, only the word «sait» became «koduleht».
- (259) A recipe and a product are one page: price on the site, what is left of a small one, pieces of 7 and 30 days, recipe with grams, allergens, where it is out, ratings, days, pizzerias. A pizza with a recipe of its own in both brands has a switch Peetri / Pappa. «Grammid» and «Allergeenid» left the menu, they open from Retseptid for filling many pizzas at once.
- (262) «Kõik lehed»: OS counts openings of pages (numbers only, no names, 31 days). After 30 days the pages nobody opened stand on top; «Peida» takes a page out of one's own menu, «Too tagasi» returns it. The address keeps working.
- (263) Aruanne → Veel aruandeid → «Vali, mida loed»: the other reports lie in one line «Näita kõiki». Every login has its own choice.
- (264) One word for one thing: kampaania, hinne, koduleht, klient; a franchisee is «partner» (was frantsiisivõtja), a supplier is «tarnija» (was partner). Addresses and stored keys stay.
- Fixed on the way: «Ostetakse koos» on a tablet cut off the shares; now one list under the other.
- New: `auth/os-lehed-v206400.php`, `auth/os-pitsa-v206400.php`, `assets/os-pitsa-v206400.css`. Data: `os-lehed-v206400.json`, `os-minu-v206400.json`. Test: `tests/api/v206400.py`.
## 20.65.0 — 2026-12-26 («Трудная ситуация» и меню крупным шрифтом)
Owner 26.12 picked 238 and 246 of «36 идей, пункты 223–258». The main screen of the kitchen is not changed; nothing is sent to the sites.
- 238 «Raske olukord» (`raske.php`): five short cards (order mixed up, a guest waits, a pizza fell, no courier, allergy) in Estonian, Russian and English, one A4 page, Peetri and Pappa. Needs the kitchen login; the owner reads and prints the drafts in Robinsoni OS.
- «Правила утверждаешь ты»: the texts in the code are drafts. The owner reads, corrects and confirms every card in Robinsoni OS → Seaded → Raske olukord (also in «Kõik lehed»); there is no «confirm all». What we do not know (free of charge? what to offer? after how many minutes?) is asked there, not made up.
- The row ☰ → Raske olukord appears only when at least one card is confirmed.
- 246 Trükised → Suur menüü A3: pizzas and prices only, the biggest letters that hold the menu, one sheet or two; QR to the whole menu. Also in «Fail trükikojale», «Tellimus trükikojale» and «Vanad hinnad».
- New: `raske.php`, `auth/os-raske-v206100.php`, `auth/os-suurmenuu-v206100.php`, `assets/raske-v206100.css/.js`, `assets/raske-leht-v206100.js`, `assets/os-raske-v206100.css`, `assets/os-suurmenuu-v206100.css`. Data: `os-raske-v206100.json`. Test: `tests/api/v206100.py`.

## 20.71.0 — 2026-12-26 (Robinsoni OS on the phone, items 265–270)
Owner 26.12 «Берём: … 261–270 …», pack «OS в телефоне». Robinsoni OS only; kitchen code is not changed; nothing is sent to the sites. Files are named v206500 (the version was reserved before others took it).
- 265: in a long form the save button stays above the lower menu until the real one is on the screen (phone only).
- 266: a table that does not fit the phone turns into cards, one per row, with the column names inside. The hours heat map fits as it is.
- 267: a half-filled form is still there after the phone was locked or the page closed; «Alusta otsast» clears it. Kept only in this browser, 7 days, cleared by «Lukusta». Never kept: passwords, forms with phone or e-mail, complaints, contracts and partners.
- 268: «back» returns to the same row of the list with the same rows open; a tap in the menu starts at the top as before.
- 269: after every button one line with the time: «Salvestatud» or «Ei salvestunud». Actions that said nothing now say it; 14 failure messages that were shown green are no longer green.
- 270: Seaded → Teksti suurus, three sizes, each phone its own (cookie). Kuu aruanne and prints are not enlarged.
- Fixed on the way: Retseptid table was 6 px wider than a 360 px phone.
- New: `auth/os-telefon-v206500.php`, `assets/os-telefon-v206500.css/.js`. Test: `tests/api/v206500.py`.
## 20.72.0 — 2026-12-26 (франшиза: вопрос партнёрам, письма, пакет новой точке)
Owner 26.12 picked 291, 292 and 293. Only Robinsoni OS → Pitseeriad → Frantsiis → partners, owner only; kitchen code is not changed, OS sends nothing by itself.
- 291 «Küsimus partneritele»: one question, every partner gets a personal link (`vastus.php`) and answers «Jah» or «Ei» with one tap. OS shows who answered and who did not yet. No login, cookie, script, IP or free text; opening the link changes nothing. The owner closes, opens again or deletes a question.
- 292 «Kirjad»: greeting, invoice, visit, new campaign, price change, congratulation. The texts are drafts until the owner confirms them; then OS puts in the name, pizzerias, the newest valid invoice or a campaign from Kampaaniad. The owner copies the letter or opens it in the mail program.
- 293 «Uue pitseeria pakk»: one ZIP made in the browser: the book of standards as one file that opens without internet, logos, colours, font and photos, wall sheets as PDF, recipes A3. A sheet without data is named as left out. The page lists what the book still lacks.
- `PPTrykk` got `take`, `zip` (moved from «Tellimus trükikojale», which uses them as before) and a plain `pdf()` without the extra edge and marks.
- New: `auth/os-votjad-v206900.php`, `vastus.php`, `assets/os-votjad-v206900.css/.js`, `assets/vastus-v206900.css`. Data: `os-kysimus-v206900.json`, `os-kirjad-v206900.json`. Test: `tests/api/v206900.py`.

## 20.64.0 — 2026-12-26 (Robinsoni OS, pack 19: call the pizzeria we are not sure about)
Owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп», 25.12 «Надо чтобы было видно реально открыта ли точка». Robinsoni OS only; kitchen code is not changed; nothing is sent to the sites.
- Trükised (owner 26.12 «Добавь или иконки или эскизы а то не понятно что где»): every sheet is a small picture of itself, Peetri yellow, Pappa red, instead of words in grey strips; the same pictures in Tellimus trükikojale. A tap opens the page at the chosen sheet, not at the top.
- Täna: a phone button in the row of a pizzeria that is «pole kindel», no second list. The same button on the page of such a pizzeria. Phone = Seaded → Köögi telefon, otherwise the public one of the site. When the site did not answer at all, there are no buttons.
- Tervis: a problem card shows the problem and the phone; what works is one line «Korras: …».
- Grammid and Allergeenid were an empty page for a brand without recipes: now they say so.
- Koduleht and Menüükaart: the chosen button is green, not black; on a narrow phone the four buttons stay in one row.
- Tooted: «Ostunimekiri nädalaks» only when recipes have grams (it was a list of nothing).
- Tainas: the comma no longer starts a line, the arrow stays in the header row; closed «Päeva kokkuvõte» without the extra gap.
- New: `auth/os-helista-v204000.php`, `auth/os-trykis-pildid-v204000.php`, `assets/os-helista-v204000.css`, `assets/trykis-pisi-v204000/`. Test: `tests/api/v204000.py`.
## 20.60.0 — 2026-12-26 (Robinsoni OS: порядок в меню, тексты не вылезают)
Owner 26.12 «проверим всё, чтобы ничего не вылезало, повторов чтобы не было, надо подумать как организовать меню» and «Haldus keskus уберем в настройки». Nothing is deleted, every old address keeps working, nothing is sent to the sites.
- Five tabs: Täna, Aruanne, Menüü, Reklaam, Pitseeriad. Kampaaniad with its seven inner tabs became the tab Reklaam (Kampaaniad, Postitused, Trükised, Ekraanid, Küsimused), Omahind went to Menüü, Tulemused to a line in Kampaaniad, Frantsiis to Pitseeriad.
- Seaded opens from the icon in the header; Lukusta is its last line. A Juhataja keeps the lock in the header and has the same five tabs.
- «Kõik lehed» (`?v=veel`, from Seaded and from «?»): every page by its tab. One map for tabs, sub-tabs and this list: `pp206000_map()`.
- No repeats: Retseptid and Menüükaart are only in Menüü, the video only in Reklaam; Frantsiis tiles stand in four groups.
- Texts: a long pizza or pizzeria name takes a second line instead of «…», headings of «Veel aruandeid» no longer run into the number beside them, wide tables scroll inside their card, long page names fit the header at 360 px.
- Kitchen: Halduskeskus moved from ☰ to Seaded; the row in ☰ is hidden, not removed.
- New: `auth/os-menuu-v206000.php`, `assets/os-menuu-v206000.css`. Test: `tests/api/v206000.py`.
## 20.59.0 — 2026-12-26 (франшиза: карточка партнёра)
Owner 26.12 picked 253 of «36 идей, пункты 223–258». Only Robinsoni OS → Frantsiis → Frantsiisivõtjad, owner only; kitchen code is not changed, nothing is sent.
- One franchisee on one screen: his pizzerias with contract, fee, exam and lessons, his invoices as PDF, his workers. «Ootab sind» on top lists only what is open: a missing or ending contract, last month without an invoice, nobody passed the exam, lessons nobody passed, a pizzeria that got a new owner.
- «OS leidis ise»: buyers on invoices (one register code = one franchisee) and opened pizzerias of Partneri teekond are added with one tap. A pizzeria has one franchisee.
- Contracts, invoices, exam and lessons are read from their own pages, nothing is copied. Invoices belong to a company by its register code, so those of a former owner stay out. OS does not know whether an invoice is paid and does not say it.
- New: `auth/os-votjad-v205900.php`, `assets/os-votjad-v205900.css`. Data: `os-votjad-v205900.json`. Test: `tests/api/v205900.py`.

## 20.58.0 — 2026-12-26 («Сколько ждать», «Открыто до скольки», «Отправить меню другу»)
Owner 26.12 picked 223, 226 and 227. Kitchen code is not changed; nothing is sent to the Peetri site.
- Menu behind the QR (`m.php`): a strip on top with «Praegu umbes 20 min» and «Lahti kuni 21:00» (or «Kinni, avame …»), in Estonian, Russian and English.
- Hall screens (`tv.php`): «Praegu umbes 20 min» next to the heading of the menu. The minutes come with every poll and do not restart the programme; without the internet for three minutes they go away. No order numbers.
- The minutes are the Ooteaeg the kitchen has set (else those of the site), shown only while `pp202900_state()` says the pizzeria is really open. KINNI on the site or unknown hours: nothing is said.
- Hours of the holidays entered in Trükised → Lahtiolekuajad now act in the menu too. A holiday without them: «Täna on püha, kellaajad võivad erineda.»
- Button «Saada menüü sõbrale» under the menu: share sheet of the phone, else the link is copied. A shared link is not counted as an opening of the table code.
- New: `auth/os-praegu-v205800.php`, `assets/lauamenuu-v205800.js`. Test: `tests/api/v205800.py`.

## 20.57.0 — 2026-12-26 (Robinsoni OS: любые даты, прошлый праздник)
Owner 26.12 picked 247 and 248 of «36 идей, пункты 223–258». Only Robinsoni OS; the kitchen is not changed, nothing is written to the sites, nothing new is stored.
- 247 Aruanne and Tooted → «Vali kuupäevad»: any days from–to, compared with as many days before, the same dates a year before or days of one's own choice. Panel «Võrdlus»: money, orders, pizzas and the average order side by side. A different number of days: an average day instead of totals, and no ▲▼ of totals anywhere on the page. A period that ends today is compared up to the same hour. Days without data are said in words.
- 248 Pitseeriad → «Pühad»: under every holiday of the next 14 days how the same holiday went last time: orders, against a usual day, money, hours, pizzas, dough counted from the pizzas, by pizzeria. No data of that holiday: the last holiday we do have.
- New: `auth/os-kuupaevad-v205700.php`, `assets/os-kuupaevad-v205700.css`. Test: `tests/api/v205700.py`.

## 20.55.0 — 2026-12-26 («Частые вопросы», одна страница на трёх языках)
Owner 26.12 picked 195 of «36 идей, пункты 187–222». Kitchen code is not changed; nothing is sent to the Peetri site.
- New public page `kkk.php`: eight questions (gluten, allergens, bonus, payment, courier, ordering ahead, cancelling, discounts) in Estonian, Russian and English. No script, cookie or counting.
- «Ответы утверждаешь ты»: a guest sees only answers the owner has confirmed in Robinsoni OS → Kampaaniad → Küsimused. Until then the page and the links to it are off.
- Drafts are written from the public pages of the sites (kasutustingimused, püsisoodustused); the bonus answer is only for Peetri Pizza.
- Links appear by themselves in the menu behind the QR (`m.php`) and on the order page (`t.php`).
- New: `auth/os-kkk-v205500.php`, `assets/os-kkk-v205500.css`. Test: `tests/api/v205500.py`.

## 20.54.0 — 2026-12-26 (франшиза: передача пиццерии новому хозяину)
Owner 26.12 picked 221 of «36 идей, пункты 187–222». Only Robinsoni OS → Frantsiis → Üleandmine, owner only; kitchen code is not changed, nothing is written to the sites.
- A list per pizzeria: before the handover, on the day, closing the old logins, checking afterwards. What our files know is ticked by itself: both contracts, tablets, the saved password, Juhatajad, the print computer, first orders, open complaints, the buyer on invoices.
- Buttons that really close something, each for this pizzeria only and with a confirmation: log the tablets out (only after «Kodulehe parool vahetatud», the old password would log in again), delete the password of «OS loeb ise», take a Juhataja's right away, cut off the Windows print computer (it receives names and phones of customers). All in Muudatused.
- Üleandmise akt: one A4 sheet to fill in by hand and sign; no passwords on it. The day of the handover is in the calendar.
- New: `auth/os-yleandmine-v205400.php`, `assets/os-yleandmine-v205400.css`, `assets/os-yleandmine-akt-v205400.css`. Data: `os-yleandmine-v205400.json`. Test: `tests/api/v205400.py`.

## 20.53.0 — 2026-12-26 (Robinsoni OS: готова ли акция, заявка в типографию)
Owner 26.12 picked 206 and 208 of «36 идей, пункты 187–222». Kitchen code is not changed; nothing is written to the sites, nothing is sent.
- (206) The page of a campaign that is coming or running: «Kas kampaania on valmis?» — poster, screens, price on the website, kitchens. Screens and kitchens come from OS, the price from our saved copy of the website menu. «On väljas» and «Vaatasin üle» are the owner's own ticks; a price that changes later takes the tick away. One button sends the campaign to the kitchens. In the list of campaigns «Puudu 2» or «Valmis»; a campaign that starts in 3 days and is not ready is a row of the bell.
- (208) Trükised → «Tellimus trükikojale» (owner only): sheets, sizes (posters A4, A3, A2), pieces for every pizzeria or its own number. The browser makes one ZIP: a PDF of every sheet with 3 mm extra and crop marks, and the letter with sizes and numbers. OS remembers what was ordered («Saabus»), and the poster row of the campaign shows it.
- New: `auth/os-valmis-v205300.php`, `auth/os-tellimus-v205300.php`, `assets/os-tellimus-v205300.css/.js`; `private_data/os-valmis-v205300.json`, `os-tellimus-v205300.json` (no customer data). `PPTrykk.sheets()` in `os-trykikoda-v204500.js` is now one for both buttons. Tests: `tests/api/v205300.py`, browser «v20.53».

## 20.52.0 — 2026-12-26 (Robinsoni OS: когда сайт был закрыт, большие и маленькие пиццы)
Owner 26.12 picked 188 and 189 of «36 идей, пункты 187–222». Only Aruanne → Veel aruandeid; the kitchen is not changed, nothing is written to the sites, nothing new is stored.
- 188 Millal koduleht oli kinni: every time the site took no orders inside the opening hours, by pizzeria: when, how long, who closed it and how many orders usually come then (same weekday and hour, 8 weeks before; no number with fewer than two such weeks). Uses the closings kept since 19.24. Closings by our own opening hours are only a note. «Kinni panemised» moved here from «Käive tunnis».
- 189 Suured ja väikesed pitsad: share of small, large and family pizzas by pizzeria, thin and thick base; yellow where large and family are under 70% of the average. Sizes are read since 20.30, a longer period says from which day.
- New: `auth/os-kinni-v205200.php`, `assets/os-kinni-v205200.css`. Tests: `tests/api/v205200.py`, changed `v19240.py`.

## 20.50.0 — 2026-12-26 («Что мне взять?» в меню по QR)
Owner 26.12 picked 158 of «36 идей, пункты 151–186». Kitchen code is not changed; nothing is written to the sites.
- The menu behind the QR on a table (`m.php`) has «Ei tea, mida võtta?»: three questions (meat, chicken, fish or none; spicy or not; more cheese, greens or something sweet), then one pizza of this pizzeria with the reason and two more.
- Estonian, Russian, English; Peetri and Pappa. Plain links without script or cookie; answers are neither stored nor counted.
- A pizza is chosen by its toppings; with a topping we do not know it is never offered as «without meat». No exact match is said in words.
- New: `auth/menu-help-v205000.php`. Test: `tests/api/v205000.py`.

## 20.49.0 — 2026-12-26 (Robinsoni OS: Meie top 3, плакат «Aitäh!», рецепты на стену A3)
Owner 26.12 picked 159, 162 and 165 of «36 идей, пункты 151–186». Kitchen code is not changed; nothing is written to the sites.
- (159) Trükised → Meie top 3 and Ekraanid → «Meie top 3»: the three pizzas this pizzeria sold most last month, new on the 1st. A pizzeria with fewer than 14 working days last month: the last 30 days. Too little sold: a message, never pizzas of our own choice. The poster has no prices.
- (162) Trükised → Aitäh!: how many pizzas the pizzeria baked this year, for New Year or a birthday. From 1000 on the number is rounded down («Üle 12 300»). When OS does not know the start of the year, the poster says from which day. The owner may write a number of their own.
- (165) Trükised → Retseptid A3: the pizzas of the menu of the pizzeria with photo and grams, 24 on a sheet, thin, thick or family crust. Only pizzas with grams, or all of them with a line to write on.
- Fix: the part «Hitid» on the screens showed the order of the menu, not the sales (`tv.php` did not load the names of products).
- Fix: messages in place of a sheet on Trükised («menüüd ei saanud lugeda») were hidden by an old layer.
- New: `auth/os-trykis4-v204900.php`, `assets/os-trykis4-v204900.css`, `assets/os-trykis-a3-v204900.css`. Nothing new in `private_data/`. Tests: `tests/api/v204900.py`, browser «v20.49».

## 20.48.0 — 2026-12-26 (Robinsoni OS: что берут вместе, нужен ли последний час, заряд планшета, вход нового планшета по QR, короче Seaded, печать на A4, проверка меню)
Owner 26.12 picked 152, 154, 166, 167, 172, 173 and 175 of «36 идей, пункты 151–186». The kitchen screen looks the same; the tablet only adds its battery level to the heartbeat. Nothing is written to the sites.
- 152 Aruanne → Veel aruandeid → Ostetakse koos: which drink and sauce go with which pizza, orders of the last 30 days, and the strongest set for a combo. No alcohol; fewer than 3 orders is not shown.
- 154 Aruanne → Kas viimane tund tasub: average turnover of the first and the last opening hour by weekday, last 28 full days. Orange = less than one order in that hour. Days without data are left out, not counted as zero.
- 166 The bell says «Tahvel tühjeneb» when a tablet has 20% or less and does not charge, or went silent with an almost empty battery. The level is in the list of devices too. An iPad does not give its battery.
- 167 Pitseeriad → pizzeria → Tahvel → Uus tahvel QR-iga: the new tablet scans, the person presses «Logi sisse», no password to type. Works for 10 minutes and once; the password is not in the code and only a hash of the code is kept. Needs the password saved under «OS loeb ise». New public page `tahvel.php`.
- 172 Seaded: Köögile, Kontaktid, Juhatajad and Lisa pitseeriad first, the rest under «Harva vaja». Nothing removed, old links open the right place.
- 173 «Prindi A4» under pages with numbers: no menus and buttons, the page is shrunk to one sheet; a long one goes on as few sheets as possible. Ctrl+P does the same.
- 175 Hinnad → Menüü kontroll: products without a photo or price, empty composition, repeats and odd names in the public menu, in one list. Read only.
- A tablet that reports a whole number as its version no longer breaks the page Täna.
- New: `auth/os-moistlik-v204800.php`, `auth/tahvel-qr-v204800.php`, `tahvel.php`, `assets/os-moistlik-v204800.css/.js`, `assets/tahvel-v204800.css`. Data: `tahvel-qr-v204800.json`. Tests: `tests/api/v204800.py`, browser «v20.48».

## 20.47.0 — 2026-12-26 (франшиза: путь партнёра, экзамен, книга стандартов, карта пиццерий)
Owner 26.12 picked 146–148 and 150 from «36 идей, пункты 115–150». Only Robinsoni OS → Frantsiis; kitchen code is not changed, nothing is written to the sites.
- 146 Partneri teekond (owner only): application, meeting, contract, training, opening; a board of who is on which step, the next thing to do and its date. From the contract on, one tap makes the list of «Uus pitseeria». With a pizzeria linked there, the contract, a passed exam and the first order tick themselves.
- 147 Eksam: ten questions, 8 right by default, graded on the server. The questions are a draft and nobody can take the exam until the owner presses «Kinnita küsimused». A failed worker sees which questions to read again, not the answers. Certificate A4. A Juhataja sees only own pizzerias.
- 148 Standardite raamat: one PDF per brand from Bränd, Köögi juhend, Koolitus (no examples) and Retseptid. The look of a pizzeria, the uniform and the rules the owner writes (two photos). Pizzas without grams say «Grammid lisanduvad»; the owner sees what is missing with links.
- 150 Kaart (owner only): all pizzerias of both public lists at their towns; colour = open now (`pp202900_state()`), size = sales of 30 full days where OS knows them, empty dots = towns without a pizzeria within 10 km, with the distance.
- Files are named `v204400`: `auth/os-teekond-…`, `os-eksam-…`, `os-raamat-…`, `os-kaart-v204400.php`, `assets/os-teekond-…`, `os-tunnistus-…`, `os-raamat-v204400.css`. Data: `os-teekond-`, `os-eksam-`, `os-raamat-v204400.json`. Test: `tests/api/v204400.py`.

## 20.46.0 — 2026-12-26 (оценка после еды на странице заказа)
Owner 26.12 picked 137 of «36 идей, пункты 115–150». Kitchen code is not changed; nothing is written to the sites.
- The page behind the SMS link (`t.php`) asks «Kuidas maitses?» once the order was handed over: five stars, then one ready word (no typing). A second tap changes the answer; one answer per order, while the link works (24 h).
- `api/track-rating.php` keeps it in `private_data/order-rating-<id>.json`: order number, day, stars, word. No name, phone, address or IP; 400 days.
- Robinsoni OS → Aruanne → Veel aruandeid → «Hinne pärast söömist»: average and words by pizzeria for 30 days; 1–2 stars with the order number and «Saada kööki» (an ordinary task). Hidden while there are no answers.
- Works only for customers who got an SMS with a link, so not before the Messente account. Files are named `v204300`. Test: `tests/api/v204300.py`.

## 20.45.0 — 2026-12-26 (Robinsoni OS: свои фото, обложки, картинки для Wolt и Bolt, старые цены, файл для типографии, стенд, табличка, пломба)
Owner 26.12 picked 121, 122, 125–128, 130, 132 of «36 идей, пункты 115–150». Kitchen code is not changed; nothing is written to the sites, nothing is sent to Facebook, Google, Wolt or Bolt.
- (126) Reklaam → Fotod: the owner's own photos, loaded once; used in posts, posters, stands, on the screens, in recipes and for Wolt/Bolt. The place and the camera are taken off the file. A screen gets a photo only when its programme uses it (`tv.php?c=…&f=…`).
- (121) Reklaam → Profiil: Facebook cover, Google cover, avatar and opening hours (post 4:5 and Google 4:3) of one pizzeria, in the colours of the brand.
- (122) Reklaam → Wolt ja Bolt: the menu of one pizzeria as pictures of one look, white background, no text or logo; one by one or as a ZIP. Small photos of the site are marked. No alcohol.
- (125) Trükised → Vanad hinnad: OS remembers the prices of the day when a menu, a leaflet or a poster with a price is printed or saved, and says when the site has another price. The number stands on the tab. Prints made before this version are not known.
- (127) «Fail trükikojale» on every print and on the A3 poster: PDF of 300 dots an inch with 3 mm more on every side, crop marks, TrimBox and BleedBox. RGB. Made in the browser, not on an iPhone.
- (128) Trükised → Pitser karbile: «Suletud köögis», 24 labels of 70 × 37 mm.   (132) Uksesilt: «Kohe tagasi», «Täna suletud», «Köök avaneb kell» in three languages, the time can be left empty.
- (130) Reklaam → Stend: stand 850 × 2000 mm and banner 2000 × 1000 mm as a file for a print shop; says when the photo is too small.
- Trükised are in groups (Menüü, Uksele, Karbile, Muu). The cover of Voldik has a cut-out pizza, no white square.
- New: `auth/os-fotod-`, `os-hinnad-`, `os-pildid-`, `os-trykis3-v204500.php`, `assets/os-pildid-v204500.js/.css`, `os-trykikoda-v204500.js`, `os-trykis3-v204500.css`. Data: `os-fotod-v204500.json`, `fotod-v204500/`, `os-hinnad-v204500.json`. Tests: `tests/api/v204500.py`, browser «v20.45».

## 20.44.0 — 2026-12-26 (готовые программы и ряд экранов, сигнал о погасшем экране, своя страница Täna, картинка дня, календарь)
Owner 26.12 picked 115–117, 119, 139, 141 and 143 from «36 идей, пункты 115–150». Files are named `v204200`. Kitchen code is not changed; nothing is written to the sites.
- 115 Ekraanid → Valmis kavad: Hommik, Lõuna, Õhtu, Püha. A new programme with the menu around it, or only its parts added to the programme on the page. The holiday advertising comes 7 days before the holiday and goes away by itself.
- 116 A running campaign comes to the screens of its pizzerias by itself on its days and hours. With its pizza as a picture, otherwise as words. Drafts and alcohol never. One tick per programme switches it off.
- 117 Ekraanid kõrvuti: 2 or 3 programmes as one menu; the pictures change on the same second by the clock of our server. The preview shows the whole row.
- 119 A screen that worked before and is silent for 10 minutes while its pizzeria is open is written in the bell with the name of the pizzeria.
- 139 Täna → Muuda seda lehte: which blocks and in what order. Every login has its own; Juhataja too. New blocks: Vajab pilku, Järgmised 7 päeva, Tainas, Hinnangud, Kampaaniad.
- 141 Täna → Päeva pilt: money, orders and the best pizza of a day as a picture, also without the money. Drawn in the browser, OS sends nothing.
- 143 Täna → Kalender: campaigns, posts, holidays, dough days, new pizzas and ends of contracts of a month.

## 20.41.0 — 2026-12-25 (часы на дверь, раскраска, меню по QR, папка бренда, пицца месяца, OS быстрее, проверка кухни в браузере)
Owner 25.12 picked 93, 96, 99, 103–105 and 108–112 from «36 идей, пункты 79–114». Kitchen code is not changed; nothing is written to the sites.
- 93 Trükised → Lahtiolekuajad: A4 for the door in three languages. The week comes from the site; the hours of holidays the owner fills in, for one pizzeria or for all. They are only on the paper.
- 96 Trükised → Raskaraamat: a pizza to colour with things to find and count, and an empty pizza to draw. Black and white, Peetri or Pappa logo, answers upside down at the bottom.
- 99 Trükised → Menüü lauale: four A6 cards with a QR → `m.php`, the menu of this pizzeria in Estonian, Russian and English. Toppings are translated, names of pizzas are not. No beer or wine. Allergens only of recipes the owner confirmed. One number per day is counted.
- 112 Bränd → Kaust partnerile: the owner makes a link, a partner or a print shop downloads logos, colours, font and photos (`brand.php`), one by one or as a ZIP. Off by default, a new link kills the old one.
- 103 Robinsoni OS asked for 53–66 files on every page. Its 40–50 stylesheets now go out as up to four files (`oscss.php`, `auth/os-css-v204100.php`): same rules, same order. `omanik.php` still lists them one by one; `?css=eraldi` in the address sends them separately.
- 104 Photos in the list of Retseptid and in the table menu are 200 px copies (`assets/menuu-v20500/v/`, only for photos over 12 KB); an uploaded photo is made smaller when it is sent. The table menu has a light logo.
- 105 Taigna tellimine: 32 files → 3, by the same switch as the kitchen (`?kiire=1` on one device, `PP20350_ALL` for all). Off by default.
- 109 Kampaaniad → Kuu pitsa: three pizzas advised from our own sales (outside the first three, growing ones first); one tap makes the campaign, poster, post and a task for the kitchens; pieces before and during.
- 110 Kampaaniad → Uus pitsa: steps that tick themselves (recipe, photo, allergens, price on the site, poster), four weeks of sales, advice to keep or stop. The site is never changed.
- 111 Kampaaniad → Tulemused: openings of QR codes by campaign and by pizzeria next to the change in sales.
- 108 GitHub opens the kitchen in a real browser and presses the main buttons (all of `tests/browser/run-tests.js`, four parts, job `browser`) before every install; a red test stops it. The tested copy never contacts the real sites. In GitHub a failed test gets one repeat in a fresh browser and leaves a warning.
- New: `m.php`, `brand.php`, `auth/os-trykis2-v203900.php`, `auth/os-tolge-v203900.php`, `auth/os-brandkaust-v203900.php`, `assets/os-trykis2-…`, `lauamenuu-…`, `brandkaust-v203900.css`. Tests: `tests/api/v203900.py`, `v204100.py`, `v204110.py`, browser «v20.41».

## 20.39.0 — 2026-12-25 (Robinsoni OS: реклама прямо в OS — картинки, плакат, видео, план и праздники)
Owner 25.12 picked 85–89 of the pack «Реклама», after the demo. Kampaaniad → Reklaam: «Tee ise», «Plaan», «Pühad». Kitchen code is not changed; nothing is posted and nothing goes to the sites.
- (85) Tee ise: 1–5 pizzas of the brand (all 107 with a cut-out photo), headline, price, text, colour; post 4:5, story, A3 poster as PDF with a QR code and the screen of a pizzeria (16:9 and upright) are drawn at once. Also filled in from a campaign.
- (86) The same as a 13 s video for the phone or for a screen, with our own music. The older «Pakkumiste video» with many pizzerias stays.
- (87) Plaan: four weeks at a time — a best seller on Tuesday, an evening on Friday, holidays three days before, first and last day of a campaign. No price is made up. Every day has the picture, the text, «Avaldatud», another day, delete. Only the owner.
- (88) Text for the post in Estonian, Russian and English, each short, playful or formal, with price, dates and address. The owner's own words are only in the Estonian one, and the page says so.
- (89) Pühad: Sõbrapäev, Lihavõtted, Jaanipäev, Halloween, Jõulud for both brands, the next one first.
- The old picture buttons of a campaign (1:1 and 9:16) are gone, the new pictures stand in their place.
- New: `auth/os-reklaam-v203700.php`, `assets/reklaam-v203700.js` (drawing, also for the screens of the pizzerias), `assets/os-reklaam-v203700.js/.css`, `assets/reklaam-v203700/` (107 photos, fonts Erica One and Poppins under OFL, music; 5.7 MB). Data: `private_data/os-reklaam-v203700.json`. Test: `tests/api/v203700.py`, browser «v20.37». Files carry 20.37.0 in their names, released as 20.39.0.

## 20.38.0 — 2026-12-25 (Robinsoni OS: «Ekraanid» — экраны в пиццериях)
Owner 25.12 picked 97 and 98 from «36 идей, пункты 79–114» and asked to manage the ads on the pizzeria screens from OS. Kitchen code is not changed; nothing is written to the sites.
- Kampaaniad → Ekraanid. A screen opens `tv.php` in its browser and shows four digits; the owner types them in OS, picks the pizzeria and a kava. No login on the screen: its long code only shows what hangs on the wall.
- Kava = the order: Hitid (6 best sellers of that pizzeria), Kõik pitsad, Kombod, Joogid ja muu (no alcohol), Boonused (Peetri only), own text, picture or MP4. Every part has seconds, hours, days and a last day. One kava serves many screens, each with the menu and prices of its own pizzeria.
- The screen asks once a minute, changes only between two parts, takes the time from our server and goes on without internet, also after the power was off: `ekraan-sw-v203800.js` keeps the page, pictures and videos of its kava on the screen. Wide and upright screens.
- Owner 25.12 «Может сделаем свою?»: our own system instead of Wiscreen, first on Mere pst (Pappa, red). The Wiscreen screens stay as they are until then. «Tee pildid alla laadimiseks» makes the parts of a kava as JPG 1920×1080 or 1080×1920 in the browser of the owner, for any system that takes only files.
- Files: up to 80 MB a video (H.264), 8 MB a picture, 500 MB together, kept in `private_data/ekraanid-v203800/`, deleted with the last kava that uses them.
- Ready for the ads of «Reklaam» (`auth/os-reklaam-v203700.php`) when that part is installed.
- New: `tv.php`, `ekraan-sw-v203800.js`, `auth/os-ekraanid-v203800.php`, `assets/ekraan-v203800.css/.js`, `assets/ekraan-failid-v203800.css/.js`, `assets/os-ekraanid-v203800.css/.js`. Data: `private_data/os-ekraanid-v203800.json`, `os-ekraanid-seis-v203800.json`. Test: `tests/api/v203800.py`, browser «v20.38».
## 20.37.0 — 2026-12-25 (клиент: страница «Где мой заказ» из SMS в стиле нового сайта)
Owner 25.12, item 50. Only the page behind the SMS link (`t.php`); kitchen and Robinsoni OS look the same; nothing new is written to the site.
- Green (Pappa red) page: order number, what is happening, the time in large digits, four steps Kinnitatud → Valmistamisel → Valmis → Käes.
- New: name and address of the pizzeria, «Näita teed» (Google Maps) and «Helista». They are saved with the link when the SMS is made (`pp203500_place()`), the page itself asks the site nothing. Not known = the block is not shown.
- Still no name, phone or address of the customer. A link made before this version works without the block.
- Test: `tests/api/v19290.py`.

## 20.36.0 — 2026-12-25 (кухня загружается быстрее: пока только на планшете, который это включил)
Owner 25.12 picked 77 from «Ещё 36 идей», with a check on one tablet first. The look, the order of the layers and the scripts are not changed.
- The kitchen page asked for 84 CSS and 63 JS files on every opening. Now the layers can go out as four glued files. `dashboard.php` still lists every layer; `tools/kitchen-bundle.py` glues them and `auth/kitchen-bundle-v20350.php` swaps the tags when the page is sent.
- Off by default: only a device that opened `dashboard.php?kiire=1` gets it, `?kiire=0` turns it off. For all kitchens: `PP20350_ALL`.
- A layer that changed without a rebuild, or a missing glued file: that part goes out as separate files, as before. release-check compares the glued files with their sources.
- Test: `tests/api/v203500.py`, browser «v20.35».

## 20.34.0 — 2026-12-25 (Robinsoni OS: «Trükised» — меню, буклет, плакат о бонусах, опрос по QR на коробке)
Owner 25.12 picked 69, 70 and 72 from «Ещё 36 идей». Kampaaniad → Trükised. Kitchen code is not changed; nothing is sent to the sites.
- (72) Menüü A4 on both sides and Voldik (A4 in three): pizzas with toppings and prices, food and drinks of one pizzeria from the saved copy of its public page, with address, phone and QR. No alcohol on paper. The price is the smallest size, as on the site, and the sheet says so with the date.
- (70) Bonus poster A4 and a leaflet for the box (four on a sheet): 10 lõiku = 1 pitsa, three steps, QR. Peetri Pizza only.
- (69) Kleebis: 24 labels 70 × 37 mm, every pizzeria has its own code → `k.php`: one question, five buttons, three languages. After a bad answer the phone of the pizzeria. Only numbers per day are kept, at most 30 answers in ten minutes and 300 a day per pizzeria. Result under the sticker and as a row in Aruanne.
- New: `k.php`, `auth/os-trykis-v203400.php`, `assets/os-trykis-v203400.css`, `os-trykis-pusti-…`, `os-trykis-lai-…`, `assets/kysitlus-v203400.css`. Data: `private_data/os-kysitlus-v203400.json`. Test: `tests/api/v203400.py`.

## 20.33.0 — 2026-12-25 (Robinsoni OS: видно, открыта ли пиццерия на самом деле)
Owner 25.12 «Надо чтобы было видно реально открыта ли точка». Before, the green dot and «27/27 töötab» only said that OS can read the orders; a pizzeria with «Kodulehel kinni» had a green dot too. Robinsoni OS only; kitchen code is not changed; nothing is sent to the sites.
- Täna: under every name one line: «Lahti kuni 22:00» (green), «Kinni · avab 11:00», «Kodulehel kinni» (red), «Tellimusi veel pole» / «Püha, tellimusi veel pole» / «Köögist infot pole» / «Seis teadmata» (amber ring). Above the list the sum: open, closed, not certain.
- Green only when the site takes orders inside its opening hours and the pizzeria has an order today or a kitchen device that is on. The site's hours do not know public holidays.
- Header, Pitseeriad (tile and rows), the page of one pizzeria and Koduleht use the same rule.
- The public list of the sites is not asked again for a minute after it did not answer (was: on every page).
- New: `auth/os-lahti-v202900.php`, `assets/os-lahti-v202900.css`. Test: `tests/api/v202900.py`.
- Written as 20.29.0, released after 20.32.0.

## 20.32.0 — 2026-12-25 (аллергены и граммы одной страницей, закупка, оценки по пиццам, проверка выключателей)
Owner 25.12 «Все»: items 37–42. The order card of the kitchen looks the same; nothing is written to the sites.
- 37 Allergeenid (`?v=allergeenid`): filled from the table of the website (allergeenid.pdf, 24.08.2026, 27 pizzas) and from the ingredients. Where they differ the row asks. Shown nowhere until the owner ticks «Õige».
- 38 Grammid (`?v=grammid`): all pizzas of a brand in one table, «Võta pitsalt» copies the same ingredients, «Arvuta tühjad lahtrid» for all at once. Only changed cells are sent, as one JSON field: PHP takes at most 1000 fields.
- 39 Ostunimekiri (`?v=ost`, link on Tooted): kilos for a week by pizzeria from the last 7 full days and the grams, 0 / 10 / 20 % spare, print with empty columns for the pen. Says how many pizzas are not counted. Orders nothing.
- 40 Kitchen, recipe window: a removed ingredient is crossed out, an extra topping is a green row with its grams (× 2 when double). Grams of toppings: Grammid → Lisandid. Unknown = «–».
- 41 Toode: «Hinded» of the orders that had this product. Names of the products are kept with the rating from this version on; older ratings are not guessed.
- 42 Kontroll (`?v=kontroll`, from Seaded → Lülitid): each switch with one test and what must be seen. Starts with what the project log confirms (status, wait on Kolde 07.12). Switches nothing.
- New: `auth/os-allergeenid-…`, `os-grammid-…`, `os-lisandid-…`, `os-ost-…`, `os-nimed-…`, `os-kontroll-v203200.php`, `assets/os-grammid-v203200.css/.js` (last OS layer). New files `os-lisandid-v203200.json`, `os-kontroll-v203200.json`, listed in Seaded → Andmed. Test: `tests/api/v203200.py`, browser «v20.31», «v20.32».

## 20.31.0 — 2026-12-25 (кухня: рецепт по нажатию на название пиццы)
Owner 25.12 picked 25 and 26 of the 36 ideas. The order card looks the same.
- A tap on the name of a pizza opens its recipe: grams of the ordered size, oven, steps, confirmed allergens, and the changes of this order with their «+ / −». Only when the owner has written grams or steps; without them the tap marks the pizza made, as before. The number, the size chip and the rest of the line always mark it.
- ☰ → Retseptid: all recipes of the brand as pictures. No search. Gluten-free and whole grain: all written sizes, none is guessed.
- ☰: Tooted has the same slice of pizza as in Robinsoni OS (item 3).
- Köögi juhend: the new row in three languages.
- New: `api/retseptid-v203100.php` (read-only, logged-in kitchen, own brand), `assets/retseptid-v203100.js/.css`. Test: `tests/api/v203100.py`, browser «v20.31».

## 20.30.0 — 2026-12-25 (Robinsoni OS: вкладка «Menüü», акции, рецепты, графики)
Owner 25.12 picked from the 36 ideas: pack 1 whole; 8, 10, 11, 12; 14, 15, 17; 19, 21, 22 (7, 13, 20, 23 were already there). Robinsoni OS only; the kitchen screen looks the same; nothing is written to the sites.
- Menu: Täna · Aruanne · Menüü · Pitseeriad · Seaded. Menüü = Tooted, Retseptid, Kampaaniad, Hinnad. Kaebused and Meelespea open from the bell.
- «?» on the logo of every screen: three lines in EST / RUS / ENG. The header says the name of the screen.
- Toode (`?v=toode&n=…`): photo, price, sales by day and pizzeria, recipe, where it is «otsas». Product names in the reports open it.
- Uus kampaania: four steps, five templates, draft, days and hours, the product to count. Result in pieces by pizzeria against the same days before. Poster also A3, a picture 1080×1080 / 1080×1920 for Facebook and Instagram (drawn in the browser, posted by nobody).
- Retseptid: «Arvuta tühjad lahtrid» fills other sizes by area from the diameters the owner writes; 14 allergens are only suggested until a person confirms; «Seinale A4».
- Aruanne: Joogid ja kastmed per 100 orders. Tooted: ingredients in kg per week from grams and sizes; days before this version have no sizes and are not guessed.
- New field `y` (sizes by name) in the day counts the kitchen sends: no order numbers, no customer data. New file `os-suurused-v203000.json` (diameters), listed in Seaded → Andmed.
- New: `auth/os-menuuleht-v203000.php`, `os-abi-…`, `os-retsept-…`, `os-aktsioon-…`, `assets/os-menuuleht-v203000.css/.js` (last OS layer), `assets/os-plakat-a3-v203000.css`. Test: `tests/api/v203000.py`.

## 20.28.0 — 2026-12-25 (Robinsoni OS: пакет 18 — заметное меню раздела, лишнее убрано, полезное добавлено)
Owner 25.12 «Меню ещё поправить» → picked «Часть шапки»: on a phone the sub-tabs sit in the green header, the open one is white; on the computer they stay a white strip.
Owner 25.12 «Добавь инфы, лишнюю убери вот где интернет у всех точек»:
- Kuidas makstakse: one way to pay is one line; pizzerias where everything is that way are one line, only the others are listed.
- Kampaaniad: «Mida ja millal pakkuda» (quietest weekday and hours, best sellers, 28 finished days) instead of the sample. Reklaam without a campaign: a ready post with the best sellers of each brand.
- Omahind: three or more missing prices are «N hinda puudu», on top the prices to fill first; no sample table under the real one.
- Pitseeriad: «N / N saab tellimusi» and why «vajavad pilku» (Tahvel pole võrgus: 4, Printer: 1): orders come from the site also while a tablet sleeps.
Owner 25.12 «Это меню практически не видно, надо организовать красиво»: sub-tabs (Pitseeriad … Tainas, Üldine / Frantsiis) are a white strip with icons, the open one green. Pitseeriad: three numbers in a row (pizzerias, orders coming by pizzeria as in the header, «vajavad pilku» opens Tervis). Before, «0 / 8 tahvlit võrgus» counted every phone and computer seen in a week.
Owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп». Robinsoni OS only; kitchen code is not changed; nothing is sent to the sites.
- Phones 360 px wide: Tainas → «Kui palju tellida» shows both order days (the second was cut); Aruanne shows whole pizza names and the whole «Parim päev» amount (was «Margh…», «5 2…»); the five sub-tabs fit (Tainas was cut).
- Pizzeria and pizza names in tables and lists have a finger-high tap area (was 17–20 px).
- «Coca Cola or Pepsi» and «Pepsi or Coca Cola» are one Estonian line in Kuu aruanne and everywhere else (20.10 did it only in Partneritele). Thousands in Kuu and Tooted are written «5 059».
- Pühad: today says «täna», the dough advice is not repeated when the reminder is below.
- Tainas → «Kes kui palju tellis»: «viimati N 24.12 13:20» on its own line.
- New: `auth/os-tapp-v202800.php`, `assets/os-tapp-v202800.css` (last OS layer). Test: `tests/api/v202800.py`.

## 20.27.0 — 2026-12-25 (Robinsoni OS: пакет 17 — сколько остаётся с пиццы, рецепты сверху)
Owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп». Robinsoni OS only; kitchen code is not changed; nothing is sent to the sites.
- Kampaaniad → Omahind: under a pizza its lowest price on the site and what is left of a small one after VAT and ingredients. Prices come from the copies «Menüü ja hinnad» already keeps, no new requests.
- Omahind → Hinnad: missing prices on top (most used first), filled ones under one tap.
- Retseptid: the recipes come before «Uus retsept».
- Koduleht: the tick for KINNI / Ava says «Kinnitan, klient näeb seda kohe».
- Tervis: back button to Pitseeriad.
- Seaded: «Kui midagi ei tööta» no longer says «5 sammuga» (the page has eight cards since 20.23); Frantsiis opened as `?v=fr` has its style.
- New: `auth/os-kasum-v202700.php`, `assets/os-kasum-v202700.css` (last OS layer). Test: `tests/api/v202700.py`.

## 20.26.0 — 2026-12-25 (Robinsoni OS: пакет 16 — среднее без сегодняшнего дня, пиццерии за период, тесто перед праздником)
Owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп». Robinsoni OS only; kitchen code is not changed; nothing is sent to the sites.
- «Keskm. päevas» on Täna and Aruanne counts finished days only (today made it too low). Aruanne → Kõik: «Keskm. nädalas» was an average day, now a week.
- Täna → Nädal, Kuu, Kogu aeg: the pizzeria list shows money, orders and ▲▼ of that period, «täna N €» small. Before, it stayed on today.
- Täna: the total and the brand sums are written once.
- Täna chart: amounts are drawn over the average line, the axis amounts are not cut on the computer.
- Pitseeriad counts «vajab pilku» like Tervis, a tap opens Tervis.
- Tainas → «Kui palju tellida»: before a holiday on a dough day, tubs per pizzeria if no dough comes that day.
- New: `auth/os-periood-v202600.php`, `assets/os-periood-v202600.css` (last OS layer). Test: `tests/api/v202600.py`.

## 20.25.0 — 2026-12-25 (Robinsoni OS: пакет 15 — честные цифры везде, количество теста в напоминании)
Owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп». Robinsoni OS only; kitchen code is not changed; nothing is sent to the sites.
- Täna (Nädal, Kuu) and the pizzeria page: ▲▼ compare with the period before up to the same time of day (20.18 did it only in Aruanne and Tooted; the pizzeria page said «−25%» every morning).
- Kuu aruanne: the same for the running month, the note says so.
- Tainas → «Meenuta köögile»: the task has the amount from «Kui palju tellida» for this pizzeria.
- Tainas on the computer: «Kui palju tellida» is one line per pizzeria.
- Phone: whole pizza names on the pizzeria page; day names under the 7-day chart on Täna no longer touch.
- Kampaaniad: how many days are left or when it starts.
- New: `assets/os-aus-v202500.css` (last OS layer). Test: `tests/api/v202500.py`.

## 20.24.0 — 2026-12-25 (кухня: через сколько будет курьер Wolt)
Owner 25.12 «Нам нужно чтобы на заказе было видно через сколько будет курьер и его номер».
- Courier card (in work and ready, waiting for the courier): one line «Kuller umbes 12 min pärast · 16:25». More than 90 min away: only the time. Not on handed-over orders. Hidden since 19.66, now back in minutes and without «kliendil».
- The time is Wolt's estimate from Võta vastu (`woltShipmentPromise.pickup`), so it says «umbes»; whether the site refreshes it later is not known.
- Courier phone: not shown, the site does not send it and the Wolt Drive API documentation has no such field.
- `api/order-shape.php`: new part `courier`, names of courier / Wolt / tracking fields of up to 5 courier orders and whether they are filled. No values.
- `assets/courier-v202200.css` (new), `assets/wolt-v1874.js`. Tests: browser v19.66 and v20.22, `tests/api/battery.py`.

## 20.23.0 — 2026-12-25 (Köögi juhend и «Kui midagi ei tööta» по сегодняшней кухне)

Владелец 24.12: «Обновим koogijuhend и что делать если что-то сломалось». Главный экран кухни не изменён, на сайт ничего не уходит. Peetri и Pappa, эстонский, русский, английский.

- Köögi juhend: карточки-примеры как на экране (время, «valmis 19:45», цвет рамки), новые строки: цвет рамки, ⚠ ALLERGIA, Pooleks ½, ↶ Tühista valmis, EI SALVESTUNUD.
- Тесто: заказано только после «✓ Saadetud», напоминание в 14:00, в истории настоящие заказы. Boonused: настоящие названия кнопок.
- «Kui midagi ei tööta»: восемь карточек вместо пяти, по словам, которые кухня на самом деле показывает. Раньше страница говорила о «Võta vastu», «Testi heli» и ↻, которых на экране нет, а при «Sessioon aegus» советовала ждать, хотя уже нужен пароль.
- Pappa: страница помощи красная, со своим логотипом и без «панели Peetri», ссылка со входа Pappa помнит бренд.
- По кухне 20.22: «Ühendus katkes» (подожди 10 секунд, потом жми) и красные кнопки и рамка нового заказа у Pappa.
- Телефон: тексты памятки больше не вылезают из рамки. Печать: памятка два листа A4 крупнее, помощь один лист.
- Новое: `assets/juhend-v20170.css`, `assets/abi-v20170.css`.

## 20.22.0 — 2026-12-25 (кухня: полная проверка, починены нажатия при плохой связи и обрезанные места; Pappa красная)

Владелец 24.12: «на самой кухне тоже надо проверить все и починить». Готовилось как 20.16, поэтому в именах файлов и пометках стоит 20.16.

Нажатия и связь:
- «Tagasi» после того, как сайт уже принял заказ: Valmis больше не отказывает («EI SALVESTUNUD» навсегда). Сервер и планшет судят по тому, что дальше: наша отметка или сайт (`api/kitchen-status.php`, `launch-v1833.js`).
- Зависший запрос больше не останавливает LIVE: у запросов статусов и выдачи есть предел времени (8–12 с), новые заказы показываются.
- Ответ потерялся, но сервер сохранил: планшет сверяется с сервером и сам доделывает чек и отправку на сайт (событие `pp201600:recovered`). Раньше чек не печатался, на сайт ничего не уходило.
- «Üle antud» сразу после Valmis: на сайт уходит по очереди, а не одновременно.
- «Üle antud» с сайта (`handed-site-v1876.js`) при сбое повторяется, а не ждёт перезагрузки.
- Подмена `window.confirm` при Valmis не снималась (ops-v1711 и ops-v1747 мешали друг другу): вопросы на других кнопках больше не пропадают.

Вид (дизайн не менялся), `kitchen-v20160.css`:
- «✓ Üle antud» рядом с «Ootab 15 min» не обрезается, при нехватке места кнопка на своей строке.
- «JUUST PEHME MOZZARELLA» не рвётся посреди слова.
- «KÖÖGI OLEK · EI JÕUA KLIENDINI» читается (буквы лежали друг на друге).
- Готовая карточка пишет «Pooleks» с ½, а не «Half and half».
- «pähkel» узнаётся как аллергия (карточка и чек).
- Pappa: кнопки, рамка нового заказа, графики, Seaded, тесто и Boonused красные (`brand-pappa-v20160.css`). Зелёные остались «+ добавка» и точка связи.

Тесты: `tests/api/v201600.py`, браузерные v20.16a–e.

## 20.21.0 — 2026-12-25 (Robinsoni OS: пакет 14 — короче и ровнее, напоминание перед праздником)
Owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп». Robinsoni OS only; kitchen code is not changed; nothing is sent to the sites.
- Tervis: a pizzeria where everything works is one row, details and Proovitšekk open by a tap; a problem stays a full card on top.
- Kuu aruanne on the phone: the days by weeks (a tap opens the days). Paper and computer keep the full table.
- Pitseeriad → Pühad: before a holiday on a dough day «Meenuta köökidele» makes a kitchen task with the last order day.
- Bränd on the phone: logos and colours are rows. Aasta: buttons in one row. Frantsiis: tiles of one height.
- Aruanne on the computer: «Miks käive muutus» in two columns.
- Suur ekraan: no «Täna enim tellitud» before the first order of the day.
- New: `auth/os-lihtne-v202100.php`, `assets/os-lihtne-v202100.css` (last OS layer). Test: `tests/api/v202100.py`.

## 20.18.0 — 2026-12-25 (Robinsoni OS: пакет 13 — честное сравнение, напоминание про тесто)
Owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп». Robinsoni OS only; kitchen code is not changed; nothing is sent to the sites.
- Aruanne, Tooted: ▲▼ of 7 / 30 päeva and See kuu compare with the period before up to the same time of day. Before, a day that had just begun was compared with a whole one (every morning looked like «−20%»).
- Tainas: «Meenuta köögile» makes a kitchen task for pizzerias that have not ordered, on E/K/R before 15:05.
- Aruanne → Veel aruandeid: the main number also on Pitsad pitseeriate kaupa, Frantsiisitasu, Käive kuude kaupa, Boonused, Kuidas makstakse.
- Retseptid: «Pildista neid» shows four, the rest under a tap.
- Seaded → Andmed on the phone: one line per kind of data, details on a tap.
- Tainas on the computer: «Kes kui palju tellis» in two columns, no empty half.
- New: `auth/os-vordlus-v201800.php`, `assets/os-vordlus-v201800.css` (last OS layer). Test: `tests/api/v201800.py`.

## 20.15.0 — 2026-12-24 (Robinsoni OS: пакет 12 — показ партнёру слайдами, порядок в Frantsiis)
Owner 24.12 «Го дальше». Robinsoni OS only; the kitchen is not changed; nothing is sent.
- Esitlus partnerile: «Näita slaididena» shows the page as slides on the whole screen (arrows, clicker, tap, swipe, Esc). The page and the PDF are the same as before.
- Esitlus on the phone: concepts, offer and steps are rows; numbers in two lines.
- Koolitus / Lepingud / Pakkumised / Partnerid: one quiet line with the button instead of the dark block.
- Lepingud: how many pizzerias have a valid contract, how many end within 60 days, links for those without one (form opens with the pizzeria chosen), the fee in the row.
- Koolitus: lessons done by pizzeria; a tap says which are missing.
- Pizzeria page: «Täna otsas» and «Tahvlid ja printer» are one line while everything works; any trouble brings both blocks back.
- New: `auth/os-naita-v201500.php`, `assets/os-naita-v201500.css` (last OS layer), `assets/os-naita-v201500.js`. Test: `tests/api/v201500.py`.

## 20.14.0 — 2026-12-24 (кухня: настоящая история заказов теста, без выключателя и без плашки настройки)

Владелец 24.12: «На кухню добавь реальную историю заказов, убери выключатель (его только в админке)», «И убери эту настройку планшета, раздражает».

- Taigna tellimine → Tellimuste ajalugu: что пиццерия заказала в Peetri Pizza, по дням (`dough-site-days-<id>.json`, до 120 дней). Сайт отдаёт только сегодняшние заказы, поэтому дни есть с момента, когда мы начали их сохранять.
- Свои записи видны, только пока требуют внимания: ещё можно менять, результат отправки не ясен или сохранены за 7 дней и не отправлены (подпись «Ainult siin, Peetri Pizzale saatmata»). Старые записи не удалены.
- Кухня сама читает заказы теста с сайта раз в 30 минут (только GET), чтобы день не потерялся.
- «Eelmine: N» под товаром берётся из настоящих заказов.
- Выключатель «Saada Peetri Pizzale» с кухни убран, остался в Robinsoni OS → Lülitid; `api/dough-send-v1843.php` больше не принимает `switch`.
- Плашка «Seadista see töökoht» сама не появляется (на телефоне её не закрывало и «Hiljem»). Настройка рабочего места осталась в Seaded.
- Новое: `auth/dough-real-v201200.php`. Тест: `tests/api/v201200.py`.

## 20.13.0 — 2026-12-24 (Robinsoni OS: пакет 11 — короткие отчёты, вопрос кухне одной кнопкой)
Owner 24.12 «Улучшаем дизайн и функционал админки пока не скажу стоп». Robinsoni OS only; kitchen code is not changed; nothing is sent to the sites or to the customer.
- Aruanne → Veel aruandeid: one line per report with its main number, a tap opens it (phone page 10 500 → 2 900 px on the example data).
- Bad and latest ratings are one short list. «Saada kööki» on a bad rating makes a normal kitchen task: order number, day, low marks; no name, no comment.
- Pitsad pitseeriate kaupa: table with the share of every pizza; coloured where a pizzeria sells clearly more or less of it.
- Tainas: pizzas per tub are a line inside «Kes kui palju tellis», the separate block is gone.
- Kaebus: a new complaint opens with the apology in the customer's language (still sent only by a tap); «Küsi köögilt» sends order and category to the pizzeria.
- New: `auth/os-read-v201300.php`, `assets/os-read-v201300.css` (last OS layer). Test: `tests/api/v201300.py`.

## 20.11.0 — 2026-12-24 (Robinsoni OS: пакет 10 — верные группы товаров, конец месяца, итоги года)
Owner 24.12 «Го дальше». Robinsoni OS only; the kitchen is not changed; nothing is stored or sent.
- Fixed: Mirinda and 7 UP were counted as pizzas in Tooted, Retseptid and the lists; the pizza Bolognese was also counted as pasta; «Fantaasia» of Pappa was taken for a Fanta. What is a pizza is now decided by the menu of the website.
- Tainas: «Kes kui palju tellis» shows tubs instead of tubs + crates + bags in one number; short rows on the phone.
- Aruanne «See kuu» → «Kuu lõpuks»: the month if the days left are as usual. An estimate, not a goal.
- Aruanne → Veel aruandeid: taste, service and ordering by pizzeria; courier share by pizzeria.
- Aasta kokkuvõte (`?v=aasta`): the year on one A4 page; «Peida raha» hides the euros.
- Päevapakkumise video: name, address, phone, the second price and the extra line are folded.
- New: `auth/os-aasta-v201100.php`, `assets/os-aasta-v201100.css` (last OS layer). Test: `tests/api/v201100.py`.

## 20.10.0 — 2026-12-24 (Robinsoni OS: пакет 9 — помощь в решениях и большой экран)
Owner 24.12 «Продолжаем улучшать». Robinsoni OS only; the kitchen is not changed; nothing is stored or sent.
- Suur ekraan (`?v=ekraan`): today's numbers for a TV or a projector, live every 20 s; «Peida raha» shows it without euros. Link under Täna on the computer.
- Täna → «Päeva kokkuvõte»: a ready text to copy or share. Before 10:00 it is about yesterday.
- Aruanne (7 / 30 päeva) → «Miks käive muutus»: number of orders, money per order, pizzeria and day, by full days.
- Omahind → «Mis siis, kui hind tõuseb»: € per pizza → money in 28 days and how much sales may fall. No price is changed.
- Pizzeria page → «Mitu inimest köögis»: weekday × time, from the busiest hour of the last 28 days.
- Pitseeriad → «Pühad»: Estonian holidays of the next 14 days, hours on the site, dough order days.
- Tooted → «Partneritele» (owner's iPhone photo 24.12): logos of Nõo, Balbiino and Pepsi, one row per product with share, whole products and extra toppings apart, ▲▼ against the period before, one drink under two names is one row, dough as rows (the long line ran off the screen). Same logos in Frantsiis → Partnerid; an uploaded logo wins.
- New: `auth/os-partner-v201000.php`, `assets/partner-*-v201000.png`, `auth/os-otsus-v201000.php`, `assets/os-otsus-v201000.css` (last OS layer), `assets/os-otsus-v201000.js`. Test: `tests/api/v201000.py`.

## 20.9.0 — 2026-12-24 (Robinsoni OS: 4-juustu и Caesari в основном меню)

Владелец 24.12: «Да, только в некоторых точках».

- Menüü: 4-juustu Pizza и Caesari Pizza стоят в основном меню и на плакате с подписью «Ainult: Kolde Selver, Telliskivi». Остальные пиццы одной-двух точек по-прежнему в свёртке.
- Juhataja видит их, только если одна из его точек их продаёт.
- Список: `PP20900_ONLY` в `auth/os-kodufoto-v20500.php`.

## 20.8.0 — 2026-12-24 (Robinsoni OS: пакет 8 — страница пиццерии, Koduleht, SMS, письмо)
Owner 24.12 «Го дальше». Robinsoni OS only; the kitchen is not changed; nothing is sent to the sites.
- Pizzeria page on the computer: the day chart and the week block side by side.
- Fixed: day letters under «See nädal ja eelmine» did not stand under their bars on the computer.
- Pizzeria page on the phone: three even tiles in a row, ▲▼ always under the number.
- Koduleht: two or more pizzerias the site says nothing about are one line that opens. A pizzeria whose tablet is off or whose password is missing always keeps its row.
- SMS kliendile: price and e-mail under «Veel» (opens itself when filled); two columns on the computer.
- Esmaspäeva kiri: preview opens on a tap. Google'i hinnang: link and «Tšekil» in one row on the phone.
- New: `auth/os-seis-v20800.php`, `assets/os-seis-v20800.css` (last OS layer). Test: `tests/api/v20800.py`.

## 20.7.0 — 2026-12-24 (Robinsoni OS: пакет 7 — тесто, товары, настройки жалоб, новая точка)
Same owner request «Улучшаем дизайн и функционал админки пока не скажу стоп». Robinsoni OS only; the kitchen is not changed; nothing is sent to the sites.
- Tainas on the phone: «Viimased tellimused» is one row per pizzeria, the dates once on top.
- Tainas: «Kes kui palju tellis» says the number once («30 vanni»); how the forecast is counted opens on a tap.
- Tooted on the computer: Partneritele moved to the empty right column; partners that sold nothing are one line.
- Kaebuste seaded: two columns on the computer, technical text folded; the text in the switches was not centred.
- Uus pitseeria: the next step on top, steps in two columns on the computer, «Muuda» and «Kustuta» in one row.
- Aruanne on the computer: average, best day and brands in one row; ten pizzas instead of five.
- New: `auth/os-tainas-v20700.php`, `assets/os-tainas-v20700.css` (last OS layer). Test: `tests/api/v20700.py`.

## 20.6.0 — 2026-12-24 (Robinsoni OS: заглушки в пустых местах)
Owner 24.12 «Демо данные добавь где пусто», «Заглушки». Robinsoni OS only; the kitchen is not changed; nothing is sent to the sites.
- An empty section shows a sample marked «Näidis»: Kampaaniad, Reklaam, Omahind, Arved, Teadaanne, Ülesanded, Juhatajad, Kontaktid, Tainas, Kuidas makstakse, Boonused, Klientide hinded, Lisandid, Kaebused, Koolitus, Partnerid, Pakkumised, Lepingud, Uus pitseeria.
- The sample is drawn only, never stored, so it cannot reach revenue, invoices, letters or the kitchen. It is gone when real data arrives. Not printed, cannot be tapped, only the owner sees it.
- Seaded → Andmed → Näidised → «Tühjad kohad»: one button hides or shows all samples.
- New: `auth/os-naidis-v20600.php`, `assets/os-naidis-v20600.css` (last OS layer). Test: `tests/api/v20600.py`.

## 20.5.0 — 2026-12-24 (Robinsoni OS: фото пицц, еды и напитков с сайта)
Owner 24.12: «Добавь все фото с сайта и пиццы по меню и напитки также». Robinsoni OS only; the kitchen is not changed; nothing is sent to or asked from the sites.
- Retseptid: every pizza of peetripizza.ee and pappapizza.ee (public menus of all 58 pizzerias, 24.12) with its photo and toppings, Peetri | Pappa switch. No grams: the site does not have them, such a recipe says «Grammid lisamata».
- Own photos, own ingredients and deleted recipes are not touched. «Pildista» replaces a website photo any time. The example photos of Margherita and Pepperoni became the website ones.
- Menüü: website photos count; food and drinks with photo and size. Products of one or two pizzerias and alcohol are folded under the sheet and not printed.
- A Juhataja is not asked to confirm a pizza that has no grams yet. «Prindi kõik» prints only written recipes.
- New: `auth/os-kodufoto-v20500.php`, `auth/os-kodufoto-andmed-v20500.php`, `assets/os-kodufoto-v20500.css`, `assets/menuu-v20500/`. Test: `tests/api/v20500.py`.

## 20.4.0 — 2026-12-24 (Robinsoni OS: пакет 5 — реклама, кампания, цены, формы Frantsiis)
Same owner request, fifth pack. Robinsoni OS only; the kitchen is not changed; nothing is sent to the sites.
- Reklaam: Peetri and Pappa side by side on the computer, the whole post text is visible, even buttons on the phone.
- One campaign: «Tee reklaam» and «Muuda» right under the offer (they were at the bottom), Kasum and Plakat side by side.
- Omahind: a pizza that cannot be counted names the missing prices once instead of «puudub» for every size. Size prices in two columns on the phone.
- Frantsiis forms (partner, contract, lesson, offer): two columns on the computer, dates side by side on the phone.
- Bränd: the colour cards were cut at the bottom; logos and colours in even rows of four.
- Fixed: «Valmis 6.01?» told to press «Eemalda näidised» below, but that button lives in Seaded → Andmed; now it is a link. Koolitus says «nobody yet» once. Even KINNI buttons on Koduleht. Space under the complaint line on Täna. «Päevapakkumised» is called «Päevapakkumise video» like its page.
- New: `auth/os-reklaam-v20400.php`, `assets/os-reklaam-v20400.css` (last OS layer). Test: `tests/api/v20400.py`.

## 20.3.0 — 2026-12-24 (Robinsoni OS: пакет 4 — сначала главное, формы короче)
Same owner request, fourth pack. Robinsoni OS only; the kitchen is not changed; nothing is sent to the sites.
- Kaebus: pizzeria, order, category and status are one line «Muuda», so the answer comes right after the letter. Open by itself while the pizzeria or the category is not known.
- Pitseeriad, opened row: «OS loeb ise» is one line with its state (väljas, sees, vale parool); no empty space under Seadmed and Seaded.
- Uus kampaania: name, offer, price, dates, pizzerias first; usual price, picture, cost and profit behind «Veel». An edited campaign that uses them opens it.
- Arved: without contracts a button to Lepingud; «Minu ettevõte» opens by itself only when there is something to invoice.
- Esitlus on the phone: buttons in one row, no hole in the numbers, «Mida partner saab» is one list.
- Video: own name in the header, buttons in one line, even picture tiles.
- New: `auth/os-vormid-v20300.php`, `assets/os-vormid-v20300.css` (last OS layer). Test: `tests/api/v20300.py`.

## 20.2.0 — 2026-12-24 (Robinsoni OS: пакет 3 — вход и Seaded на телефоне)
Same owner request, third pack. Robinsoni OS only; the kitchen is not changed; nothing is sent to the sites.
- Login: one calm green page with the icon; «Näita» shows the typed password.
- Seaded → Andmed on the phone: every line is readable (the last column was cut off, names were one word per row).
- Seaded → Lülitid: on the phone one row per switch («kõigis sees», «2 / 6 sees» with names) instead of 60 rows; on the computer the last column fits.
- Seaded → SMS: no zero counters and no empty «Viimased» until the account is set up.
- Frantsiis pages: the header names the page (Lepingud, Koolitus, Partnerid …), the green block no longer repeats it.
- Retseptid: recipes first, «Pildista neid» after. Bränd: one line when no pizzeria has a Juhataja.
- New: `auth/os-seaded-v20200.php`, `assets/os-seaded-v20200.css` (last OS layer), `assets/os-login-v20200.css/.js`. Test: `tests/api/v20200.py`.

## 20.1.0 — 2026-12-24 (Robinsoni OS: пакет 2 — быстрее между точками, отчёты в порядке)
Same owner request, second pack. Robinsoni OS only; the kitchen is not changed; nothing is sent to the sites.
- Pizzeria page: «Teine pitseeria» opens another pizzeria directly. On the phone the facts under the chart have no hole.
- Aruanne on the computer: Pitseeriad and Populaarsemad pitsad side by side.
- Kuu aruanne: the usual header (was the old one), tables use the whole width on the phone, the printed report no longer sends one footer line to a second sheet, no «Andmeid pole» block.
- Tooted: one period for the whole page (Tootegrupid had its own copy of the same switch), no tabs with 0.
- Koduleht fixed: a pizzeria the site did not tell about was counted as «lahti» and «kõik müügil»; now «seis teadmata».
- «Valmis 6.01?»: what every pizzeria is missing is said once.
- New: `auth/os-rida-v20100.php`, `assets/os-rida-v20100.css` (last OS layer). Test: `tests/api/v20100.py`.

## 20.0.0 — 2026-12-24 (Robinsoni OS: пакет 1 — ровно, короче, без пустых мест)
Owner 24.12: «Улучшаем дизайн и функционал админки пока не скажу стоп». Robinsoni OS only; the kitchen is not changed; nothing is sent to the sites.
- Täna: a pizzeria is one even line on the computer (orders, ▲▼, yesterday, today in columns) and two short lines on the phone. The chart has even steps on the left (0 50 100, was 63 125 188).
- Pizzeria page: about a third shorter. The second list of the same seven days is gone (they are on the green tile), reviews are short with only the low marks named, three shown and the rest behind «Veel N», pairs side by side on the computer.
- Pitseeriad: a green dot by the name when all is fine, words only when something is wrong; «+ Uus pitseeria» is a small button next to the summary; the opened row has no holes on the computer.
- Tainas: «Kui palju tellida» comes first and fits the phone.
- Fixed: «Mida müüme» was an empty page when the product list had not arrived yet; the Koduleht page was called «Robinsoni OS»; «Seaded» text stuck out of the screen on the pizzeria page (phone).
- Kaebused with nothing yet: one line with the settings button. «Valmis 6.01?»: only what is missing.
- New: `auth/os-korras-v20000.php`, `assets/os-korras-v20000.css` (last OS layer). Test: `tests/api/v20000.py`.

## 19.99.0 — 2026-12-24 (кухня: такая же кнопка «назад» на боковых страницах)
Owner 24.12: «Да» to the same back buttons on the kitchen side. The kitchen main screen is not changed; nothing is sent to the sites.
- Halduskeskus, Tahvlid ja server, Süsteemi tervis, Statistika, Peetri Pizza sait, Köögi kontroll, Köögi juhend, «Kui midagi ei tööta» and Taigna tellimine opened as a page: the white pill with a round arrow from 19.98, 44 px, Pappa Pizza in red (`auth/back-v19990.php`, `assets/back-v19990.css`). Links, ids and classes are the same, so the scripts work as before.
- Robinsoni OS: the last two text links «‹» (poster, campaign not found) use the same button.
- Tests: new browser test v19.99, new checks in api test v19.98.
- Test fix: api test v19.84 did not count the hours of today, so it failed every day after ~13:00 and stopped the deploy of 19.98.

## 19.98.0 — 2026-12-24 (Robinsoni OS: кнопка «назад», график на плитке точки, компактные переключатели)
Owner 24.12, two iPhone photos of `?v=koht`: «Кнопку назад сделай красивее везде», «На плитке добавь график», «На второй фото надо как-то компактнее». Robinsoni OS only; the kitchen screen is not changed; nothing is sent to the sites. (19.97 = Tainas, PR #251.)
- One back button on every OS page: `pp19980_back()` (`auth/os-koht-v19980.php`), white pill with a round arrow, 44 px. New pages use it too, no more «←» / «‹» text links.
- Green tile of a pizzeria: money of the last 7 days as columns with whole euros, today lighter; three numbers in one row on the phone; bigger logo; ▲▼ readable on dark green; «Seaded» is an icon on the phone.
- «Päev kella kaupa»: switches take two rows instead of three on the phone, one row on the computer. Võrdle is one button with a short list. All choices and links are the same as in 19.80.
- Fix: the pizzeria page said «Pole veel alustanud» for a pizzeria without a tablet although the server reads its orders itself; now «Töötab · andmed kodulehelt», the same rule as on Täna (19.75).
- Tests: new api test v19.98.

## 19.97.0 — 2026-12-24 (Tainas: ванны и замороженные ящики)
Owner 24.12: «В ванне 15 шаров, в заморозке в ящике 60 шаров». The advice in «Kui palju tellida» was counted in chilled tubs only.
- Next to the tubs it now says the same need in frozen crates («7 vanni» / «või 2 kasti külmutatud»), one or the other. The number of tubs is not changed. Packs are the same as in Taigna tellimine (`api/dough.php`). Still advice only.

## 19.96.0 — 2026-12-24 (Robinsoni OS: шесть помощников к акциям и франшизе)
Owner 24.12: «Го все» on the six ideas after 19.95. Nothing new is written to peetripizza.ee or pappapizza.ee. The kitchen screen is not changed; the ticket changes only for a pizzeria that switches the Google QR on.
- (1) Poster QR counter: the QR on the campaign poster goes through `q.php`, which counts and sends the client on to the site. No cookie, no IP, no client data; bots, link previews and HEAD are not counted. Only the two brand sites are possible targets. The campaign page shows how many times and for which pizzeria. If our server is down, that QR does not open.
- (2) Kampaaniad → Omahind (`auth/os-omahind-v19960.php`): € per kg × recipe grams + box per size = cost of a pizza without VAT. A campaign with a chosen pizza shows cost, what is left per pizza and an estimated total. A missing price or gram says «puudub», it is never counted as 0. VAT is a setting (24 %).
- (3) Tainas → «Kui palju tellida» (`auth/os-prognoos-v19960.php`): balls and tubs for the next order days (Mon/Wed/Fri), mean of the same weekdays of 4 weeks + 10 %, 15 balls in a tub. An order covers the next day up to and including the next order day. Advice only, nothing is ordered.
- (4) Seaded → Esmaspäeva kiri (`auth/os-kiri-v19960.php`): last week by e-mail to the owner through the Gmail connected in Kaebused. OFF by default. Once a week even when several tablets are open; at most 3 tries after an error.
- (5) Frantsiis → Arved (`auth/os-arved-v19960.php`, `auth/pdf-v19960.php`): franchise fee per month as a PDF. Number YYYY-NNN, an issued invoice does not change, a void one keeps its number, one valid invoice per pizzeria and month. Owner only. Nothing is sent by itself.
- (6) Seaded → Google’i hinnang (`auth/google-v19960.php`): QR only, no text (owner 24.12), at the end of the ticket to the Google review link of the pizzeria (`print-v169.js` `googleQr()`). Link and switch per pizzeria, OFF by default.
- New files in `private_data/`: see Seaded → Andmed (three new lines). Tests: new api test v19.96.

## 19.95.0 — 2026-12-24 (Robinsoni OS: Kampaaniad, Reklaam, Uus pitseeria)
Owner 24.12: «В админку добавь акции, реклама, создание новых точек». Robinsoni OS only; the kitchen screen is not changed; nothing is sent to peetripizza.ee or pappapizza.ee.
- Pitseeriad → Kampaaniad (`?v=kampaaniad`, `auth/os-kampaania-v19950.php`): offer, price, dates, pizzerias, ad cost; Käib / Tulemas / Lõppenud. «Saada köökidele» puts one task on the chosen kitchen tablets (the existing Ülesanded); sending again replaces it, deleting the campaign removes it. The price on the site is NOT changed (only Peetri Pizza can), the form says so.
- Result: finished days of the campaign against the same weekdays just before it, only pizzerias and days that have orders on both sides, today left out.
- Reklaam: a ready post per brand (text, price, addresses, phones, link) with «Kopeeri tekst», an A4 poster with a QR code to the site (`?v=plakat`, print or PDF), and «Video» opened with the campaign filled in. The Pappa video now says pappapizza.ee.
- Pitseeriad → «+ Uus pitseeria» (`?v=uus`, `auth/os-avamine-v19950.php`): one list from the room to the first order. A completely new pizzeria has 7 steps ticked by hand; the rest ticks itself (site list, Robinsoni OS, contract, tablet, printer + test ticket, sound, password, Juhataja, first order). A pizzeria that already works joins with a short list. The setup link / QR is on the list. The site page of a new pizzeria is still created by Peetri / Pappa Pizza.
- A Juhataja sees the campaigns of his own pizzerias without the ad cost and changes nothing; «Uus pitseeria» is owner only.
- New files in `private_data/`: `os-kampaaniad-v19950.json`, `os-avamised-v19950.json` (no customer data; line in Seaded → Andmed). Tests: new api test v19.95.

## 19.94.0 — 2026-12-24 (кухня: дизайн-пакет из шести)
Owner 24.12: «Что дальше по дизайну кухни», then «Давай все 6 а там если что уберем». Kitchen screen only; nothing new is sent to peetripizza.ee.
- Every point has its own switch: a word in the class of `<html>` in `dashboard.php` (`pp-k2` … `pp-k6`). Delete the word and only that point is gone.
- (1) Fix: kebabirull, kebabitasku and pasta lost their changes on the card («− tomat», «+ …», «⇄ kaste», cheese); only the ticket had them. `kitchenProductLabel()` drew just the name. Now the same chips as on a pizza. A roll no longer gets a pizza box («KARBID 1× SUUR» on the card, «KARPI» on the ticket).
- (2) `pp-k2` Lower cards: name on the first line; number, phone, KAASA and sizes on the second; the word JÄÄNUD is gone («17 min» says it); KASTMED / JOOGID stand on the line of their chips.
- (3) `pp-k3` Valmistamisel in two columns when the columns are at least 1280 px wide (Kolde tablet at 70 %); new orders stay on the left. The two most urgent are always on top, the next card goes under the shorter column. Not with «Valmis eraldi veerus», not on the phone or a 1280 px screen. DOM order is unchanged (`assets/kitchen-v19920.js` writes only grid places). «Alusta valmistamist» is «Alusta» there.
- (4) `pp-k4` Even card foot: sum, print and the button always at the same place and in the same order (print used to land left or right of the button).
- (5) `pp-k5` Ready card laid out like a card in work: number and KAASA in one row, same size chip, «Tühista valmis» white («↶ Tühista» in a narrow card, «↶» on the phone), no «Valmis ainult köögis».
- (6) `pp-k6` − 20 min + is no longer cut under the header while scrolling; «N tellimust töös · Tõsta 30 min?» is a row above the orders, so it does not cover cards or, on the phone, «Ava seaded» / «Hiljem». It scrolls away with the page and shows only on the orders page.
- A cheese or sauce swap is never broken in the middle («⇄ JUUST MOZZARELLA» stays together).
- New `assets/kitchen-v19920.css`, `assets/kitchen-v19920.js`. Tests: new browser test v19.92; v19.66 reads the swap with non-breaking spaces.

## 19.93.0 — 2026-12-24 («OS saadab ise» не теряет команды; установка на сервер ждёт тестов)
Owner 24.12: «Да» to both fixes after the check of 19.91. The kitchen screen is not changed; no new kind of request to the sites. (19.92.0 was kept for PR #247, which shipped as 19.94.0.)
- «OS saadab ise»: when the kept site login had expired (401), an Ooteaeg or Otsas from Robinsoni OS was marked failed and dropped. Now the server logs in again with the saved password («OS loeb ise», still at most once in 15 min) and sends it at once. No password or too early: the command stays in the queue, the row shows ✗ «Kodulehe sisselogimine puudub, proovin uuesti», and the next runs send it for up to 30 min. KINNI / Ava also go out at once instead of at the next run.
- An Ooteaeg / Otsas older than 30 min is never sent late («Aegus, saada uuesti»). If the kitchen changed the Ooteaeg itself after the owner's press, the late one does not overwrite it.
- Deploy: the automatic install waits for «release check» (all API suites) of the same code. Before, it started after the patch was built, about 2 minutes before the tests ended. Failed tests → nothing is installed. A manual deploy in Actions does not wait. `.github/scripts/peetri-deploy-gate.sh`.
- Tests: new api test v19.93.

## 19.91.0 — 2026-12-24 (отдельная красная страница входа Pappa Pizza; точки Pappa работают через pappapizza.ee)
Owner 23.12: «Да хочу» — a separate red kitchen login only for Pappa Pizza. Owner 24.12: Pappa kitchens open their panel on pappapizza.ee, a separate site with its own points, numbers and passwords.
- New address `/peetripizza/pappa/` (`pappa/index.php` → the same `index.php` with `PP1989_PAPPA_PAGE`): Pappa logo, red panel, Pappa title, tab and home-screen icons, only the Pappa points. A logged-in or remembered tablet goes straight to the kitchen. The common page has the Pappa points too, with the Pappa logo.
- Every address is now made from the point's own number in our system (`pp19900_site_url()`): login, LIVE, products, Ooteaeg, KINNI, Otsas, order statuses, dough, bonus, «OS loeb ise» and «OS saadab ise» of a Pappa point go to pappapizza.ee with its number there; a Peetri point stays on peetripizza.ee. A password or login of one site never goes to the other one. The Pappa numbers are 900000 + the site's number, so private_data of «2» on both sites never mixes.
- Every write switch of a Pappa point is OFF, as for any new point. One product switched off for many points in OS (Koduleht → Otsas) skips Pappa: the product numbers there are different. «Kopeeri need lülitid teistele» copies only inside one site.
- Topping and product names are kept per site (`site-catalog-pappa-v19910.json`). Robinsoni OS shows the Pappa points in Pitseeriad like the others (Lahti / KINNI, hours, Ooteaeg from their site); «Alustamata» is open while a Pappa point has no tablet yet, so they are seen at once. If pappapizza.ee is silent, the page waits for it at most once in 5 minutes.
- A Pappa point is red in the kitchen and in OS by itself; «Peetri» set by hand in OS changes only the look, not the site.
- A wrong password on the Pappa page stays red; «Logi välja» of a Pappa point goes back to `/pappa/`; so does «Sessioon aegus». Last green bits on the Pappa login are red/neutral: `assets/login-pappa-v1989.css`.
- Not checked on the real site yet: the login itself (`pappapizza.ee/api/pizzeria-login`, the same program as Peetri).
- Tests: api test v19.89.

## 19.90.0 — 2026-12-24 (Robinsoni OS: точки Pappa Pizza; Koduleht → Menüü ja hinnad)
Owner 24.12: «Все акции, меню и цены пока бери с сайта», «И давай подключим papa pizza», «Я про админку». Robinsoni OS only; the kitchen screen is not changed; nothing is sent to the sites.
- Owner 24.12 «Не вижу в админке вообще папа пицц». Cause: Robinsoni OS read the pizzeria list only from peetripizza.ee (49, all Peetri). pappapizza.ee is a separate site with its own list (9) and its OWN numbers (2 = Nõmme there, Saaremaa on peetripizza.ee). Pitseeriad and Koduleht now show the Pappa points from that public list: Lahti / Suletud / KINNI, hours today, Ooteaeg, link to the menu. They are shown by name only and never enter `pp_locations()` / `$ids`, because private_data is kept by number. Orders, login, sales and the site switches of Pappa are NOT connected yet.
- Koduleht has two parts now: Juhtimine (as in 19.86) and Menüü ja hinnad (`?v=koduleht&osa=menuu`, `auth/os-menuu-v19880.php`, `assets/os-menuu-v19880.css`). The box «Hinnad, menüü ja pakkumised: the site does not give them» is gone.
- Peetri Pizza and Pappa Pizza, any pizzeria of the brand (own ones first; a Juhataja only his own): kombos with the old price, Kampaania, Püsisoodustused, pizzas with toppings and the «alates» price, the other groups (Kebab, Pastad, Joogid …), delivery and service fee. Read only.
- Source: the public pages a customer opens, `/telli`, `/pizzeria/<slug>` (the JSON `window.initialReactState`), `/kampaania`, `/püsisoodustused` on peetripizza.ee and pappapizza.ee. GET only, no login, no cookies. Kept 24 h / 1 h / 6 h in `private_data/site-menu-v19880/`. A page is asked only when somebody opens this view and the copy is old. No answer: the last copy with its time, the site is left alone for 5 minutes.
- The site shows only the lowest pizza price on these pages, so prices per size are not shown.
- Seaded → Andmed: a line for the kept menu (public data). Tests: new api test v19.88; `setup.sh` points pappapizza.ee to the mock too.

## 19.87.0 — 2026-12-23 (Robinsoni OS Aruanne «супер вау»)
Owner 23.12: «Aruanne должно быть просто супер вау», picked all 6 from the iPhone mock-up. Robinsoni OS only; the kitchen is not touched; nothing is sent to peetripizza.ee.
- (1) Green hero like Täna: the five periods inside it, «Käive · 25.11–24.12», the sum big, ▲▼ and «enne N €» (only when the period before is comparable, same 60 % rule as Täna 19.83). The separate period bar and the white Käive tile are gone from Aruanne.
- (2) The money chart sits inside the hero (same `pp19830_days_svg` as Täna: euros on the left in even steps, dates on Mondays, weekends lighter behind the columns, dashed average, best day and today written, tap a column for the day and the brands, phone copy). Under it «Keskm. päevas» and «Parim päev» tiles and Peetri / Pappa with their sums.
- (3) Tellimusi · Pitsasid · Hinne in one row with ▲▼ chips; «Klientide hinne» no longer cut on the phone. The star ▲▼ is a difference in points («▼ 0,1»), not percent.
- (4) Pitseeriad: logo, name, money, ▲▼; a bar in the brand colour and the share of the money in %, «N tell. · ★». No medals, no minutes.
- (5) Populaarsemad pitsad: top 5 with the share of all pizzas; the rest behind «Kõik N pitsat ja muud tooted →».
- (6) One row at the bottom: Päevade tabel (opens below, `&t87=1`, no JS) · Kuu A4 · Excel. «Lisa päevale märge» under it. Käive tunnis, Tagasilükatud and the rest stay in «Veel aruandeid».
- `pp19830_days_svg` got an optional last argument for the Monday dates and weekends; Täna does not pass it and draws as before.
- New `auth/os-aruanne-v19870.php`, `assets/os-aruanne-v19870.css` (Aruanne with the 19.67 menu only). Tests: new api test v19.87.

## 19.86.0 — 2026-12-23 (Robinsoni OS: управление сайтом — Koduleht и «OS saadab ise»)
Owner 23.12: «Надо еще добавить управление сайтом», «Да все» (open/close, products, prices, offers), then «Берем все» for the six. Robinsoni OS only; the kitchen screen is not changed. Nothing new is tried on peetripizza.ee: only the requests the official Peetri kitchen panel uses and the tablet already sends. Every new write is behind a switch that is OFF by default.
- New switch per pizzeria «OS saadab ise» (`ossend`, Pitseeriad → <pizzeria> → Seaded → Kodulehele, Lülitid). With it ON the server itself carries out KINNI 30 min / 1 h / täna, Ava, Ooteaeg, Lahtiolekuaeg and «Ava ise 15 min» with the pizzeria's own site login (the one a tablet left, or a new one with the encrypted «OS loeb ise» password; ≤ 1 login / 15 min, a wrong password is never retried). Before, a button in OS only waited for the kitchen tablet. The old switches (Pitseeria kodulehel, Ooteaeg saidile, Otsas kodulehele) still have to be ON as well. `auth/os-site-v19860.php`.
- The tablet's minute tick moved unchanged into `auth/schedule-tick-v19860.php` (`pp1898_tick`), so the tablet and the server run the same code with the same state file and lock and never act twice. The Ooteaeg save + send moved into `pp1970_apply_wait()`.
- When the server runs: right after the owner's button, on every Robinsoni OS page and on any kitchen tablet's minute tick (≤ 1× a minute for all, ≤ 4 pizzerias), and from `tools/os-feed.php` if a cron runs it.
- New sub-tab Pitseeriad → Koduleht (`auth/os-koduleht-v19860.php`, `assets/os-koduleht-v19860.css`): every pizzeria in one row — Lahti / KINNI kuni …, Ooteaeg on the site (and in the kitchen if different), how many products are otsas, who sends (OS / tahvel / nobody), the last ✓ / ✗.
- Pane kinni / Ava for several pizzerias at once: Kõik, Peetri, Pappa or Valitud (ticks), «Kinnitan» required. Only where «Pitseeria kodulehel sisse/välja» is ON.
- Otsas from Robinsoni OS: one topping or product (from the catalog the kitchen fills), at one pizzeria or many; «Jälle saadaval» only for what we switched off (same file as the kitchen's Tooted, never what the pizzeria never sells); the site is read back after every change. «Meie pandud otsa» lists them with a one-tap «Saadaval». Needs «OS saadab ise» + «Otsas kodulehele».
- ✓ / ✗ «Kas klient näeb?»: after KINNI / Ava / Ooteaeg / Otsas (by OS or by the tablet) the public peetripizza.ee list — what a customer sees — is read again: ✓ seen, ✗ refused / no login / still not seen 5 min after. Shown in Koduleht and in the Pitseeriad row.
- Prices, names, photos, menu and offers: the site gives us no request for them; the page says so honestly.
- Muudatused: «Otsas kodulehel: …», «Jälle saadaval: …». Tests: new api test v19.86 (mock site with three pizzerias); v19.39 and v19.74 count 10 switches now.
## 19.85.0 — 2026-12-23 (Robinsoni OS → Seaded: Lülitid снова открывается)
Owner 23.12, iPhone: «Не открывается lulitid». Robinsoni OS only; the kitchen is not touched; nothing is sent to peetripizza.ee.
- Since 19.74 the Lülitid line in Seaded did nothing on the phone (and on the computer opened the first section instead). The menu key is «lulitid», but the section is `#lulitid74` because the switch table inside keeps the old id `#lulitid`; `os-v19190.js` looked for a section with id «lulitid» and found none.
- The section now names its menu key (`data-st19-sec="lulitid"`), and `os-v19190.js` matches by that key (else by id). Ids stay as they were, old links `#lulitid` / `#muudatused` keep working. The other Seaded lines were checked: their keys equal their ids.
- Tests: api test v19.85 (menu key and section match).
## 19.84.0 — 2026-12-23 (Robinsoni OS Aruanne: Tagasilükatud, Käive tunnis)
Owner 23.12, iPhone photo of Aruanne: «Tagasilükatud сделаем», then «Давай käive tunnis». Robinsoni OS only; the kitchen is not touched; nothing is sent to peetripizza.ee.
- «Tühistatud tellimused» (18.81, shown only when there were any) is now «Tagasilükatud» in the style of «Käive tunnis»: total line (count · € · % of orders), one row per pizzeria with a red bar, «köök N · saidil N · %», money under the count, «Viimased» fold with the kitchen's reason. No refusals → one short line instead of nothing. Same data as before (`orders-v1881-*`); «saidil» = cancelled on peetripizza.ee (customer or the Peetri panel, the site does not say which). No % for a pizzeria with no sales read.
- Same word in the Kuu A4 report, the Excel file (Tagasilükatud tk / €) and «Kuidas makstakse».
- «Tõhusus» renamed «Käive tunnis» (Aruanne and Kuu A4 for one pizzeria).
- Käive tunnis: pizzerias with no orders read in the period were «0 €/h» and pulled «Keskmine … tunnis» down (photo: 8 € while every row was 20–65 €). Now they are grey with «—» and «tellimusi pole», and the average counts only pizzerias with orders.
- New `assets/os-reject-v19840.css`. Tests: new api test v19.84; v19.13 and v19.34 follow the new words.

## 19.83.0 — 2026-12-23 (Robinsoni OS Täna: график выручки информативнее и ровно, иконки точек)
Owner 23.12, iPhone photo of Täna on «Kuu»: «Этот график тоже сделай информативнее и выровняй все», then «И верни иконки точек». Robinsoni OS only; the kitchen is not touched; nothing is sent to peetripizza.ee.
- Money by day (Nädal / Kuu / Kogu aeg) has its own chart (`auth/os-hero-v19830.php`): euro amounts on the left with even steps, a dashed average line, the value on every column for a week and on the best day (and today when apart) for longer periods, the last date always written, today's unfinished column lighter, tap a column for the day (+ brands). A separate phone copy (380 wide) so the numbers are readable (on the phone the old one had no amounts and one label).
- «Kokku · keskmiselt · parim» was a wrapping text line; now three tiles (Kokku, Keskm. päevas with the dashed mark, Parim päev with its amount).
- ▲▼ % only when the period before is comparable: pizzeria-days with orders before must be at least 60 % of now. Before the pizzerias were connected «Kuu» showed «▲ 856%»; now «eelmise perioodi kohta andmeid pole» and no percents on Tellimusi / Pitsasid. Täna vs the same weekday: same rule by pizzerias that had orders.
- Even widths: the period switch (Täna · Nädal · Kuu · Kogu aeg) and the Tellimusi / Pitsasid tiles reach the right edge; ▲▼ light on the dark green (was dark green on dark green).
- Täna on the phone: a readable copy of the day line (same drawing as the pizzeria page 19.80, numbers per hour under it); the computer keeps the old line.
- Brand logos (Peetri / Pappa) back in front of every pizzeria name; 19.74 had hidden the Peetri one. Medals and mini-bars stay hidden.
- New `assets/os-hero-v19830.css` (owner and Juhataja). Tests: new api test v19.83.

## 19.82.0 — 2026-12-23 (Проверка перед показом)
Owner 23.12: «Просмотри все, чтобы все работало быстро, ошибок не было, ничто нигде не накладывалось. Чтобы я не позорился». Full check of main 19.81 (kitchen at 1280/1024/820/390/360 px, rush hour of 8 orders, Köögi juhend, Robinsoni OS pages, JS errors, speed with CPU ×4). Only fixes; nothing new on the screen, nothing sent to peetripizza.ee.
- Kitchen card: the whole-grain chip read «ÄISTERA» (19.73 set every size chip word to 22 px). «Väike / Suur täistera» fits again (`assets/check-v19820.css`).
- The orange «N tellimust töös · Tõsta 30 min?» hint covered the «Vahetuse algus» strip (Hiljem / Ava seaded) on the tablet and the phone; the strip moves down while the hint shows.
- Phone: with that hint the page was 484 px wide on a 390 px phone (hidden Ooteaeg caption/select outside the screen), so it could be dragged sideways. Fixed without removing them.
- Red allergy words in the customer note without the gap before «:» / «!».
- Köögi juhend on the phone: «Märgid kaardil» was forced to five columns (19.14), the words stood one letter per line. Five columns only on a wide screen again; «Gluteeni-vaba» in two lines (`assets/juhend-v19820.css`).
- Köögi juhend text (ET/RU/EN) as the kitchen is now: the dot next to the clock instead of OFFLINE / LIVE (19.64), ⇄ on the name line instead of the VAHETUS chip (19.78), no «Wolt · kuller» line (19.66).
- Tests: browser test v19.82; api test v19.73 no longer fails in the evening (after the last chart hour the number stands at the right edge by design).
## 19.81.0 — 2026-12-23 (Сообщение клиента на отданной карточке)
Owner 23.12, photo of Kolde (order 261223-6, Hawaij Pizza): «Тут была замена соуса, клиент написал сообщение, сообщение тоже пиши» — the swap was not an option in the order, only the customer's message. The card in work and the ticket already showed it (⚑ note / MÄRKUS); the handed-over card in «Valmis · üle antud» lost it, because our server did not keep the note.
- `assets/valmis-v1868.js`: the handed-over snapshot takes the note, and the card is drawn with it (same grey ⚑ line as on the card in work).
- `api/handed-v1868.php` keeps the note (max 400 characters, 31 days, only this pizzeria's kitchen, like the first name). A phone-like number in it is replaced with «…». Robinsoni OS → Seaded → Andmed says so (`auth/security-v19710.php`).
- Orders handed over before this update have no note stored; from now on they do. Nothing is sent to peetripizza.ee.
- Tests: new browser test v19.81 (note on the card in work, on the ticket, stored without the phone, on the handed-over card).
## 19.80.0 — 2026-12-23 (Robinsoni OS: график пиццерии с переключателями)
Owner 23.12, photo of `?v=koht&id=13`: «График можно сделать информативнее, с переключателями и чтобы было видно все», then «Делаем все» (all six). Robinsoni OS only; the kitchen screen is not touched; nothing is sent to peetripizza.ee.
- The pizzeria page chart «Täna päeva jooksul» is now «Päev kella kaupa» with four switches (plain links, the 20 s live refresh keeps them): **Päev** Täna · Eile · 7 päeva (average day of the last 7 full days vs the 7 before), **Vaade** Kokku (orders adding up, as before) · Tunnid (bars per hour, value on top), **Ühik** Tellimused · €, **Võrdle** Eelmine <weekday> · Eile/Üleeile · 4 nädala keskm. (average of the 4 same weekdays before).
- Seen at once: what came in each hour under the line, tap/hover an hour for both days («18–19 · Täna 3 · Eelmine K 1»), and a summary row: Kokku with ▲▼ vs the compare day at the same hour, Tipptund, Esimene · viimane order time (from the 35-day order list), Prognoos õhtuks (today).
- Cleaner: even axis steps (1/2/5/10…, was 0·3·5·8·10), no outline under the green area (the «wall» at «now»), bigger legend, a separate phone copy of the chart (380 wide) so the numbers stay readable.
- € per hour: the analytics store (`auth/analytics-store-v1901.php`) now also keeps `hm` (cents per hour) next to `h` in `analytics-days-<id>.json`. Days are recomputed from the 35-day order list on every tablet/OS sync, so the last 35 days get it right away; older days spread the day's money like its orders.
- New `auth/os-chart-v19800.php`, `assets/os-chart-v19800.css` (only on `?v=koht`). The Täna page chart (`pp1896_cum_svg`) is unchanged.
- Tests: new api test v19.80 (switches, labels, numbers per hour, €, fallbacks, `hm` in the store).
## 19.79.0 — 2026-12-23 (Robinsoni OS: Kaebused красивее)
Owner 23.12, iPhone screenshot of Kaebused: «Сделаем красивее». Robinsoni OS only; the kitchen is not touched, nothing is sent to peetripizza.ee, nothing new is stored.
- One line per complaint: a status dot (Uus green, Töös blue), the name and «Näidis» side by side. The status pill on its own row and the thick coloured stripe on the left are gone; white cards with a thin border like the rest of OS.
- Right column: the date, under it a short deadline. «Tähtaeg möödas» in every card became «Möödas» with a clock (amber), «2 tööpäeva vastata» became «2 tööpäeva».
- Grey line without wraps: status word · pizzeria · short category («Külm toit», «Vale tellimus», `PP19790_CATS_SHORT`) · camera icon with the photo count instead of «1 foto». The full category stays on the open complaint.
- Header in one line: «3 lahti · 3 möödas» on the left, the Seaded link as a 44 px icon button on the right (word hidden on the phone), less space above. «Gmail pole veel ühendatud» is a thin line, not a box.
- Lahti / Vastatud / Suletud / Kõik: four equal parts across the full width.
- Open complaint in the same look: header card with the status dot, language as a small chip (EN), letters as bubbles, Kaebus fields two per row. On a computer (≥1100 px) two columns: letter and facts on the left, «Vasta kliendile» on the right and stays in view.
- New `assets/os-kaebused-v19790.css` (only on ?v=kaebused / ?v=kaebus), small markup changes in `auth/os-kaebused-v19530.php`.
- Tests: new API test v19790 (in `run-all.sh`), new browser test v19.79 (360/390/1440).

## 19.78.0 — 2026-12-23 (Отданные заказы как карточки в работе, замена сыра без «светофора»)
Owner 23.12, photo of the Kolde tablet: «Сделаем карточки уже отданных одинаковыми как на всех». Kitchen screen only; nothing is sent to peetripizza.ee, nothing new is stored.
- «Valmis · üle antud» (31 days) had its own card since 18.70 (`valmis-v1868.js` rowHtml): yellow bar on the left, small lower-case chips («− paprika», «Juust: Mozzarella»), «Half and half», a different head. Now every handed-over order is drawn by the same `card()` as the cards in work, so the same layers decorate it: big name and number, KAASA/KULLERIGA, size chip (SÕ/VÕ/SP… with JUUSTUÄÄR inside), yellow «⇄ JUUST MOZZARELLA», «+ X» green and «− X» red in capitals, Pooleks with ½ lines, KASTMED/JOOGID, the sum with MAKSTUD/SULARAHA under it.
- It is only a picture: no order id (like the ready copies of ops-v1711), no timer, no buttons. In place of the JÄÄNUD box a grey «ÜLE ANTUD 17:18» box; Saabus and Valmis times in the foot. Grey frame = done. New `assets/cards-v19780.css`.
- Owner 23.12, second photo: «Замену сыра как-то можно в другое место а то там светофор 🚥». The swap chip (⇄ JUUST MOZZARELLA / ⇄ KASTE BBQ) was yellow in one row with green «+ X» and red «− X». Now it stands on the pizza name line, after the name: white with a dark outline, dark text («Mafioso  [⇄ JUUST MOZZARELLA]»). New `assets/swap-v19780.js` only sets `data-pp19780-swap` on the name and hides the old chip (CSS `::after` draws it, name text untouched); a pizza with only a swap has no empty topping row. Extra sauce «+ KASTE» stays in the row. On the phone (≤620 px, owner «разбежалось все» on the first try) 1× · size · name stay on one line and the swap is the first calm chip of the row under them; that row starts under «1×» and the chips are tighter, so «+ HAPUKURK  + JALAPEÑO» stand side by side. The size counter («2 SP · 1 VÕ · 1 Pere Õ · 1 RULL») wraps instead of being cut at the card edge. The kitchen ticket is not changed.
- `ops-v1728.js` (and the same line in `app-b-v1767.js`) exports `build()`, so the handed-over card gets the same «Lisaks», size counter and pay chip. The old row is kept as a fallback if `card()` is missing.
- Tests: v18.70, v19.22 and v19.66 follow the new card and the swap on the name line; new browser test v19.78 (tablet and phone, handed-over card, swap-only pizza).

## 19.77.0 — 2026-12-23 (Чек предзаказа: время не обрезано, значки ½ и ⇄ видно)
Owner 23.12, photo of a POS-58 ticket from Kolde: «Kaasa ettetellimus и время съехало. И иконки замены и половинки не видно». Only the kitchen ticket (`assets/print-v169.js`) changes; the card on screen and the site are not touched.
- Pre-order: «KAASA ETTETELLIMUS 19:15» did not fit 58 mm in one row, the time was cut at the right edge, and «Alusta» hung under the box. Now the box has two rows: «KAASA … 19:15» (time big on the right), then «ETTETELLIMUS · Alusta 18:55» across the box. Normal orders keep «KAASA · Valmis 19:15» as before.
- Signs before the lines (½, ⇄, +, −) were white on a black square and smudged on thermal paper. Now black on white in a thin frame, like the SÕ chip; the swap sign is two drawn arrows (SVG), not a font glyph that the printer font may not have.
- Robinsoni OS → Frantsiis «Lisa näidised»: an existing partner whose id is digits only (about 1 in 40) was linked from the example offer as a number, not as text (`auth/os-franchise-v19280.php`). Found by api test v19280 in CI.
- Tests: v19.21 and v19.52 follow the new markup; new browser test v19.77 (58 mm: time inside the box, sign black on white).

## 19.76.0 — 2026-12-23 (Robinsoni OS: сумма точек всегда, даже когда точка закрыта)
Owner 23.12: logged in to Kose, Peetri, Haabersti, Kolde Magistral, but Robinsoni OS showed them under «võrgust väljas» — «Надо сделать так чтобы они всегда показывали сумму и работали даже когда точки закрыты», then chose «Да, пароль в зашифрованном виде». Kitchen not touched. Nothing is written to peetripizza.ee.
- Why it happened: a pizzeria was «in network» only while its kitchen screen was open (heartbeat, 3 min). The server's own read of the site (19.1) used only the login a tablet left behind; when that login expired, the pizzeria went silent until a tablet logged in again. One browser holds one kitchen login, so logging in to points one after another on a phone keeps only the last one.
- «OS loeb ise» (Pitseeriad → a pizzeria, owner only): type the pizzeria password once. Kept only encrypted with the 19.71 vault key (`pp19710_seal`), never shown back, never logged; no vault key = nothing saved. The server logs in (`POST /api/pizzeria-login`) only when the kept login is missing or expired, at most once per pizzeria per 15 min and 3 per OS refresh, then reads `GET /api/orders` as before. Wrong password = marked, never tried again until typed anew (cannot lock the pizzeria). «Kustuta parool» removes it.
- Täna: every pizzeria in the list with its money; offline ones last, no «N pitseeriat võrgust väljas» fold. A pizzeria the server reads itself is shown («Töötab · andmed kodulehelt») even if it never had a tablet (was hidden as «Pole veel alustanud»).
- Pitseeriad: such a pizzeria is «Töötab · Andmed kodulehelt», not folded under «Alustamata»; a pizzeria opened with `?open=<id>` inside «Alustamata» opens the fold, so «OS loeb ise» is reachable for a point with no tablet.
- Seaded → Andmed: new row «Pitseeria parool „OS loeb ise”». Muudatused: «parool salvestatud / kustutatud».
- Files: new `auth/os-pass-v19750.php`; edits in `auth/os-feed-v1901.php` (poll logs in again), `omanik.php`, `auth/security-v19710.php`, `auth/os-log-v19100.php`. Test: new `tests/api/v19760.py`.

## 19.75.0 — 2026-12-23 (Robinsoni OS на телефоне: нижнее меню, кружок, ширина)
Owner's iPhone screenshot 23.12. Phone only (≤720 px), nothing else changes.
- Bottom menu: was a grid of 6 columns for 5 tabs (empty space on the right) — now one equal column per tab.
- The Kaebused count sat over «Seaded» — now on the Kaebused icon.
- Täna: the pizzeria list was 8 px wider than the cards under it — same width now.
- Files: `assets/os-phone-v19750.css` (own line after 19.74 in `omanik.php`). Tests: new `tests/api/v19750.py`, v19740 layer order.

## 19.74.0 — 2026-12-23 (Robinsoni OS: порядок и один вид)
Owner 23.12: «Улучшим дизайн os, организуем все» → «Го все» on the pack of six. Kitchen not touched. Nothing new is sent to peetripizza.ee. Nothing deleted: old blocks stay behind `$org67 === false` or are hidden by CSS.
- (1) Täna: a pizzeria row is name + status dot, the problem («Printer ei vasta»), money. Medal 1-2-3 and the 7-day bars hidden (medals stay in Aruanne). The brand logo shows only for Pappa (here, in Pitseeriad and the Aruanne ranking).
- (2) Tervis inside Pitseeriad: an opened row starts with Tahvel · Printer · Peetri sait (· Wolt, kitchen errors) in words, same as the Tervis page. Sub-tabs Pitseeriad · Tooted · Tainas; `?v=tervis` still opens (lit as Pitseeriad). Server lines (free space, program files, data folder) are in Seaded → Andmed.
- (3) Names: the first Seaded sub-tab is «Üldine» (was «Seaded» inside Seaded). «Lülitid kõrvuti» and «Muudatused» moved from under the Pitseeriad list to their own Seaded section «Lülitid» (same ids `#lulitid`, `#muudatused`).
- (4) One look: folds white like the other cards, Tervis cards without the coloured stripe, Kaebused filters as the same segmented control as the sub-tabs, Frantsiis «Valmis 6.01?» chips quiet (✓ green text, ✗ plain).
- (5) Numbers without repeats: the Täna forecast «~N õhtuks» once (title), no «0» over the dot before the first order. Aruanne on the phone: Tellimusi / Pitsasid side by side (was a hole), a taller copy of the day chart.
- (6) Kaebused with nothing yet = one line «Kaebusi pole» (no «0 lahti», no row of empty filters). «Lisa 3 näidiskaebust» and «Lisa näidised» (Frantsiis) are together in Seaded → Andmed → Näidised (same actions); the old buttons are hidden.
- Files: new `auth/os-tidy-v19740.php`, `assets/os-tidy-v19740.css` (last OS line in `omanik.php`); small edits in `omanik.php`, `auth/os-org-v19670.php`, `auth/os-kaebused-v19530.php`, `auth/os-v1896.php`, `auth/owner-v1861.php` (`pp1861_days_svg` height/class), `auth/os-seaded-v19190.php` (icon). Tests: new `tests/api/v19740.py`; v19100, v19390, v19440, v19530, v19570, v19730 follow the new places.

## 19.73.0 — 2026-12-22 (Дизайн: один шрифт, готовая карточка как все, без пустого, цифры OS)
Owner 22.12: «А по дизайну что предложишь» → «1, 2, 4, 5» from the pack of six (3 chip colours and 6 KASTMED/JOOGID labels not taken). Main-screen layout and the green/blue/yellow frames unchanged. Nothing new is sent to peetripizza.ee.
- (1) The ready copy in «Valmis · ootab» (`#pp1711-pickup`) looks like the cards in work: same padding and corners, sum small and grey (was 30 px) on the left next to «Üle antud», MAKSTUD like KAART, button 60 px like «Valmis».
- (2) One font on the kitchen: Inter (`assets/os-v1900/inter-latin*.woff2`, the file Robinsoni OS already uses). Before, Manrope / DM Sans / Inter / system-ui were asked for and none is installed on the Android tablet or Windows, so parts were Roboto and parts Arial/Segoe. Text on the order screen from one scale 12 · 15 · 17 · 19 · 22 · 28 · 36 px (was ~20 sizes). Phone keeps its compact timer and «Alusta».
- (4) Empty «Valmis · üle antud» (nothing handed over, no older days) is one line instead of a card with «0 tellimust · 0,00 €». Phone: no «Uued tellimused 1» heading under the tabs «Uued 1 / Valmistamisel 1».
- (5) Robinsoni OS: Aruanne tiles Käive / Tellimusi / Pitsasid one look (Käive was dark with its % in dark green on dark green; the small wave goes, the day chart is below). Täna: «€ täna» not repeated in the header. The «now» number on the Täna chart goes left of the dot when the dot is at the top (it sat on the dot).
- Files: `assets/design-v19730.css` (last in `dashboard.php`), `assets/os-design-v19730.css` (owner, own line in `omanik.php`), `auth/os-v1896.php`. Tests: browser `v19.73`, new `tests/api/v19730.py`.

## 19.72.0 — 2026-12-22 (Шесть исправлений после полной проверки кода)
Owner 22.12: «Проверь весь сайт на ошибки и код весь проверь» → «Чинить все шесть». No change in how the screens look.
- (1) Retseptid and «remove examples» in Robinsoni OS: a random id of digits only became an int key and stopped the page (TypeError). ~2% per recipe.
- (2) `api/kitchen-status.php` and `api/pickup.php` sent the whole history (up to 3000 / 2500 orders) to the tablet every 5 s. Now: changed in the last 3 days, or still in the site's order list (`live-index`). The files keep everything (`pp19720_recent()` in `api/tracking-store.php`). No live-index = everything, as before.
- (3) Boonused: half slices (a small pizza = 0.5) are no longer cut to 0 in the receipt list, the day line, the day summary and OS → Aruanne → Boonused.
- (4) The bonus ledger stopped every bonus at 5000 operations. Entries older than 180 days go; near the limit also finished ones older than 30 days.
- (5) SMS (switch still OFF): «kinnitatud» only after peetripizza.ee accepted the order; «valmis» as before. The customer status page no longer fails when the status file is over 600 KB.
- (6) `official-action-*.lock` files older than 2 days are removed by the daily clean-up; `tools/diag.php` reads the encrypted sessions of 19.71.
- Tests: new `tests/api/v19720.py`.

## 19.71.0 — 2026-12-20 (Безопасность: шифрование, лимит перебора, выход везде, срок хранения)
Owner 19.12: «Пройдись по безопасности … Там все данные клиентов», after the audit 20.12 «Го все» on the pack of 6. New `auth/security-v19710.php` (required from `auth/bootstrap.php`) + `assets/os-security-v19710.css`. Nothing new is sent to peetripizza.ee.
- (1) Vault: AES-256-GCM, key file `peetri_vault.key` outside the web folder (fallback `private_data/vault-v19710.key` only if the hosting allows nothing above the site). Encrypted at rest: PHP session files (they hold the Peetri site token of each kitchen; own `SessionHandler`, old plain files still read), the kept site login of OS feed (`os-feed/<id>.json` `t`), the Messente password `sms_pass`. Values start with `pv1:`.
- (2) Login limit per account, not only per IP: 20 wrong passwords in an hour on one pizzeria (`p<id>`) or on Robinsoni OS (`os`) → 429 for an hour; a right password clears it. `private_data/login-limit-v19710.json`.
- (3) Robinsoni OS → Seaded → Seadmed: «Sisselogimised» (last 15 OS logins: who, when, browser, IP without the last part, no password; `os-logins-v19710.jsonl`, 1000 lines) and «Logi kõik seadmed välja» (every other OS session, Juhataja and remembered phone ends; this device stays).
- (4) Pitseeriad → Tahvel: «Logi tahvlid välja (N)» for a lost/stolen tablet: remembered tablets of that pizzeria forget the password, their sessions end, the kept site login is deleted. «Jäta see seade meelde» 90 → 30 days.
- (5) Juhataja: an empty pizzeria list means none (was: all, also in Bränd/Frantsiis/Valmidus); adding one needs at least one pizzeria (one pizzeria total = that one) and a password of 10+ characters.
- (6) Daily clean-up (on an owner OS visit): remember/os-feed files unused 30 days, sessions past their max age, `*.tmp` older than a day, `~/peetri-backups/patch-*` older than 60 days. Kaebused: closed ones 365 → 180 days, photos deleted when closed. Seaded → Andmed: what we keep, where, how, how long, where the key is, last clean-up.
- Tests: new `tests/api/v19710.py` (+ `tests/api/vault-worker.php`); v1846, v1901, v19290 read encrypted values.

## 19.70.0 — 2026-12-20 (Карточки: пакет из шести)
Owner 20.12: «Делаем все но 4 оставь пока полным текстом чтобы люди пока понимали» (cards pack of six from 19.12).
- 1: the action row («sum · print · Alusta/Valmis», sticky since 19.56) sticks to the screen bottom only on a card taller than the screen (`pp19680-tall`). A half-visible short card no longer lays its button over its own pizzas.
- 2: the sum is quieter (20 px, grey); KAART / MAKSTUD chips grey; with SULARAHA the sum stays dark and bigger (24 px), chip bright yellow.
- 3: «Half and half» → «Pooleks» on the card and the ticket; each half is «½ · name · + X · − X» with the green / red chips.
- 4: full text stays («Suur täistera», GLUTEENIVABA, JUUSTUÄÄR); the size chip is 88 px instead of 76 so the labels are readable (12–14 px).
- 5: no orange mark on the left of a changed pizza.
- 6: a real allergy in the customer note (allerg…, pähkl…, laktoos…, орех…) puts a solid red strip «⚠ ALLERGIA · PÄHKLID» on top of the card; on the ticket the ALLERGIA line is then black with white text. «ilma sibul» or gluten-free alone do not raise it (17.17 red marks stay).
- Owner 20.12 «Rull тоже есть маленький и большой»: `pp1876Food` (app-core-v141.js) takes the roll / pocket / pasta size also from the site's «(small)» / «(large)» / «(medium)» → chip RULL with VÄIKE / SUUR / KESKMINE under it; the name no longer keeps «()». Same on the ticket and in Valmis · üle antud.
- New `assets/cards-v19680.css/.js` (file names from the first number of this PR; 19.68/19.69 went to other PRs), linked last. `print-v169.js`: Pooleks, `allergy hard`. Display only; no requests, nothing goes to peetripizza.ee.

## 19.69.0 — 2026-12-20 (Звуки на кухне спокойнее)
Owner 19.12: «добавим звуки, коллеги сказали раздражает» → пакет из 6 → 20.12 «Го все». Only sounds change; LIVE, cards, print untouched.
- (1) New default tone «Pehme»: two soft mallet notes (G5–C6), once, under a second. New storage key `pp-sound-tone-v19680`, so every kitchen starts on it.
- (2) No squashing compressor (−26 dB ×12 + gain 1.9 made every tone shrill and equally loud); a limiter above −3 dBFS only, so the volume slider is honest. Both audio contexts (`ctx`, `reliableCtx`) use `makeBus()`.
- (3) Repeats calmer: «Korda heli» (off by default) rings 1 min and then every 2 min after the arrival, at 70 % then 50 % (was every 30 s at full); the arrival no longer rings twice. Ettetellimus «Alusta» rings at once, after 1 min, then every 2 min, quieter (was every 30 s, no switch).
- (4) One sound per event: new order = tone; Alusta = one note (`play('alusta')`); dough reminder = three notes down (`play('dough')`, was 8 beeps at 2400 Hz); connection lost = two soft notes down; «kiire» (off by default) = soft four notes. No square waves except the optional «Vali». The late-order beep in ops-v179 is off (owner 11.12: lateness removed everywhere — it still rang 8 sharp beeps once per late order).
- (5) Quiet click (`play('tap')`) on Võta vastu / Valmis / Üle antud / Alusta — `assets/sound-v19680.js`, window capture, switch «Klõps nupu vajutamisel» in Seaded → Heli (on by default, key `pp19680-tap`).
- (6) Seaded → Heli: three tones Pehme / Tavaline / Vali instead of seven; «Korda heli» text says 1 and 2 min. Old tone ids stay valid in code.
- `PPSound.play(kind, level)` — optional level 0–1. Bundles: sound-v141 → app-a, features-v145 + ops-v179 → app-b (same text, bundle-drift PASS).
## 19.68.0 — 2026-12-20 (Kodulehel KINNI на месте, кухня легче для планшета)
Owner 20.12 (photo from Kolde): «Kodulehel kinni вообще не на месте и не красивая, почему все стало медленное».
- «Kodulehel KINNI» (site-v1884.js `place()`): was absolutely positioned to the left of «−» — since Boonused/Statistika moved into the header (19.26) it lay over them. Now it is a normal item of the header row right before the dot and the clock; white pill, red text, red mark (`assets/chip-v19680.css`, also fine on the red Pappa header). Phones keep the thin bar under the header. Opens the Ooteaeg window as before.
- Speed: the time bar under each card (`.pp1745-bar`, ops-v1745) had `transition: width 4s linear` and is moved every few seconds, so it never stopped animating and the tablet re-laid out the page every frame. Transition off (same for `.prep-progress`). Measured on the demo screen with a 4× slower CPU (tablet-like), 20 s idle: layout 0.61 s → 0.01 s, busy time 4.7 s → 1.4–2.5 s. Versions 19.50–19.67 measured the same way are all alike (no new slowdown from a recent PR); the bar has been there since 17.45.
- Test v19.68.
## 19.67.0 — 2026-12-20 (Robinsoni OS в порядке: меню из пяти)
Owner 20.12: «Организуем админку», «чтоб не стыдно было» → пакет из 6 → «Все». New layer `auth/os-org-v19670.php` + `assets/os-org-v19670.css` (last stylesheet); the old blocks stay in `omanik.php` behind `$org67`.
- (1) Menu of five: Täna · Aruanne · Pitseeriad · Kaebused · Seaded (a Juhataja: Frantsiis instead of Seaded). Tooted, Tainas and Tervis are sub-tabs of Pitseeriad, Frantsiis (Bränd, Retseptid, Menüü …) a sub-tab of Seaded. The phone row Tainas · Kaebused · Frantsiis and «Veel» are gone from the menu; every old link (`?v=tooted`, `?v=tervis`, `?v=veel`, `?v=brand` …) still opens and lights its group. New class names (`t67-*`), so the old «hide on the phone» rules do not touch the menu. Phone header 64 px (`--hd59`).
- (2) Täna: money and pizzerias first, Meelespea under them. The «Veel» folds moved: «Pitseeriad kõrvuti» → Aruanne (Pitseeriad ranking), «Kuller ootab» → Aruanne → Veel aruandeid, «Köögile» → Seaded, «Lahtiolekuajad» → Pitseeriad.
- (3) Aruanne: «See nädal ja eelmine» (a second, calendar-week comparison with other numbers) is not on Aruanne any more (stays on the pizzeria page); one line «▲▼ võrreldes eelmise 7 päevaga» next to the periods; the chart legend shows only names.
- (4) Pitseeriad: Tahvel · Printer · Sait dots in every pizzeria row (same words as Tervis, on hover/screen reader), opening hours fold under the list.
- (5) Computer ≥ 1100 px: Tooted and Tainas panels side by side, Tervis cards in a grid, Tootegrupid one full bar per group; no second «Kaebused» / «Tervis» title under the header.
- (6) axe WCAG 2 AA: 0 violations on 9 views × 390 / 768 / 1440 (green ▲ numbers and links #16703f, grey notes #56655c, amber #875610, «Töötab» dot `role="img"`); all menu and sub-tab taps ≥ 44 px.
- Tests: v1847, v19120, v19250, v19280, v19420, v19440, v19500, v19530, v19570, v19590 follow the new menu; browser test v19.67.
## 19.66.0 — 2026-12-20 (Карточки: «+» перед «−», без строки Wolt, замена сыра/соуса компактно)
Owner 20.12: «Сначала показываем + потом -»; по фото планшета: «вольт там лишний, выровняй все, надо что-то с заменой сыра и соуса придумать, выделить компактно».
- Cards (new, in work, Valmis copies): the chip row is swap → «+ X» → «− X». Flex `order` only; DOM, texts and classes unchanged. New `assets/cards-v19660.css`, linked last in dashboard.php.
- Cheese/sauce swap: no wide line of its own any more. `card-v1870.js` / `card-v1834.js` leave the chip in the topping row (box gets `pp19660-swap`), short labels «⇄ JUUST MOZZARELLA», «⇄ KASTE BBQ» (trailing «kaste» dropped), «+ KASTE X2» for extra sauce; one solid yellow chip as tall as the + / − chips.
- «Wolt · kuller HH:MM · kliendil HH:MM» line on courier cards is hidden (CSS); `wolt-v1874.js` stays.
- Footer: the sum and the pay chip start on one left edge (SULARAHA no longer pushes the sum right).
- Valmis · üle antud cards (`valmis-v1868.js`): chips sorted + , − , other. Kitchen ticket (`print-v169.js`): «+» lines print before «−» lines.

## 19.65.0 — 2026-12-19 (Стабильность: замок на данные, журналы, тесты, CSS админки)
Owner 19.12: «Сделай 10 новых пунктов что сделать еще проверяй как супер проф» → «Го» (all ten; the code part is here).
- private_data: `pp_start()` writes `private_data/.htaccess` (Require all denied, Apache 2.2 + 2.4) once if it is missing, so the folder stays closed even without mod_rewrite. The root `.htaccess` deny list now also covers `.jsonl`.
- Journals: `socket-events-v1768.jsonl`, `official-gateway-v1768.jsonl`, `official-status-audit-v1768.jsonl` and `official-readonly-v1768.jsonl` grew forever. New `pp_log_append()` in `auth/bootstrap.php`: one append as before, and when the file passes 512 KB only the newest 2000 lines stay. Same fields, no order or customer data.
- Kitchen menu: the false line «Demokeskkond / Offline — ei muuda päris tellimusi» under the brand is gone (statuses do reach the site). Nothing else in the kitchen changed.
- Robinsoni OS: the 21 always-on stylesheets (6 `owner-v18xx` + 15 `os-v18xx/19xx`) are glued byte for byte, same order, into `assets/os-base-a-v19650.css` and `os-base-b-v19650.css` (`tools/os-css-bundle.py`): 2 requests instead of 21, the look does not change (screenshots of 10 views at 390 and 1440 px compared). Source files stay; view-specific layers still load on their own.
- GitHub: release-check runs every API suite (job `api-all`), checks the OS CSS bundles, and job `pr-guard` goes red when app code lands on main without a pull request.
- Tests: v1901 and v19440 no longer fail just after midnight (Tallinn), `tests/api/setup.sh` waits until the old test servers are gone and the new ones answer (random v19250/v19280 fails in the full run), v19360/v19510/v19100/v19130/v19370 follow the current page, v19590 is in `run-all.sh`; the browser run closes the contexts of failed tests and restarts a crashed Chromium.

## 19.64.0 — 2026-12-19 (Точка вместо OFFLINE | LIVE)
Owner 19.12: «На кухне оффлайн и онлайн кнопку уберем. Можно просто точку зеленую красную», «Включение и выключение пока оставь в настройках».
- Header: the OFFLINE | LIVE switch is hidden; next to the clock there is one dot: green = LIVE is connected, red = no connection (OFFLINE examples, LIVE error, LIVE silent 3 min, no internet). Same on the phone. No animation. The always-green dot before the point name is gone so there is only one.
- Seaded → Köök: new row «Päris tellimused (LIVE)» with a switch (same toggle as «Ekraan ei kustu»). It clicks the same hidden buttons → the same native read-only LIVE handler. The menu item «DEMO/LIVE · vaheta» stays.
- `#pp172-mode` stays in the DOM: ops-v1716/1722/1741/1749/1750 read its state and click its buttons. New `assets/dot-v19640.css/.js`, linked last in dashboard.php. No requests of its own; nothing new goes to peetripizza.ee.

## 19.63.0 — 2026-12-19 (Boonused: пицца из 10 кусков)
Owner 19.12 sent the customer's own bonus page of peetripizza.ee («Minu kogutud boonused») from the iPhone: «Бонусы сделай такие».
- Boonused QR, customer card: the 10-box row is now a pizza of 10 slices (SVG): the slices the customer has show the pizza photo (`assets/bonus-pizza-v19620.webp`), the missing ones are plain Peetri green (Pappa red), dashed white cuts; 10 and more = the whole pizza. Under it «Kogutud boonuslõike ×N» in big and «Veel N lõiku tasuta pitsani» / «N tasuta pitsat valmis».
- Half slices: the site counts a small pizza / pasta as 0,5. `api/bonus-v1843.php` cut the balance to a whole number; now 2,5 stays 2,5 (free pizzas = floor(balance / 10), the spend check is unchanged).
- «Kuidas lõike saab» card when no customer is open: Väike pitsa, Fitlap, pasta ×0,5 · Suur ×1 · Pere/peopitsa ×2 · 10 lõiku = tasuta suur õhuke pitsa · kallim pitsa: hinnavahe maksab klient · aeguvad 90 päevaga (the rules of the site's page). Hidden while a customer is open.
- Not shown, because the site's kitchen bonus API gives only the name and the balance: «Järgmine aegumine» and the customer's history.
- `assets/bonus-pizza-v19620.css` (after bonus-v1961.css), `assets/boonused-v1843.js` edited. Scanning, adding/using slices and the two-tap confirm work as before. No animation. Nothing new goes to peetripizza.ee.

## 19.62.0 — 2026-12-19 (Ettetellimus раскрыт, без лишней полосы на карточках)
Owner 19.12, two photos from the Kolde tablet: «Ettetelimus сделай раскрытым! И что это на карточках за полосы лишние?»
- Pre-orders (ETTETELLIMUS) are no longer folded into one line in «Uued»: pizzas, Alusta time and buttons are visible at once (assets/ops-v1745.js fold off, same line in app-b-v1767.js). Pre-orders for another day are open too (card-v1870.js: open by default, a tap on the card top still folds it).
- The grey (KAASA) / blue (KULLERIGA) 8 px stripe from 19.30 sat inside the green/blue status frame and looked like a second, blurred edge on every card. Off (new assets/cards-v19620.css). KAASA / KULLERIGA chip and the frame colour stay.
- Screen only: LIVE, buttons, printing and the site are untouched.

## 19.61.0 — 2026-12-19 (Taigna tellimine и Boonused в стиле главной)
Owner 19.12 picked item 2 of the design six: «Taigna tellimine и Boonused в едином стиле: те же карточки, отступы и кнопки от 48 px, что и на главной кухни».
- Taigna tellimine (`assets/dough-v1961.css`, linked last in dough.php): no «card in a card» — the product tiles are cards like the order cards (white, radius 22, soft shadow) straight on the page grey; «Tooted» title like «Uued tellimused»; +1/+5 like «Valmis» (#18704a, radius 12), −5/−1 like the print button (white, thin border); all 64 px; Salvesta 70 px green on a grey sticky bar (no white strip); «Saada Peetri Pizzale» and history as cards, their buttons 64 / 56 px; notices readable 16 px.
- Boonused (`assets/bonus-v1961.css`, linked last in dashboard.php; also clears the grey box around the dough frame): the outer white panel is gone, the customer is a card with the green edge like «Uued»; Skanni kliendi QR / Lisa N lõiku like «Valmis» (70 px), QR pildilt / ✕ / −/+ like the print button (64 px); «+ Lisa lõigud / Kasuta pitsasid» like the Uued / Valmistamisel switch (green = chosen, 64 px); password row 64 px.
- Only looks. Amounts, saving, 15:05, Mon/Wed/Fri, sending to Peetri, scanning, the two-tap confirm and the bonus password work as before; hidden rows stay hidden. No animation. Nothing goes to peetripizza.ee.

## 19.60.0 — 2026-12-19 (Чеки понятнее и профессиональнее)
Owner 19.12 sent a photo of both tickets from the Kolde POS-58: «Сделаем чеки понятнее и красивее профессиональнее» → six → «Покажи».
- (1) KULLERIGA / KAASA / KOHAPEAL + «Valmis 12:03» in a thick black frame instead of a black fill (the fill printed as grey stripes on the thermal printer).
- (2) Darker print: the whole ticket is bold (normal Arial printed pale), the phone and the number prefix too.
- (3) Header «Kolde  Tellitud 11:36» instead of «KOLDE 11:36»; the logo a bit bigger.
- (4) Total «2 pitsat · 2 kastet · 2 jooki» (RULL/TASKU/PASTA and the rest stay «muu/muud») instead of «Kokku: 2 pitsat · 4 muud»; lines between products solid like the rest, only the tear-off stays dashed.
- (5) Tear-off for the box: big name, then «KULLER / KAASA / KOHAPEAL · 261219-14».
- (6) Päeva kokkuvõte: no «Valmimine = …», «Ainult meie köögirakenduse andmed», «* * *»; a day with no orders is one line «Täna tellimusi pole» (Boonused still shown when there are any); numbers bigger, text bold.
- Only assets/print-v169.js html() and assets/day-summary-v18470.js html() changed; printing paths, agent and queue are untouched. Nothing goes to peetripizza.ee.

## 19.59.0 — 2026-12-19 (Robinsoni OS: шапка в одну строку + Tainas, Frantsiis, Kaebused в меню)
Owner 19.12 «Сделай шапку солиднее и функциональнее» → six → «Го все»; then «франшизы текст огромный» and «Tainas, frantsiis и kaebused надо в меню, а то далеко и не найти».
- (1) Header in one line: the open page's name (Täna, Aruanne, Frantsiis…) instead of «Robinsoni OS» + date; on the phone it stays on top while scrolling (things that stuck to the top now stick under it; Pitseeriad / Seaded jump under it).
- (2) «Lukusta» / «Logi välja» is a 44 px lock icon (same form, same logout).
- (3) «● 2/2 töötab · 10:11» instead of «Online · 10:11:23»: pizzerias working by the Täna rule, amber dot when not all; the time hides on phones under 400 px. Live refresh (os-live-v1894.js) keeps it, € and the bell up to date.
- (4) Bell with a number: Kaebused waiting + Meelespea notes; opens Kaebused (or Meelespea). Hidden at 0. No animation.
- (5) «900 € täna» on every page, opens Täna.
- (6) Frantsiis hub: logo + «Standardid, retseptid, koolitus ja lepingud.» (no eyebrow, two paragraphs, three pills).
- Menu: phone — a row of three under the header (Tainas · Kaebused with count · Frantsiis); computer — their tabs back in the top menu (icons hidden 721–960 px so it fits). «Veel» keeps the rest; their pages light their own tab.
- New `auth/os-head-v19590.php`, `assets/os-head-v19590.css`; small edits in omanik.php, os-franchise-v19280.php, os-live-v1894.js, os-kohad-v19390.js, os-v19190.js. Kuu aruanne (A4) keeps the old header. Nothing goes to peetripizza.ee.

## 19.58.0 — 2026-12-19 (Robinsoni OS → Tooted: «Täna otsas» вместо простыни)
Owner 19.12 «надо что-то сделать с товарами» (Tooted said «Klient ei saa praegu tellida» with 60–155 products per pizzeria: everything peetripizza.ee keeps off for it, also what it never sells and ids without a name) → six → «Го все».
1. «Täna otsas» shows only what ran out lately: off on the site for less than 7 days + what the kitchen marked Otsas in the last 7 days. Since when an id is off is remembered in `private_data/site-missing-since-v19580.json` (ids and times only); what was already off when we first looked counts as old, never «today».
2. «Ei müü» and products without a name are not counted.
3. One line on top: «✓ Kodulehel saab kõike tellida» or «N toodet otsas · M pitseeriat» (opens on tap). The pizzeria page uses the same rule.
4. «Võta kodulehelt»: what is off on the site for 7+ days (with a name) becomes «Ei müü» for that pizzeria (Tooted for all, the pizzeria editor for one). Only our file changes; nothing is sent to peetripizza.ee from the OS. (If the pizzeria's «Otsas kodulehele» switch is on, the tablet keeps «Ei müü» products off on the site, as since 19.38.) The button shows up once something has been watched off for 7 days.
5. Page order: Täna otsas → Mida müüdi → Tootegrupid. «Mida pitseeria müüb» moved to Pitseeriad → pizzeria → Seaded («Mida müüb · Muuda →»); the editor goes back there.
6. «Mida müüdi» in one even column with Pitsad / Joogid / Muu; Tootegrupid without the euro line.
New: `auth/os-tooted-v19580.php`, `assets/os-tooted-v19580.css`. Test `tests/api/v19580.py`; v19130/v19340/v19360/v19430 follow the move.

## 19.57.1 — 2026-12-19 (Robinsoni OS → Pitseeriad: «Seaded» видно, что это кнопка)
Owner 19.12 phone screenshot after 19.57: «Seaded практически не видно» — the «Seaded · 7 / 9 lülitit sees» row looked like an empty card, no sign that it opens.
- Seaded row: dark title, green count chip, chevron on the right (turns when open); the whole row taps (52 px).
- «Seadmed» and «Saada seadistuse QR» get the same chevron and a full-width 48 px row.
- The open pizzeria's sticky name has a soft shadow at its edge, so text sliding under it (e.g. «OOTEAEG») does not look cut.
- Only `assets/os-million-v19570.css` (+ `?v=19.57.1` in omanik.php). Switches and what they send unchanged.

## 19.57.0 — 2026-12-18 (Robinsoni OS + Halduskeskus: ровно, кликабельно, на миллион)
Owner 18.12 «И теперь также в админке пробежимся» → audit (phone 390, tablet 1067, PC 1440; axe WCAG AA: 0 errors; every tap and text measured) → six → «Го все».
The OS menu is not touched (19.54 does it). Nothing new goes to peetripizza.ee. New: `assets/os-million-v19570.css` + `.js` (owner pages, loaded last), `assets/admin-million-v19570.css` (Halduskeskus).
- 1 Taps 44 px+: periods (Täna/Nädal/Kuu, 7/30 päeva), every fold (summary), Ooteaeg 15–60, Lahtiolekuaeg select, Frantsiis checklist, Bränd PNG, «← Täna», «‹ Seaded»; text links («Kõik tooted →», «Lepingud →», pizzeria names) get a taller hit area without moving. Phone menu labels 12 px (were 10.5), ▲▼ and table heads 12.5 px.
- 2 Täna: pizzeria rows even — the 7-day bars stand next to the money, no hole in the middle on the tablet/PC; Meelespea field styled like the others; the chart says «Tellimused päeva jooksul».
- 3 Aruanne shorter: on top KPI tiles, Käive päevade kaupa (+ colour legend: which colour is which pizzeria), See nädal ja eelmine, Päevade tabel (now closed), Lae alla, Pitseeriad, Populaarsemad pitsad; everything else under one «Veel aruandeid». Inside it a report that only says «nothing here» is hidden; Tõhusus is not shown when it would be only dashes. A link to a report inside the fold opens it.
- 4 Pitseeriad on the phone: «Lülitid kõrvuti» is one card per pizzeria (label left, «sees/väljas» right) instead of a 700 px table; «Tervis» is a button.
- 5 Calm: no slide-in of the page on every tab and no drawing of the charts (on the phone the page was 28 px wider than the screen for a moment).
- 6 Halduskeskus: the three tiles in one row (no hole), no intro sentence, «Kodulehel otsas» label only when something is out, empty «Omanikult» = «Teateid pole.».
- Tests: `tests/api/v19570.py` (17), `tests/browser/run-tests.js` (Halduskeskus row / phone width).
## 19.56.0 — 2026-12-18 (кухня ровно, кликабельно, «на миллион»)
Owner 18.12 «Проверь кухню всеми плагинами. Сделай все ровно, кликабельно и на миллион, возьми лучшее от Bolt, Wolt, Dodo, Domino's» → audit of 19.52 (Kolde tablet at 70 %, phone, computer, every menu page) → pack of six → «Го все». New files loaded last: assets/million-v1956.css/.js (kitchen), assets/dough-v1956.css (Taigna tellimine). Header and the card as a whole are left to the parallel pack (19.54).
- 1 Finger-sized: at Ekraani suurus 70 % a 40 px button was ~28 px on the glass. `--pp-tap` (from data-pp1897-zoom, touch only) gives ~46 px on the glass: phone and print on the card, Alusta/Valmis/Üle antud, «Ava seaded»/«Hiljem», side menu, Seaded tabs/steppers/segments, Statistika and Tooted tabs, Tooted tiles.
- 2 Even edges: Taigna tellimine — name on top and -5 -1 N +1 +5 below across the tile on every width (a long name pushed +5 out of the tile), buttons 60 px; Seaded — the tab panel is as wide as the blocks above (was 30 px short); phone — «Seadista see töökoht» buttons side by side under the text.
- 3 The action row «sum · print · Valmis» sticks to the bottom of the screen while a long card is on screen (card overflow hidden → clip, so sticky works and round corners stay).
- 4 Tap a pizza line in Valmistamisel: grey, struck through, ✓, card shows «✓ 2/5 valmis»; tap again to undo. Only this device (localStorage pp1956-made, 24 h), nothing to the site or server, Valmis unchanged; survives LIVE redraws.
- 5 Tooted: every selling tile has «✓ MÜÜB» (an Otsas tile already had the red OTSAS chip), names 16 px.
- 6 Readable: KAART/MAKSTUD 12.5 px, KASTMED/JOOGID 12 px, SUUR 10.5 px, GLUTEENIVABA (was 8 px) as «GLUTEENI- / VABA» at 10.5 px.
- No blinking, no animation, main layout (new left, in work right) unchanged. LIVE, timers, printing, dough saving and sending untouched.
## 19.55.0 — 2026-12-18 (Robinsoni OS: «Kaebused» — жалобы из Gmail, ответ в тот же тред, код-компенсация, отчёт)
Owner 18.12 list p.12–16 + 22 → plan → «Жалобы и демо» → «Все шесть, с AI». Kitchen untouched. Nothing is sent to peetripizza.ee.
- 1 New tab «Kaebused» (`?v=kaebused`, on the phone in «Veel»; one quiet line on Täna when complaints wait): Uus / Töös / Vastatud / Suletud,
  due = 3 working days (Estonian holidays incl. Good Friday, 24.–26.12), overdue in amber, open ones sorted by due time.
- 2 Gmail → ticket: OAuth «Ühenda Gmail» (scope gmail.modify; the callback works without the SameSite=Strict cookie, one-time state on the server),
  inbox read at most once a minute when Kaebused is open, by cron (`php tools/kaebused.php -q`) or at once by Pub/Sub push (`api/gmail-push-v19530.php?t=…`, watch renewed every 6 days).
  Photos (jpg/png/webp/gif, ≤ 6, ≤ 8 MB) saved in `private_data/kaebused-v19530/`; a reply in the same Gmail thread joins the ticket and opens it again.
- 3 Order number in the letter (241218-15 or «tellimus 15») → order and pizzeria from our analytics (35 days); else the pizzeria named in the text.
  Category: Claude (`claude-opus-5-5`, structured JSON, effort low) suggests category, language, short summary, order, pizzeria — only with a key and the
  «AI» switch; the letter text goes without e-mail address or name. A person confirms («· AI» in the list).
- 4 Reply from the OS into the same Gmail thread (In-Reply-To / References), templates ET / EN / RU (editable), behind the switch
  «Vasta kliendile päriselt» (OFF by default → «mustand, ei saadetud»).
- 5 «Tasuta pitsa» / «Soodustus»: one tap takes the next code from the owner's list (Seaded → Koodid) and puts it into the apology.
  Bonus slices are not possible here: the bonus API needs the customer's QR id and a till receipt.
- 6 A Juhataja sees, sorts and answers the complaints of his own pizzerias (not settings); the owner sees all. Aruanne → «Kaebused»: per pizzeria,
  per 100 orders, categories, answered later than 3 working days. «Lisa 3 näidiskaebust» for showing (never sent, not in Aruanne).
- Privacy: customer data only in `private_data/kaebused-v19530*`, closed tickets deleted after 365 days, not in journals. Secrets in `peetri_kaebused_auth.json` outside the site folder.
- New: `auth/os-kaebused-v19530.php`, `assets/os-kaebused-v19530.css`, `api/gmail-push-v19530.php`, `tools/kaebused.php`. Tests: `tests/api/v19530.py` (68)
  with a local Google/Claude mock (`tests/api/kaebused-mock-v19530.php`, :8096), browser «v19.53». Not checked with a real Gmail box or a real Claude key.
- Version 19.55.0 (was 19.53.0 in PR #208): merged after 19.54.0, the tool version-guard wants a version above main. Asset ?v=19.53.0 strings kept (new files).

## 19.54.0 — 2026-12-18 (проверка 19.52 + пакет из шести: короткое меню OS, шапка узких телефонов, карточка без повтора, защита версий)
Owner 18.12 «Проверь самую новую версию» → проверка 19.49/19.52 и пакет из шести → «Все».
- 1 tests/api/v1865.py: QR «Seadistus» ищется на os/?v=kohad (с 19.7 он там), а не на ?v=pitseeriad. Был единственный падающий API-тест.
- 2 tools/version-guard.py + job «version-guard» в .github/workflows/peetri-release-check.yml: PR или push в main, который меняет файлы app/ (кроме *.md, tools/release-manifest.php, private_data/), падает, если <meta name="peetri-release"> не выше main. Ловит двойные версии (19.32.0 и 19.36.0 выходили дважды, #204/#205 оба были 19.48.0) и правки без версии (19.46 привёз только dashboard.php, установка встала на 19.47). Правило в AGENTS.md/CLAUDE.md: Codex тоже только через PR.
- 3 Robinsoni OS на компьютере: то же короткое меню, что на телефоне — Täna · Aruanne · Tooted · Pitseeriad · Seaded + Veel (Tainas, Frantsiis, Kuu aruanne, Tervis, Video; Kaebused из #208 тоже там). Только CSS (assets/os-tabs-v19540.css), все ?v= адреса работают. Страницы из Veel подсвечивают «Veel».
- 4 Кухня, телефоны 360–420 px: звезда Boonused стояла на «−» Ooteaeg (на 360 px наезд 21 px). −/+ уже на 10 px, кнопка OFFLINE/LIVE плотнее (assets/head-v19540.css). Планшет и компьютер без изменений.
- 5 Карточка: сводка «1 Pere Õ · 1 Gluteenivaba · 1 RULL» над тремя строками по 1× повторяла список — теперь скрыта и там. С 2×/3× строкой или от 4 штук сводка остаётся (assets/ui-v1830.js, правило 19.27 «от 3 пицц» не тронуто для таких заказов).
- 6 Чек-лист вечера проверки выключателей сайта на тестовом заказе — Claude Doc, не в коде. Ни один выключатель не включён.
- Версия 19.54.0: 19.53.0 занят #208 (Kaebused). Печать, LIVE, Valmis/Üle antud, тесто не тронуты.

## 19.52.0 — 2026-12-18 (кухня: чек проще — Märkus наверху, KASTMED / JOOGID, «Kokku», корешок)
Owner 18.12 «Давай упростим и улучшим чеки» → 12 ideas (two packs), pictures 58 / 80 mm → «Go все». Only the ticket (assets/print-v169.js html(): Chrome, print hub and the Windows agent all use it).
- 1 MÄRKUS is printed right under the KULLERIGA / Valmis bar, before the products (was at the very end).
- 2 The same sauce / drink is one line: a dip added to a pizza and the same dip as its own product → «3× Küüslaugukaste».
- 3 Shorter head: no date (order time stays), no «TELLIMUS» divider, logo a little smaller.
- 4 The phone number is printed only on KULLERIGA tickets (not KAASA / KOHAPEAL).
- 5 VAHETUS is a «⇄» square like − / +: «⇄ kaste: bbq».
- 6 «Kokku: 5 pitsat · 6 muud» at the bottom (RULL / TASKU / PASTA count as «muud»).
- 7 No «SUUR · PANNI» line under a pizza (the SP chip says it); RULL / TASKU / PASTA keep their size. The box chip («2 KARPI») moved next to the name.
- 8 The same product sent as two rows prints once: «2× Margherita».
- 9 KULLERIGA / KAASA / KOHAPEAL is a black bar over the full width, with the Valmis (or ETTETELLIMUS) time on its right.
- 10 Under the pizzas: KASTMED, JOOGID, then LISAKS for anything else, like the card on screen.
- 11 Tear-off at the bottom: dashed line, then name · number, for the box.
- 12 «Half and half» prints as «Pool ja pool».
- Kitchen screen, cards, LIVE, statuses, print queue / agent, dough untouched. Nothing new goes to peetripizza.ee. Physical POS-58 output not checked (needs the kitchen printer).

## 19.51.0 — 2026-12-18 (логотип Peetri Pizza там, где его не было)
Owner 18.12 sent the logo (green script on white): «Добавь лого где надо» → six places → «Го» (all six). Renumbered to 19.51.0 at merge (19.47–19.50 = #201–#204); its API test is `tests/api/v19510.py`.
Kitchen main screen untouched (it already has its logo). Pappa points always get the Pappa logo, never the green one.
- New: `assets/peetri-logo-green-v19480.png` (1009×841, transparent, from the owner's file) and `-160-` (header size),
  `assets/logo-v19480.css`. Helper `pp19480_logo()` in `auth/admin-v1890.php`.
- 1 Halduskeskus: logo instead of the words «PEETRI PIZZA» (OS stays) in Seaded and Statistika; logo on the right in
  Tahvlid ja server and Süsteemi tervis.
- 2 Köögi juhend: Peetri logo at the top (Pappa had its own already).
- 3 Köögi kontroll and Abi («Kui midagi ei tööta»): logo in the header. Abi reads the brand only from an existing kitchen
  session (as juhend.php), never creates one. Köögi kontroll hides it on a narrow phone.
- 4 Old tracking page (`tracking.php`): logo instead of the words «Peetri Pizza».
- 5 Robinsoni OS → Bränd: new download «Roheline, valgel taustal».
- 6 Robinsoni OS for a Juhataja: logo of their brand left of «Robinsoni OS» (only when all their pizzerias are one brand).
## 19.50.0 — 2026-12-18 (Robinsoni OS → Täna: «Meelespea», свои напоминания владельца)
Owner 18.12 «Добавим оплату Apple Pay и Google Pay» → оплата на peetripizza.ee делается разработчиками сайта, письмо им готово →
«Добавим пока в админку чтобы я не забыл». Renumbered to 19.50.0 at merge (19.47 #201, 19.48 #202, 19.49 #203). Kitchen untouched, nothing is sent to peetripizza.ee.
- New block «Meelespea» at the top of Täna (`?v=punktid`), owner only (not a Juhataja, not the kitchen), outside the minute refresh.
  A line per reminder with «Tehtud» (removes it) and one field «Lisa» (160 chars, max 30 lines).
- The first reminder is «Apple Pay ja Google Pay kodulehele …»; it stays until the owner taps «Tehtud» (shown while the file does not exist).
- Functions renamed pp19480_* → pp19500_* at merge (clash with Esitlus). New: `auth/os-memo-v19480.php`, `assets/os-memo-v19480.css`, `private_data/owner-memo-v19480.json`. Tests: `tests/api/v19500.py` (12).
## 19.49.0 — 2026-12-18 (Robinsoni OS → Aruanne: «Kuidas makstakse»)
Owner 18.12 «в админку добавь чем больше всего оплачивают». Kitchen untouched, nothing is sent to peetripizza.ee. Renumbered to 19.49.0 at merge (19.47 #201, 19.48 #202).
- New panel «Kuidas makstakse» in Aruanne (after Boonused), for the chosen period: «Enim <type> N%» on top, then one bar per
  payment type (most used first) with %, orders and €. With several pizzerias: one short line each («Internet 64% · Kaart 23% …»).
- Data: what v18.81 already keeps per order (`private_data/orders-v1881-<id>.json`, key `pay`), cancelled orders left out.
  Orders with no known type are not in the % (one hint line with their count). «Loetakse alates …» when the data starts inside
  the period (orders are kept 70 days, so «Kogu aeg» shows the last 70 days).
- New: `auth/os-pay-v19480.php`, `assets/os-pay-v19480.css`. Tests: `tests/api/v19490.py` (15). Payment names come from
  peetripizza.ee `payment_type`; not yet checked which raw values the site sends for every type (unknown ones show as their own row).
## 19.48.0 — 2026-12-18 (Robinsoni OS: «Esitlus partnerile» — Frantsiis для показа будущим партнёрам)
Owner 18.12: «Добавь инфы и лого в франшизу, а то там мало, что мне показывать?» → plan of six → «Го все». Kitchen untouched.
Numbered 19.48.0 because 19.47.0 is taken by the open Statistika PR.
- 1 New page «Esitlus» (`?v=esitlus`, owner only): no OS header, no internal counters, no «Valmis 6.01?», no Näidised, no
  contract warnings. «Salvesta PDF» prints it on A4. Frantsiis hub: box «Esitlus partnerile» with «Näita partnerile» /
  «Muuda tekste» and «Täitmata: …».
- Texts by default from the official page peetripizza.ee/frantsiis (owner 18.12 «Все можешь брать с оффициального»): tag line,
  Meist (1990, Peetri Pizza 2.0, 102 restorani, Peetri / Pappa / GO), «10 põhjust» as «Mida partner saab», closing words,
  contact marko@peetripizza.ee + www.frantsiis24.ee. «Kuidas avada» is not on that page: a plain draft. Price is not either:
  empty and hidden. Everything is editable (Muuda tekste).
- 2 Hero with the big Peetri logo, «Ava oma Peetri Pizza», one line; «Meist».
- 3 «Suured numbrid»: 1990 asutatud, 37+ aastat, 102 restorani, 2 mln+ pitsat aastas, 3 kontseptsiooni (editable lines).
  Optional (off by default): orders / pizzas / average check of 30 days from analytics-days of the kitchens with our tablet.
- 4 «Mida partner saab» and 5 «Kuidas avada»: one line = one point, «Pealkiri — selgitus».
- «Kolm kontseptsiooni» (owner 18.12 «Добавим еще papa pizza и go»): Peetri Pizza, Pappa Pizza (own logo, red), Peetri Pizza GO
  (Peetri logo + «GO» badge: no GO logo in the repo), texts from the official page, «Rohkem infot: www.frantsiis24.ee».
- 6 Menüü strip: up to 8 pizzas with own photo (no examples), Peetri first, «Kogu menüü →».
- New auth/os-showcase-v19480.php, assets/os-showcase-v19480.css; data private_data/frantsiis-esitlus-v19480.json (0600).
  Changed: omanik.php (require, es-save, view, css), auth/os-franchise-v19280.php (hub box). Test tests/api/v19480.py.
- Manifest: also re-hashed os-franchise-v19280.php/.css, changed on main without a manifest update (logo + intro, 18.12).

## 19.47.0 — 2026-12-18 (кухня → Statistika: «Kinni olnud», сколько точка была закрыта)
Owner 18.12: «На кухне в статистике обозначь скоко кухня была закрыта». Main kitchen screen untouched, nothing is sent to peetripizza.ee.
- Statistika: new block «Kinni olnud · kodulehel, lahtiolekuajal» under the chart: total time and «N korda» for the chosen period.
  Täna / Eile: each closing «12:05–12:45 · 40 min · Pitseeria ise» (open one «15:05–praegu»); See kuu / Eelmine kuu: by who
  («Pitseeria ise 2 h 10 min · Lahtiolekuaeg 1 h»). No closings → «0 min · Ei olnud kinni»; no tablet ever read the site → «Andmed puuduvad».
- Data: the existing journal of closings `private_data/closures-v19240-<id>.json` (same numbers as Robinsoni OS → Tõhusus, 70 days kept,
  closings shorter than 1 min skipped). `api/kitchen-analytics.php` adds `report.closed`, read only, a broken journal never breaks the report.
- Files: `api/kitchen-analytics.php`, `assets/statistics-pro-v1800.js`, `assets/stats-v1950.css`. Tests: `tests/api/v19470.py` (9), browser «v19.47».
## 19.45.0 — 2026-12-18 (Robinsoni OS: «Menüü» с фото пицц для франшизы, «Pildista neid», печать A4 / A3)
Owner 18.12: six ideas → «Го все» → point 1 «Фото пицц» → plan of six → «Да». Kitchen untouched. Built as 19.41.0, renumbered to 19.45.0 (19.41–19.44 taken).
- 1 «Pildista neid» on Retseptid (owner only): the 20 best sold pizzas (same list as «Lisa retsept») that have no own photo
  («Foto puudub», «Näidisfoto», «Retsepti pole»), each with a camera button; «3 / 9 pildistatud» with a bar. A pizza with no
  recipe gets one by the same tap (`mn-snap`, the same name twice = one recipe). After the photo: back to the list.
- 2 Pizza photos (`rc-photo`, `mn-snap`) are cut to a square from the middle (max 1200 px) and the light is evened out a little
  in the browser (`assets/os-photo-v19450.js`, replaces os-photo-v19360.js on the page; lessons and offers as before).
  Hint «Ülevalt, päevavalguses, pitsa keset kaadrit.»
- 3 New page «Menüü» (`?v=menuu`, Frantsiis tile and a link on Retseptid): photo, name, «Kirjeldus» or the toppings from the
  recipe (no dough, no grams), sizes. Peetri: green + gold, Pappa: red, no green. Only recipes with an own photo; the owner sees
  «N pitsat ootavad fotot → Pildista». No prices (they are on the site and can differ by pizzeria).
- 4 «Prindi A4» / «Prindi A3»: only the sheet is printed, A4 3 columns, A3 4 columns (`os-menu-a3-v19450.css` only with `paber=a3`).
- 5 Recipe form: «Kirjeldus menüüs» (120). Saved only when filled, so Juhataja confirmations of other recipes stay.
- 6 A Juhataja sees the menu of his pizzerias' brands only, read only; no «Pildista neid», `mn-snap` refused.
- New: `auth/os-menu-v19450.php`, `assets/os-menu-v19450.css`, `assets/os-menu-a3-v19450.css`, `assets/os-photo-v19450.js`.
  Tests: `tests/api/v19450.py` (38), browser «v19.45» (square crop). Not checked on a real phone camera.
## 19.44.0 — 2026-12-18 (Robinsoni OS → Tervis: одна спокойная страница «всё ли работает»)
Owner 18.12 (System Health, plan of six) → «Да» (all six). Built as 19.41.0 on 19.40.0, renumbered to 19.44.0 after 19.41 (Boonused), 19.42 (#196, #197) and 19.43 (#198); base 19.43.0. Kitchen untouched, nothing is sent to peetripizza.ee.
- New view `?v=tervis` (`auth/os-health-v19440.php`, `assets/os-health-v19440.css`): in «Veel» on the phone, a «Tervis» link in Pitseeriad on the computer.
  Problems first, not-started pizzerias folded at the bottom; amber «Vaata üle», no red alarm, no version numbers.
- 1: one card per pizzeria: Tahvel · Printer · Peetri sait · Wolt, each green / amber / grey with plain words.
- 2: Peetri sait = today's lines of `official-dryrun-<id>.jsonl`: «N saadetud täna» or «N ei läinud · Valmis 09:27: köögis tuleb … sisse logida».
  Switch-off / double-tap / manual lines are not problems.
- 3: Wolt only where the `wolt` switch is on: couriers today, last result (wolt_unavailable / wolt_over_60 in words). Bolt = one grey line «pole ühendatud».
- 4: Smart Print: printer not answering / agent error / tickets waiting / failed today, else «Korras · viimane tšekk HH:MM» (= sent to the printer, not proof of paper).
  «Proovitšekk» (same r70 form as Pitseeriad, `back=tervis` returns here) only where tablet and printer work.
- 5: owner only: free disk, release files vs `tools/release-manifest.php` (.md skipped), data folder writable, files near the read limit. Cached 5 min in `private_data/os-health-v19440.json`.
- 6: kitchen JS errors of the last 24 h from `client-errors-<id>.log` (count only; amber from 20).
- Tests: new `tests/api/v19440.py` (22 checks). Not checked on the real server.
## 19.43.0 — 2026-12-18 (Robinsoni OS: проверка франшизной админки перед 6.01 — шесть исправлений)
Owner 18.12 after the check of the whole OS on phone and tablet (owner 90 screens, juhataja 53, three sizes) → six fixes → «Да» (all six).
Base: 19.42.0 (built on 19.40.0, merged after #196 and #197). Kitchen untouched. Nothing new is written to peetripizza.ee.
- 1: Frantsiis forms (Uus / Muuda leping, partner, õppetund, pakkumine) and Retseptid were 8–16 px wider than the phone (grid column sized to
  its widest field, fieldset min-content), the page slid sideways. One column `minmax(0,1fr)`, `fieldset{min-width:0}`.
- 2: Täna: «Tahvel pole võrgus» wraps instead of running under the small bars. Folds (`details.daystable`, `details.fold92`: Pitseeriad kõrvuti,
  Lahtiolekuajad, Päevade tabel …) get the chevron of Tainas (19.40) instead of «+» / «−» glued to the title.
- 3: Aruanne → Frantsiisitasu: «Lepinguta: …» (turnover but no contract — the fee was silently missing), «Mitu lepingut korraga: …»,
  «Tasu ei saa arvutada: X (tasu puudub / «…»)». The section shows even when no pizzeria has a contract yet.
- 4: Näidised are no Juhataja task (example lessons, contracts and offers are not counted in «Sinu ülesanded»).
- 5: Frantsiis hub (owner only): «Valmis 6.01?» (after 6.01 «Valmis alustamiseks?»), one line per pizzeria with Juhataja / Leping / Tahvel /
  Kinnitatud (brand book + recipes); a missing mark links to where it is fixed. «Näidised on veel sees» while examples are in. Open until all are ready.
  `auth/os-ready-v19430.php` (reads our own files only).
- 6: back links «← Frantsiis» / «Kõik retseptid» 44 px tall; Tooted «müüb kõike» grey, only «ei müü N» brown; Veel: Frantsiis icon aligned.
- New `assets/os-fix-v19430.css` (owner + juhataja, loaded last). Changed: omanik.php, auth/os-franchise-v19280.php (tasks, hub),
  auth/os-stats-v19320.php (notes), auth/sell-v19360.php (class).
- Tests: new `tests/api/v19430.py` (20 checks incl. phone browser: width, folds, back links); `tests/api/v19280.py` updated (examples are no task).
  v19130, v19240, v19250, v19340, v19360, v19370, v19390, v19180 pass. Not checked on a real phone or with real data.
## 19.42.0 — 2026-12-18 (Robinsoni OS → Aruanne: неделя к прошлой неделе и пиццы по каждой точке)
Owner 18.12 «Го все» on the pack of six (item 5: «сравнение недели с прошлой неделей и самые продаваемые пиццы по каждой точке»). Base: 19.41.0 (built as 19.41.0, renumbered after #196 Boonused). Kitchen untouched.
- 1: Aruanne → «See nädal ja eelmine» (before «Päevade tabel»): Käive, Tellimusi, Pitsasid with ▲▼ and «eelmine …» (no «Keskmine tšekk», removed from OS in 19.17).
  Calendar week from Monday; last week counts only up to the same weekday and hour (`pp1869_lastweek_sofar`), so Monday morning is fair.
- 2: the same block: E–P bars, last week grey, this week green (days still to come only grey).
- 3: the same block: one line per pizzeria (this week, ▲▼, last week), biggest first; the line opens the pizzeria page.
- 4: Aruanne → «Pitsad pitseeriate kaupa» after «Populaarsemad pitsad»: a card per pizzeria, top 5 for the chosen period, «Veel N» opens 6–10.
  Drinks/dips are left out as in «Populaarsemad pitsad» (`pp1922_pizzas`).
- 5: ▲▼ in pieces next to every pizza vs the previous period (network top and per pizzeria), «uus» when it was not sold then. «Kogu aeg»: no arrows.
- 6: pizzeria page (`?v=koht`): the week block for this pizzeria and ▲▼ next to its top pizzas (vs the 7 days before).
- New files `auth/os-week-v19420.php`, `assets/os-week-v19420.css` (Aruanne and koht only). Read only, nothing is sent to peetripizza.ee. No customer data.
- Tests: new `tests/api/v19420.py` (20 checks, incl. the fair-week maths on fixed dates). Not checked on the real server.

## 19.41.0 — 2026-12-18 (Robinsoni OS → Aruanne → Boonused: сколько бонусов начислено и потрачено по точкам)
Owner 18.12 «Го все» on the pack of six (item 4: «Бонусы клиентов — отчёт в OS»). Base: 19.40.0. Main kitchen screen untouched.
- Before: only today's bonus numbers were kept (`private_data/bonus-day-<id>.json`, replaced every day). Now `api/bonus-v1843.php`
  also keeps every day in `private_data/bonus-days-<id>.json` (`auth/os-bonus-v19410.php`): receipts with slices, slices added,
  spends, free pizzas. Numbers only: no customer, QR id, name or receipt number. Written under the same per-pizzeria bonus lock.
- Aruanne has a new panel «Boonused» for the chosen period: network total (+N lõiku, N tasuta pitsat), one line per pizzeria,
  short lines «Boonuseid pole: …» and «Boonused väljas: …» (switch OFF). Empty period = one line. Style: new `assets/os-bonus-v19410.css`.
- The report starts on the day of the update (or today's old per-day file); earlier days were never stored. Only bonuses given on our kitchen tablets.
- Nothing new is sent to peetripizza.ee.
- Tests: new `tests/api/v19410.py`. Not checked on the real server; the bonus switch is still OFF everywhere.

## 19.40.0 — 2026-12-18 (Robinsoni OS → Tainas: «Kes kui palju tellis» и «Viimased tellimused» понятнее, особенно на телефоне)
Owner 18.12 (phone screenshot) «Улучшим» → pack of six → «Да» (all six). Base: 19.39.0 (built as 19.37.0, renumbered after 19.36–19.39). Kitchen untouched.
- 1: «Kes kui palju tellis» showed as bullets with underlined links and the number stuck to the name («Viimsi14»). Cause: its styles were added
  to `os-v1923.css` in 19.4.1 but the link kept `?v=19.4.0`, so phones kept the old file. The styles are now also in the new
  `assets/os-dough-v19370.css`, and the OS stylesheet links on that line carry `?v=19.40.0`.
- 2: «Viimased tellimused» no longer has «−» glued to the title; the same chevron on the right as other folds.
- 3: on an order day before 15:05 the header says grey «Täna kuni 15:05 · tellinud X/N»; red «N tellimata» only after the cut-off (or on a past order day).
- 4: only pizzerias that ordered on one of the two days are rows; the rest is one line «Ei tellinud: Aardla, Haapsalu, …» (each name opens the pizzeria).
  Pizzerias we cannot see stay in the «tellimusi ei näe» line, as before.
- 5: site keys in plain words in both blocks and the stats line: «gluteenivaba30» → «gluteenivaba 30 cm», «kylmutatud»/«kulmutatud» → «külmutatud» (`pp19370_name`).
- 6: «Viimased tellimused» is first on Tainas; the whole row opens the pizzeria page (`?v=koht`). The dough poll now runs before both blocks.
- Read only, nothing is sent to peetripizza.ee. No customer data.
- Tests: new `tests/api/v19370.py` (11 checks), `tests/api/v19180.py` updated (row link, «külmutatud», tellimata by time). Not checked on the real server.

## 19.39.0 — 2026-12-18 (Robinsoni OS → Pitseeriad на телефоне: короткие строки, Lahti/Kinni по часам, быстрые кнопки)
Owner 18.12 «Раздел pitseriad улучшим» → six ideas → «Все». Built as 19.38.0 on 19.35.0, renumbered to 19.39.0 after 19.36 (#191), 19.37 (#193) and 19.38 (#194).
Main kitchen screen untouched. Nothing new is written to peetripizza.ee (same KINNI / Ava / Ooteaeg / switch forms as before).
- 1: one short row per pizzeria: name left, pill right. «Töötab» is not written; the line under the name only when something needs a look
  (Tahvel pole võrgus, Printer ei vasta…). Pizzerias without a tablet yet are folded at the bottom: «Alustamata N». 12 pizzerias fit one phone screen.
- 2: the pill tells the truth by the clock: «Lahti kuni 21:30», «Kinni · avab 10:00», «Kinni · homme 11:00», «Kinni · L 11:00» (grey).
  Red «KINNI» only when the pizzeria is closed on the site inside its hours. Hours = the site's own hours; with «Pitseeria kodulehel sisse/välja» ON
  also our Lahtiolekuaeg and «Lõpeta tellimine N min» (they act only then). Unknown hours = plain «Lahti» as before. `auth/os-kohad-v19390.php`.
- 3: an open pizzeria starts with one block: «Helista köögile», «Pane kinni 30 min / 1 tund / Täna» or «Ava kodulehel», Ooteaeg. Shorter hints.
  The phone number is no longer on the call button (it is in Seaded → Köögi telefon). «Köök» keeps only the line to the kitchen.
- 4: Seaded in a pizzeria: «N / 9 lülitit sees» on the fold; switches in two groups «Kodulehele» (6) and «Muu» (3), each with its count.
  The «Seadistus» block is shown only until setup is done (QR for an offline tablet stays in «Tahvel»).
- 5: «Lülitid kõrvuti» and «Muudatused» moved below the list of pizzerias.
- 6: tapping a pizzeria closes the others and brings it to the top; its name stays on top (sticky) while its card is scrolled.
  Only after a real tap: the 20 s live refresh never moves the page. `assets/os-kohad-v19390.{js,css}` (Pitseeriad only).
- Tests: new `tests/api/v19390.py` (27 checks incl. iPhone browser check), v1970, v19100, v1847, v19320, v19290, v19210 pass.
  Known before: `tests/api/v1865.py` fails (settings moved in 19.7). Not checked on a real phone or with real site hours.
## 19.38.0 — 2026-12-18 (товары и начинки по точкам: «Müüme / Ei müü» в Robinsoni OS, Otsas одинаковый на всех устройствах)
Owner 17.12 after 19.35 (phone screenshot, Joogid): «Не работают товары, отключаю. Он всё равно появляется, в админке сделаем включатели и выключатели
начинок и товаров (в разных точках продают разный товар, и в тех точках где его нет он не нужен!)», then «В обоих местах» (kitchen and site). Base: 19.37.0 (built as 19.36.0, renumbered after 19.36 Tõhusus and 19.37 Pildista).
- Found: a Tooted «Otsas» mark lived only in the browser of the device that made it, so the other tablet / phone of the pizzeria still showed the product.
  New `api/otsas-v19360.php` + `assets/otsas-sync-v19360.js`: the marks of a pizzeria live on the server (`private_data/otsas-v19360-<id>.json`,
  «category|name» only); a change goes there ~1 s after the tap, the other devices follow within 20 s. The first device brings its own marks.
- Found: 19.35 changed `ops-v1739.js` inside `app-b-v1767.js` but kept `?v=19.19.0`, so phones kept the old bundle from cache («Kodulehel otsas» still at the bottom).
  `?v=` raised for app-b, `products-v1839.js`, `site-v1884.js`.
- Robinsoni OS → Tooted → «Mida pitseeria müüb»: one line per pizzeria («ei müü N» / «müüb kõike» · Muuda →). `?v=muuk&id=` = all toppings, drinks and other products
  of the Peetri catalog as boxes (ticked = müüme), one «Salvesta». Not a live view, so a half-done form is never swapped. Owner and juhataja (own pizzerias only).
  `auth/sell-v19360.php`, `private_data/sell-v19360.json` (ids only), Muudatused line «Ei müü N toodet». `assets/sell-v19360.css`.
- Kitchen: «Ei müü» is not in Tooted on any device (`api/products-v1839.php` → `notsold`; list read every 10 min, was 30).
- Site (only with the pizzeria's switch `otsas`): the tablet puts «Ei müü» into the site's missing lists (`site-control-v1884.php` action `notsold`);
  «Müüme» again takes back only what we put there (`sell-pushed-v19360-<id>.json`), never what the pizzeria switched off on the site itself.
- Site check: after every «Otsas kodulehele» and «Ei müü» change the site is read again. 2xx but not kept → `site_not_applied`, kitchen toast
  «kodulehel EI muutunud: sait vastas, aga ei jätnud meelde», journal «Sait vastas OK, aga ei jätnud meelde» (Halduskeskus → Peetri Pizza sait).
- Tests: new `tests/api/v19360.py` (28), mock PUT missing lists in `upstream-v1844.php`, browser test «v19.36». Not checked on the real site:
  whether peetripizza.ee keeps `PUT /api/missing-simple-products` is exactly what the new read-back will show.

## 19.37.0 — 2026-12-18 (Robinsoni OS: Frantsiisitasu и график на телефоне, «Pildista», фото пицц с peetripizza.ee)
Owner 17.12 «Улучшим» (phone screenshots) → six points → «Делаем все, фото пицц щас возьми с сайта».
- 1 Frantsiisitasu: one line per pizzeria (name, «5% käibest · käive» small, the fee bold on the right) and one clean «Kokku»
  line; no more table that broke on the phone. The A4 report keeps its table.
- 2 «Näidis» is a real badge again: the OS CSS links got a new `?v=` (os-brand, os-franchise, os-stats), the phone kept the old
  files. Pizzerias with no turnover and no fee: one line «Käivet pole: …».
- 3 Käive kuude kaupa: narrow 40 px columns in real pixels (scrolls sideways with many months), readable labels,
  ▲▼% to the month before under every month; the current month is compared with the same days and says «kuni 18.12».
- 4 Recipe / lesson / offer page on the phone: the title on its own line, small «Prindi» «Muuda» «Pildista» under it.
- 5 «Pildista» (owner only) on a recipe, lesson and offer: opens the camera, the picture is made smaller in the browser
  (`assets/os-photo-v19360.js`, max 1400 px) and saved at once (`rc-photo` / `fr-photo`, same storage as the edit form).
  An own photo takes «Näidis» off. Not a picture → the edit form with the usual error. Juhataja cannot.
- 6 An example picture says «Näidis · asenda oma fotoga».
- Example recipes: Margherita, Pepperoni and Kana Pesto now use the brand's own pizza photos from peetripizza.ee
  (Kana Pesto = «Fitlap Pizza kanaga», 256 px from the site, put on a 900×600 cream background). Existing examples keep
  the old picture until «Eemalda näidised» → «Lisa näidised» or «Pildista».
- New: `auth/os-photo-v19360.php`, `assets/os-photo-v19360.{js,css}`. Tests: `tests/api/v19340.py` 65 checks (+17).

## 19.36.0 — 2026-12-18 (Robinsoni OS: «Tõhusus» компактнее и нагляднее)
Owner 17.12 «Улучшим!» (phone screenshot: 4 lines per pizzeria), «Делаем все» (all 6):
- (1) One line per pizzeria: place, name, «12,0 h päevas · 3,3 tell./h» under it, «67 €/h» big on the right. The table is gone.
- (2) A thin bar under the name: € per hour against the best pizzeria (SVG, CSP-safe).
- (3) «Ise kinni» only where it happened: yellow chip «kinni 1 h 5 min · 2×»; «kuller väljas 20 min» the same way. The explanation line only then.
- (4) ▲▼ % against the previous period of the same length (pp1861_delta, like the Käive tiles); nothing shown when equal.
- (5) «Keskmine 52 € tunnis · 2,5 tell.» on top (whole network); pizzerias more than 5 % below it are grey.
- (6) «h päevas» (working hours / open days) instead of the total hours, so pizzerias that started on different days compare fairly.
- Files: omanik.php (Tõhusus block), auth/os-tohusus-v19240.php (open days, hpd), new assets/os-tohusus-v19360.css. Kinni panemised unchanged.
  Nothing new goes to peetripizza.ee. Kitchen untouched.
- Tests: tests/api/v19240.py updated (24/24), v19130 pass. Phone screenshot checked at 390 px.
## 19.35.0 — 2026-12-17 (кухня: отключённое на сайте видно — «Kodulehel otsas» наверху Tooted, «N otsas» в меню)
Owner 17.12: «Проверь все отключённые начинки! И чтобы их было видно!» → picked 2, 3, 4, 5 of the pack («Да»). Base: 19.34.0 (built as 19.32.0, renumbered after 19.32 stop, 19.33 header, 19.34 OS). Main kitchen screen untouched.
- 2: Tooted → «Kodulehel otsas · klient ei saa tellida» moves to the top of the page and is open (was at the bottom, folded). Red title and left stripe,
  «N otsas · Peida ▴» folds it; the fold is remembered on the device (`pp19350-missing-shut`). A long list scrolls inside (max ~3 rows of chips).
  Changed in `assets/ops-v1739.js` and the same lines in `app-b-v1767.js` (bundle-drift PASS).
- 3: side menu: red «N otsas» on Tooted (what this kitchen marked Otsas), same look as the tabs' «N otsas». Gone when nothing is Otsas.
- 4: `api/site-status.php`: a topping/product switched off on the site whose name is not in the catalog cache yet was hidden for up to an hour.
  Now the catalog is read again at once, at most once per 5 min (a failed try counts too: `site-catalog-v1842.json.try`). Read-only GET, as before.
  Robinsoni OS uses the same catalog file, so names appear there sooner too.
- 5: an Otsas tile the customer can still order on peetripizza.ee says «Ainult tahvlis · klient saab tellida»: pizzas (the site has no switch per pizza),
  and toppings / drinks while the switch `otsas` is off or the site did not take it. Not shown on what the site really has off. Not shown until the site list is read.
- New: `assets/otsas-v19350.{js,css}`. Nothing new is written to peetripizza.ee. No blinking. LIVE, cards, ticket, Valmis copies untouched.
- Found, not changed: products switched off on the site by someone else (not this kitchen) stay out of the Tooted lists (18.41 «у нас нету колы»); they are in «Kodulehel otsas».
- Tests: new `tests/api/v19350.py` (6 checks), browser test «v19.35». Not checked on the real site.

## 19.34.0 — 2026-12-17 (Robinsoni OS: статистика для франшизы + рисунки и тексты в «Näidised»)
Owner 17.12 «Что мы можем еще добавить в статистику?» → six ideas → «Делаем все»; then «Добавь фото в франшизу и побольше текста».
Only reads files we already keep. Nothing new is written to peetripizza.ee.
- 1 Aruanne → «Frantsiisitasu» (owner only): turnover × % from the contract «Tasu» («5% käibest»), or «300 € kuus» (full for a calendar
  month, by days ÷ 30 for other periods). Read from the free text of the contract, no new field. Also in Kuu aruanne.
- 2 Pitseeria kuuaruanne: `?v=kuu&id=…` = the A4 month report of one pizzeria (Tõhusus, Frantsiisitasu, no other pizzerias, no Excel).
  Chooser «Kõik pitseeriad ▾» on the report, link «Pitseeria kuuaruanne →» on a contract. A Juhataja sees only their own pizzerias.
- 3 Tooted → «Partneritele»: pieces sold per partner by keywords (new partner field «Müügi märksõnad»; Nõo / Pepsi / Balbino have
  defaults) + dough ordered from the Peetri site for the period.
- 4 Tooted → «Lisandid»: most added (+) and removed (−) toppings. New analytics field `x` (names and counts only): the kitchen
  (`live-push-v1894.js`, sent without it if the sync would be over 22 KB) and the OS site reader (`os-feed-v1901.php`) read it from
  «Lisandid: …; Ilma: …» of the product line; `analytics-store-v1901.php` keeps it per order and per day (top 40). Fills from this version on.
  ops-v1714 / ops-v1719 untouched.
- 5 Tooted → «Tootegrupid»: pizzas / rolls / pasta / drinks / dips / desserts / other in pieces (the site gives no price per product).
- 6 Aruanne → «Käive kuude kaupa»: up to 12 months, column chart + table per pizzeria.
- Näidised: 6 lessons (+ Pakkimine ja kuller, Klient ja kaebus) with step-by-step texts, fuller partner terms, offers and contract
  note; own flat drawings (no photos, no logos) for lessons, offers and recipes: `assets/demo-v19320/*.jpg` (generator
  `tools/demo-images-v19320.js`). Copied like an upload; «Eemalda näidised» deletes them.
- New: `auth/os-stats-v19320.php`, `assets/os-stats-v19320.css`, `tests/api/v19340.py` (48 checks; files keep the name v19320 from the first draft). `tests/api/v19280.py`: 6 lessons.

## 19.33.0 — 2026-12-17 (кухня: Boonused и Statistika рядом)
Owner 17.12 «иконки бонусов и статистики рядом поставь».
- Header: «☆ Boonused» and «Statistika» now stand side by side on the left, right after the point name (assets/bonus-head-v19240.js/.css).
  The Statistika there is a twin (#pp19240-stats) that clicks the original #pp171-stats; the original stays in .top-right (ops-v1722,
  ops-v1714/1719 analytics listeners find it) and is only hidden while the twin is shown. Pressed state on both.
- Fit, never touching Ooteaeg: 1366+ both with labels; ~1024–1280 both icons; ~768 both small icons in the logo's place (logo hidden);
  phone portrait only the star in the logo's place (Statistika was not in the phone header before either); phone landscape both with labels.
- Tests: tests/browser/run-tests.js — the Boonused test checks the pair side by side and that only one Statistika shows; the header
  shortcut test clicks the visible Statistika. tests/api/v19290.py no longer pins the release marker to 19.31.0.
- Version 19.33.0: 19.32.0 is taken by the «close 30 min before» PR.
## 19.32.0 — 2026-12-17 (точка перестаёт принимать заказы за 30 минут до закрытия)
Owner 17.12 «чтобы точки закрывались за пол часа до закрытия (заказы больше не приходят)», card: «Для всех 30 мин, точку можно менять».
- New rule in the Lahtiolekuaeg schedule (new auth/stop-v19320.php, loaded by auth/schedule-v1898.php): N minutes before closing the schedule
  wants the pizzeria KINNI on peetripizza.ee; at the closing time it opens it again (the site's own hours keep customers out, and the next
  morning does not depend on a tablet left on). Closing time = the earlier of the site's hours and our own Lahtiolekuaeg; late closes after
  midnight (e.g. Sat 11–02) work. The tablet's minute tick (api/schedule-v1898.php) uses pp19320_want(); same request and same switch as
  the schedule («Pitseeria kodulehel sisse/välja», 'pause'), so nothing new is written to the site and points with the switch off do nothing.
- Everyone 30 min by default (private_data/os-stop-v19320.json); Robinsoni OS → Pitseeriad → pizzeria → Lahtiolekuaeg: «Lõpeta tellimine»
  (Nagu kõigil / Ei lõpeta varem / 15 / 30 / 45 / 60 min) and «Kõik pitseeriad» (0–60). Change goes to Muudatused. New assets/os-stop-v19320.css.
- The site's hours are remembered from the tablet's site reading (api/site-status.php → private_data/site-hours-v19320-<id>.json).
  Until a tablet has read them nothing happens.
- Journal of closings (19.24) counts these as «Lahtiolekuaeg», not «Pitseeria ise», so «Ava ise 15 min pärast» never fights them.
- Kitchen screen, LIVE, statuses, printing, dough untouched. Not tested on the live site yet.
- Tests: new tests/api/v19320.py (14 checks: rules, tick with the mock site, OS form); v19240, v1970, v19100 pass.
## 19.31.0 — 2026-12-17 (SMS клиенту: «kinnitatud» со ссылкой на статус, «valmis», отметка «✓ SMS» на кухне)
Owner 17.12: «надо придумать как клиенту будет приходить что заказ готов», then «Viber, WhatsApp и Telegram сразу нет», «Го». Base: 19.30.0. (Built as 19.29.0, renumbered after 19.29 Näidised and 19.30 cards.)
SMS module 18.75 (Messente) reused; nothing new is written to peetripizza.ee. Everything stays behind the per-pizzeria switch `notify` (OFF).
- «Võta vastu» SMS of a kaasa order: «Peetri Pizza: tellimus #… on kinnitatud. Valmib umbes kell 19:50. Vaata: https://…/t.php?t=47.Ab3dE9xYz1k2».
  The link replaces «Anname teada, kui on valmis.»; if the text would be over 160 GSM letters, the SMS goes without the link (always one SMS).
  Short token (point id + 12 letters, ~71 bits, 24 h) stored as a hash in the old share-link store (`tracking-links-<id>.json`).
- New `t.php` + `assets/tellimus-v1929.{js,css}`: number, «Valmistame · valmib umbes kell …» → «Tellimus on valmis! Ootame sind.» → «Head isu!».
  Peetri green / Pappa red by the point's brand. No name, no phone. Strict CSP, no-store, noindex. Polls `api/track-status.php` every 15 s while open.
- `api/track-status.php` accepts the short token and returns number, brand and ready time for SMS links only.
- Kitchen: `assets/notify-v1929.{js,css}` + `api/notify-state-v1929.php` (login): «✓ SMS» / «SMS ei läinud» under VALMIS on the ready cards
  (#pp1711-pickup copies). Only while the point has SMS on. By kitchen order id only. No animation. Hidden on handed-over cards.
- Robinsoni OS: switch «SMS kliendile» shown again under each pizzeria; Seaded → «SMS kliendile» always in the menu («väljas» / «sees N / M · see kuu N SMS»).
  New: «See kuu: N SMS · umbes X €» (price per SMS typed by the owner), checkbox «link in the SMS», per-pizzeria line when more than one sends.
  Month count = SMS parts that went out (`private_data/notify-count-v1929.json`, 13 months).
- `official-status-gateway-v1768.php` passes the kitchen order id to the SMS step (one argument more, nothing else changed).
- Tests: new `tests/api/v19290.py` (37 checks, mock Messente in `upstream-v1844.php`), browser test «v19.29 ✓ SMS». Not checked against real Messente.

## 19.30.0 — 2026-12-17 (кухня: карточки, пакет 2)
Owner 17.12 «Что еще предложишь по карточкам» → «Делаем» → «Все шесть из последнего пакета».
- 1: a stripe on the left of the card by order type: blue KULLERIGA, grey KAASA (dine-in has none).
- 2: Kliendi märkus right under the name and type, before the products (CSS order, same element).
- 3: a pizza with − / + changes has a thin amber mark on the left of its line (drawn outside, nothing moves).
- 4: courier address on one line, smaller and grey; the full address stays in the tooltip.
- 5: phone (≤600 px): the start button says «Alusta» (aria-label keeps «Alusta valmistamist»; pre-order buttons unchanged; no icon).
- 6: paid online (MAKSTUD): the sum is smaller and grey; big sum only where the customer pays on the spot.
- New: assets/cards2-v19290.css. Changed: dashboard.php (+1 link, version). No JS changed. Ticket, LIVE, Valmis copies untouched. Nothing new goes to peetripizza.ee. Version 19.30.0: 19.28.0 and 19.29.0 came first.

## 19.29.0 — 2026-12-17 (Robinsoni OS: «Näidised» — примеры для показа во Frantsiis и Retseptid)
Owner 17.12: «добавь пока заглушки и текст, чтобы было видно наглядно». Base: 19.28.0.
- Frantsiis (owner only): panel «Näidised» under the tiles. «Lisa näidised» (fr-demo-add) fills in one go: 4 lessons (Taina venitamine, Hügieen köögis,
  Tellimus tahvlis, Ahju puhastus õhtul), partners Nõo Lihatööstus / Pepsi / Balbino (an existing partner of that name is reused), 3 offers valid 40–70 days,
  contracts for the first 3 pizzerias (end in 45 / 400 / 700 days, «5% käibest», note «Näidis…»), recipes Margherita, Pepperoni, Kana Pesto (skipped if the name exists).
- Every example carries `demo:1` and shows a «Näidis» badge (lists, cards, recipe tiles and card). Editing an example drops the flag: it becomes the owner's own.
- «Eemalda näidised» (fr-demo-del, needs the «Jah» checkbox) removes only records still marked as examples, with their files and lesson passes;
  offers of a removed example partner stay without partner. Adding twice does nothing.
- auth/os-recipes-v19250.php: keeps the demo flag, drops it on save, shows the badge. Kitchen untouched, nothing to peetripizza.ee.

## 19.28.0 — 2026-12-17 (Robinsoni OS: вкладка «Frantsiis» — Koolitus, Lepingud, Partnerid, Pakkumised)
Owner 17.12: «всё для франшиз-партнёров: брендбук, обучение работников, предложения от партнёров, договоры (до какого числа), партнёры Nõo, Pepsi, Balbino», «Da» to all six. Base: 19.27.0.
- New auth/os-franchise-v19280.php + assets/os-franchise-v19280.css (every OS page: it also hides the tab on the phone, where it is in «Veel»).
  omanik.php: require, POST handlers, tab, «Veel» line, views frantsiis / fr / fr-file, «← Frantsiis» on Bränd and Retseptid.
- (1) Tabs Bränd + Retseptid → one tab «Frantsiis»: six tiles (Bränd, Retseptid, Koolitus, Lepingud, Partnerid, Pakkumised) with a short number each.
  ?v=brand, ?v=retseptid, ?v=retsept keep working (old links), the Frantsiis tab is marked there.
- (2) Koolitus: lesson = title, text (paragraphs), video link (opens outside, the page CSP allows no frames), photo. «Läbinud» per pizzeria:
  a Juhataja adds a worker name for own pizzerias (kl-add / kl-del), the owner for all. Names only, max 40 characters, no duplicates.
- (3) Lepingud: per pizzeria — Algus, Kehtib kuni, Tasu, Märkus, PDF. Sorted by end; ≤60 days «warn», past «Lõppenud». A Juhataja sees only own pizzerias' contracts (list, card and PDF).
- (4) Partnerid: Nimi, Mida tarnib, Kontaktisik, Telefon (tel: link), E-post (checked), Koduleht (https added), Tingimused, PDF; the card lists the partner's valid offers.
  Empty list: one tap «Lisa need kolm» = Nõo (Lihatooted), Pepsi (Joogid), Balbino (Jäätis).
- (5) Pakkumised: Pealkiri, Partner, Kehtib kuni (required), Sisu, foto. The owner sees expired ones greyed; a Juhataja only valid ones (list, card, photo).
- (6) A Juhataja without ?v lands on Frantsiis: «Sinu ülesanded» = confirm brand book / recipes, lessons without a pass in his pizzeria,
  contract ending ≤60 days, valid offers; «Kõik tehtud» when nothing is left.
- Only the owner writes sections (fr-save / fr-del / fr-seed, CSRF). Files: photo re-encoded to JPEG ≤1400 px (GD), PDF must start with %PDF-; ≤ upload_max_filesize
  (the form says the limit; too big → «Fail on liiga suur»). Served only after login via ?v=fr-file. Deleting a partner keeps its offers without the partner;
  deleting a lesson removes its passes and photo.
- Data: private_data/frantsiis-v19280.json, private_data/frantsiis-koolitus-v19280.json, files private_data/frantsiis-v19280/. No customer data, nothing to peetripizza.ee. Kitchen untouched.

## 19.27.0 — 2026-12-17 (кухня: карточки заказов — SULARAHA, Gluteenivaba, шапка готовой карточки, номер, сводка, märkus)
Owner 17.12 «И надо выделить то что должны оплатить на месте sularahaga» → «Жёлтая плашка SULARAHA у суммы»; «Давай доведем до идеала карточки заказов» → pack of six → «Все кроме 3» (1, 2, 4, 5, 6).
- SULARAHA: the chip next to the sum is big and yellow with a banknote icon (cards in work and ready cards). Smaller on the phone so «Alusta valmistamist» stays on one line. No new text, nothing blinks.
- 1: gluten-free pizza chip shows the size letter («S») with a yellow «GLUTEENIVABA» line under it, like JUUSTUÄÄR (was a tiny «GLUTEENI-VABA»).
- 4: order number right under the name without the indent, the phone button closer to it (tap area unchanged).
- 5: the «1 SÕ · 1 VP» chip shows only from 3 pizzas; with 1–2 it repeated the list (hidden, kept in the DOM).
- 6: Kliendi märkus without the «KLIENDI MÄRKUS» title line: flag + text, the frame stays.
- 2: ready card (ootab klienti / kullerit) header like the other cards: name on its own line, under it the number and a green phone icon (was grey, after the name). A tap on the number or the name shows the phone, as before (card-v1870.js).
- 3 (KASTMED and JOOGID in one LISAKS row) not wanted, not done.
- New: assets/cards-v19250.css. Changed: assets/card-v1870.js (tap on the number too), assets/app-core-v141.js (gluten-free chip markup), assets/ui-v1830.js (class pp19250-few), dashboard.php (+1 link, ?v, version). Print/ticket untouched. Nothing new goes to peetripizza.ee. Version 19.26.0: 19.24.0 (site switches) 19.25.0 (Bränd, Retseptid) and 19.26.0 (Boonused in the header) came first.

## 19.26.0 — 2026-12-17 (кухня: «Boonused» в шапке)
Owner 17.12 «На кухне бонусы вынеси в шапку как статистику».
- New header button «☆ Boonused», the same look as Statistika (assets/bonus-head-v19240.js + .css, last in dashboard.php). It opens the existing
  Boonused QR page through PP1775Boonused.open() (the drawer item «Boonused QR» stays). Pressed state while Boonused is open.
- Place: on the left, right after the point name. On the right there is no room between Ooteaeg (centred) and Statistika on tablets (1024–1366 px).
  The button never touches Ooteaeg: if the label does not fit it shows only the star. On a phone and narrow portrait screens (~390–768 px)
  the star takes the logo's place (logo hidden there, kept in DOM). The header can be scaled (Ekraani suurus): «left» is corrected by that scale.
  Owner 17.12 «А на телефон».
- Ooteaeg, Statistika, LIVE, orders, statuses untouched. No server requests.
- Tests: tests/browser/run-tests.js — new «v19.24: Boonused in the header» test.
- Version 19.26.0: 19.24.0 (kitchen closing) and 19.25.0 (OS Bränd) were merged first; this PR was 19.24.0 before.
## 19.25.0 — 2026-12-17 (Robinsoni OS: Bränd с подтверждением + Retseptid)
Owner 17.12 after the franchise meeting: «акцепт на брэндбуке, рецепты, как делать пиццы». Base: 19.24.0.
- New auth/os-brand-v19250.php (confirmations), auth/os-recipes-v19250.php (recipes), assets/os-brand-v19250.css (linked on every OS page: it also hides
  the Retseptid tab on the phone, where it lives in «Veel»), assets/os-recipes-v19250.js (only ?v=retsept: phone photo made ≤1400 px before upload).
  omanik.php: requires, POST handlers, tab «Retseptid», «Veel» line, views brand / retseptid / retsept / rc-img.
- Confirmation (documents 'brand' and 'retseptid'): a Juhataja (franchisee login) taps «Olen tutvunud ja kinnitan» under the brand book / the recipe list,
  then sees «Kinnitatud · name · date». The owner sees «Kinnitused N / M pitseeriat»: per pizzeria who confirmed and when, «Ootab kinnitust» or «Juhatajat pole»
  (open on Bränd, folded on Retseptid). A pizzeria counts when any Juhataja who sees it (own list, or empty list = all) confirmed.
  Version = first 10 hex of sha256 of the content (brand book HTML; recipes without save times): any change asks everyone again («… on muutunud»).
  private_data/os-confirm-v19250.json (Juhataja key, name, pizzeria ids, version, time). bb-ok / rc-ok are the only POSTs a Juhataja may make.
- Retseptid: the owner adds a recipe by name (suggestions = pizzas sold in his pizzerias, drinks left out), then edits: name, brand (Mõlemad / Peetri / Pappa),
  up to 30 ingredients with grams for VÕ / SÕ / VP / SP / Pere Õ / Pere P (empty sizes are not shown), Ahi, «Kuidas teha» (one step per line, numbers stripped), one photo.
  Delete needs a checkbox. A Juhataja sees only common recipes + those of his pizzerias' brands, read-only. «Prindi» one recipe, «Prindi kõik» = one per A4 page.
- Photo: JPG / PNG / WebP up to 12 MB, re-encoded by GD to JPEG ≤1400 px (private_data/recipes-v19250/<id>.jpg), served only after login via ?v=rc-img.
  Recipes in private_data/recipes-v19250.json. No customer data, no passwords, nothing to peetripizza.ee. Kitchen untouched.

## 19.24.0 — 2026-12-17 (запрет выключать точку с кухни, журнал закрытий, «Tõhusus» в Aruanne)
Owner 17.12 «Запрет на выключение состояние точки, и в статистики показывать эффективность точки. Рабочие иногда выключают пиццерию и сидят ничего не делают» — picked 1, 4, 5.
- (1) Kitchen: «Pitseeria kodulehel» in the Ooteaeg window is read only (Avatud / KINNI · muudab Robinsoni OS), no switch. The header chip «Kodulehel KINNI» stays.
  api/site-control-v1884.php `action:'closed'` answers 403 owner_only. Robinsoni OS «Pane kinni 30 min / 1 tund / täna / Ava» and Lahtiolekuaeg still work
  (they go through api/schedule-v1898.php). New assets/site-v19240.css (Pappa: grey, no green). Juhend texts and the «pause» switch text updated.
  NOT closed: Peetri's own panel peetripizza.ee/app still has its own button — whoever knows the pizzeria's Peetri password can close there.
- (4) Journal of closings with WHO: new auth/os-tohusus-v19240.php, file private_data/closures-v19240-<id>.json (70 days). Fed from the existing
  minute reading of the site (api/site-status.php → pp1881_siteoff_sample, only inside the site's own opening hours). Who = Robinsoni OS (Pane kinni running),
  Lahtiolekuaeg (our schedule says closed) or «Pitseeria ise» (anything else). Gap > 10 min without a tablet ends a closing; < 1 min is ignored.
- (5) Robinsoni OS → Aruanne → new «Tõhusus» (after Tühistatud): per pizzeria for the chosen period — Lahti (opening-hours time minus OS/schedule closings),
  Ise kinni (minutes, % and times), Tell. tunnis, € tunnis; ranked by € tunnis. Under it «Kinni panemised» — last 15 closings (pizzeria, time, length, who).
  Hours count from the pizzeria's first order day. No preparation time and no average check (owner 17.12 removed them from OS). New assets/os-tohusus-v19240.css.
Owner 17.12 «Да и да» (workers know the Peetri password; they also switch delivery off):
- (3) New site switch «Ava ise 15 min pärast» ('reopen', per pizzeria, OFF by default; Robinsoni OS → Pitseeriad → Seaded → lülitid, copied with the others).
  The tablet's minute tick (api/schedule-v1898.php → pp19240_reopen) sends PUT /api/pizzeria {"is_temporarily_closed":false} when a closing by
  «Pitseeria ise» is 15 min old inside opening hours and the last site reading is fresh (< 3 min). Never for Robinsoni OS / Lahtiolekuaeg closings.
  At most one try per 5 min (private_data/reopen-v19240-<id>.json). Site journal action 'reopen', Muudatused «Avatud ise (15 min kinni)».
  Not tested on the live site yet — first test together with the owner.
- Delivery: api/site-status.php also records delivery_available=false inside opening hours (only where delivery was on in the last 14 days).
  Tõhusus shows «Kuller väljas» (column only when it happened); Kinni panemised lists those lines too. Delivery is not switched back on by us.
- Only the new 'reopen' switch writes to peetripizza.ee (OFF by default). No customer data. Kitchen main screen, LIVE, Valmis/Üle antud, printing, dough untouched.
- Tests: new tests/api/v19240.py (22 checks); tests/browser/run-tests.js — Ooteaeg window shows the state without a switch.
## 19.23.0 — 2026-12-17 (кухня: половинки «Half and half» на карточке и чеке)
Owner 17.12 «И что за half and half pizza?» (order #261216-2: the card said only «SÕ Half and half»). It is a site product: one pizza, two halves.
- The site sends `pizzas[].halves` (seen in order-shape 30.11), LIVE ignored it. api/live-normalize-v150.php now reads it (`pp19210_halves`):
  a list of halves or {left,right}/{first,second}…; a half = a name or {name|pizzaName|pizza:{name}…, toppings[] (isOriginal=false → «+», isRemoved → «−»),
  addedToppings[], removedToppings[]}. Each half → «½: Margherita + jalapeño − sibul» in the product line. The inner shape is GUESSED (read-only, nothing is written).
- Card (assets/app-core-v141.js pp178Parse): «½ …» chip per half (class pp19210-half). New assets/half-v19210.css (last link in dashboard.php): each half is its own
  dark 18 px line under the pizza name, no box. Valmis · üle antud cards use the same parser (plain chip there).
- Ticket (assets/print-v169.js html()): each half on its own «½  Margherita + jalapeño» line, first under the pizza (POOL row).
- api/order-shape.php (Seaded → Tellimuse väljad): `halves` is shown three levels deep (a half and its toppings), same filters, no customer fields —
  open it while a «Half and half» order is on the site to confirm the shape.
- Pizzas without halves: no change. Kitchen screen layout, buttons, LIVE, statuses untouched.
- Tests: tests/browser/run-tests.js — new «v19.21: Half and half» test. Version 19.23.0: 19.21.0 (OS phone) and 19.22.0 (toppings) came first.
## 19.22.0 — 2026-12-17 (кухня: добавки без кружков, плотнее в Valmis · üle antud, «Pere Õ» целиком)
Owner 17.12 «Уберем кружок где минус и плюс», «Там где добавки растяни чуток чтоб не так много текста было», «У напитков не понятно сколько они 0,5 или 0,33».
- Topping chips on the cards (and the Valmis copies): the round red/green badge behind − / + is gone, the sign stays as plain text in the chip colour («− SIBUL», «+ 2X PEPPERONI»). Chips and colours unchanged.
- Valmis · üle antud: the + / − chips start under the qty column and use the whole card width, so a pizza with many changes takes fewer lines.
- Valmis · üle antud: a long size code («Pere Õ», «Pere P») got cut («Pere Ô»): it now has a smaller font and fits.
- Drinks: the volume (0,5 / 0,33) is not in our data for Bolt/Wolt drinks like «Coca Cola or Pepsi» / «Water» — the name has none and the site sends no size we read. api/order-shape.php now also shows up to 4 drinks (simpleProducts) so we can see whether the site sends the volume in another field. Product fields only, no customer data.
- New: assets/mods-v19220.css (last stylesheet). Changed: dashboard.php (+1 link, version), assets/valmis-v1868.js (class pp19220-long on a long code), api/order-shape.php. Nothing new goes to peetripizza.ee. Version 19.22.0: 19.21.0 (Robinsoni OS on the phone) came first.

## 19.21.0 — 2026-12-17 (Robinsoni OS: на телефоне ничего не наезжает)
Owner 17.12 (iPhone screenshot of Täna → Pitseeriad kõrvuti) «Проверь чтоб на телефоне и планшете и компьютере не вылезало ничего».
- Cause: on the phone os-v1922 (2) gives every folded .daystable table the 62px first column meant for the date of Päevade tabel.
  Tables that start with a pizzeria name got it too, so the name ran over the money / hours / tubs.
- Pitseeriad kõrvuti (phone): «logo Name … Käive ▲▼» on line 1, «N tell. ▲▼ … ★ hinne» on line 2; a long name ends with «…».
- Lahtiolekuajad (phone): name on its own line, then the 7 days in one row with E T K N R L P above the hours.
- Tainas → Viimased tellimused (phone): name, then the two order days side by side with the day (E 14.12) above; before the day was not shown at all.
- Pitseeriad → Lülitid kõrvuti: opened, it made the whole page wider than the phone (half of the switches were cut off). Now the card keeps the screen width and the table scrolls sideways inside it, the name column stays.
- Only CSS: new assets/os-v19210.css, one <link> in omanik.php. Nothing removed, kitchen screen, LIVE, printing, dough untouched. Nothing new goes to peetripizza.ee.
- Checked: every OS tab (Täna, Täna 7 päeva, Aruanne 7/30, Tooted, Tainas, Pitseeriad, Seaded, Kuu, Bränd, Veel, one pizzeria, Video) with 12 pizzerias and long names on iPhone 13, Galaxy S8, iPhone 15 Pro Max, iPad Mini upright and landscape, 1280 and 1440 px: no text over text, nothing outside the screen.

## 19.20.0 — 2026-12-17 (Robinsoni OS: Seaded в порядке, меню разделов с иконками)
Owner 17.12 «Вкладку Seaded организуй красиво, а то в каше все. Сделай как в лучшей админке» → six points → «Päeva pakkumised отдельным пунктом! Везде добавь иконки» (all six + these two).
- Seaded is one menu of sections, each with an icon and one short line with its numbers: Köögile · Kontaktid · Juhatajad · Lisa pitseeriad · SMS kliendile (only while some pizzeria has SMS on) · Seadmed, then Päevapakkumised (opens the video page) and Kui midagi ei tööta (abi.php).
- Computer (900 px+): the menu on the left, one section on the right (the first when nothing is chosen). Phone: the menu; a tap opens the section, «‹ Seaded» goes back. Without JS every section shows under the menu.
- Every section has the same header: icon, title, one line. The doubled «Köögile» and the «+» glued to the titles are gone.
- Kontaktid and Juhatajad are two sections. Juhatajad: «+ Lisa juhataja» on top, the list under it.
- Köögile: what is on the kitchens now (teadaanne, ülesanded) first; «+ Uus teadaanne» / «+ Uus ülesanne» open the form.
- Süsteem → Seadmed (Omaniku seadmed + pizzeria count). Päevapakkumise video page has «‹ Seaded».
- All forms look the same (field height, labels, buttons).
- Same forms, same actions, same ?ok= codes and anchors (#koogile #kontaktid #juhatajad #lisa #sms #seadmed): the section with the answer opens after a save.
- New: auth/os-seaded-v19190.php (icons, which section to open), assets/os-v19190.css, assets/os-v19190.js. Changed: omanik.php (Seaded block, +1 require, +1 line of links, back link on the video page). Kitchen screen, LIVE, printing, dough untouched. Nothing new goes to peetripizza.ee.
- Tests: tests/api/v19100.py point 6 now checks the menu and sections (22/22). Version 19.20.0: 19.18.0 (Tainas) and 19.19.0 (kitchen) came first.

## 19.19.0 — 2026-12-17 (кухня: нет ошибки после скрытия окна)
Owner 17.12 «постоянно ошибка вылетает, если я скрываю окно на кухне (раздражает)».
- Cause: a hidden tab does not poll LIVE, and the browser often kills the request that was running at that moment. On return the kitchen
  showed «⚠ LIVE-andmed pole N sekundit uuenenud» / «Tellimusi ei uuendata» (pp164 bar), the red dot, «LIVE · VIGA» and could play the offline sound.
- Now: while the tab is hidden and for 20 s after it comes back a failed LIVE request is quiet (no error on screen, no sound) and is retried in 2 s.
  The data is still marked not fresh, so kitchen taps wait for fresh LIVE as before (18.46.3). A real outage still shows ~20 s after return.
- «Sessioon aegus»: the 2 minutes no longer run while the tab is hidden; they start again when it is back (v19.9 logic otherwise unchanged).
- Files: assets/app-core-v141.js (refreshLive, visibilitychange), assets/peetri-v164.js, assets/online-v142.js, assets/ops-v174.js + bundle app-b-v1767.js,
  dashboard.php (version, ?v). Card design, columns, printing, dough, Ooteaeg untouched. Nothing new goes to peetripizza.ee.
- Tests: tests/browser/run-tests.js — new «v19.19: hidden tab…» test.

## 19.18.0 — 2026-12-17 (Robinsoni OS → Tainas: vannid и кто сколько заказал)
Owner 17.12 «Не pakki а vanni, и почему не видно кто сколько заказывал?». Base: 19.17.0.
- Jahutatud dough is counted in tubs: «6 vanni», «13,3 pitsat / vann». Only jahutatud is counted (site product «jahutatud», our key «chilled»); frozen boxes and other products are no longer added to the tubs.
- «Järgmised tarned» read only our own dough list, which is empty because kitchens order in the Peetri panel → all «—». Now «Viimased tellimused»: the last two order days (E/K/R) with what each pizzeria ordered on the Peetri site (dough-site-days, v19.4.1) plus our own list. Most tubs on top.
- Pizzerias we cannot see (tablet not logged in to the Peetri site, no data) are one line at the bottom instead of «—» rows, and are not counted as «tellimata». «tellimata» = visible pizzerias without an order on the last order day.
- «Kes kui palju tellis»: «6 jahutatud» → «6 vanni».
- New: auth/os-v19180.php. Changed: omanik.php (Tainas tab only). Read only, nothing new goes to peetripizza.ee. Kitchen, LIVE, printing, dough ordering untouched.
- Tests: new tests/api/v19180.py (9/9 locally); v19130, v19120, v1901, v19100 pass.
## 19.17.0 — 2026-12-17 (Robinsoni OS: вчера у точек, без среднего чека и времени, волна на Käive)
Owner 17.12 (screenshot of Täna → Pitseeriad) «уберем 1 tahvlit 2-st võrgus, и добавим чтобы видно было сколько вчера».
- Täna, pizzeria rows: the yellow «N tahvlit M-st võrgus» chip is gone (the tablet count stays in Pitseeriad and on the pizzeria page).
- Under today's sum and «N tell.» a small grey «eile X €» (yesterday's money of that pizzeria, always shown, also 0 €).
Owner 17.12 «Уберем везде keskmine tsek и valmistamine! И на этой зеленой плашке маленький график для красоты волной!», «Это поднимем повыше».
- Robinsoni OS: «Keskmine tšekk» and «Valmistamine» removed everywhere: Täna facts, Aruanne tiles, Päevade tabel column «Keskmine», Pitseeriad kõrvuti columns, Kuu aruanne A4 (tiles, Brändid and Pitseeriad columns, footnote). Excel export keeps its columns (for the accountant). Kitchen Statistika untouched.
- Aruanne: the green «Käive» tile has a small smooth wave of money per day of the period (decoration, no numbers). New assets/os-v19170.css.
- Aruanne: «Päevade tabel» with «Lae alla» (Kuu aruanne A4, Excel) moved up, right under «Käive päevade kaupa».
- Files: omanik.php, auth/owner-v1869.php, assets/os-v19130.css (+1 rule), new assets/os-v19170.css. Kitchen screen, LIVE, printing, dough untouched. Nothing new goes to peetripizza.ee.
- Tests: tests/api/v19130.py — row expects «eile» and no «tahvlit»; Aruanne/A4 without the two tiles, wave, table order.

## 19.16.0 — 2026-12-17 (кухня: снова две колонки, отданные — вниз)
Owner 17.12 about 19.15: «как было колонки, но переданные заказы убирать уже в 3 колонку (если их ещё не передали, то они остаются в 2 колонке)».
- Two columns again, full width as before 19.15: Uued tellimused · Valmistamisel. The third column «Üle antud» is gone.
- Kept from 19.15: a ready order waits for Üle antud in Valmistamisel under the cooking ones (yellow frame «VALMIS · OOTAB KLIENTI VÕI KULLERIT»).
- After Üle antud the order goes to the «Valmis · üle antud» block under the columns (31 days, full cards), as before 19.15.
- Changed: assets/valmis-v1868.js (ensureBox back to #pp157-ready-section, header back), assets/cols-v19150.css (one rule left), dashboard.php (?v). The old «Kolmas veerg» option (ops-v1763) is no longer hidden. Printing, LIVE, timers, Ooteaeg, site statuses untouched.
- Tests: tests/browser/run-tests.js — the v19.15 three-column test replaced by «v19.16: two columns…». Not run (owner: tests later).

## 19.15.0 — 2026-12-17 (кухня: три колонки)
Owner 17.12 «первый столбец новые заказы, второй готовящиеся и ждущие отдачи, как только нажали отдали — уходит в 3 столбик» → plan → «Го».
- Kitchen screen in three columns: 1 Uued tellimused · 2 Valmistamisel · 3 Üle antud. 1000 px and wider side by side, the same width; 761–999 px the third goes under the two; phone — under each other as before.
- Column 2: a ready order no longer moves to the block under the columns. It waits for Üle antud in Valmistamisel under the cooking ones, in the yellow frame «VALMIS · OOTAB KLIENTI VÕI KULLERIT» (the 18.68 place, valmis-v1868.js placeWaiting). Üle antud forwards to the real card as before (ops-v1711).
- Column 3 «Üle antud N» (today's count): the 31-day list (#pp1868-month) moved here from the block under the columns. Today open, older days folded, the same full cards as before (owner 17.12: «3 колонка с полными карточками»), one per row.
- The block under the columns (#pp157-ready-section) is hidden when empty, its hidden parts stay in the DOM. The old tablet option «Valmis tellimused: All / Kolmas veerg» (ops-v1763) and its swipe button are hidden, not removed (they would add a fourth column).
- New: assets/cols-v19150.css. Changed: assets/valmis-v1868.js (placeWaiting, ensureBox → third column), dashboard.php (+1 link, ?v). Buttons, printing, LIVE, timers, Ooteaeg, site statuses untouched. Nothing new goes to peetripizza.ee.
- Köögi juhend (19.14) still describes the board before this (ready orders in «Ootab üleandmist» under the columns) — update it next.
- Tests: tests/browser/run-tests.js — new «v19.15: three columns», 18.76 test now expects the ready card in Valmistamisel.

## 19.14.0 — 2026-12-16 (Köögi juhend в порядке)
Owner 16.12 «Приведи Köögi juhend в порядок, чтобы всё было и понятно». Base: 19.13.0. Only the sheet changed; kitchen screen, LIVE, orders, printing, dough untouched.
- Steps 3–4 follow the board since 18.76/18.68: «Ootab üleandmist» (Üle antud / Kullerile antud) and «Üle antud · 31 päeva» with ↶ Tagasi 10 s. «DEMO» → OFFLINE / LIVE. Login: the tablet remembers it (19.9), «Ühendan… / Sessioon aegus» = wait, do not press Logi välja.
- New boxes: «Ülemine riba» (☰, Ooteaeg 15–60 / AUTO, Kodulehel KINNI, OFFLINE/LIVE, Statistika) and «Erijuhud» (Ettetellimus, Kuller, Keeldu tellimusest, Omanikult: Selge / Tehtud / Hiljem).
- Card legend: KAASA / KULLERIGA, KASTMED · JOOGID, KLIENDI MÄRKUS, Wolt times, ★, «Tšekk ootab · Prindi uuesti». RULL / TASKU / PASTA labels. Menu: Tooted (two taps → OTSAS), Statistika (Prindi päeva kokkuvõte), Taigna tellimine, Boonused QR (18.99 flow), Seaded.
- «Kui midagi on valesti» shorter (4 rows) with a link to abi.php; the footnote one line. Pappa: brand words swapped in every text («ametlik paneel»). ET / RU / EN.
- Prints on two A4 pages (was one). Files: juhend.php, juhend-text-v1846.php, juhend-pappa-v1862.php, new assets/juhend-v19140.css. Tests: tests/api/v1847.py juhend checks extended.

## 19.13.0 — 2026-12-16 (Robinsoni OS: Täna pizzeria rows, Tühistatud shorter)
Owner 16.12 «Сделаем тут красиво, текст выровняем, лишнюю инфу уберем, и где маленькие графики у каждой точки» (plan of six → «Делаем»), «Tühistatud tellimused компактнее», «Это вообще уберем».
- Täna → pizzeria rows: a working pizzeria shows only a green dot after the name («Töötab» / «Töötab · andmed kodulehelt» gone; problem text stays: Tahvel pole võrgus …). Stars small under the name, no chip. «N toodet otsas» removed from the rows (it is in Tooted). «eile X €» removed. Right column one width on every row: sum, then «▲ % · N tell.» in one line. A small bar chart of the last 7 days' money (today in the brand colour, Pappa red) instead of today's hourly line, also on the phone. Red chips (Kodulehel kinni, Printer ei vasta …) unchanged, one line under the name.
- Aruanne → Tühistatud tellimused: one line «N tühistatud · € · % tellimustest (· N köök keeldus)» instead of four tiles; per-pizzeria lines only when they add something (2+ pizzerias and more cancels than pizzerias); one order = name + sum, below small date · #number · Saidil / Köök keeldus.
- Owner 16.12 «Вот это все можно сделать чтобы не так громоздко было?» → «Да»:
  - Seaded → Köögile (Teadaanne and Ülesanded) «Kellele»: one line «Kõik pitseeriad (N) · Muuda» instead of N checkboxes; Muuda opens them in two columns (three on a computer) with «Kõik» / «Mitte ühtegi»; the line says «M / N valitud». A form with nobody chosen is not sent (the server reads «nobody» as «everybody»). New assets/os-v19130.js (only .to13 fieldsets). Form fields and the handler unchanged.
  - Tooted → «Klient ei saa praegu tellida»: one closed line per pizzeria (logo, name, «N toodet»), a tap opens the products as small chips; «Kõigis pitseeriades» is the first such line instead of a text block. The same line + chips in one pizzeria's page (?v=koht). Anchors #off-<id> / #koff-<id> kept.
- Aruanne → «Millal klient tellida ei saanud» removed (the site samples are still recorded by api/site-status.php, nothing deleted).
- New: auth/os-points-v19130.php, assets/os-v19130.css, assets/os-v19130.js. Changed: omanik.php. Kitchen screen, LIVE, orders, printing, dough untouched. Nothing new goes to peetripizza.ee.
- Tests: tests/api/v19130.py (mock data only), in run-all; tests/api/v1901.py checks the green-dot row instead of the removed text.

## 19.12.0 — 2026-12-16 (Robinsoni OS: Kuller ootab)
Owner 16.12 «Новое, старое не предлагай» → picked 3 of six.
- Täna, under «Pitseeriad kõrvuti»: a closed fold «Kuller ootab» (7 päeva). One row per pizzeria with courier orders: Kulleri tellimusi · Tavaliselt ootab (median minutes from Valmis to Üle antud) · Üle 15 min. The pizzeria with the longest wait gets the red mark (only when two or more have data). No courier orders → no fold.
- Read only, from files the kitchens already keep 31 days: private_data/handed-<id>.json (ready_at, handed_at, serving) and pickup-<id>.json (who pressed Üle antud). Left out: automatic handovers («Peetri paneel», «Automaatselt»: their time is the ready time), waits under 0 or over 120 min (forgotten button). No customer data read out, nothing stored, nothing sent to peetripizza.ee.
- New: auth/os-courier-v19120.php. Changed: omanik.php (+3 lines). Kitchen screen, LIVE, orders, printing, dough untouched.
- Tests: tests/api/v19120.py (mock data only), in run-all.

## 19.11.0 — 2026-12-16 (Robinsoni OS: Muudatused, Lülitid kõrvuti, Seaded короче)
Owner 16.12 «Еще предложишь по админке» → picked 1 and 2 of six; from the next six «6» (Seaded shorter, chosen on the card).
- 1 Muudatused: who changed what, and when, kept 31 days (last 1500 lines) in private_data/os-log-v19100.json (auth/os-log-v19100.php). Logged: every site switch (pp1843_set_switch, only when the value really changes; from the OS = «omanik», from the kitchen = «köök»), brand, name, hide/show/add, Lahtiolekuaeg, OS KINNI / Ava / Ooteaeg, kitchen KINNI / avatud toggle (api/site-control-v1884.php, only after the site said yes), switches copied, Juhataja added / removed (name only). No customer data, passwords or tokens. A failed log write never stops the change.
- Pitseeriad: under the summary two closed folds for the owner only: «Lülitid kõrvuti» (table pizzerias × 8 site switches, ● sees / · väljas, the name opens that pizzeria's Seaded) and «Muudatused» (last 40 for all). Each pizzeria's Seaded fold ends with its own last 12 changes. A Juhataja sees neither.
- New: auth/os-log-v19100.php, assets/os-v19100.css. Changed: omanik.php, auth/official-v1843.php (+3 lines), api/site-control-v1884.php (+1 line). LIVE, orders, printing, dough untouched. Nothing new goes to peetripizza.ee.
- 6 Seaded: four closed folds instead of a long page: Köögile · Kontaktid ja juhatajad (kitchen contacts + Juhatajad) · Lisa pitseeriad (with Peidetud) · Süsteem (SMS kliendile when on, Omaniku seadmed, Süsteem, links). Each summary has one short count line. After a save the fold with the answer opens (by the ?ok= code); old anchors #kontaktid #juhatajad #lisa #sms #seadmed stay. Forms and handlers unchanged.
- Tests: tests/api/v19100.py (21/21, mock site only), in run-all.

## 19.10.0 — 2026-12-16 (кухня: видно, если чек застрял в очереди)
Owner 16.12 «И посмотри на там на кухонном планшете можно еще поменять», then «Все» of six.
- 3 A ticket that waits in the print queue (tablet → kitchen computer / Windows agent) over 60 s puts a quiet line «Tšekk ootab · Prindi uuesti» on its card (also on the Valmis copy). «Prindi uuesti» puts the same job back in the queue with fresh tries (api/print-queue-v1822.php action `again`), so a second ticket never comes when the printer wakes up. A job that had used up its 3 tries and stayed «sent» forever is now freed this way. Queued ≠ printed: the line goes away when the kitchen computer takes the ticket, not when paper comes out.
- GET api/print-queue-v1822.php also returns `stuck` (job id, order id, number only; no customer data). New files assets/print-wait-v19100.js / .css (no animation, Pappa colours without green).
- Checked and not changed: 1 «Demokeskkond — ei muuda päris tellimusi» in the menu is already hidden (settings-v1846.css hides .drawer-bottom), the Tooted line «Kohalik märge…» too (ops-v1723.css). 2 CSS/JS compression is already on (assets/.htaccess since 17.14) and the service worker keeps every asset on the tablet. 4 card buttons are already 58–64 px high (Võta vastu / Alusta 64, Valmis 60, Üle antud 58, Prindi 60, phone 48).
- 5 and 6 (Keeldu / Wolt test order, Huawei scale and QR camera) are checks with the owner, no code.
- Tests: browser «v19.10» (serve.sh sets PP19100_WAIT_S=3 so the line shows after 3 s; production uses 60 s).
## 19.9.0 — 2026-12-16 (планшеты: без постоянного входа)
Owner 16.12: «сделай чтобы мне постоянно не надо было залогиниватся в планшеты», «Sessioon aegus» often after the tab was hidden. Picked 1, 2, 3 and 5 of six («Го»).
- 1 A remembered tablet is no longer forgotten after one odd answer of peetripizza.ee to the background login (404, 403 of its firewall, a maintenance page were all read as «wrong password»). It is forgotten only after 3 refusals spread over at least 10 minutes (auth/remember-v1846.php, deny_n / deny_first in its file; a good login clears them).
- 2 «Logi sisse» on the red bar (?aegus=1) never opens the password form on a remembered tablet: it logs in again, or goes back to the dashboard when it just logged in / the site does not answer yet. A remembered tablet whose own session is gone and that cannot log in this second gets a small «Ühendan…» page that reloads itself every 8 s (auth/relogin-wait-v1990.php, assets/relogin-v1990.css, no spinner) with a small «Logi sisse parooliga» link (?parool=1). Not remembered tablets work as before.
- 3 «Sessioon aegus» bar waits: it shows only when the same request (or LIVE) is still refused 2 minutes after the first 401; any good LIVE answer clears it. The first 401 also asks LIVE to refresh after 4 s, so the quiet background login runs at once (ops-v174.js and the same lines in app-b-v1767.js; app-b ?v=19.9.0).
- 5 Short login journal private_data/login-log-v1990.json (last 500 events: time, pizzeria id, event code, 6-letter device mark; no password, token, cookie or customer data). Read on the server: `php tools/login-log.php` (last 40 + today's count per pizzeria). Events: login_form, logout, session_end, restore_ok, relogin_ok/network/denied, denied_forgotten, hidden_forgotten, site_401(_gate/_left), aegus_ok/wait/form.
- Not taken: 4 (one shared login per pizzeria for all its tablets) — first the journal should show whether the site really pushes tablets out; 6 («Logi välja» with a second tap).
- Tests: tests/api/v1990.py (new, in run-all), v1846 expects the waiting page instead of the form while the site is down, browser v17.4 checks that the bar waits (PP1990_BAR_MS=3000 in the test). Mock upstream: mode login404.

## 19.8.0 — 2026-12-15 (чек: номер тише, − / +, kebab как пиццы)
Owner 15.12 (photo of two tickets): «номер заказа менее заметным, на чеке ilma (−) а lisa (+), kebabirull и tasku как пиццы».
- Order number: plain small line (full number kept, last part bold), no frame; the customer name is the headline now.
- ILMA / LISA chips replaced by a black «−» / «+» square, one line per item («− sibul», «+ 2x pepperoni», «+ jalapeno»); same toppings are merged into «2x». VAHETUS stays as it was.
- Kebabirull / Kebabitasku (and pasta, like on the card) print with the pizzas with a RULL / TASKU / PASTA chip and the size under the name, not under LISAKS.
- Only assets/print-v169.js changed (Chrome, print hub and the Windows agent all use its html()).

## 19.7.0 — 2026-12-15 (Robinsoni OS: Pitseeriad — можно управлять точкой)
Owner 15.12 «Pitseeriad посмотри там ничего нельзя менять … надо сделать полезным», then «Go все» (all six).
- Pitseeriad: every pizzeria is a row that opens (one open at a time is remembered across the 20 s live refresh). Closed row = name, status, «Lahti / KINNI kuni HH:MM» and Ooteaeg.
- 1 Settings of a pizzeria (brand, site switches, Lahtiolekuaeg, copy switches, setup link/QR, name, hide) moved from Seaded into its row (auth/os-point-v1970.inc.php, same forms; `back=kohad` returns there). Switch explanations hidden in the row (owner: less text). Seaded keeps only what is common.
- 2 Kodulehel: «Pane kinni 30 min / 1 tund / Täna» or «Ava kodulehel». The tablet does it on its minute tick (api/schedule-v1898.php) with its own panel login, only while «Pitseeria kodulehel sisse/välja» is ON (else a «Lülita sisse» button). KINNI ends by itself; «Ava» also opens a KINNI the kitchen made. The row says «Ootab tahvlit…», «Kinni pandud 11:15, avab ise 12:15» or why it failed.
- 3 Ooteaeg 15–60 from the OS: the tablet saves it like the kitchen header (AUTO off) and sends it to the site only through «Ooteaeg saidile».
- 4 «Kirjuta köögile…»: one line becomes a task for that kitchen only; the row shows «✓ tehtud 11:20 · Mari» or «ootab».
- 5 «Helista»: kitchen phone (own number in Seaded, else the phone from peetripizza.ee). Offline / not started: «Saada seadistuse QR» right there.
- 6 «Värskenda tahvel» (every tablet of the point reloads once) and «Proovitšekk» (one tablet sends a test ticket through the normal print queue).
- New: auth/os-remote-v1970.php (private_data/os-remote-<id>.json, os-phones-v1970.json), api/os-remote-v1970.php + assets/os-remote-v1970.js (tablet, every 30 s), assets/os-v1970.css.
- FIX: since 18.94/18.98 the kitchen tags for live-push-v1894.js and schedule-v1898.js sat inside the HTML comment in dashboard.php and never ran: OS Lahtiolekuaeg never closed anything and OS live numbers came only every 5 min. Now they run.
- Tests: tests/api/v1970.py (mock /api/pizzeria only while it runs), v1847 looks for the settings in Pitseeriad.
## 19.6.1 — 2026-12-15 (печать: «Prindi» с планшета снова до кухонного принтера)
Owner 15.12: «чеки почему-то не печатает» (с планшета). Агент и принтер работали: тестовый чек через очередь вышел за 3 с.
- Cause: the tablet decides «agent alive» from its last answer (checked every 30 s). After the tablet slept or the tab was in the background the answer was old, so «Prindi» went to the tablet's own Chrome print window instead of the kitchen printer.
- Now: when unsure, the tablet asks the server again (at most 4 s) before printing; an agent seen in the last 15 min counts. The kitchen computer (station) still prints itself as before.
- print-hub waits up to 10 min (was 60 s) for the late-loaded print-v169.js on a slow tablet.
- Files: assets/print-agent-v1862.js (recent(), fresh()), assets/print-hub-v1822.js, assets/print-v169.js.

## 19.6.0 — 2026-12-15 (Robinsoni OS: полоса периодов только в Aruanne)
Owner 15.12 (iPhone screenshot): «полоса на всех страницах почему-то».
- The big period bar (7 päeva · 30 päeva · See kuu · Eelmine kuu · Kogu aeg) is shown only on Aruanne.
- Tooted and Tainas: no bar on top. The panels that depend on the period (Mida müüdi, Kes kui palju tellis, Tainas ja pitsad) carry three small chips «7 päeva · 30 päeva · See kuu» in their own header; a tap keeps you on that panel (#anchor). «Klient ei saa praegu tellida» and «Järgmised tarned» are «now» and have no period.
- «Tainas ja pitsad»: the explanation line under the title is gone (owner: less text).
- New file assets/os-v1960.css.

## 19.5.0 — 2026-12-15 (кухонная Statistika красивее)
Owner 15.12 (iPhone screenshot): «сделай красивее, пиццерия работает с 9 до 23, графики по часам пустые; сегодня, вчера, этот месяц, прошлый месяц; оценки красивее, не видно какой клиент и что написал».
- Periods: Täna · Eile · See kuu · Eelmine kuu (7 päeva removed; api/kitchen-analytics.php already knew `lastmonth`, api/ratings-v1861.php learned it).
- Hours chart: only 9:00–23:00 (widens by itself if an order came earlier/later), number above each bar, busiest hour darker + line «Kõige kiirem tund».
- Month chart: every day of the month is a bar (days without orders are a thin line), labels 1, 5, 10…, line «Parim päev: 11. dets · N tellimust».
- Populaarsemad pitsad: top 6 with rank numbers.
- Klientide hinded: big score + three bars (Maitse/Teenindus/Tellimine); each review is a card with the customer's first name, stars, date/time/number, the written words in big type, what was ordered, low marks in orange/red. The first name and the order come from our own Valmis store (private_data/handed-<id>.json) for ratings saved before 18.95. Still no phone, address or email.
- New file assets/stats-v1950.css (overrides only); statistics-pro-v1800.js and ratings-v1861.js edited in place.

## 19.4.1 — 2026-12-15 (Robinsoni OS: меньше текста)
Owner 15.12 «посмотри что еще лишнего, много текста не хочу». Only words removed, nothing else changed.
- Täna: no «Eelmisel … selleks ajaks tellimusi polnud» (the empty card says it), no chart caption, «1 halb hinne →» instead of a sentence, «täna kõik lahti · peetripizza.ee lehelt» shown only when something is closed.
- Aruanne: no «7 päeva · ▲▼ võrreldes …» line, ranking keeps only «N tell. · min · ★», no «✓ … ei tühistatud …» sentence, «Kõik tooted →», reviews without «Kirjutatud teksti pole, ainult tärnid».
- Tooted: «+1» instead of «1 nimeta (nimi tuleb, kui …)». Tainas: «N tellimata» only.
- Veel: links without subtitles. Seaded: «Köögile» empty status hidden, the «Parool … SSH» row removed.
- Owner 15.12 «иконки пиццерий склеились, tooted много текста»: brand logo now before the name with an 8 px gap (Klientide hinded, Lahtiolekuajad, Tühistatud, kõrvuti tables); «Klient ei saa praegu tellida» shows 5 names per pizzeria and folds the rest under «+N» (Tooted and the pizzeria page).
- Owner 15.12 «не видно папа пиццерий»: a pizzeria the owner never set gets Pappa Pizza in Robinsoni OS from his pappapizza.ee list (name match), and Pappa points show in OS even before their tablet ever logged in. Choosing «Peetri» in Seaded is now remembered, so the guess never overrides the owner. The kitchen keeps the stored brand only.
- Owner 15.12 «не видно кто сколько теста заказал»: Tainas → «Kes kui palju tellis» per pizzeria for the period (bar + products + last order). Source: GET /api/internal-orders/todays-orders (read only, the same request the kitchen dough page makes) with the remembered pizzeria login, ≤ 1×/5 min per pizzeria, only while Tainas is open; kept per day in private_data/dough-site-days-<id>.json (120 days). The kitchen dough page fills the same file. «Tainas ja pitsad» uses it too.
- Täna: the «N halb hinne →» line removed; «Eile N €» small under today's revenue and «eile N €» under each pizzeria's «N tell.».
- Kitchen Seaded (owner «покомпактнее и красиво»): Töökoha seadistus, Köögi juhend, Kui midagi ei tööta are one card with three rows (no subtitles, buttons right); Versioon and Toimingute kontroll hidden (kept in the page, other scripts use them). assets/look-v1941.css.

## 19.4.0 — 2026-12-15 (Robinsoni OS: страница пиццерии, офлайн свёрнуты, человеческие пустые экраны)
Owner 15.12 picked 6, 4, 2 from the next pack. Kitchen not touched.
- (2) Täna: offline pizzerias that sold nothing today go under one line «N pitseeriat võrgust väljas ▸» (opens on tap, stays open on the 20 s refresh).
- (4) Tap a pizzeria row → its own page (?v=koht&id=N): today / orders / 7 days / stars, today's line vs last week, last 7 days one line each, popular pizzas, what the customer cannot order, tablets and printer. Managers see only their own pizzerias.
- (3) Pizzeria page: «Kliendid · 30 päeva» — stars and the latest customer words of this pizzeria only.
- (5) Pizzeria page: «Seaded» button opens this pizzeria's switches in Seaded right away (?v=pitseeriad&open=N#pN), owner only.
- Owner «оценки выровняй»: review cards everywhere = score column on the left, name / date / words / Maitse-Teenindus-Tellimine in one straight column.
- (6) Empty states in plain words with an icon: «Täna veel tellimusi pole. Eelmisel teisipäeval tuli esimene tellimus kella 11 paiku.», Aruanne without orders, no pizzerias yet.
- Fix: 19.2.1 lost the braces around «N toodet otsas» on Täna, so every row showed it.
- Files: `assets/os-v1923.css`, `pp1922_pizzas` in `auth/os-v1900.php`, `omanik.php`.

## 19.3.0 — 2026-12-15 (Robinsoni OS: дизайн-пакет из 6)
Owner 14.12 «давай еще 6» → the six from the offered pack. Looks only, kitchen not touched.
1. Täna shorter on the phone: tighter hero, smaller tiles, brands in one row, lower chart — the pizzeria list starts on the first screen.
2. Päevade tabel on the phone: one line per day «E 14.12 · 33 687 € · 1024 tell.».
3. Aruanne ranking = the same rows as Täna (place medal, logo, name, money ▲▼, small facts), no bars.
4. Phone menu: Täna, Aruanne, Tooted, Pitseeriad, Seaded + «Veel» (Tainas, Bränd, Kuu aruanne, Päevapakkumise video). Computer keeps all tabs.
5. Kuidas telliti: one calm line, only the ways that were used.
6. One heading size, one panel padding and gap, even number columns on all tabs.
- File: `assets/os-v1922.css`; small markup in `omanik.php` (?v=veel, tab classes, svc22), `auth/owner-v1892.php` (logo before name), `assets/os-v1900.js` (swipe/pill only over visible tabs).

## 19.2.1 — 2026-12-14 (Robinsoni OS: пиццерии в ряд, без лишнего)
Owner 14.12 (iPhone screenshot): «Пиццерии сделай в ряд, те что не были ещё в сети не выделяй, зачем этот текст, проверь всё». Kitchen not touched.
- Täna → Pitseeriad: one white list, one row per pizzeria (medal/place, name, small day line, only facts that need attention, today's money with ▲▼), biggest money first. No coloured bars; offline = grey dot. «Tahvlit pole veel olnud…» line removed. ▲▼ hidden when today is 0 €.
- Charts with more than 4 pizzerias are drawn per brand (Peetri green / Pappa red) instead of 15 colours.
- iPhone: page no longer slides under the status bar (safe-area strip); period buttons stay in one line; 3 KPI tiles in a row.
- Pitseeriad tab: rows instead of red cards, working ones first, offline not highlighted, no duplicate text («Pole ühenduses» once), «vajab pilku» only for real warnings.
- Seaded: full pizzeria name on the phone, chips under it. Tainas: «pole tellitud» wall → calm grey dash, one line per pizzeria.
- Owner «очеловечь везде текст»: plain words instead of jargon — «Tahvel pole võrgus», «Tahvel ei näe uusi tellimusi», «Viimati võrgus 5 h tagasi», «3 toodet otsas», «2 tšekki ootab printerit»; working pizzerias show only «Töötab»; «nõrgim» tag dropped; no ▲▼ when the period has 0.
- Tooted: «Kodulehel otsas» → «Klient ei saa praegu tellida», one row per pizzeria with the product names, what is off everywhere on one line on top, how to bring it back.
- Aruanne: «Populaarsemad pitsad» top 10 of the period (drinks, dips, desserts left out), link to all products.
- Pappa list from the owner (pappapizza.ee: Järveküla, Mere pst, Nõmme Pärnu mnt 326, Puru tee 1, Randvere, Riia 7, Riia mnt 35, Tallinna 8, Veskimöldre): «Lisa pitseeriad» preselects Pappa for them; Seaded shows «Need on Pappa Pizza pitseeriad? … Jah, märgi Pappaks» for already added ones (owner only, nothing changes without the tap). `pp1921_pappa_guess` in `auth/os-v1900.php`.
- File: `assets/os-v1921.css` (+ small markup changes in `omanik.php`, `auth/os-v1900.php`).

## 19.2.0 — 2026-12-14 (Robinsoni OS «люкс» + Brand book)
Owner 14.12: «сделай все супер люкс, эффекты слайды графики, дорого и лучше всех» + «добавим brand book». Six options with pictures, owner picked all six. Kitchen (LIVE, orders, print) not touched.
1. Täna hero «private bank»: deep emerald with soft light, gold hairline, numbers in glass tiles, Inter font served from our server (`assets/os-v1900/`, SIL OFL).
2. Money and counts run up to their value once on open (0.8 s); on the 20 s live refresh a changed number glides to the new one (0.5 s). No blinking.
3. Charts draw once on open (day line left→right with gradient underneath, Aruanne columns grow from the bottom); a gold ruler + white tooltip follow the mouse / finger on the day chart.
4. Tabs: one pill slides to the pressed tab, the page comes in from that side, calm grey blocks if the next page takes longer than 0.25 s; on the phone a sideways swipe opens the next / previous tab.
5. Täna → Pitseeriad as a showcase: cards in a grid (phone: sideways strip that keeps its place on refresh), medal 1/2/3 by today's money, small line of today's orders in the brand colour.
6. New tab «Bränd» (brand book): logos to download, colours with codes (tap = copy), font, rules, «Prindi / salvesta PDF». Robinsoni OS login and kitchen Halduskeskus (`assets/admin-v1900.css`) in the same style; Pappa points get it in deep red.
- Effects run only once when a page opens (body.intro99) and are switched off when the phone asks for less motion. After the intro <main> is left exactly as the server sent it, so the live refresh still swaps only when data changed.
- Files: `auth/os-v1900.php`, `assets/os-v1900.css`, `assets/os-v1900.js`, `assets/admin-v1900.css`, `assets/os-v1900/` (Inter woff2 + licence).
## 19.1.0 — 2026-12-14 (Robinsoni OS живая без планшета)
Owner 14.12: Robinsoni OS numbers froze whenever the kitchen tablet was closed (OS was fed only by the tablet's sync). Now OS reads the pizzerias' orders from peetripizza.ee itself. Only reading.
- When a tablet reads LIVE, the peetripizza.ee login it uses is kept for that pizzeria in `private_data/os-feed/<id>.json` (0600, folder closed to the web; PHP session files already held the same value). No password is stored.
- While Robinsoni OS is open (its page refreshes every 20 s), the server does `GET /api/orders` with that login at most once a minute per pizzeria, all pizzerias in parallel (≤ 8 s), and writes the same numbers the tablet writes: sums, kaasa/kuller/kohapeal, pizzas, products, stars, cancelled/payment. Same order id from tablet and server = one order.
- A pizzeria whose tablet LIVE is fresh (≤ 90 s) is not read in addition. Login expired on the site (401/403) → not used again until the tablet logs in; the card says «saidi sisselogimine aegunud». Hidden pizzeria or 3 days without a good read → the kept login is deleted.
- Täna card: tablet closed but the site read in the last 3 min → green «Tahvel kinni · andmed saidilt» instead of «Pole ühenduses».
- Optional, so the numbers move even when nobody has OS open: cron every minute `php …/peetripizza/tools/os-feed.php -q`. Without `-q` it prints what it read.
- The analytics store of `api/kitchen-analytics.php` moved unchanged into `auth/analytics-store-v1901.php` (one function used by the tablet and the server). Kitchen screens unchanged.
- Files: `auth/os-feed-v1901.php`, `auth/analytics-store-v1901.php`, `tools/os-feed.php`, `api/live.php` (+2 lines), `api/kitchen-analytics.php`, `omanik.php`. Tests: `tests/api/v1901.py` (19/19, mock site only).

## 19.0.1 — 2026-12-14 (OFFLINE-näidistellimused nagu päris LIVE, juust eesti keeles)
Owner 14.12: «Демо данные устарели» (kitchen tablet, for showing the app) + «видел soft mozzarella, переведи все начинки и где-то плашки вылезают с текстом».
- OFFLINE example orders rewritten in today's LIVE shape: full number YYMMDD-N with today's date (old ones showed «1 2 3»), kuller with address and customer note, «− SIBUL», «2X PEPPERONI», «+ JALAPENO», juustuäär, cheese swap «Pehme mozzarella», gluteenivaba, dip and drinks as own lines, Kebabirull (RULL) and Kebabitasku (TASKU). New storage key `pp-demo-showcase-v1901`, so tablets drop the old examples. The kuller example shows its address (card-v1834 reads the OFFLINE example too). Still local only, nothing goes to the site.
- live-normalize: cheese/sauce values and more toppings English → Estonian (soft mozzarella → Pehme mozzarella, grated → Riivitud mozzarella, vegan → Vegan juust, …).
- `assets/look-v1901.css`: «Alusta valmistamist» may wrap to two lines in narrow columns (was cut on an upright tablet); chips stay inside the card; 601–900 px the pizzeria name in the header no longer runs under the Ooteaeg button.

## 18.99.0 — 2026-12-14 (Boonused удобнее: всё в нашем приложении)
Owner 14.12: bonuses now go through scanapp.org (a free browser QR reader) + the Peetri bonus page; «У нас свой и огонь модифицируем его для удобства» → six options → «Го» (all six).
- 1: the newest closed till receipt that still has slices to add is picked itself; one big button «Lisa 2 lõiku». No browser confirm window: the first tap turns the button orange «Kinnita: lisa 2 lõiku · tšekk #4811» (5 s), the second tap sends. Right after a change nothing is pre-picked.
- 2: a customer with a free pizza opens on «Kasuta pitsasid» with the open receipt picked; otherwise «+ Lisa lõigud».
- 3: the camera opens by itself on the Boonused page (silent if it cannot; the button stays). After a change «✓ … Järgmine klient 3 sekundi pärast…», then back to the camera. A camera start that finishes after the customer opened is released.
- 4: name and balance big: «7 / 10 · veel 3 lõiku tasuta pitsani», or «23 lõiku» + green «🍕 2 tasuta pitsat valmis»; bigger 10-box row.
- 5: the kitchen Sees/Väljas row is hidden (not removed). Switched only in Robinsoni OS → Seaded → pitseeria → Boonused (was already there); when off the customer card says so.
- 6: «Täna: 12 klienti · +35 lõiku · 2 tasuta pitsat» under Boonused and a BOONUSED part in Päeva kokkuvõte (only when there is something). `api/bonus-v1843.php?a=today`, counts only in private_data/bonus-day-<id>.json (no customer, receipt or name).
- Files: `assets/boonused-v1843.js`, new `assets/boonused-v1899.css`, `api/bonus-v1843.php`, `assets/day-summary-v18470.js`. Bonus requests to Peetri unchanged; the switch stays OFF until the first real test together.

## 18.98.0 — 2026-12-14 (Robinsoni OS: своё время работы точек)
Owner 14.12: «из ОС чтобы можно было менять время открытия точек» → after «the site has no request for hours, our own schedule that closes the pizzeria on the site?» — «Да делаем».
- peetripizza.ee has no request to change opening hours (its own kitchen panel only shows them). OS → Seaded → each pizzeria → «Lahtiolekuaeg»: per weekday from–to or «Kinni»; empty = as on the site; the site's hours shown next to each day.
- The kitchen tablet asks our server once a minute (`assets/schedule-v1898.js` → `api/schedule-v1898.php`); outside the schedule the pizzeria is put KINNI on peetripizza.ee with the same request as the «Pitseeria kodulehel» toggle (PUT /api/pizzeria is_temporarily_closed) and opened again when the time comes.
- Acts only when the wanted state changes, reopens only what the schedule itself closed (a manual KINNI in the kitchen is kept), only while «Pitseeria kodulehel sisse/välja» is ON; several tablets — one acts (lock). Every real attempt goes into the site journal. Cannot keep a pizzeria open beyond the site's own hours.
- Täna → Lahtiolekuajad shows «OS 11:00–21:00» under the site hours where our own time is set.
- Files: `auth/schedule-v1898.php` (private_data/os-schedule-v1898.json, os-schedule-state-<id>.json), `assets/os-v1898.css`.

## 18.97.0 — 2026-12-14 (кухонный планшет: экран влезает, меню целиком, Boonused по центру)
Owner 14.12 (photos of the Kolde Huawei tablet, Android Chrome, landscape): «Экран слишком большой на планшете, хоть и стоит в настройках самый маленький! Левое меню на планшете обрезается! Бонусы как-то влево всё сдвинуто, сделай по центру, и логин там нужен? А то пол экрана закрывает».
- Ekraani suurus: the minimum was 80 % and the tablet sat on it. Now 50–130 %. With no saved value a tablet picks the size itself: about the width of a 1440 px screen (1067 px Huawei → 70 %, 1280 px → 85 %). Phone and computer: 100 % as before. A tablet that had the old minimum (80) gets the new auto size (70). The «70%» button = back to auto.
- How: on a tablet/phone (Android, iPhone, iPad, or any coarse touch pointer, so also Chrome „Desktop site“) the page is scaled by the viewport meta, like a bigger screen: fixed menu, dialogs, 100vh and media queries all stay consistent. On a computer, or if the browser ignores the meta (checked 0.5 s later), CSS zoom as before. New `assets/zoom-v1897.js`, loaded in `<head>` right after the viewport meta, so the first frame already has the right size. `ops-v1738.js` (and the same lines in `app-b-v1767.js`) only call it.
- Side menu cut: with CSS zoom 80 % the menu was 100dvh·0.8 high, ending at 80 % of the screen. With the viewport meta it is full height; in the CSS-zoom fallback `zoom-v1897.css` stretches it by 1/zoom.
- Boonused QR: one centred column (680 px), the second «KLIENDIBOONUSED / Boonused QR» title inside the panel is hidden. «Boonuste konto» row is hidden when the bonus account is connected. A remembered kitchen tablet now reconnects the bonus account itself with the kitchen password (bonus password = panel password, kept encrypted by remember-v1846, nothing new stored) — the password form shows only when that fails, as one short row. «Boonuste muutmine» switch and all bonus operations unchanged.
- Changed: `dashboard.php`, `assets/ops-v1738.js`, `assets/app-b-v1767.js`, `assets/boonused-v1843.js`, `api/bonus-v1843.php`. New: `assets/zoom-v1897.js`, `assets/zoom-v1897.css`.
## 18.96.0 — 2026-12-14 (Robinsoni OS: вкладки Tooted и Tainas, меньше лишнего)
Owner 14.12: «Tooded и tainas сделай отдельными менюшками чтобы не занимали место! Сверху уведомление о цифрах убери, номера версий убери, viimane 22h тоже убери, Mida vähe müüakse тоже убери! Päevade tabel оставь открытой».
- New tabs Tooted (`?v=tooted`: what is off on peetripizza.ee now + «Mida müüdi» top 40 for the period) and Tainas (`?v=tainas`: next two deliveries per pizzeria + «Tainas ja pitsad» for the period). Both have the period bar and refresh every 20 s. Moved out of Täna «Veel» and Aruanne. Phone bar: 6 tabs (5 for Juhataja), `assets/os-v1896.css`.
- Täna: «Tänased numbrid pole täielikud» banner removed; «Viimane … tagasi» and «Vana versioon» chips removed from pizzeria cards; the «Otsas N» chip opens Tooted.
- Version numbers removed everywhere in OS (Pitseeriad rows, tablet list, server line, Seaded → Süsteem).
- Aruanne: «Mida vähe müüakse» removed; «Päevade tabel» open by default.
- Täna chart (owner picked «C» of 4 drawn variants): orders growing through the day (green line + area), last same weekday grey, dashed forecast to closing time with «prognoos ~N õhtuks» (today so far + rest of last week's curve × today/last-week-so-far, clamped 0.3–3×). `auth/os-v1896.php` `pp1896_forecast`, `pp1896_cum_svg`; legend under the chart.

## 18.95.0 — 2026-12-14 (Robinsoni OS: профессиональный вид, кто оценил, почему старые данные)
Owner 14.12 after 18.94 (phone screenshot of «Kodulehel kinni või otsas»): «красиво графики, компактнее текст, kodulehel kinni otsas и Taignas ja pitsad компактнее красивее, иконки, профессионально; на главной старые данные; отметь Peetri и Pappa лого маленькими; оценки — не видно кто написал и что».
- Old numbers on Täna: the live server showed Kolde Selver 0/6 tablets online, LIVE 5 h old, last order 21 h ago — the kitchen tablet is the only source. Täna now says so on top: «Tänased numbrid pole täielikud. Köögi tahvel pole ühenduses: Kolde Selver (5 h)» while a pizzeria is open and its tablet has not sent for 15 min (`pp1895_stale`).
- Small Peetri / Pappa logo next to every pizzeria name (rank, compare, cards, reviews, tables): `assets/brand-{peetri,pappa}-v1895.png` instead of the «Pappa» text chip.
- Line icons in every section title on Täna and Aruanne (`pp1895_ico`, inline SVG).
- Less text: explanations under titles and footnotes hidden on Täna and Aruanne (data, buttons and forms stay).
- «Kodulehel kinni või otsas»: only pizzerias that had something, one line each: logo, name, red «Kinni 1 h · ~45 €», yellow «Otsas 61 toodet»; the product list folded behind «Mis oli otsas» as chips.
- «Tainas ja pitsad»: a card per pizzeria — big «32,9 pitsat / pakk», bar, packages and pizzas with icons; red when clearly below the others.
- Reviews (Halvad hinded, Viimased hinnangud): score + stars, the customer's first name and order number, pizzeria logo + name + time, the customer's words (or «only stars»), Maitse / Teenindus / Tellimine as chips (low ones red). First name only is now kept with new ratings (`pp1895_first_name`, no phone/address/email); older ratings show «Klient». Feedback text: any text inside the site's `feedback` is taken (exact key still unknown).
- Charts: wider day columns when there are few days, dashed light grid, rounded bars in lists.
- Phone top line: logo + «Online · time» only.
- New `auth/os-v1895.php`, `assets/os-v1895.css`, brand PNGs. Changed: `omanik.php`, `auth/owner-v1861.php`, `api/live-normalize-v150.php`.

## 18.94.0 — 2026-12-14 (Robinsoni OS — отдельная платформа)
Owner 14.12: «Robinsoni Restoranid сделать отдельной платформой для главных, для статистики и настройки всех точек». Six options offered, owner: «Делаем все».
- 1 Own address `https://www.crestudio.ee/peetripizza/os/` (new `os/index.php` runs `omanik.php`). Same server, same `private_data`, same one-command update. A direct visit to `omanik.php` (old phone icon, bookmarks, the hidden kitchen menu link) is forwarded to `os/` with its query.
- 2 Own session: cookie `PEETRI_OS` (path `/peetripizza/os/`, `auth/bootstrap.php` when `PP1894_OS` is defined). The kitchen session `PEETRI_STAFF` never carries owner rights any more; logging out of one does not log out of the other. The owner's 30-day device cookie `PEETRI_OWNER` is unchanged, remembered phones stay unlocked.
- 3 Own menu: Täna · Aruanne · Pitseeriad · Seaded; Video moved into Seaded («Video päevapakkumisele»). Top line = «Robinsoni Restoranid» mark instead of the kitchen's «Tellimused» link; no link to Halduskeskus. The Halduskeskus card «Robinsoni Restoranid OS» is hidden in the kitchen (`if(false)`, kept).
- 4 Own home-screen icon «Robinsoni OS» (R + OS, forest green): `os/manifest.php` (PHP, because the site denies `*.json`), `assets/os-icon-{192,512,maskable-512}-v1894.png`, `assets/os-apple-icon-v1894.png`.
- 5 New tab «Pitseeriad» (`?v=kohad`): every pizzeria as a card — tablets online / total, LIVE age, printer (PC agent or Chrome station, waiting tickets, error), old tablet versions; problems first; «Seadmed (N)» lists each device with last seen and version.
- 6 «Juhataja» passwords (Seaded → Juhatajad): name, password (8+), which pizzerias (none = all). A manager logs in on the same page with own password, sees Täna / Aruanne / Pitseeriad for own pizzerias only, cannot change anything (every POST except logout is refused), stays in 14 days. Deleting a manager ends their session at once. File `private_data/os-managers-v1894.json` (password_hash only).
- Paths: `omanik.php` redirects go to `./`, assets load from `../assets/`; `assets/owner-v18490.js` refreshes `./?v=punktid`; `assets/reel-v1883.js` finds its pictures next to the script; «Seadistus» links (`auth/setup-v1865.php`) drop `/os`. Tests: `omanik.php` → `os/`.
- Live (owner 14.12 «Данные постоянно должны обновляться, заказы суммы и режим онлайн»): Täna, Aruanne and Pitseeriad refresh every 20 s in place (new `assets/os-live-v1894.js`, swaps only `<main>`, folds stay as they were, paused while the screen is off); top line «● Online · 15:26:40» / «Ühendus puudub · viimati …» (static dot, no blinking). Kitchen: new `assets/live-push-v1894.js` sends the LIVE order list with sums to `api/kitchen-analytics.php` as soon as it changes (max once per 20 s) instead of waiting 5–10 min; same request and fields as ops-v1719 (which is not touched), no customer data.
- New `auth/os-v1894.php`, `os/index.php`, `os/manifest.php`, `assets/os-v1894.css`, icons. Changed: `omanik.php`, `auth/bootstrap.php`, `auth/setup-v1865.php`, `settings-pro-v1795.php`, `assets/owner-v18490.js`, `assets/reel-v1883.js`, `tools/omanik-seadista.php`, `dashboard.php` (version). LIVE, orders, timers, printing, dough untouched. Nothing new goes to peetripizza.ee.
## 18.93.0 — 2026-12-14 (Robinsoni OS Aruanne: одна страница, «Kogu aeg»)
Owner 14.12: «Aruanne ты так и не организовал, сделай все в ряд не по разным окнам. Отчет за все время тоже добавь на график».
- No Raha / Kliendid / Köök tabs any more: one page in order — numbers (Käive, Tellimusi, Keskmine tšekk, Pitsasid, plus Klientide hinne / Valmistamine when there is data), chart by pizzeria, Pitseeriad ranking, losses, busy hours, client ratings, products and dough (each panel only when it has data), Päevade tabel, Lae alla. Old `&t=` links simply show the whole page.
- New period «Kogu aeg» (`p=koik`): from the first day with orders, no ▲▼ (shows «alates …»), chart per week when longer than 90 days.
- Changed: `omanik.php`, `auth/owner-v1861.php` (PP1861_PERIODS + pp1861_period 'koik'), `assets/owner-v1890.css`.

## 18.92.0 — 2026-12-14 (Robinsoni OS Täna: ещё компактнее)
Owner 14.12 after installing 18.91 (phone screenshots): «Все также» — every pizzeria card still carried a 30–40 chip «Kodulehel otsas» list and the red alert repeated one line per pizzeria.
- Pizzeria card: «Kodulehel otsas» list → one chip «Otsas 34» in the facts line; tap opens «Veel → Kodulehel otsas» (full list, which pizzeria). «Vana versioon tahvlis …» footer → chip «Vana versioon 18.86.0».
- State text shorter: «Pole ühenduses», «LIVE vana».
- Red tablet alert and the «Eile …» line are not shown any more (owner 14.12 screenshot: «Это не надо»). Tablet state stays as a chip on each pizzeria card.
- Period switch Täna / Nädal / Kuu / Kogu aeg (`?g=7|30|all`) now drives the whole top block: Käive, Tellimusi, Keskmine tšekk, Pitsasid and the brand split for the period, deltas vs the previous equal period (none for «Kogu aeg», shows «alates <first day>»). «Kogu aeg» chart: daily columns, weekly when longer than 90 days. Minute refresh keeps `g=all`.
- Days chart on the phone: fits the width (no clipping), no empty «Teised 0 €», pizzerias sorted by total, fewer date labels (shared `pp1861_days_svg`: one label per n/7 columns, last label not glued to the previous one).
- Aruanne (owner 14.12 «логичнее, не понятно что где»): one order on every part — period, the part's own numbers (Raha: Käive/Tellimusi/Keskmine tšekk/Pitsasid; Kliendid: hinne, only when there are ratings; Köök: Pitsasid/Tellimusi/Valmistamine), the comparison line «7 päeva · ▲▼ võrreldes …» visible again. Raha: chart by pizzeria in the same colours as Täna → «Pitseeriad» ranked list (new `auth/owner-v1892.php` pp1892_rank: €, ▲▼, orders, average, share, coloured bar) instead of the 6-column table → losses (Tühistatud / Kodulehel kinni only when there is something, else one ✓ line) → Päevade tabel → «Lae alla» (Kuu aruanne A4, Excel) at the bottom. Empty «Andmeid pole veel» panels hidden; phone tables three values per row; Tainas ja pitsad hidden when no dough was ordered through the app.
- Seaded (owner 14.12 «компактнее, смс пока уберем»): «SMS kliendile» panel and the per-pizzeria SMS switch hidden while SMS is off (module kept; shown again if a pizzeria still has it on). Köögile and Köögi kontaktid folded into one line each (opens itself after saving), contacts show filled rows + one empty. Pizzeria rows one line: name, «Lülitid 0/7», «Seadistus 1/5».
- New `assets/owner-v1892.js` (opens the fold on the chip tap). Changed: `omanik.php`, `assets/owner-v1890.css`, `assets/owner-v18490.js`, `auth/owner-v1861.php`; new `auth/owner-v1892.php`.

## 18.91.0 — 2026-12-14 (Halduskeskus: порядок и наполнение; Robinsoni OS компактнее)
Owner 14.12: «Организуй админку и как-то маловато всего». Six options offered, owner picked «Без 4» = 1, 2, 3, 5, 6 (not: site switches read-only in the kitchen).
- 1 One Statistika: the Halduskeskus tile opens the kitchen's own Statistika (`dashboard.php#statistika`, new `assets/stats-link-v1890.js`). `analytics-pro-v1795.php` stays (not linked, tests use it).
- 2 State on the tiles: tablets online / total, printer PC, server (api/system-health.php), what goes to the site, «Pitseeria kodulehel KINNI», orders and € today.
- 3 Order: Pappa points get «PAPPA PIZZA» and red on every side page (Halduskeskus, Tahvlid ja server, Süsteemi tervis, Statistika, Peetri Pizza sait); every side page goes back «← Halduskeskus»; Seadmed + Süsteemi tervis = one tile «Tahvlid ja server» (server line on top of the tablets page, details link).
- 5 «Minu pitseeria»: dough (next delivery, packages, status, next order day Mon/Wed/Fri, last delivery, button to Taigna tellimine); «Kodulehel»: today's hours / KINNI and what is off on the site (api/site-status.php), «Tagasi müüki» only for what this kitchen switched off itself and only with the owner's «Otsas» switch on (same api/site-control-v1884.php call as Tooted).
- 6 «Teated ja kontaktid»: open tasks, the owner's notices for 30 days (new log `private_data/owner-notice-log-v1890.json`, written by `pp1881m_notice_set`), tasks done (who/when); «Kellele helistada» with tap-to-call numbers, the owner fills them in Robinsoni OS → Seaded → «Köögi kontaktid» (`private_data/owner-contacts-v1890.json`, up to 6).
- Robinsoni OS (owner 14.12 «компактнее, слишком много текста, график только за сегодня»): the Täna chart has «Täna / 7 päeva / 30 päeva» (`?g=7|30`): days = revenue per pizzeria stacked in own colours, legend with each pizzeria's total, «Kokku · keskmiselt päevas · parim päev», day notes and tooltips as in Aruanne; the minute refresh keeps the period (`assets/owner-v18490.js`). Pizzeria cards: one line of small facts instead of 8 boxes, empty «—» facts not shown, problems yellow/red. Shorter «▲ 35% vs eelmine E samal ajal». Explanation lines (notes, panel descriptions, «Loeme alates versioonist 18.81») hidden or removed; data, buttons and forms unchanged (`assets/owner-v1890.css`).
- New `auth/admin-v1890.php`, `assets/admin-v1890.css/.js`, `assets/owner-v1890.css`, `assets/stats-link-v1890.js`. Changed: `assets/owner-v18490.js`, `settings-pro-v1795.php`, `devices-v1795.php`, `health-v1795.php`, `analytics-pro-v1795.php`, `site-sync-v1833.php`, `omanik.php`, `auth/owner-more-v1881.php`, `dashboard.php`. Nothing removed. No customer data. Nothing new goes to peetripizza.ee.
## 18.90.0 — 2026-12-14 (Taigna tellimine: без «Sama mis eelmine», без «Kokku pakendeid», понятная история)
Owner 14.12: «Taigna tellimine (sama mis eile уберем), kokku pakkendeid тоже, и историю заказов исправь».
- The «↺ Sama mis eelmine» button is gone: `assets/dough-v1916.js` is no longer loaded (file kept). The «Eelmine: N» hint under products stays.
- «Kokku pakendeid» total is hidden; Salvesta fills the bottom bar. `#total` stays in the page (dough-v169 writes into it).
- Tellimuste ajalugu: newest first; «K, 16.12» instead of 2026-12-16; «Tellitud 14.12 kell 10:20» instead of the date + hash id; product and amount in two columns (no bullets, no «pakendit»); cancelled greyed and crossed out; «Muudatuste ajalugu» only on really edited orders; 7-day summary without the package total.
- Changes in `assets/dough-v169.js` (renderHistory) + new `assets/dough-v1890.css`. Saving, editing, status buttons, 15:05 rules and Mon/Wed/Fri lock unchanged.

## 18.89.0 — 2026-12-14 (Seaded: тумблеры ровно, звук не спрятан)
Owner 14.12: «настройки тоже организуй, тумблеры и текст выровняй, звук там спрятан в Lisaks».
- Every switch row in Seaded: text left, switch right, on the phone too (before the switch fell under the text on narrow screens).
- Heli: no «Lisaks» fold. Its contents are always visible under a plain heading «Muud helid».
- The extra sound checkboxes are switch rows with a title and one short line: Kiire tellimuse heli, Korda heli iga 30 s, Ühenduse katkemise heli.
- Hidden: the lateness sound checkbox (does nothing since 18.69), the «Testi kiiret heli» button (hidden since 18.69, came back inside Lisaks) and two long notes.
- New `assets/settings-v1889.css` + `assets/settings-v1889.js` (loaded last). Same inputs, ids and saving; nothing removed. Rows hidden by older layers stay hidden (no `display` override).

## 18.88.0 — 2026-12-14 (Valmis · üle antud: ровная сетка карточки)
Owner 14.12 (phone photo): «Организуй текст чтобы понятно было, текст выровняй, сделай по красоте». Base 18.87.0 (PR #138, Alusta text).
- Head: time + KAASA/KULLERIGA left, sum + MAKSTUD right; name #number (★) on its own full line under them.
- Products: qty | code | name in fixed columns, so every name starts at the same place; the changes (− red, + green, Juust/Kaste yellow) sit on their own line indented under the name instead of wrapping under «1×».
- Foot: Saabus / Valmis / Üle antud / Kokku as even columns, small label over the bold time (phone: four equal columns; tablet/PC: times left, Kokku right).
- New `assets/valmis-v1888.css` (loaded after valmis-v1882). Changed: `assets/valmis-v1868.js` (rowHtml/itemHtml markup only: `.pp1888-mods`, `.pp1888-top`, `.pp1888-foot`), `dashboard.php`. Static, no animation; nothing sent to peetripizza.ee.
## 18.87.0 — 2026-12-14 (Alusta valmistamist: просто текст, без треугольника)
Owner 14.12: «на кнопочке Alusta valmistamist иконку треугольника изменить на что-то красивенькое». Four icon variants shown (fire, pizza slice, chef hat, play in a circle); owner chose «Давай просто текстом».
- The white ▶ in front of «Alusta valmistamist» on the order card (CSS border triangle from ops-v1741) is removed on every screen size (before only ≤389 px, look-v1849). Plain centred text; button size, colour and click handling unchanged. The pre-order start window button already had no icon.
- New `assets/alusta-v1887.css` (loaded last in dashboard.php). Pure CSS, static.
## 18.86.0 — 2026-12-14 (Kodulehel: Ooteaeg AUTO, pitseeria sisse/välja, Otsas kodulehele)
Owner 13.12 picked the «Сайт» pack (our three from the peetripizza.ee review). Requests read from the official kitchen panel script (www.peetripizza.ee/app, kitchen.*.js): PUT /api/pizzeria {is_temporarily_closed}, PUT /api/missing-toppings {missingToppingIds}, PUT /api/missing-simple-products {missingSimpleProductIds}. Not yet tried on the real site: first use together with the owner.
- Ooteaeg AUTO (Ooteaeg window → «AUTO»): the kitchen picks Ooteaeg from the products in work (Uued + Valmistamisel, pre-orders from their start; drinks, dips, boxes not counted): ≤5 → 20, ≤10 → 30, ≤15 → 40, ≤20 → 50, more → 60 min. Up after 1 min, down after 5 calm min (and ≥3 min after the last auto step). Choosing a value by hand turns AUTO off. Stored per pizzeria in `api/wait-time.php` (`auto`; `{auto:bool}` / `{minutes,auto:true}`), so all devices agree; same value is never sent twice. Reaches the site only with the existing «Ooteaeg saidile» switch. Header caption shows «Auto».
- Pitseeria kodulehel sisse/välja (switch `pause`, OFF by default, Omaniku keskus; owner 14.12: «Paus kodulehel уберем, сделаем там тумблер включение и отключение пиццерии»): in the Ooteaeg window one toggle «Avatud / KINNI» (confirm sheet) → PUT /api/pizzeria {is_temporarily_closed}. No timers, no courier pause. While closed (by us or by the Peetri panel) a red «Kodulehel KINNI» chip sits next to Ooteaeg (phone: thin bar under the header); tapping it opens the window.
- Otsas kodulehele (switch `otsas`, OFF by default): two taps on a topping / dip / drink in Tooted (hint «… · ka kodulehel») also put it into the site's missing list (current list read first, only one id changed); «Saadaval» and «Võta tagasi» put it back. Only for what our kitchen switched off (`private_data/site-otsas-<id>.json`); products the pizzeria never sells (missing before) stay hidden and are never switched on. `api/products-v1839.php` marks `ours`; `assets/products-v1839.js` keeps those in the list as Otsas and exposes name → site id.
- Every attempt goes to the site journal (Halduskeskus → Peetri Pizza sait: «Kodulehel kinni», «Kodulehel avatud», «Otsas kodulehel»). «Kopeeri need lülitid teistele» also copies `pause` and `otsas`.
- New: `api/site-control-v1884.php`, `assets/site-v1884.js`, `assets/site-v1884.css`. Changed: `auth/official-v1843.php` (switches), `api/wait-time.php`, `api/products-v1839.php`, `assets/products-v1839.js`, `assets/site-sync-v1833.js` (labels), `auth/owner-v1871.php`, `omanik.php`, `dashboard.php`, `site-sync-v1833.php`.
## 18.85.0 — 2026-12-13 (вход: свои точки сверху, кнопка всегда видна, Pappa до конца, форма короче)
Owner 13.12 picked login items 1–4. Base: 18.83.0 (18.84.0 = PR #134, чек). New `assets/login-v1884.css` + `login-v1884.js`, loaded last in index.php.
- 1. Own points first: the points set up on this server (`data-own`) are shown; the site's other pizzerias wait behind «Näita kõiki pitseeriaid (N)». The chosen point and the one used last on this device always stay visible. No own points → the whole list as before.
- 2. Even list: one column of equal 60 px rows, scrolling stops on whole rows (scroll-snap), no tile is cut. The login button is sticky at the bottom of the screen on tablet/PC when the page is taller than the screen.
- 3. Pappa: date and clock white (were mint green), red button shadow and red hover (hover was green), tab title «Pappa Pizza — …», tab icon, home-screen icon/manifest and browser bar colour follow the chosen Pappa point.
- 4. Shorter form: the 🔒 text moved to the foot of abi.php (ET/RU/EN), «Jäta see seade meelde» is one plain tick line (still on by default), the two help buttons are two plain links in one row («Köögi juhend», «Kui midagi ei tööta»).
- Login itself, passwords, remember-device and the posted fields are unchanged.
## 18.84.0 — 2026-12-13 (Чек: пакет из шести от 30.11)
Owner 13.12 picked «Чек» (the six-item receipt pack offered 30.11 with 18.32). Only `assets/print-v169.js` (`html()`), the same HTML goes to Chrome, the print hub and the Windows agent.
- (1) Plain cheese is not printed: already true since 18.35 (`pp178Parse` skips regular/tavaline), only real swaps (mozzarella, vegan…) stay under VAHETUS. No change.
- (2) Order number: the full number stays (owner 18.35 «номер полным»), the date part `261213-` small, the order number 22 px (was 15 px).
- (3) Phone 10 px regular under the name (was 12 px bold), the name stays the main line.
- (4) «Valmis 18:25» / «ETTETELLIMUS 18:20» in a 2 px frame like the number; the row wraps on 58 mm so a pre-order frame never runs off the paper.
- (5) Boxes on the pizza line: an outlined chip after «SUUR · ÕHUKE» — «2 KARPI», «BRÄNDIKARP», «2 BRÄNDIKARPI» (one plain box for one pizza is not printed; eat-in: none). The KARBID line at the bottom is gone.
- (6) No «* * *» at the end and no empty bottom margin (`@page` bottom 0, no padding): the ticket ends with the last line.
- Static print only, no animation. MAKSE stays off.

## 18.83.0 — 2026-12-13 (Robinsoni OS: päevapakkumise video)
Owner 13.12 «Добавим это в omaniku keskus» (the offer clips made for Facebook in the project thread). Base: 18.81.0 (18.82.0 = PR #132, other thread; whichever merges second bumps version/CHANGELOG/manifest).
- Robinsoni OS → new tab «Video» (`?v=video`, 4th tab, bottom bar on a phone now has 4 columns): a 9:16 offer clip 1080×1920 for Facebook / Instagram.
  The form: Pealkiri (Lõuna / Nädala / Päeva pakkumine or Lõuna + Nädala), one or more pizzerias (name in the video, address, phone filled from the public peetripizza.ee list, editable), days and time, offer in big letters, up to 2 lines of text, 1–2 prices with SÕ/SP marks, an extra line, pizza photo (7 Peetri photos from peetripizza.ee, own photo from the phone, or none).
  Live preview on a canvas; «Salvesta video» records it in the browser (MediaRecorder, MP4 where the browser can, else WebM), «Salvesta pilt» saves one PNG frame. 1 pizzeria = 10 s, more = 3 s each + intro and end.
  Look of the Peetri Facebook posts: yellow, green logo, Montserrat, price in a green pill, phone of the pizzeria in the green band, end card «Telli KOHE» with the phone. Pappa points get the red Pappa look and logo. Motion: short slide-in, slow turn of the pizza; no blinking.
  The form is kept in the owner's browser (localStorage), so next week only prices change. Nothing is sent anywhere; the server only reads address + phone from peetripizza.ee/api/pizzeria-list (6 h cache `private_data/owner-video-v1883.json`).
- New files: `auth/owner-video-v1883.php`, `assets/reel-v1883.js`, `assets/reel-v1883.css`, `assets/reel-v1883/` (Montserrat 800/900, green logo, Pappa logo, pizza photos).
## 18.82.0 — 2026-12-13 (Valmis: те же иконки и зелёные коды, что в Valmistamisel)
Owner 13.12: «Иконки сделай в valmis как в valmistamisel».
- `assets/valmis-v1868.js` (rowHtml/itemHtml): Valmis · üle antud cards use the same line SVG icons as the cards in work instead of 🛍 / 🚗 / 🍽 emoji: KAASA bag, KOHAPEAL fork, KULLERIGA car (label now KULLERIGA like the active card); KASTMED lines get the orange dip bowl, JOOGID lines the blue cup (same paths as ops-v1725 / ops-v1746).
- New `assets/valmis-v1882.css` (loaded after look-v1877): the type chip looks like the active card (grey with border; KULLERIGA solid blue, white text). Owner «Go»: pizza code chips (SÕ/VP/GV…) green #1b6b45 like the active card (Pappa: its brown); RULL/TASKU/PASTA stay brown. Look only, static, no animation; nothing else changes.

## 18.81.0 — 2026-12-13 (Robinsoni OS: tühistatud, Excel raamatupidajale, kodulehel kinni)
Owner 13.12 picked 3, 5, 6 of the owner pack. Base: 18.80.0 (18.79.0 = PR #129, 18.80.0 = PR #130 login).
- Functions, owner «Можно все» (all six), new `auth/owner-more-v1881.php`:
  1) Teadaanne (Seaded → «Köögile»): one line for all or chosen pizzerias, 1/3/7 days, `private_data/owner-notice-v1881.json`; the kitchen shows it in a quiet strip at the top of `<main>` (`assets/kitchen-msg-v1881.js/.css`, loaded last in dashboard.php), «Selge» hides it for that pizzeria, the owner sees who saw it.
  2) Ülesanded: text + optional due date + pizzerias, `owner-tasks-v1881.json` (45 days); kitchen «Tehtud» → done with time and the tablet's staff name. Kitchen API `api/owner-msg-v1881.php` (GET; POST seen/done with X-CSRF-Token). «Hiljem» hides the strip on that tablet for 2 h.
  3) Aruanne → Köök «Tainas ja pitsad»: packages delivered (our dough orders, not cancelled) vs pizzas sold, pizzas per package; red when clearly below the others.
  4) Aruanne → Köök «Mida vähe müüakse»: per pizzeria items under a fifth of its best seller + items sold ≥10 elsewhere and 0 here (kitchen keeps top 40 a day).
  5) Täna → «Lahtiolekuajad» (folded): week hours of every pizzeria from the public pizzeria list, today highlighted, «ajutiselt suletud».
  6) Päeva märge (Aruanne → Raha, «Lisa päevale märge»): `owner-daynotes-v1881.json`; ▼ marker + tooltip on «Käive päevade kaupa» (`pp1861_days_svg` optional `$notes`), list under the chart, «Märge» column in Päevade tabel, A4 Päevad, Täna «Eile» line.
  Täna also has a folded «Köögile» status (tasks waiting, notice seen N/M).
- Design, owner «Го все» (all six): Täna = one big number + Tellimusi / Keskmine tšekk / Pitsasid; «Tervis» table gone, its facts live in the pizzeria tiles (tablets, printer, last order, old version), tiles right under the hero; «Pitseeriad kõrvuti», «Tainas», «Kodulehel otsas» folded under «Veel» (owner-v18490.js keeps them open/closed across the 1-minute refresh). Aruanne split into Raha / Kliendid / Köök (`?t=`). Phone: Täna / Aruanne / Seaded as a bottom bar with icons. Overview sums in whole euros (`pp1881_eur0`), cents stay in tables, A4 and Excel. Seaded: one row per pizzeria (switches on, setup progress), opens on tap or by `#p<id>` (`assets/owner-v1881.js`).
- New `auth/owner-v1881.php` + `assets/owner-v1881.css`. Nothing is sent to peetripizza.ee. No customer name, phone, address or email is stored.
- (3) «Tühistatud tellimused» in Aruanne (+ one line on the A4 month): `api/live.php` passes every normalized order (cancelled too) to `pp1881_capture` → `private_data/orders-v1881-<id>.json` (day, time, number, amount, payment type, cancelled, 70 days; a `.sig` file skips the work when the LIVE list did not change). `official-status-gateway-v1768.php`: a verified «Keeldu tellimusest» marks the order «Köök keeldus» with the kitchen's reason (owner only, 120 chars). Others = «Saidil» (Peetri panel / customer). Orders that vanish from the site list without a cancelled status are not seen.
- `api/kitchen-analytics.php`: cancelled / refused orders are no longer counted as sales (they were synced while still new). Applies to the last 35 days that are recomputed; older days stay as they were.
- (5) «Excel raamatupidajale» (Aruanne bar + A4 month bar): `omanik.php?v=excel&m=YYYY-MM` → CSV with «;», decimal comma, UTF-8 BOM: one row per day per pizzeria (orders, revenue, average, pizzas, kaasa/kuller/kohapeal, revenue per payment type, cancelled), totals per pizzeria and all. Payment types counted from 18.81 on.
- (6) «Kodulehel kinni või otsas» in Aruanne: `api/site-status.php` (≈1×/min while a tablet is open) calls `pp1881_siteoff_sample` → `private_data/siteoff-v1881-<id>.json` spans for «temporarily closed» and each missing topping/product, only inside the site's opening hours; a gap > 10 min closes open spans. Names from the catalog the kitchen already loads. «Umbes kaotatud» = closed hours × usual orders in that weekday+hour (previous 4 weeks) × average check.

## 18.80.0 — 2026-12-13 (вход: левая половина по центру)
Owner 13.12: «Давай лого по центру и весь текст по центру с лева». Base: 18.78.0 (18.79.0 = PR #129).
- New `assets/login-v1879.css` (loaded last in index.php): on the wide two-column login (≥900 px: tablet landscape, PC) the logo, clock, date, «Köögi töölaud» and the greeting stand in one centred column in the middle of the left half. Phone header row unchanged. Only the look; the form, login, remember-device and brand switch are untouched.

## 18.79.0 — 2026-12-13 (Robinsoni OS без «Kuu eesmärk»)
Owner 13.12: «Kuu eesmark не надо». Base: 18.78.0.
- `omanik.php`: the «Kuu eesmärk» panel on Täna and the per-pizzeria «Kuu eesmärk … €» field in Seaded are gone, the save action too. Saved goals file (`private_data/owner-goals-v1871.json`) is left alone and simply not read; helpers in `auth/owner-v1871.php` stay (unused).

## 18.78.0 — 2026-12-13 (предзаказ: одна строка «alusta»)
Owner (photo of a pre-order card: «alusta 12:45» and «Alusta 13:25»): «Зачем там две alusta». Base: 18.77.0.
- `ui-v1912.js` (18.12) guessed the start as due time − current Valmistamisaeg (13:45 − 20 min = 13:25). Pre-orders since 18.55 carry their own start time and ops-v1728 already shows «alusta 12:45». ui-v1912 now skips (and removes) its guess when the card already says «alusta»; it still helps old pre-orders without a start time.
- ops-v1728 (+ same line in app-b-v1767): a day label in the past says «Eile» / date, not «Täna» (dd<=0 was «Täna»). The photo's «Täna» was right: order 261211-1 is for today 13:45 (made on 11.12).
- handed-site-v1876: a ready order from an earlier day is auto-handed only when it was ready at least 3 h ago (an order ready at 23:58 is not «yesterday's» at 00:30).

## 18.77.0 — 2026-12-12 (карточки: иконки одного типа, имена по словам, без MAKSA KOHAL; вчерашние готовые не висят)
Owner 12.12 (photo): «Иконки на карточках сделай одного типа, имена переносятся не красиво, Макса кохал не надо, только оставь Макстуд маленькими». Base: 18.76.0.
- Icons: phone button line icon (ops-v1736 + same line in app-b-v1767); grey 📞 after the name on ready cards / Väljastus and in the shown number → the same line phone (CSS mask); «⏱ Ootab …» → line clock (pickup-v155 + app-b: no emoji, class pp1877-wait; card-v1870 «Ootab üle 2 h» without ⏱).
- Names: overflow-wrap/word-break normal on the customer name (was overflow-wrap:anywhere → «Riisenber/g»); the order number goes to the next line instead.
- Payment: no red «MAKSA KOHAL · …» (card-v1870 pay()); every payment chip is small and quiet (MAKSTUD / KAART / SULARAHA). Köögi juhend text updated.
- Ready orders from an earlier day (photo: 261211-4/-5 still waiting next evening): handed-site-v1876 has no 12 h limit for site-handed orders and also marks a ready order from an earlier day as handed (source "old", actor «Automaatselt»). pickup.php dates an automatic handover at its ready time, so it lands on the right day in «Valmis · üle antud». Nothing goes to peetripizza.ee.
- New `assets/look-v1877.css`; waiting cards in the Valmis block min 440 px wide on the tablet.

## 18.76.0 — 2026-12-12 (готовые уходят из Valmistamisel; кебабирулл строкой как пицца)
Owner 12.12: «Когда заказ нажали готов он почему-то не уходит, так и висит!» + «есть готово, и есть отдали, это все надо»; «Кебаби руль тоже сделай как пиццы». Base: 18.75.0.
- Not a bug: since 18.68 ready-but-not-handed cards stayed in «Valmistamisel». Now `valmis-v1868.js` puts #pp1711-pickup at the top of the Valmis block (#pp157-ready-section, above «Valmis · üle antud») under «Valmis · ootab üleandmist N»; the «+ N valmis» badge at Valmistamisel is gone. Two steps stay (Valmis, then Üle antud / Kullerile antud); nothing new goes to peetripizza.ee. New `assets/valmis-v1876.css`. Falls back to the old place when the Valmis block is missing.
- Orders handed over in the official Peetri panel (owner: «нажимали наверно в официальном приложении»): live-normalize now sends `siteHanded` (site status completed / picked_up / delivered). New `assets/handed-site-v1876.js` marks such an order «Üle antud» on our server once (api/pickup.php, `source:"site"`, actor «Peetri paneel»): last 12 h only, only when the order has no pickup record (a Tühista here is respected). launch-v1833 does not send «completed» back to the site for those.
- Kebabirull / Kebabitasku / pasta: `pp1876Food()` in app-core (also `PPOrderInfo.food`) → a product line with a brown code chip RULL / TASKU / PASTA (size word SUUR/VÄIKE under it), not a «Lisaks» pill. Header chip «1 SP · 1 RULL». Not counted as pizza, no box. `ops-v1728` (+ same lines in app-b-v1767) keeps those lines and now moves the lines WITHOUT a code chip (DOM order ≠ items order); `ui-v1830` lays them out like a pizza on ready cards; `valmis-v1868` cards show the chip too. New `assets/food-v1876.css`. Print ticket unchanged.

## 18.75.0 — 2026-12-12 (SMS клиенту: принят + время, готов — даже когда страница Peetri закрыта)
Owner 12.12: «клиент должен знать, что заказ принят, когда будет готов и что готов — надо чтоб работало даже когда закрыто». Base: 18.74.0.
- peetripizza.ee has no push to the phone (its «Tellimuse staatus» page updates only while open), so OUR server tells the customer. New `auth/notify-v1875.php`, hooked into `api/official-status-gateway-v1768.php` (every tablet already calls it on Võta vastu / Valmis). Runs after the kitchen got its answer (FastCGI), never blocks or breaks a tap.
- «Võta vastu» → «Peetri Pizza: tellimus #261212-5 on kinnitatud. Valmib umbes kell 19:50. Anname teada, kui on valmis.» (time = the site's rounded wait; pre-order = its time; kuller = «Kuller toob selle umbes kell …» when the site gives delivery minutes). «Valmis» → «… on valmis! Ootame sind.» (kaasa only). Pappa points sign «Pappa Pizza». GSM-7 text (õ→o), one SMS each.
- SMS through Messente (POST api.messente.com/v1/omnimessage, Basic auth with the owner's API user). Optional free e-mail (PHP mail()) when there is no phone and the order carries an e-mail (not seen in Peetri data yet; the journal counts it).
- New per-pizzeria switch 'notify' «SMS kliendile» (OFF, two taps to turn on, never copied to others). Omaniku keskus → Seaded → «SMS kliendile»: API user/password (password never shown again; stored OUTSIDE the site folder in `peetri_notify_auth.json` when the server allows, else private_data), sender name, which steps, «Proovinumber» (only that number gets SMS, everyone else is skipped), «Saada proov-SMS», last 25 rows. Each order+step is sent once. Journal keeps only the last 2 phone digits.
- Not verified against Messente from the cloud (host closed here); first real SMS = the owner's own order in test mode.

## 18.74.0 — 2026-12-12 (Wolt times on courier cards)
Owner: «надо сделать чтобы мы видели тоже как далеко кулер и его номер для связи» → picked «Время + попросить Peetri». peetripizza.ee sends no Wolt courier phone or position (checked /api/orders and the official kitchen script), only `woltShipmentPromise` {pickup, dropOff{etaMinutes, scheduledTime}}, which the official panel shows as two HH:mm times.
- `api/live-normalize-v150.php`: new field `wolt` = {pickup, drop, eta} (epoch ms / minutes) from `woltShipmentPromise`; no promise id, nothing logged.
- New `assets/wolt-v1874.js/.css`: on a kuller card (Valmistamisel, and the ready copy) a quiet line «Wolt · kuller 16:25 · kliendil 16:43». Hidden 45 min after the drop time. Screen only.
- Courier phone / tracking link: written request for the Peetri developers (project file), nothing in the app until they send it.

## 18.73.0 — 2026-12-12 (проверка всех стилей и скриптов: ничего не мешает, всё ровно)
Owner 12.12: «проверь весь код все стили и скрипты чтобы все работало, ничего друг другу не мешало, все ровно чтоб было и естетично». Base: 18.72.0 (on top of #120 = 18.71 and #121 = 18.72).
Audit (tablet 1180, phone 390, kitchen PC 1280; all screens + abi, dough, juhend): no JS errors, no duplicate ids, nothing sticks out sideways, no clipped text, load has no flash. Found and fixed:
- Old look flashed on every Võta vastu / Valmis / LIVE change. A redrawn card was painted 4–5 times in a row half-decorated (raw phone number, no handset, «VALMIS · OOTAB…» strip, height jumping) while it slid to its column: ~10 layers each decorate in their own requestAnimationFrame after noticing the previous layer, plus 6 layers on 0–60 ms timers. New `assets/settle-v1873.js` (first script in head): a rAF asked for by a watcher inside a frame (or right after a redraw) runs in the same frame before paint; the timer layers (PP1734/1736/1740/1722/1723/1745) are run once at the end of that chain. Animation loops and timers are untouched (rAF from inside a rAF callback still waits for the next frame), max 8 rounds per frame, kill switch `localStorage pp1873-off=1`. Measured: the card now gets its final look in the first painted frame.
- Blinking/pulsing still left in rare states (owner rule: no blinking): LIVE dot «bad», LIVE button while connecting, Ooteaeg «hot», site danger badge, «heli vaigistatud» bar, late timer. `assets/look-v1873.css` stops the motion, colours stay.
- Phone header: OOTEAEG label sat on the top edge and «20 min» was wider than its box (look-v1873.css).
- Taigna tellimine: the sticky «Kokku pakendeid» bar let products show through. New `assets/dough-v1873.css` (solid white).

## 18.72.0 — 2026-12-12 (дип-соусы и напитки отдельно от начинок; без коробок в ÄRA UNUSTA)
Owner 12.12: «На карточках дип соуса и напитки сделай отдельной строкой, чтобы не путались с начинками, и когда нажимаешь готово в напоминании что положить коробки не надо». Base: 18.70.0 (18.71 = PR #120, other files).
- Found on the live site (products-v1839): dips (Dipikaste Küüslauk / Ranch, Chipotle Dip, Wings Dip) are TOPPINGS of the pizza on peetripizza.ee, so the card showed them as «+ Dipikaste Küüslauk» next to jalapeño. `api/live-normalize-v150.php`: a topping whose name has «dip» (added, not the pizza's own) leaves the topping list and becomes its own product line after the pizza, count × pizza quantity. The card's KASTMED group (18.37), ÄRA UNUSTA, the ticket and Valmis now treat it as a dip.
- Valmis · üle antud cards (`assets/valmis-v1868.js`, new `assets/valmis-v1872.css`): pizzas/other first, then KASTMED and JOOGID under their own labels, tinted like the active card. Old stored rows with a dip inside the pizza line also move it to KASTMED.
- ÄRA UNUSTA after Valmis (`ops-v1747.js`, same block in `app-b-v1767.js`): no box line any more. The unused Valmis-sheet reminder (`ops-v1729.js`) drops «karp» too. Drinks regex also knows «jook».
- Source checks 4/4 PASS (bundle-drift too). Full suites not run (owner: tests skipped).

## 18.71.0 — 2026-12-12 (Robinsoni OS: много точек сразу, выключатели всем, тесто, «Kodulehel otsas», «Eile», цель месяца)
Owner 12.12 picked «Сделать массовое подключение», then «Все» for the rest of the pack.
- Seaded per pizzeria: «Kopeeri need lülitid teistele» (two taps) gives every other pizzeria the same Tellimused saidile / Ooteaeg saidile / Taigen Peetrile / Boonused. Wolt kuller is never copied (it calls a real courier; some points have their own). «Kuu eesmärk» € per pizzeria (`private_data/owner-goals-v1871.json`, cents only).
- Täna: «Eile» line (revenue, orders, best and weakest pizzeria); «Kuu eesmärk» bars with the share done vs the share of the month gone (behind = amber); «Tainas» for the next two delivery days (Mon/Wed/Fri) per pizzeria, «pole tellitud» in red; «Kodulehel otsas» = everything switched off on peetripizza.ee in one list with the pizzerias (or «kõigis»).
- New `auth/owner-v1871.php`. API test v1847 38/38.
- Robinsoni OS → Seaded → «Lisa pitseeriad»: every pizzeria from the Peetri list that is not added yet, grouped by region, with a checkbox and a Peetri / Pappa switch per row (Pappa preselected when the name says Pappa). «Vali kõik», «N valitud», one «Lisa valitud» button. Hidden ones show «(peidetud)» and come back when picked.
- Server: `action=add-many` (CSRF, only ids from the Peetri list, max 100), same `owner-locations-v1847.json` as before; the old one-by-one `action=add` still works.
- New `assets/owner-v1871.css/.js`. Nothing is sent to peetripizza.ee. API test v1847 +4 checks.

## 18.70.0 — 2026-12-11 (Valmis · üle antud: карточки крупнее и информативнее)
Owner 11.12 (photo of the tablet): «Карточки уже готовых заказов можно сделать побольше и по информативнее?». Base: 18.69.0.
- `assets/valmis-v1868.js` rowHtml: one bigger card per handed-over order. Top: handed time, name #number, 🛍 KAASA / 🚗 KULLER / 🍽 KOHAPEAL, ★, sum with how it was paid (MAKSTUD / KAART / SULARAHA). Middle: every product on its own line with qty, code chip (SÕ/SP/…), and its changes: «− sibul» red, «+ 2x pepperoni» green, Juustuäär / Kaste yellow (parsed with pp178Parse, same as the kitchen card). Bottom: Saabus / Valmis / Üle antud times and «N toodet». No lateness, no animation, no buttons.
- New `assets/valmis-v1870.css` (bigger fonts: name 24px, products 19px; courier cards blue left edge, others yellow; phone layout).
- `api/handed-v1868.php`: product line kept up to 400 chars (was 160, changes were cut), body limit 32 KB. Old rows already stored show with what they have.
- Tests: new browser test v18.70.

## 18.69.0 — 2026-12-11 (Robinsoni OS: точки рядом, стрелки к прошлой неделе, плохие оценки, здоровье, месяц на A4; опоздания убраны везде)
Owner 11.12: picked 1, 2, 4, 5, 6 of the owner-page pack, not 3 («опоздания»): «Опаздания уберем вообще везде! Остальное делаем».
- Lateness is gone from every screen and paper. Kitchen: the timer stops at 00:00 / «JÄÄNUD 0 min» instead of «HILJA +3 min» (`app-core-v141.js` remaining(), `ops-v1728.js`); no red late frame, no «● HILINENUD» badge, the header «Hilinenud N» never shows (`urgency-late` is not set any more; past the time the card stays orange «KIIRE»); no late sound (`live-v154.js`, the «Üle aja läinud tellimuse heli» switch and «♫ Hilinenud» test are hidden); no red/orange «waited too long» on ready cards (`ops-v1711.js`, `home-v158.js`, `kitchen-v155.js`); the old urgency panels say «Jäänud 0 min» (`features-v147/148.js`). Statistika «Täna köögis» tile, the shift summary (screen + print) and «Päeva kokkuvõte» (line + ticket «Hiljaks jäi») no longer have it (`ops-v176.js`, `ops-v1711.js`, `day-summary-v18470.js`). Bundled files changed in `app-b-v1767.js` block by block (bundle-drift PASS). `ops-v1714/1719` not touched: their blocks with the old number are hidden by Statistika (18.0) and keep syncing analytics. Server still stores the order times (needed for cooking time); `late` stays in the API for old clients, nothing shows it.
- Robinsoni OS (omanik.php) has no «Hilinenud» any more (Täna facts, Aruanne KPI, table, note).
- (1) «Pitseeriad kõrvuti»: one table per pizzeria — käive, tellimusi, keskmine tšekk, valmistamine, hinne — in Täna (Täna / 7 päeva, kept on the minute refresh) and in Aruanne (the chosen period). The weakest value per column is light red; the pizzeria with most of them is marked «nõrgim».
- (2) Täna: every number (käive, tellimusi, keskmine tšekk, pitsasid, valmistamine) and each pizzeria's money has ▲/▼ % against the same weekday last week up to the same hour (orders by hour; money and pizzas scaled by that day's share of orders so far). Green better, red worse; for cooking time lower is better.
- (4) Aruanne «Halvad hinded»: every rating under 4 ★ in the period with order number, pizzeria, time, the three part scores and the customer's words. Täna shows a link when there were any in 7 days.
- (5) Täna «Tervis»: one row per pizzeria — tablet online, kitchen printer PC, app version vs the server, last order. Green / red / grey (not used there).
- (6) «Kuu aruanne A4» (Aruanne → button, `?v=kuu&m=YYYY-MM`): totals vs the previous month (this month vs the same days), brands, pizzerias with a total row, every day, kaasa/kuller/kohapeal, top 15 products, low ratings. «Prindi või salvesta PDF» → one A4 page.
- New `auth/owner-v1869.php`, `assets/owner-v1869.css/.js`. `owner-v18490.js` refresh keeps `&c=7`. Nothing is sent to peetripizza.ee, no customer data.

## 18.68.0 — 2026-12-09 (Valmis за месяц, неотданные в работе, цвета рамок, без сигнала за 5 мин)
Owner 09.12: «там где уже заказы готовые — все заказы за месяц, а те которые ещё не отдали клиенту или курьеру оставляй в делающихся; предупредительный сигнал за 5 минут уберем (можно просто подсветить оранжевым); рамки: новый зелёная, делающийся синий, готовые жёлтые; имя клиента заметнее». Base: 18.67.0.
- New `assets/valmis-v1868.js/.css`. Ready but not handed over («Üle antud» not pressed) stays in «Valmistamisel», under the cooking orders, yellow frame, label «VALMIS · OOTAB KLIENTI VÕI KULLERIT», header «+ N valmis». It is the same `#pp1711-pickup` block as before (ops-v1711 copies, Üle antud forwards to the real card), only moved.
- The Valmis block now lists handed-over orders for 31 days: «Täna» open, older days folded with count and sum (tap to open), one short row per order (time, name #number, products, KAASA/KULLER, ★, sum). No buttons there. «Kolmas veerg» mode shows it as the third column.
- New `api/handed-v1868.php` keeps those rows on our server (`private_data/handed-<id>.json`, 31 days, max 9000): number, name, products, sum, serving, payment, times, stars. No phone, address or email. Every tablet sends a handed-over order it still sees once; «↶ Tagasi» removes it. The month fills from the day of install (plus whatever the site still returns, ~65 latest).
- Frames: new green, cooking blue, ready waiting yellow, 5 min left orange frame + light orange background (no blinking), late red.
- `ops-v179.js` (same line in `app-b-v1767.js`, no rebundle): no sound and no pulse when an order reaches 5 min left (KIIRE); the late signal stays.
- Customer name 36px/900 on the tablet (was 28px), 28px ≤760px, 25px on the phone.
- Nothing is sent to peetripizza.ee. Browser tests 58/58.

## 18.67.0 — 2026-12-08 (agent ticket cut on the right)
Owner 08.12 photo «Че с чеками»: the agent's ticket showed only the left part — logo stub on the right, empty number box, no name/time, long names cut («with chicke»). Cause: Edge on Windows keeps a minimum window width, so the 181 px headless window was laid out ~500 px wide and only its left 181 px were printed. Base: 18.66.0.
- `print-agent/agent.ps1` 18.67.0: headless window 900 px wide; the page itself is set to the paper width (html/body width = printable mm at 96 dpi) and the picture is cropped to that width before printing. Same full ticket as Chrome. Agents 18.64–18.66 update themselves within a minute after the server update (server `PP1862_AGENT_VERSION` = 18.67.0), no reinstall.
- Tests not run (owner's standing rule).

## 18.66.0 — 2026-12-08 (печать без Chrome: окно больше не вылезает, пока агент работает)
Owner 08.12: «Установим в powershell script всеравно диалоговое окно вылезает». Base: 18.65.0.
- `print-v169.js` `print()`: while the Windows print agent answers (`PP1862.on()`), no device opens the Chrome print dialog for a ticket — old auto print (Seaded «Automaatne printimine»), monitor «Prindi kohe», the queue button and test prints now go to the agent (`PP1822.send`). Only the kitchen page's own fallback jobs (`viaHub`) still print in Chrome.
- Kitchen page (station): a ticket that came without HTML (tablet still on the old page) is no longer printed in Chrome while the agent answers — the page makes the HTML and gives it back to the agent (`print-queue-v1822.php` new action `attach`; `next` tells `agent_failed`). The station waits until it knows whether the agent runs (max 10 s after the page opens), so a reload cannot print a waiting ticket with the dialog.
- `print-agent-v1862.js` checks the agent at once and also when the tab is in the background.
- Agent 18.66.0 (self-updates from 18.64.0): any stop reason goes to `agent.log` («fatal: …»). Setup waits 15 s and checks that the agent runs; if not, it shows the last log lines to send to Claude.
- Tests not run (owner's standing rule).

## 18.65.0 — 2026-12-07 (Uue punkti seadistus: a new point sets itself up remotely)
Owner: points are in other cities, «максимально все делать удаленно, чтобы никуда не ездить». Said «Да» to the setup page. Base: 18.64.0 (print agent, PR #112).
- New `seadistus.php` (ET/RU/EN, Peetri green or Pappa red by the pizzeria's brand): four steps the point does alone — 1 Tahvel (log in, tablet online, add to home screen with Android/iPhone/PC hints), 2 Printer (kitchen PC: «Paigalda arvutisse» agent or «See arvuti on köögi printer»; or «Printerit pole»), 3 Proovi (TESTPRINT through the normal print queue + test sound «Kuulsin»), 4 Valmis. Ticks appear by themselves (polls every 5 s while visible), progress 0–4 in the band. No blinking.
- New `auth/setup-v1865.php` + `api/setup-v1865.php`: readiness from files the app already writes (heartbeat, print-queue station/agent, printed test job) plus our own times in `private_data/setup-<id>.json`. Times only, no order or customer data, nothing to peetripizza.ee.
- New `assets/setup-mark-v1865.js` in `dashboard.php`: opened from the home-screen icon → «Avakuval» tick once per device; while a setup is open on this device a small bar «Seadistus pooleli · Jätka» (✕ hides it, gone when done). Nothing else on the kitchen screen changes.
- Robinsoni OS → Seaded: each pizzeria has «Seadistus» (Tahvel, Avakuval, Printer, Proovitšekk, Heli ✓, or «Valmis <date>») and «Saada punktile link või QR» — QR drawn on the server (`auth/qr-v1865.php`, no library), copy link, phone share sheet, RU/EN links.

## 18.64.0 — 2026-12-08 (Printimine ilma Chrome'ita — Windows print agent)
Owner picked «3» (печать без Chrome): Chrome updated, restarted without `--kiosk-printing` and the print dialog came back. Base: 18.61.0 (18.62 = PR #110, 18.63 = PR #111; file names keep v1862).
- New small agent for the kitchen Windows PC (`print-agent/agent.ps1`, PowerShell 5.1, nothing to install): every 2 s it asks `api/print-agent-v1862.php` (own token, header `X-Peetri-Agent`) for the next ticket of its pizzeria, draws the ticket HTML with Edge/Chrome headless (hidden window, own profile in %LOCALAPPDATA%\PeetriPrint\browser), crops it, makes it pure black/white at the printer's dots and prints it through the Windows printer driver (`PrintDocument`, `StandardPrintController` = no dialog, no «Printing…» window). Printer: from setup, else a name with POS/58/XP-/Xprinter, else the Windows default. Ticket files are deleted after printing; the log never has ticket content. Self-updates when the server's agent version changes.
- Setup is one PowerShell line made in Seaded → Printer → «Printimine ilma Chrome'ita» → «Paigalda arvutisse» (`print-agent/setup.ps1`, no admin): checks the key, finds printer and browser, puts the agent in %LOCALAPPDATA%\PeetriPrint and a shortcut in the Startup folder, starts it, prints «VALMIS». `-Printer "NAME"` picks another printer, `-Remove` removes it. «Lülita välja» switches the key off. One key per pizzeria, only its SHA-256 is stored (`private_data/print-agents.json`); a new key switches the old one off.
- Same ticket as before: whoever sends a ticket to the queue (tablet «Prindi», «Võta vastu» auto ticket, test print, Päeva kokkuvõte) now also sends the finished HTML (`PPPrint169.html` / `PP18470Day.html`), max 100 kB, kept only as long as the ticket data (printed or 30 min). `print-queue-v1822.php` POST limit 32 → 128 kB.
- Chrome stays as the fallback: while the agent answers (seen ≤ 20 s), the Chrome kitchen page («See arvuti on köögi printer») only takes tickets without HTML or tickets the agent failed on (agent reports failure → back to the queue, marked `agent_failed`). If the agent is silent, Chrome prints everything as before. «Köögi arvuti on ühenduses» / printer bar count the agent as the kitchen computer (`station_seen_ago` = the newer of both). While the agent answers, every device — also the kitchen PC page — sends its tickets to the queue instead of opening the print dialog (`window.PP1862.on()`, checked every 30 s).
- Nothing is sent to peetripizza.ee. Tests not run (owner's standing rule).
## 18.63.0 — 2026-12-07 (no more «only in the kitchen» reminders when statuses go to the site)
Owner picked «4» (and: «Wolt доставка является основной, и только в некоторых точках есть свой курьер, и это они выбирают сами»). With «Tellimused saidile» ON, Võta vastu / Valmis / Üle antud really reach peetripizza.ee, so the old reminders were false.
- `dashboard.php` adds `html.pp1862-site` only when this pizzeria's `status` switch is ON (read server-side, no flash). New `assets/site-notes-v1862.css` then hides the card chip «KÖÖGI OLEK · EI JÕUA KLIENDINI», «Valmis ainult köögis» on ready cards and the Väljastus note «Kliendi Peetri Pizza staatus ei muutu». Hidden, not removed. Switch OFF = as before.
- Seaded → «Peetri Pizza sait» subtitle no longer says «proovirežiim».
- Unchanged: the toasts that say «tee see Peetri paneelis» appear only when the site really did not take it (incl. own-courier points with Wolt OFF).

## 18.62.0 — 2026-12-07 (Köögi juhend for Pappa Pizza with Pappa's own pizzas)
Owner picked «5»: the staff sheet of a Pappa Pizza point still showed Peetri pizza names (18.49 used placeholder names Hawaii/Kana/Vegetariana). Base: 18.61.0.
- New `juhend-pappa-v1862.php` (fixed strings): pizza examples use pizzas from the Pappa menu on pappapizza.ee — Margherita, Pepperoni, Quattro Stagioni (− šampinjonid), Mexicana, Fitlap Pizza kanaga, Gluteenivaba Margherita — with matching ET/RU/EN explanations.
- For Pappa the help table and footer say «official order panel» / «site» instead of «Peetri Pizza». The dough line keeps «Saada Peetri Pizzale» (that is the real button, dough comes from Peetri).
- Footer (both brands) was outdated since 18.57: it said statuses never reach the site. Now: whether Võta vastu, Valmis, Üle antud and waiting time go to the site is set by the owner switches (Robinsoni OS → Seaded).
- Owner: «Papa pizza основные цвета красные не зеленые» → new `assets/juhend-pappa-v1862.css` (Pappa only): buttons, step numbers, frames, block backgrounds, VALMIS time, Prindi/language text in Pappa red and warm neutrals. «+ Juust» stays green as on the kitchen card.
- Logo, red header and `?brand=pappa` from 18.49 unchanged. Peetri pizza examples unchanged.

## 18.61.0 — 2026-12-07 (Omaniku keskus «вау»: more information, all settings, new look)
Owner: «Omaniku keskus сделай вау … Больше настроек больше информации и дизайн». Base: 18.60.0.
- `omanik.php` rewritten view by view (same login, same 30-day phone, same actions, same `?v=` keys). Tabs: **Täna** (was Punktid), **Aruanne**, **Seaded** (was Pitseeriad).
- **Täna**: dark green hero with today's money for all pizzerias, orders, average ticket, prep time, late; «compared with last <weekday> at the same time» and a chart of orders added up hour by hour today vs the same weekday a week ago. Peetri/Pappa money side by side when both brands exist. Every pizzeria is a row: state stripe (green/amber/red + words), today's money, tablets, LIVE, site open/closed + hours, wait time (ours and site), printer, customer stars 7 days, last dough order, how many site switches are on (link to Seaded), «Kodulehel otsas», old version warning. Still refreshes itself every minute (`assets/owner-v18490.js`, `#pp18490-live`).
- **Aruanne**: period 7 days / 30 days / this month / last month, each compared with the period before. Tiles: Käive, Tellimusi, Keskmine tšekk, Pitsasid, Valmistamine, Hilinenud, Klientide hinne. Revenue per day (stacked Peetri/Pappa), busy hours heat map (weekday × hour, average orders), kaasa/kuller/kohapeal split, customer stars (taste/service/ordering + 1–5 distribution), top 12 products, per pizzeria table, day table on tap. All from `analytics-days-<id>.json` (already kept by kitchen-analytics.php).
- **Seaded**: per pizzeria brand, the five site switches (Tellimused saidile, Ooteaeg saidile, Wolt kuller, Taigen Peetrile, Boonused) — same `official-switch-v1843-<id>.json` files as Halduskeskus → Peetri Pizza sait, so the kitchen sees the change at once; Wolt ON needs a second tap («Jah, lülita sisse»). Rename/hide/add as before. New: owner's remembered phones count + «Unusta teised seadmed». Version and links.
- Customer stars are now kept for the owner: `api/live.php` (inside its own try/catch, LIVE never fails because of it) stores only the 1–5 numbers per order and day in `private_data/ratings-<id>.json` (120 days). No text, no names. Counting starts with this version.
- Owner 08.12: «То что мы делаем это и есть ROBINSONI RESTORANID … Так и назовем omaniku keskus» → the owner page is now called «Robinsoni Restoranid OS» (band, browser tab, phone home-screen name «Robinsoni OS» in owner-manifest-v18490.json, kitchen menu item «Robinsoni OS», Halduskeskus card). Address stays omanik.php.
- Owner 08.12: «добавь отзывы и оценки в статистику», «в каждую пиццерию тоже». Kitchen Statistika gets a «Klientide hinded» block (new `assets/ratings-v1861.js/.css`, inside #pp1800-dashboard, follows Täna/Eile/7 päeva/Kuu): average, Maitse/Teenindus/Tellimine, 1–5 distribution, last 12 ratings with the customer's own words. Each pizzeria sees only its own (new `api/ratings-v1861.php`, session pizzeria). Robinsoni OS → Aruanne: stars per pizzeria (list + table column «Hinne») and «Viimased hinnangud» from all pizzerias with names. `api/live-normalize-v150.php`: new field `ratingText` = review words if the site sends them (feedback.comment/text/message/review…, max 400 chars); stored with the stars, order number and time.
- New files: `auth/owner-v1861.php` (period sums, stars, dough, server-drawn SVG charts — the page CSP allows no inline styles), `assets/owner-v1861.css` (stand-alone; omanik.php no longer loads owner-v1847/1848/18490 or admin-v18470 css, the files stay), `assets/owner-v1861.js` (tap/hover tooltip for chart parts). No blinking, no pulsing, no search. Kitchen screens untouched.

## 18.60.0 — 2026-12-07 (Keeldu tellimusest — refuse/cancel an order from our app)
Owner picked «3» (cancel/refuse from our app, like the Peetri panel). From the official kitchen app's script: Refuse (new order) and Cancel (accepted) both call `PUT /api/orders/{secure_id}/cancelled {"comment":"…"}`; the reason is required, «the customer won't see this text — call them»; 409 = can no longer be cancelled.
- Order details window (LIVE only): button «✕ Keeldu tellimusest» → small window with the reason (required, max 300) and the reminder to call the customer → `api/official-status-gateway-v1768.php` action `cancel` (site status sent / confirmed / ready → cancelled). The card disappears with the next LIVE update (cancelled orders are not shown).
- Only when «Tellimused saidile» is ON; otherwise the window says to refuse in the Peetri panel (no dry run for a refusal). The reason is never written to our logs or the journal.
- New files `assets/decline-v1860.js/.css`.

## 18.59.0 — 2026-12-07 (customer stars on finished cards)
Owner: «Ещё клиенты могут ставить оценки» (photo of the official panel: Taste, Customer service, Ordering process). peetripizza.ee sends them in the order's `feedback` object (keys `taste`, `service`, `process`).
- `api/live-normalize-v150.php`: new field `rating` = only the 1–5 numbers of `feedback` (no text), null when the customer did not rate.
- `assets/app-core-v141.js`: a finished card (Valmis column, «Vaata kõiki») shows one quiet line «★ 4,7 · Maitse 5 · Teenindus 4 · Tellimine 5» when there is a rating. Customers usually rate later, so it shows up on the card when it arrives (next LIVE read). No sound, no animation.
- Includes 18.58.1 below.

## 18.58.1 — 2026-12-07 (handed-over orders stay in Valmis until the end of the day)
Owner: «Готовые заказы пусть остаются не исчезают». LIVE check 07.12 (Kolde): peetripizza.ee keeps ready/completed orders in `/api/orders`; today's 4 orders left the screen because «Üle antud» was pressed 12–30 s after Valmis, and a handed-over card was hidden at once.
- `assets/ops-v1711.js` (and the same lines in `assets/app-b-v1767.js`, no rebundle): the Valmis column keeps a handed-over order until the end of the day (owner first said «на месяц»; a month of cards would bury the board, and the site only returns the last ~65 orders), under the waiting ones, the last handed-over on top (owner: «Самые последние сверху»). Older days stay in «Vaata kõiki» / Väljastus history. The copy is reused (no rebuild, no flashing); only a data label is set.
- New `assets/valmis-v18581.css`: such a card is grey with «ÜLE ANTUD · HH:MM» on top and has no buttons (no accidental undo; the 10 s «↶ Tagasi» stays). The counter «Valmis · ootab klienti» still counts only waiting orders. Nothing extra goes to the site.

## 18.58.0 — 2026-12-07 (Ettetellimus: start window instead of the orange line)
Owner: «спокойную оранжевую не надо, когда всплывает там надо нажать начать делать». Base: 18.57.0.
- `assets/preorder-v1856.js/.css`: the orange «ALUSTA NÜÜD» line on the card is gone. At the start time a window appears over the board: «ETTETELLIMUS · name · #N · Aeg alustada · valmis 19:15» with one big button «Alusta valmistamist». Sound when it appears and again every 30 s until the button is pressed (quiet on the night screen). Pressed = remembered per tablet (localStorage `pp1856-ack`), it does not come back after a reload. Several pre-orders: one window after another, earliest first. No animation.
- Valmis stays locked until the start time (18.56.0), unchanged.

## 18.57.0 — 2026-12-07 (kuller orders to peetripizza.ee: Valmis, «Üle antud», Võta vastu with Wolt Drive)
Owner: «Сделай чтобы уже все уходило», then «Пока только Wolt». From the official kitchen app's script: kuller Võta vastu = getWoltShipmentPromise `POST /api/orders/{id}/wolt-shipment-promise {"cookingTime":N}` → `PUT /api/orders/{id}/confirmed {"waitTime":N,"woltShipmentPromiseId":…}` (own couriers would need `courierId` + `deliveryTime`, not used by Kolde).
- With «Tellimused saidile» ON: kuller **Valmis** → `ready`; kuller **«Üle antud»** (handed to the courier) → `PUT /api/orders/{id}/inDelivery` (official markOrderInDelivery). Kaasa unchanged (`completed`). After inDelivery any move away from `ready` counts as confirmed (exact status name not seen yet).
- New separate switch **«Kuller · Wolt Drive»** (`wolt`, OFF by default, Halduskeskus → Peetri Pizza sait). When ON (and the pizzeria has `wolt_drive_available`), kuller **Võta vastu** asks Wolt for a shipment promise with the chosen time and confirms with it — the same as pressing Courier → Wolt Drive → Confirm in the panel. Times over 60 min: not sent (Wolt limit), kitchen told to use the panel. No promise from Wolt: not confirmed, kitchen told to use the panel.
- When the Wolt switch is OFF, kuller Võta vastu stays in the panel («vali kuller Peetri paneelis»).

## 18.56.2 — 2026-12-07 (kuller: kitchen time = ready time, not delivery time)
Owner: «Нажал 20 минут но на нашем вышло 35, это вместе с кулером?». Yes: for kuller orders Peetri's `time_expected` is when the customer gets the pizza (cooking + `estimated_delivery_minutes`). Order 261207-4: accepted 19:44 with 20 min, time_expected 20:19, the official panel shows ready 20:04.
- `api/live-normalize-v150.php`: for delivery orders with `estimated_delivery_minutes` (1–240) the kitchen deadline is `time_expected − estimated_delivery_minutes`, the same «ready by» as the official panel. Kaasa orders unchanged. Pre-orders with kuller use the same ready time.

## 18.56.1 — 2026-12-07 (Võta vastu 25 min was refused by the site)
Owner: «Нажал не официальный не пошло». Journal: order 261207-3 (kaasa) Võta vastu with 25 min → `write_rejected`; the same order's Valmis went through. The Peetri site only accepts the official panel's times 10, 15, 20, 30, 40, 50, 60, 70, 80, 90.
- `api/official-status-gateway-v1768.php`: before sending Võta vastu, the time is rounded UP to the next official time (25 → 30), never shorter; the journal shows the time actually sent.
- Owner: «Сделай тогда без 25». The Võta vastu time sheet (`ops-v1737.js` and its copy in `app-b-v1767.js`) now offers 10, 15, 20, 30, 40, 50, 60 (25 removed); the line «ainult köögis, kliendile ei saadeta» is gone (with «Tellimused saidile» ON the time does go to the site). The server rounding stays as a safety net.
- `api/official-dryrun-v1833.php` also returns the site's HTTP code per journal row (for diagnosis).

## 18.56.0 — 2026-12-07 (Ettetellimus: Valmis locked until start, signal at start)
Owner: «Делаем» (signal when it is time to start) + photo of the pre-order card: «на ettetellimus кнопку было не нажать». Base: 18.55.1.
- New `assets/preorder-v1856.js` + `.css` (loaded with the other late layers, for Peetri and Pappa). Uses `preorder`/`startAt` from 18.55.0.
- Before the start time (e.g. 18:55) the card's «Valmis» is grey, reads «Alusta 18:55» and a tap only shows a short message. From the start time it works as usual. Stopped on window capture (live-status-v155 listens on document capture). «Võta vastu» is not locked.
- At the start time: one sound (the normal new-order sound) + message «Ettetellimus #N: alusta nüüd», once per order per tablet (remembered in localStorage, no repeat on reload; nothing if the tablet opens more than 10 min late). A still orange line «ALUSTA NÜÜD · valmis 19:15» stays on the card until Valmis. No blinking.

## 18.55.1 — 2026-12-07 (receipt: ETTETELLIMUS, no MAKSE)
Owner (photo of the 261207-2 ticket): «На чеке тоже сделай ettetellimus, и убери makse». Base: 18.55.0.
- Real cause of «MAKSE: MAKSTUD» still printing: `assets/late-v1714.js` loaded `print-v169.js` (and the other late modules) with a frozen `?v=18.22.0`, so tablets and the kitchen PC kept the old cached receipt from before 18.32. The late modules now load with the current release from `<meta name="peetri-release">` (same line in `app-b-v1767.js`).
- `assets/print-v169.js`: a pre-order prints «ETTETELLIMUS 19:15» (bold) instead of «Valmis 19:15», and «Alusta 18:55» under it. Data from the LIVE order (`preorder`, `startAt`, 18.55.0); also passed through the kitchen-PC queue (`api/print-queue-v1822.php` keeps `preorder`, `startAt`).

## 18.55.0 — 2026-12-07 (Ettetellimus: pre-orders wait for their time)
Owner: «Пришел предзаказ на 19:15, а на новом уже сразу делай». Base: 18.54.0.
- Seen live in the owner's Chrome (official /api/orders, order 261207-2): pre-orders carry `"timing":"preorder"`; `time_expected` = when the customer comes (19:15), and the official panel shows «18:55 - 19:15» = `time_expected` − `estimated_minutes`. Normal orders have `"timing":"asap"`.
- `api/live-normalize-v150.php`: new fields `preorder` (true/false) and `startAt` (ms, start time) for every LIVE order.
- Real cause of «make now»: after «Võta vastu» the kitchen timer was reset to now + prep minutes (17.37, `prep_until`). For pre-orders that is skipped now (`assets/live-status-v155.js`, same line in `app-a-v1767.js`), the official 19:15 stays.
- Card (`ops-v1728/1729/1745.js`, same lines in `app-b-v1767.js`): a pre-order gets «ETTETELLIMUS · 19:15» on top; until the start time the timer shows «Täna 19:15 / alusta 18:55» (grey «pre» state, no countdown); from 18:55 the normal «JÄÄNUD N min · valmis 19:15». In «Uued» the folded line shows «Alusta 18:55» from the site. Old 90-minute rule kept for orders without `timing`.
- No blinking, no layout change.

## 18.54.0 — 2026-12-07 (Tooted: empty tabs hidden, Kebabirull and Kebabitasku own tabs)
Owner (iPhone screenshot of Tooted → Kastmed): «Если в tooded пусто не показывать раздел (kebabirull, kebabi tasku отдельно)». Base: 18.53.0. Board, cards, printing not changed.
- `assets/products-v1839.js`: products named «Kebabirull …» go to a new tab Kebabirull, «Kebabitasku …» to Kebabitasku (the site sends them with the dips, kind sauce). Kastmed keeps only dips. Otsas marks move with the product (by name).
- A tab with no products is hidden (button kept, `hidden`); if the open tab goes empty, Pitsad opens. Checked after every list load and every 2 s.
- `dashboard.php`: two tab buttons; `assets/app-core-v141.js`: the two names are allowed as the remembered tab, two small icons.
- `assets/tooted-v1854.css`: on tablet/computer the visible tabs share one row (was fixed 7 columns); phone stays four per row.

## 18.53.0 — 2026-12-07 (Võta vastu / Valmis → peetripizza.ee, kaasa only, behind a switch)
Owner: «Пришел заказ нажал но на сайт не отправило». Base: 18.52.2.
- Requests confirmed from the official kitchen app's script (www.peetripizza.ee/app, `setConfirmed`/`setReady`): `PUT /api/orders/{secure_id}/confirmed {"waitTime":N}` and `PUT /api/orders/{secure_id}/ready` with `X-Session-Id` — the same shapes the 17.68 gateway already prepared. For kuller orders the panel also sends `courierId`/`deliveryTime` (or a Wolt promise), which we do not have → kuller orders are NOT sent, the kitchen confirms them in the Peetri panel as before.
- New per-pizzeria switch `status` (`auth/official-v1843.php`, OFF by default). `api/official-status-gateway-v1768.php` writes for real only when it is ON (or the old constant PP1768_OFFICIAL_WRITES, still false) AND the order is takeaway; it keeps every preflight (pizzeria match, order found once, site status sent→confirmed / confirmed→ready, one lock per order) and re-reads the site after the write. Answers carry `site_sending`.
- «Üle antud» (Väljastus, `api/pickup.php` action handed) → `PUT /api/orders/{secure_id}/completed` — seen live in the owner's Chrome 07.12 16:57 (official «markOrderCompleted», 200). Site status ready→completed, same switch, kaasa only.
- Kitchen (launch-v1833): with the switch ON, a short message if the site did not get it («Peetri saidile ei läinud #N. Tee see Peetri paneelis.») or for kuller orders («Kulleriga tellimus #N: kinnita ka Peetri paneelis.»). With the switch OFF nothing changes for the kitchen.
- Halduskeskus → Peetri Pizza sait: card «Tellimused saidile · ainult kaasa» with one button; the journal shows «✓ Saadetud» and new reasons. Switch API `api/official-wait-switch-v1852.php` now also takes `what:"status"`.

## 18.52.2 — 2026-12-07 (Boonused QR: camera on the kitchen tablet)
Owner: photo of the kitchen tablet, «Камеру не открывает» (Boonused QR → Skanni kliendi QR → «Kaamera pole saadaval»). Base: 18.52.1. Board, cards and printing not changed.
- `assets/boonused-v1843.js`: camera asks for the back camera, and if that fails for any camera (not on a permission block). The message now says what exactly is wrong: Chrome blocked the camera (steps: lock icon → Load → Kaamera → Luba; Android Seaded → Rakendused → Chrome → Load → Kaamera), camera busy in another app, no camera, or not https.
- After a camera failure «QR pildilt» opens the tablet's own camera app (`capture="environment"`), so a customer QR can still be read by photo.
- `assets/boonused-v18465.css`: the message keeps its line breaks.
- Real cause found in the owner's Chrome: crestudio.ee sends `Permissions-Policy: camera=(), microphone=(), geolocation=()` for the whole domain, so Chrome refuses the camera without asking. `.htaccess` now replaces it for the app with `camera=(self)` (microphone and location stay off). Checked on Apache 2.4 with the host header set in server config and in a parent .htaccess (set / always set / always add): only `camera=(self)` is sent.

## 18.52.1 — 2026-12-07 (Ooteaeg choices = Peetri site choices)
Owner after turning «Ooteaeg saidile» on: «На 40 и 50 не меняет». The journal showed 30/60/20 «sent» (site answered 2xx), 45 «not_on_site»: our header had 15/20/30/45/60, the site has 10/15/20/30/40/50/60/70/80/90.
- Ooteaeg in the header is now 15, 20, 30, 40, 50, 60 (45 removed, 40 and 50 added) — every choice also exists on peetripizza.ee. Same list in `dashboard.php` (#pp114-wait-select), `assets/header-v115.js`, `assets/app-b-v1767.js` (same section), `api/wait-time.php`. A saved 45 falls back to 20.
- Busy hint (ops-v1718) suggests 40 instead of 45 at 10+ orders.

## 18.52.0 — 2026-12-07 (Ooteaeg → peetripizza.ee, behind a switch)
Owner: «Ooteaeg на сайт Peetri». Base: 18.51.0. Board, cards and printing not changed.
- Request captured 07.12 in the owner's Chrome from the official kitchen app (www.peetripizza.ee/app): `PUT /api/pizzeria {"wait_time_minutes":N}` with `X-Session-Id`, 20 → 30 → 20 both 200. The official app only offers 10, 15, 20, 30, 40, 50, 60, 70, 80, 90.
- `api/wait-time.php` saves locally as before, then `api/official-wait-v1852.php` sends the same request ONLY when this pizzeria's new switch `wait` is ON (`auth/official-v1843.php`, same switch file as dough/bonus, OFF by default). 45 min (not on the site) stays local. A failed send never undoes the local save.
- Every change writes one line to the Peetri Pizza sait journal (action `wait`, result would_send / sent / rejected / not_on_site, no tokens, no customer data).
- Halduskeskus → Peetri Pizza sait: new card «Ooteaeg saidile» with one button (Lülita sisse / välja), `api/official-wait-switch-v1852.php` (CSRF). Võta vastu / Valmis stay dry-run (PP1768_OFFICIAL_WRITES=false).

## 18.51.0 — 2026-12-07 (App icon 3.0)
Owner: «сделаем иконку 3.0» (home-screen icon of the kitchen app). Board design not changed.
- New icon: white Peetri Pizza wordmark, a short line and KÖÖK on the brand green (`assets/icon30-peetri-*-v1851.png`: 180 for iPhone/iPad, 192, 512, maskable 512 with the safe zone for round Android icons).
- Pappa Pizza points get their own red icon «PAPPA PIZZA / KÖÖK» and the home-screen name «Pappa Köök» (`assets/manifest-pappa-v1851.json`, `assets/icon30-pappa-*-v1851.png`). dashboard.php and dough.php pick the manifest and icons by the point brand (`pp1848_brand`); the login page and check.php use the Peetri icon.
- `assets/manifest-v1740.json` keeps its file name (so installed Android icons can update) and only points to the new icons. Old icon files stay on the server. Omaniku keskus icon not changed.
- An icon already on an iPhone/iPad home screen does not change by itself: remove it and add again («Lisa avaekraanile»). Android Chrome usually updates within a day; if not, remove and add again.

## 18.50.0 — 2026-12-07 (Päeva kokkuvõte ticket: logo, clearer, what was sold)
Owner: «Päeva kokkuvõte чек сделай понятнее, что было, и лого добавь». Base: 18.49.2. Board and order tickets not changed.
- Logo on top: Peetri Pizza wordmark, or the Pappa Pizza logo for a Pappa point (`pp-brand`). Prepared black-and-white for the POS-58 thermal printer: `assets/receipt-logo-peetri-v1850.png`, `assets/receipt-logo-pappa-v1850.png`. The ticket waits for the logo (max 3 s) before printing; without it it still prints.
- Plain sections: RAHA (Käive, Tellimusi, Keskmine tellimus), MIDA MÜÜDI (pizzas in total + every product with its count, most sold first, up to 40), KUIDAS TELLITI (Kaasa/Kuller/Kohapeal), KÖÖK (average Võta vastu→Valmis, «Hiljaks jäi 1 tellimus 20-st» instead of «1 / 20»).
- `api/kitchen-analytics.php` also returns `items` (up to 40 products of the period; `top` stays 10 for Statistika). Product names are the ones the kitchen already syncs (no customer data).
- Kitchen PC printing (print queue kind `summary`) carries the product list and the brand too (`api/print-queue-v1822.php`, names max 60 chars).

## 18.49.2 — 2026-12-07 (Statistika icon centred)
Owner screenshot (icon-only button): the 18.49.1 icon still looked pushed down and to the left.
- The icon-only Statistika button had `justify-content:normal`, so the 18 px icon sat 3 px left of centre. Now centred (`look-v18491.css`).
- New icon: three rounded bars without a base line, centred in the 24 box (`header-v171.js` and the same line in `app-b-v1767.js`).

## 18.49.1 — 2026-12-07 (Gluteenivaba chip, Statistika icon)
Owner: «плашка gluten vaba вылезает и кнопка статистики кривая». Base: 18.49.0. Board design not changed, no animations.
- Gluteenivaba pizza chip: the word is in two lines ("GLUTEENI- / VABA", like "SUUR / TÄISTERA") at 10–10.5 px instead of 8.5 px on one line (`app-core-v141.js` card(), the summary pill still says "Gluteenivaba").
- The yellow JUUSTUÄÄR plate under a pizza code is never wider than the code (on the phone it stuck out on both sides, on the tablet by 1 px).
- Statistika header icon: bars centred over a symmetric base line, 18 px (`header-v171.js` and the same line in the `app-b-v1767.js` bundle).
- New `assets/look-v18491.css`. Checked at 1280×800 (Chrome zoom 80% like the kitchen PC), 1180, 1024, 375 and 430 px, Peetri and Pappa.

## 18.49.0 — 2026-12-06 (owner on the phone, Pappa juhend, totals per brand)
Owner took the whole second Omaniku keskus pack (1–6, «Все»). Base: 18.48.0. The order board is not changed.
- (1) Köögi juhend for a Pappa Pizza point: Pappa logo, red header, brown size codes, and the example pizzas without Peetri names (Peetri Pizza → Hawaii, Mafioso → Kana, Fit Lap Kanaga → Vegetariana). The brand comes from the logged-in tablet (no session is created on juhend) or from the login page link (`juhend.php?brand=pappa`, set by `assets/login-v1848.js` when a Pappa point is chosen; the language switch keeps it).
- (2) Omaniku keskus: "Jäta see seade meelde 30 päevaks" on the owner password screen (ticked). The phone keeps a random token in an HttpOnly/Secure/SameSite=Strict cookie `PEETRI_OWNER`; the server keeps only its SHA-256, last use and a fingerprint of the owner password hash in `private_data/owner-devices-v18490.json` (max 10 devices, 30 days since last use). A new owner password unlocks no old phone. "Lukusta" forgets this device.
- (3) Omaniku keskus is hidden in the kitchen menu (kept in the page, `hidden`); still reachable from Halduskeskus. The owner page has its own home-screen icon and name "Omanik" (`assets/owner-manifest-v18490.json`, owner icons): on the phone Chrome menu → "Lisa avaekraanile" (iPhone: Share → "Lisa Kodukuvale").
- (4) Punktid: pizzerias that never had a tablet are one line at the bottom ("Tahvlit pole veel olnud: …") instead of a full card.
- (5) Aruanne: when both brands are there, Peetri Pizza and Pappa Pizza side by side under the totals (today and 7 days: orders, sales).
- (6) Punktid refreshes its numbers in place every minute (`assets/owner-v18490.js`, paused while hidden) instead of reloading the page; the phone no longer jumps to the top. Without JS the old 60 s reload stays.
- Not changed: LIVE read-only, Võta vastu/Valmis, timers, printing, dough, bonuses, ops-v1714/ops-v1719. Nothing is sent to peetripizza.ee.

## 18.48.1 — 2026-12-06 (look check on computer, tablet and phone)
Owner: «проверь все досконально, на компьютере, планшете и телефоне, чтобы было красиво, ровно, удобно и видно, лого красивые везде и на логине». Checked every screen at 1440×900, 1280×800, 1280×720, 375, 390 and 430 px for Peetri and Pappa Pizza points (login, OFFLINE/LIVE board, menu, Tooted, Statistika, Seaded, Boonused, Suletud, Taigna tellimine, Köögi juhend, Kui midagi ei tööta, Halduskeskus, Omaniku keskus). No sideways scroll anywhere, no JS errors. Fixed only what was crooked; the order board design is not changed. Pure CSS plus one class on dough.php.
- Login (`assets/login-v1849.css`): a Pappa Pizza point turns the whole form red (field, checkbox, labels, links; was half green); the Peetri logo tile gets a thin light edge so it does not melt into the green panel; on a 1280×800 tablet the page fits without scrolling and the logo is not glued to the top; on a phone the chosen point name no longer runs under «Muuda» (long names end with «…»).
- Order cards on a phone (`assets/look-v1849.css`): in LIVE the ⓘ icon left too little room and «Alusta valmistamist» was cut («Alusta valmistami»). On ≤600 px the print and ⓘ buttons are a bit narrower and the button text is 16 px; on ≤389 px the ▶ in front of it goes. Same row as before (sum + print + button).
- LIVE/OFFLINE pill on a phone: the dot no longer touches the word.
- Boonused QR on a 375 px phone: «QR pildilt» no longer sticks out of the card.
- Kui midagi ei tööta on a phone: «Prindi A4» stuck out of the screen → hidden on ≤480 px (print from the computer), «Tellimused» on one line.
- Taigna tellimine (`assets/dough-v1849.css`): the inactive «Salvesta tellimus» was see-through and the cards showed through it → solid grey; a Pappa Pizza point sees the Pappa logo on top.
- Tooted (owner: «дип соусы отдельно и fit lap вещи отдельно», then «пасты тоже отдельно, и сладкое»): four new tabs, picked by the product name because the site sends dips, pastas and sweets mixed into its toppings list. **Fit Lap** = "Fit Lap"/"Fitlap" in the name (pizzas, pastas, anything); **Pastad** = "pasta" in the name (Bolognese (Nisupasta …), Carbonara …); **Kastmed** = dips ("Dip", "Dipikaste …", and products the site marks as sauce); **Magus** = desserts (kook, tort, šokolaad, tiramisu, jäätis, brownie, pannkook …). Pizza base sauces (Tomatikaste, Caesari kaste …) and toppings stay in Lisandid. Tabs: Pitsad · Fit Lap · Pastad · Lisandid · Kastmed · Magus · Joogid — one row on tablet/computer (no count, the red «N otsas» stays), four per row on a phone. An Otsas mark moves with the product. Also fixed: an Otsas mark on a product that only comes from the site (not in the built-in list) was lost after a reload. Files: `assets/products-v1839.js`, `assets/app-core-v141.js` (tab remembered, icons), `dashboard.php` (4 tab buttons), `assets/look-v1849.css`.
- Not changed: LIVE read-only, Võta vastu/Valmis, timers, printing, dough logic, bonuses, ops-v1714/ops-v1719. Köögi juhend still shows Peetri pizzas for Pappa points.

## 18.48.0 — 2026-12-06 (Omaniku keskus simpler, Pappa Pizza brand per pizzeria)
Owner took the whole Omaniku keskus pack (1–7, «делаем все»). Base: 18.47.0. The order board layout is not changed.
- (1) Punktid: worst first (red, yellow, green, never used) and one line on top: "Kõik korras" or "Kose: ükski tahvel pole ühenduses".
- (2) Point card without empty fields: no "—" or "pole seadistatud", printer only where a kitchen computer prints, site wait time only when it differs from ours, the version only when a tablet is behind the server ("Vana versioon tahvlis: 18.43.0").
- (3) Three tabs: "Kodulehel otsas" is now a line inside each point card (old ?v=kodulehel links open Punktid).
- (4) Aruanne: two numbers on top (Täna, Viimased 7 päeva with the change vs the week before), then one row per day for all pizzerias, tap a day to see each pizzeria; the 7-day table per pizzeria stays below.
- (5) Pitseeriad: Peida needs a second tap ("Jah, peida"), rename opens on "Muuda nime", ids hidden.
- (6) Phone: one column, tabs full width, tables turn into cards, the title is not shown twice.
- (7) Brand per pizzeria: Pitseeriad → "Peetri Pizza / Pappa Pizza" (private_data/owner-locations-v1847.json, key `brands`; Peetri is the default). A Pappa Pizza point gets the Pappa logo and red frame in the kitchen (`assets/brand-pappa-v1848.css`, only loaded for that point: header, new-order bar, size codes, menu, start and night screens), the Pappa logo on its login tile and on the left of the login page when chosen (`assets/login-v1848.*`), and "PAPPA PIZZA" on the day summary ticket. Status colours stay: green = ready, orange/red = soon/late. Menu and toppings come from peetripizza.ee as before.
- New files: assets/owner-v1848.css, assets/brand-pappa-v1848.css, assets/login-v1848.css, assets/login-v1848.js, assets/pappa-logo-v1848.png, assets/pappa-logo-96-v1848.png.
- Not changed: LIVE read-only, Võta vastu/Valmis, timers, printing, dough, bonuses, ops-v1714/ops-v1719. Nothing is sent to peetripizza.ee.

## 18.47.0 — 2026-12-06 (one look for all screens, "Kui midagi ei tööta", grey printer bar, day summary)
Owner picked 5, 6, 2, 1 from the "more professional" pack. Base: 18.46.7 (PR #86). The order board design is not changed.
- (5) One look. New `assets/admin-v18470.css` on Halduskeskus, Seadmed, Süsteemi tervis, Statistika, Peetri Pizza sait and Omaniku keskus: same font as the board (Inter stack; buttons were Arial 13 px), the same white 72 px top bar with the back button in the same place, one 1140 px column, one title size (30 px, was 27–39 px), one green (#18704a, the board's button green; there were six), 16 px cards, 44 px buttons with 12 px corners. New `assets/pages-v18470.css` for Seaded, Toodete saadavus and Statistika inside the app: the page title used Manrope, which the tablet does not have (each screen fell back to a different font, 29–32 px) → Inter 30 px; the three tab rows (Köök/Heli/Printer/Süsteem, Pitsad/Lisandid/Joogid, Täna/Eile/…) look the same; Statistika uses the full width like the other pages and lost the orange/green strips on two numbers. Only overrides, nothing removed.
- (6) New page `abi.php` "Kui midagi ei tööta": 5 steps (no internet, no ticket, tablet stuck, no sound, still not working → call), Estonian/Russian/English (remembers the language chosen in Köögi juhend), prints on one A4. No login needed, no data. Opens from Seaded (new row under Köögi juhend), the login page and the grey printer bar ("Mida teha?" → the printer step).
- (2) Grey bar on the order board "Köögi printer ei vasta. Ootel N tšekki. Ava köögi arvutis Peetri rakendus." (`assets/printer-bar-v18470.js`). Only when it matters for this device: the tablet prints through the kitchen computer (Seaded → Printer → "Prindi köögi arvutis") or tickets are already waiting in the queue, and the kitchen computer has not asked for tickets for 60 s. Two misses in a row before it shows, gone at the first good answer. Not on the kitchen computer itself, not on other pages, no blinking, no sound. Reads the print queue (GET) every 20 s.
- (1) Day summary. Statistika gets one line on top "Päeva kokkuvõte · täna: N tellimust · käive · valmistamine keskmiselt X min · hilinenud a / b" and "Prindi päeva kokkuvõte": a short 58/80 mm ticket (orders, sales, average check, pizzas, kaasa/kuller/kohapeal, average cooking time, late). On a tablet that prints through the kitchen computer it goes to the queue as kind `summary` (`api/print-queue-v1822.php` accepts id `sum-YYYYMMDD` and numbers only; `assets/print-hub-v1822.js` prints it with the summary ticket). Owner: Omaniku keskus → "Aruanne" (was "Nädala aruanne") now starts with "Päeva kokkuvõte": the last 7 days, one row per day (and pizzeria). Numbers come from the daily totals the kitchen already keeps (`api/kitchen-analytics.php`). No customer data, nothing goes to peetripizza.ee, no e-mail.
- Not changed: LIVE read-only, Võta vastu/Valmis, timers, card printing, dough, bonuses, ops-v1714/ops-v1719.

## 18.46.7 — 2026-12-06 (meeting rehearsal and phone pass)
- Phone (owner: «убрать всё, что вылезает за экран»): on a phone the new-order button was cut («Alusta valmistamis»). The row stays as picked in 18.46.1 (sum + print + button), the button text may now take two lines inside the same button. New layer `assets/card-v18467.css` (only ≤600 px, tablet unchanged). Checked at 375, 390 and 430 px: board, Tooted, Statistika, Seaded, Boonused, Taigna tellimine, Juhend and Omaniku keskus have no sideways scroll.
- OFFLINE examples: the ready example (Liis) got a ready time a few minutes in the future after the 18.46.5 fresh-times shift («VALMIS 15:37» at 15:34). Now a ready time is never later than 3 minutes ago (`assets/app-core-v141.js`).

## 18.46.6 — 2026-12-06 (Üle antud is back on the home screen)
- Found while rehearsing the meeting: since 18.46.4 the ready cards in "Klienti ootavad tellimused" had no "✓ Üle antud" button. 18.46.4 stopped rebuilding these copies unless the order data changed (to end the flashing), but the button is added to the hidden source card a moment after the first copy is made, so the copy never got it.
- `assets/ops-v1711.js` (and its section in `assets/app-b-v1767.js`): a copy is now also rebuilt when the source card has a button the copy lacks (by class). Buttons that are only missing for a moment (the source is redrawn without them for a frame when the list changes) do not rebuild it, so old ready cards still do not flash. Checked: one rebuild when the button appears, none over the next 40 s; pressing it hands the order over with "↶ Tagasi" as before. Test added.

## 18.46.5 — 2026-12-06 (Boonused on the phone, ticket prints on Võta vastu, dough only Mon/Wed/Fri, sound bar on iPhone)
- Owner (iPhone screenshots after 18.46.4): QR works, «Сделай по красивее». On the phone the camera picture made the page wider than the screen (the manual code field jumped to the right, text was cut).
- New layer `assets/boonused-v18465.css` (nothing removed): "Skanni kliendi QR" and "QR pildilt" side by side; the camera is a square under them with a white aiming frame (no animation) and never wider than the screen; the hint under it; the manual code field and "Leia klient" in one row; status rows quieter; customer card with the name, big slice count, and a row of 10 boxes (how close to a free pizza), tabs on one line, receipts on one line with "+1 lõiku" on the right, big "Lisa lõigud" button.
- Owner: «Вот этот поиск не надо». The manual code field ("QR-kood või käsiskanner" + "Leia klient") is hidden, not removed. A handheld scanner still works: on the Boonused page the app collects the typed `pp-customer:…` code and Enter without a field.
- Owner: «И чек должен печататься автоматически». The 18.33 ticket on "Võta vastu" worked only on a tablet where someone had switched on Seaded → Printer → "Prindi köögi arvutis" (otherwise off by default), so the kitchen tablet never printed. Now, when the kitchen computer of this pizzeria is online (the print queue saw it in the last 90 s; checked every minute), the ticket goes there automatically. Switching "Prindi „Võta vastu” vajutamisel" off in Seaded still turns it off. Still once per order (print-log claim). `assets/launch-v1833.js`. Test: tablet with no settings, kitchen computer online → one `auto` ticket in the queue.
- Site check (owner «Проверяй дальше сайт»): OFFLINE example orders saved on an earlier day showed "HILJA +947 min" (bad for showing the app). On load, example orders older than 25 min (they would show HILJA) get fresh times on load (`assets/app-core-v141.js`). Taigna tellimine was 10 px wider than the window on a desktop with a scrollbar (full-width header): `assets/dough-v1843.css` clips it.
- Owner: «Да закрой» — dough is ordered only on Monday, Wednesday and Friday. On other days Taigna tellimine hides the Tooted panel (not removed) and says "Täna tainast ei tellita … Järgmine kord: esmaspäeval 07.12"; history stays. The server refuses a NEW order on those days (`api/dough.php` → 409 `not_order_day`; status changes and edits of earlier orders still work) and `GET api/dough.php` tells `order_day`. The "Telli tainas!" reminder on the board does not show on those days (`assets/ops-v179.js` + its copy in `app-b-v1767.js`). New `assets/dough-v18465.js/.css`. Local test servers allow any day with `PP_DOUGH_ANYDAY=1` (only `php -S` from 127.0.0.1).
- Süsteemi tervis: the yellow "Failide kaitse" note (the server cannot test its own HTTP rules) is now checked by the browser: if `private_data/` answers 401/403/404 the row turns green, if it is readable (200) it turns red. On crestudio.ee it answers 403. `assets/health-v1795.js`.
- Owner (iPhone): «звук достал уже, он не нажимается». (1) `assets/sound-v141.js` (+ its copy in `app-a-v1767.js`): every tap calls `resume()` again (before, a `resume()` started outside a tap could stay pending forever on iOS and every later tap waited on it), plays one silent sample inside the tap, and if the sound is still blocked builds a fresh audio context in the same tap. (2) `assets/ops-v174.js` (+ copy in `app-b-v1767.js`): the yellow "Heli on vaigistatud" bar hides on every tap; if the phone still blocks sound, it stays hidden in this tab and a short note says to check the silent switch / Seaded (it was coming back every 2 s). No blinking.
- `assets/boonused-v1843.js`: the video sits in a wrapper with the aiming frame; the 10-box row. Bonus requests unchanged.

## 18.46.4 — 2026-12-06 (Boonused QR works on iPhone, ready cards stop flashing)
- Owner: «Не читает qr код и через фото тоже не как» (iPhone, Chrome). iPhone browsers (Safari and Chrome on iOS) have no built-in QR reader (`BarcodeDetector`), so both "Skanni kliendi QR" and "QR pildilt" stopped with "pole selles brauseris toetatud". Now, when the built-in reader is missing, the app loads its own reader `assets/jsqr-v1.4.0.js` (jsQR 1.4.0, Apache-2.0, unmodified, 250 KB, loaded only on the Boonused page when needed, never on the board). Camera: frames are read about 5 times a second. Photo: tried at several sizes, so a big phone photo with a small QR also works.
- The photo is read through a `data:` URL, because the page's security rule (CSP `img-src 'self' data:`) blocks `blob:` pictures.
- Android tablet keeps using the built-in reader as before.
- Owner: «В карточках прыгают старые стили» (screen video from iPhone, Valmis column). The ready column (`#pp1711-pickup`) threw away and re-cloned EVERY ready card whenever anything changed in the hidden source list, so for a moment all cards showed their undecorated look (🛍 emoji instead of the bag icon, plain layout) until the design layers ran again. Now a ready card is rebuilt only when its own order data changed; the others stay the same element. And the KAASA/KULLERIGA label gets its line icon in the same step it is added (`ops-v1730` calls `PP1914.icons()`), so the emoji never shows. Files: `assets/ops-v1711.js`, `assets/ops-v1730.js` (and their copies in `app-b-v1767.js`), `assets/ui-v1914.js`. Test: a new ready card arrives, the 2 old ones stay the same element. Bonus requests themselves are unchanged.
- Files: `assets/boonused-v1843.js`, new `assets/jsqr-v1.4.0.js`. Test: browser test with BarcodeDetector removed (clean QR + 12 MP-like photo), fixtures in `tests/browser/fixtures/`.

## 18.46.3 — 2026-12-05 (Võta vastu / Valmis are saved again)
- Owner: «Жмут но ничего не происходит». The server had only 12 saved presses since 12.11 (0 of 18 orders on 05.12). Cause: when the LIVE data on the tablet was a little older than 30 s (one slow poll), a tap was refused. The "LIVE andmed on aegunud" notice then closed itself as soon as the next poll arrived a second later, so the cook saw nothing and the press was lost. The status line that explained it sits in a hidden block.
- Now a tap is never thrown away: the button shows "⌛ Ühendan…", the app fetches LIVE at once and saves as soon as the data is fresh (up to 14 s). Only if LIVE really stays down, a big red message says "EI SALVESTUNUD … Proovi uuesti". Buttons are no longer greyed out while connecting. The 30 s safety rule stays.
- Each refused or failed press writes a short reason code (no order data) to the error journal `private_data/client-errors-<id>.log`, so the next problem can be found from SSH.
- Files: `assets/live-status-v155.js`, `assets/ops-v174.js` (and their copies inside `app-a/app-b-v1767.js`), `assets/app-core-v141.js`, new `assets/press-v18463.css`.

## 18.46.2 — 2026-12-05 (no double ticket from the kitchen computer)
- From old PR #53 (not merged, too old for the current code): when the kitchen computer printed a ticket but its "done" answer was lost (Wi-Fi blip), the queue sent the same ticket again after 90 s, up to 3 times. Now the kitchen computer repeats "done" every 5 s for about a minute, so the server hears it before 90 s. A ticket that really was not printed still comes again. `assets/print-hub-v1822.js` only, server queue unchanged.
- Not changed: LIVE read-only, timers, tablet print, dough and bonus switches (still OFF).

## 18.46.1 — 2026-12-05 (fixes after 18.46.0)
- Owner: "В настройках звук прыгает, кнопка не нажимается". Seaded and the 18.28 sound layer kept rewriting the "Proovi heli" button text (about 3 times a second), so the page jumped and taps were lost. `assets/settings-v1846.js` now leaves text that another script owns alone and writes the role hint only when it changed.
- Owner: "Половину начинок на эстонском половина на англ". The site sends removed toppings in English ("Pineapple", "Sweet pepper"). `api/live-normalize-v150.php` turns topping names into Estonian: first the site's own topping catalog by id, then a fixed list (Pineapple → Ananass, Sweet pepper → Paprika, Onion → Sibul …). Removed toppings do show on the card as red "− Ananass" chips (the 18.46.0 note "site does not send removed toppings" was wrong).
- Owner: "gluteini vaba сделай без Suur". Card chip and column heads say just "Gluteenivaba"; Köögi juhend too.
- Owner: "когда открываешь статистику цифры за день 0". Statistika loaded today's numbers only once when the app started; now it loads again when the page is opened (and at most once a minute while open). `assets/statistics-pro-v1800.js`.
- Owner: "Вместо демо сделай offline". The visible word DEMO is OFFLINE now (OFFLINE | LIVE switch, Seaded, Statistika); the example orders lost "(DEMO)" and "DEMO-1" (new storage key `pp-demo-showcase-v18461`). Only text, the mode itself works as before. `assets/offline-v18461.js`.
- Owner: "Тут добавь какую-нибудь пиццу". Köögi juhend: the example cards 1-2-3 (Mari #12) show a pizza line "1× SP Pepperoni" like on the real card. Still one A4 page in ET/RU/EN.
- Owner: "А где главный центр". Omaniku keskus is now also its own line in the menu, under Halduskeskus.
- Owner: "Сделай карточки ровнее, понятнее, компактнее, принт тоже как-то не на месте". `assets/card-v18461.css`: the customer name is never cut with "…" or broken inside a word, number and phone go under it; print button sits right next to Valmis in one row (also on the phone); phone: the timer stays top right, smaller, no empty gap (card about a quarter shorter). Delivery address without ", Эстония/Estonia/Eesti" at the end (`assets/card-v1834.js`).
- Not changed: LIVE read-only, timers, print, dough and bonus switches (still OFF).

## 18.46.0 — 2026-12-04 (login remembered, login on every screen, Köögi juhend in 3 languages)
- Owner 05.12: "Gluteinivaba только большая", "И на примере заказов". Gluten-free dough shows like whole grain: a size chip "Suur gluteenivaba" (column heads count "S gluteenivaba"); without a size it stays the yellow GLUTEENIVABA chip. The three DEMO orders now show every label from the juhend (VP + Juust, SÕ, Suur täistera, SP + JUUSTUÄÄR, Pere Õ, Suur gluteenivaba, VÕ, Pere P); new storage key `pp-demo-showcase-v1846` so tablets get them. `assets/app-core-v141.js`, `assets/ui-v1830.js`, `assets/settings-v1846.css`.
- Fix: before 15:05 the "Telli tainas!" bar covered the "Lülita heli sisse" button (found by the browser test at 14:20). The sound bar is now on top.
- Owner 05.12: "В juhend добавь плашки". Köögi juhend has a new row "Pitsa märgid kaardil" with the labels as they look on the card: VÕ, SÕ, VP, SP, Pere Õ, Pere P, Väike täistera, Suur täistera, JUUSTUÄÄR, GLUTEENIVABA, explained in ET/RU/EN, plus six example pizza lines as on the card ("2× VP Margherita + Juust", "1× SP Peetri Pizza − sibul" …; owner: «Добавь примеры пицц тоже», «И сделаем − sibul»). Removed toppings are written "− sibul" (was "− ILMA sibul"); the site still does not send removed toppings, so the card can not show them yet. Still one A4 page when printed (RU slightly smaller in print). `assets/juhend-v1847.css`, texts in `juhend-text-v1846.php`.
- Card: a gluten-free dough (`Põhi: …glut…` from the site) shows as its own yellow chip GLUTEENIVABA instead of a small "… põhi" note. Not seen in a real order yet. `assets/app-core-v141.js` (cache key raised).
- Tech check before the meeting: all 83 PHP and 132 JS files pass syntax checks, no missing files or endpoints, no console errors on any page (desktop, tablet, phone). Two small fixes: Omaniku keskus shows only fixed messages after a change (free text in the address was shown before); a remembered tablet of a pizzeria the owner hid no longer logs in again and is forgotten.
- Owner: "Логин должен запоминаться! А то постоянно приходится переходить". Two causes fixed:
  1. When the peetripizza.ee session expired, the red bar "Sessioon aegus → Logi sisse" opened `./?aegus=1`, but our own login was still alive, so the dashboard came back and the bar too: a loop, only "Logi välja" helped. Now `?aegus=1` really opens the login form (or logs in again quietly, see 2).
  2. New "Jäta see seade meelde" on the login form (on by default). The pizzeria password is kept only encrypted (AES-256-GCM) in `private_data/remember/`; the key comes from a random token that lives only in this device's cookie `PEETRI_REMEMBER` (HttpOnly, Secure, SameSite=Strict, 90 days since last use). If our session ends, the device is logged in again on the next request; if peetripizza.ee says the session expired, `api/live.php` logs in again in the background and reads once more. At most one background login per 15 s (after a failure: per minute). A changed password forgets the device. "Logi välja" deletes the cookie and the server file. `auth/remember-v1846.php`, small hooks in `auth/bootstrap.php`, `index.php`, `api/live.php`.
- Owner: "Логин экран супер чтобы все было на всех экранах". `assets/login-v1846.css`: big tappable remember row, bigger card on large screens (office computer), landscape phones get a compact header and the form starts at the top.
- Owner: "Juhend сделаем на супер чтобы всем было понятно". Köögi juhend in Estonian, Russian and English (EST / РУС / ENG at the top, the device remembers the choice); button names stay Estonian like on the screen. New lines: allergy red frame, remember device, what to do on "Sessioon aegus". Still one A4 page in every language. `juhend-text-v1846.php`, `assets/juhend-v1846.js/.css`.
- Owner: "настройки организуй, все почисти, сделай все понятно" (picked all 6). Seaded: the short explanation under every setting is shown again (a 17.54 rule hid them all); Printer: one choice "Kuidas see seade prindib" (Prindib ise / Saadab köögi arvutisse / On köögi arvuti) drives the old station/hub switches (hidden, still in the page); "Automaatne printimine" (now "Prindi kohe, kui tellimus saabub") and "Prindi „Võta vastu” vajutamisel" can not be on together any more (two tickets per order before), if both were on, Võta vastu stays; Töökoha seadistus without the duplicate sound switch; Süsteem: new "See seade" card (pizzeria, remembered or not, Logi välja) and the 18.45 "Toimingute kontroll" panel, which an old 17.19 rule kept invisible. `assets/settings-v1846.js/.css`, meta `pp-remembered` in dashboard.php.
- Owner 05.12: menu shows the pizzeria name at the top (meta `pp-location-name`), the footer "cRe Studio / Demokeskkond" is hidden, "Logi välja" is a clear full-width button.
- Owner: "Иконки все выровняй везде одинаково". One line-icon style (24-grid, stroke 1.8): menu "Seaded" lost its own bigger mask icon from 18.29 and has the same box as the other items; the glyph box on "Köögi vaade" is gone; Seaded buttons get line icons instead of ▶ ♫ ↻ 🧾; Halduskeskus cards and arrows, Boonused QR "Skanni kliendi QR" / "QR pildilt" use SVG instead of ▣ ✚ ▥ ⇄ ◎.
- Owner 05.12 «как следить за пиццериями, добавлять новые» (picked 1, 2, 5, 6): **Omaniku keskus** `omanik.php` (card in Halduskeskus), own owner password (hash only, `peetri_owner_auth.php` outside the web folder, set once with `php tools/omanik-seadista.php`; 12 h idle → password again; 8 tries / 15 min). Tabs: Punktid (every pizzeria: tablets online, last LIVE data, kitchen printer PC, orders and turnover today, our and the site's wait time, open/closed today; refresh every minute), Kodulehel otsas (switched-off toppings and products per pizzeria from the public pizzeria-list, names from the shared catalog cache), Nädala aruanne (7 days vs previous 7: orders, turnover, average ticket, pizzas, prep time, late), Pitseeriad (add from the Peetri list / rename / hide on the login screen without SSH; `private_data/owner-locations-v1847.json`, applied in `pp_locations()`; a hidden pizzeria can not log in). Reads only files the tablets already write, no customer data, nothing is sent to peetripizza.ee. `auth/owner-v1847.php`, `assets/owner-v1847.css`, `tests/api/v1847.py` (18).
- Tests: `tests/api/v1846.py` (18 checks, mock upstream only). Browser test for the allergy line on the ticket updated to the 18.32 wording "ALLERGIA: …" (the ticket itself was right).
- Not changed: kitchen screen, LIVE read-only, timers, print, dough and bonus switches (still OFF).

## 18.45.0 — 2026-12-01 (technical hardening across kitchen tablets)
- Supplier dough submission and bonus writes use durable pre-flight state, no automatic retries after ambiguous results, bounded JSON requests and CSRF validation. Failed browser network responses are shown as uncertain, not as confirmed failures.
- Per-pizzeria integration switches use a lock around read-modify-write, preventing one tablet from overwriting the other switch changed by another tablet.
- Boonused QR has a manual/keyboard-scanner fallback for browsers without BarcodeDetector; camera and image scanning remain optional.
- Added a read-only operations check in Seaded. It shows sending/unknown dough and pending/unknown bonus operations by short internal/hash reference only; it never exposes customer IDs or raw invoice numbers and cannot reset/retry an operation.
- Expanded isolated CI coverage for concurrent tablet sessions, duplicate submissions, uncertain outcomes, API request limits, CSRF, QR fallback and safe operations reporting. All tests use local mock services only.
- The agreed kitchen screen, LIVE read-only behaviour, real bonus balances, supplier orders, POS-58 and SUNMI settings are not changed or tested against production.


## 18.44.0 — 2026-12-01 (safe official writes)
- Dough sending now writes a durable sending marker before calling the official internal-orders API. A sent/uncertain result cannot be automatically retried; a final local write failure is reported as unknown rather than success. Only local Tellitud / Salvestatud orders can be sent.
- Bonus QR customer lookup now uses a CSRF-protected POST body, keeping the QR identifier out of the URL. The server verifies closed/open invoice state, used flags and available slice balance before an operation.
- Added a per-pizzeria bonus operation ledger containing only operation hashes and states; customer identifiers and raw invoice numbers are not stored. Completed or uncertain operations are blocked from repeat submission.
- Added isolated mock-upstream API regression tests for successful writes, duplicate attempts and ambiguous upstream responses. The release-check workflow runs the test suites against a copied app; no production API is contacted.
- Both write switches remain OFF by default. Kitchen layout and LIVE read-only behaviour are unchanged. This release is a PR candidate until reviewed and separately approved for deployment.

## 18.43.0 — 2026-11-30 (Köögi juhend, dough inside the app)
- Owner: "Köögi juhend сделай информативнее и понятнее". `juhend.php` rewritten with the real button names (Alusta valmistamist → time 10–60 min → Valmis → Üle antud / Kullerile antud), undo (↶ Tagasi 10 s, ↶ Tühista), a shift-start checklist, how to read a card (size chips, + / 2x, ILMA, JUUSTUÄÄR/VAHETUS, KASTMED/JOOGID, MAKSTUD/MAKSA KOHAL, phone, address), the menu pages (Taigna tellimine, Tooted, Seaded, Statistika) and an "if something is wrong" table. Still one A4 page when printed.
- Owner: "Taigna tellimus как будто на другом сайте заказывается в другом окне". Taigna tellimine was a separate page with its own header and colours, and the order screen (LIVE, new-order sound) was closed while it was open. Now it opens inside the kitchen app under the normal header (`assets/dough-embed-v1843.js/.css`, frame with `dough.php?embed=1`, which only hides the page's own header via `assets/dough-v1843.css`). LIVE and the sound keep running, unsaved amounts stay when you switch pages. `dough.php` itself, saving, history and the 15:05 rules are unchanged; if the frame cannot show the page, the app goes to `dough.php` as before. `dough.php` sends `frame-ancestors 'self'`, `.htaccess` allows only this file in a frame from the same site.
- Owner: "надо сделать чтобы работало, тесто заказываем через приложение". A saved NEW dough order can now also be sent to Peetri Pizza with the official kitchen app's own request (`POST /api/internal-orders {items:[{product_id,quantity}]}`, read from the official page's script): `api/dough-send-v1843.php`, `assets/dough-send-v1843.js`. Switch "Saada Peetri Pizzale" on the dough page, OFF by default; a confirm before each send; never twice; only Mon/Wed/Fri (owner) and jahutatud only until 15:05. Focaccia added (it is in the official list). Editing an already sent order does not change it at Peetri Pizza (the page says so).
- Owner: bonuses must work. Boonused QR now uses the official bonus page's requests (`/api/bonus/...`, read from its script): scan the customer QR (`pp-customer:<id>`) → name + slice balance (10 slices = 1 free pizza) → "Lisa lõigud" from a closed till receipt / "Kasuta pitsasid" on an open receipt (`api/bonus-v1843.php`, `assets/boonused-v1843.js/.css`). The bonus session is opened at our login with the same pizzeria password (owner: same password); the password is not stored. Changes are behind a switch, OFF by default, with a confirm each time. The old QR card is hidden, not removed. Nothing about customers is logged or saved.
- Shared helpers: `auth/official-v1843.php` (switches in `private_data/official-switch-v1843-<id>.json`, HTTPS call, bonus login). Köögi juhend mentions the order days and Boonused QR.

## 18.42.0 — 2026-11-30 (numbers in Lisandid)
- Owner after 18.41: "снизу добавок добавки под номерами". Lists of ids (e.g. `["12","15"]`) inside the site's answer were taken as names. Only a value with letters is a name now (server and tablet; numbers already saved on the tablet are dropped).
- Same photo: the "Kodulehel otsas" block showed switched-off toppings as "LISAND #100". `api/site-status.php` now reads the site's topping map `{"<id>":"name"}` (new catalog cache file, so the old one without names is not used), and an item without a name is not shown.

## 18.41.0 — 2026-11-30 (Kolde toppings, switched-off items, pizzas)
- Owner's check on Kolde: Lisandid (0) — the site sends toppings as a map `{"<id>":"name"}`; these are now read as id + name.
- Owner: "У нас нету фанты, колы!". The pizzeria's own `missingToppingIds` / `missingSimpleProductIds` (session `pizzeria`, public `pizzeria-list` as a fallback, read-only) are applied: what this pizzeria switched off on the site is marked "saidil otsas" on the check page and not shown in Toodete saadavus.
- Owner: "и так понимаю пицц?". The site's pizza list is tried read-only (`pizzas`, `pizza`, `menu`); if it gives at least 5 names they replace the old pizza list, otherwise the old list stays. The check page shows what was found and the answer's shape.

## 18.40.0 — 2026-11-30 (product list shape)
- Owner's check of `api/products-v1839.php?view=html` on Kolde: no errors, but 0 toppings / 0 products (the site's answer was not a plain list). The reader now collects every object with a name at any depth (a list, a map by id, or groups by category; the group name becomes the category) and the page shows the answer's shape (`shape`: keys and types only, no values). Until a list is found the old list stays on the tablet.

## 18.39.0 — 2026-11-30 (Toodete saadavus from the site)
- Owner (photo of Toodete saadavus): "уберем Kõik". The Kõik tab is hidden (not removed), three tabs fill the row, the page opens on Pitsad (`assets/products-v1839.js/.css`).
- Owner: "проверь добавки Kolde! У нас нету фанты, колы! У нас пепси!". The list was a fixed list from 14.0. Lisandid and Joogid now come from the logged-in pizzeria's own lists on peetripizza.ee (`api/products-v1839.php`, read-only GET toppings + simple-products via the 17.68 adapter; dips/sauces go to Lisandid, drinks to Joogid). Pizzas are unchanged. "Otsas" marks stay on the device as before (same category + name). If the site cannot be read, the old list stays; the last good list is kept per pizzeria. `api/products-v1839.php?view=html` shows the list and field names for checking (field names guessed: name/title, isSauce, category/type).

## 18.38.0 — 2026-11-30 (double topping)
- Owner (photo, LIVE): "Пепперони так и не появилась". Pickles/olives (added) showed, the double pepperoni did not: a pizza's own topping listed twice (both `isOriginal`) was treated as plain recipe. Now it is shown as an addition. Owner: "Если два раза добавка то 2x, если просто одна ещё тогда просто +": only the additions are counted, one addition = "+ pepperoni", two = "+ 2x pepperoni" (also on top of the pizza's own; own listed twice = one addition). Same for an extra sauce (`api/live-normalize-v150.php`). No CSS was hiding it.

## 18.37.0 — 2026-11-30 (dips and drinks apart)
- Owner: "Dipsause и напитки отдельно в графе". On order and ready cards the extras are grouped: KASTMED (dips/sauces) first, then JOOGID (drinks), each under its own label; anything else keeps a LISAKS label. Only CSS order + labels, the items themselves are not moved (the old KOTTI label on ready cards is hidden, not removed).
- Fix: an order without a phone had its number under the name; it now sits right after the name like on the other cards.

## 18.36.0 — 2026-11-30 (x2, juustuäär in the pizza chip)
- Owner: "Не topelt а x2". Counts read "x2 pepperoni" (the pizza's own topping + one added = x2; the same addition twice = x2), also for an extra sauce (`api/live-normalize-v150.php`).
- Owner: "juustuäär давай сделаем в плашке где SP VP". The cheese crust is shown inside the pizza code chip as a yellow second line "JUUSTUÄÄR" (SP/VP/SÕ/VÕ…); the separate Juustuäär chip is hidden, not removed (`assets/card-v1834.js/.css`). Ticket unchanged.
- Owner: "замену соуса сделай как сыр". "Kaste: bbq sauce" is the same yellow line as the cheese swap: "⇄ KASTME VAHETUS bbq sauce" (an extra sauce "x2 …"/"extra …": "+ LISA KASTE"), in the swap row under the pizza name (`card-v1834.js/.css`).

## 18.35.0 — 2026-11-30 (card like the Peetri Pizza panel)
- Owner, with photos of the Peetri Pizza panel and our card: "Куда начинки пропадают? Проверь все!". LIVE now counts added toppings with their amount: "2x pepperoni" (quantity/qty/amount/count on the topping, or the same topping listed twice), more field names for added toppings (`addedToppings`, `additionalToppings`, `extraToppings`, `extras`, `additions`, `addons`, …), a pizza's own topping with amount > 1 is shown as added, amount 0 as ILMA. Field names are guessed (read-only); `api/order-shape.php?view=html` now also shows what one product looks like inside (keys and short codes only, customer fields hidden) so the real shape can be confirmed.
- Checked against the real shape (owner sent `order-shape.php`): `pizzas[].toppings[]` = {topping_id, name, isSauce, isOriginal}, no amounts. Toppings with `isOriginal=false` are the customer's additions (this is why they were missing: the old code only looked for isExtra/added). The same addition twice → "2x jalapeno"; an addition on top of the pizza's own topping → "topelt pepperoni". A sauce that is not the pizza's own (`isSauce`, `isOriginal=false`) → "Kaste: bbq sauce"; the pizza's own sauce is not shown. Address comes from `customer_address`, cheese `regular` = usual (hidden), `mozzarella` = swap.
- Owner: "Касте можно убрать, ставить если только есть замена или дополнительный соус". The usual sauce ("sauce", "tomato", "regular"…) and the usual cheese (plain "juust"/"cheese"/"regular"; owner: "обычный juust") are no longer shown on the card or the ticket; only a swap (e.g. "Kaste: bbq", "Juust: vegan") or an extra (e.g. "Kaste: extra sauce") is (`pp150_is_default()`, codes guessed).
- Owner: "номер заказа сделай полным как в оригинале". The number next to the name is always the full one, "261130-3" (no "#"), on every card.
- Owner: "не вижу адреса доставки". Courier orders show the delivery address on its own line under the chips (`customerAddress`, kitchen session only, never logged; `pp_kitchen_customer_address()` in `api/customer-name.php`, field names guessed).
- Owner: "MAKSTUD поставь под сумму". The payment chip sits under the sum.
- Owner: "карточки сделай одинаковыми". The Valmis (ready) card gets the same head as the others: full number after the name, address line, sum with the payment chip under it. Old elements stay in the DOM, only hidden (`assets/card-v1834.js/.css`).

## 18.34.0 — 2026-11-30 (staff sheet in the app)
- Owner: "Памятку добавь в настройки и на страницу логина". The A4 staff sheet (Estonian) is now a page in the app: `juhend.php` (no login needed, no data; buttons "← Tagasi" and "⎙ Prindi", one A4 page when printed; `assets/juhend-v1834.css/.js`).
- Owner (photo of a LIVE card): "Номер заказа сделай рядом с именем и поменьше". Order cards show the number right after the customer's name, 17 px grey ("#3"; another day "#261129-3"). The old number line is hidden on those cards, the element stays for other scripts (`assets/card-v1834.js/.css`).
- Owner: "С кнопки Prindi убери текст, оставь только иконку": the card's Prindi button is a 56 px square printer icon (label kept for screen readers), the main button gets the space (`card-v1834.css`).
- Seaded: a row "Köögi juhend · Ava juhend" under Töökoha seadistus. Login page: "Köögi juhend: kuidas töötada" under the login button (`assets/guide-v1834.css`). The main board is unchanged.

## 18.33.1 — 2026-11-30 (Valmis empty)
- Owner on LIVE: "Готовых заказов нету" — the Valmis column showed a count (4) but no cards.
- Cause: since 18.25 `smart-order-check-v1825.css` hid the standalone Väljastus and with it, by mistake, the Valmis block `#pp158-pickup-quick` and the ready cards `#pp1711-pickup`. The count kept counting, the cards were hidden in both modes (All and Kolmas veerg).
- New layer `assets/ready-v18331.css` shows the Valmis block and cards again. Standalone Väljastus buttons/station stay hidden. No JS changed: LIVE, timers, printing, Üle antud work as before.

## 18.33.0 — 2026-11-30 (launch pack: 1, 2, 4, 6)
- Owner picked 1, 2, 4, 6 of the launch pack ("4 сделай со всеми точками так").
- 1 · Ticket on "Võta vastu": a LIVE order prints once when it is accepted. Seaded → Printer → "Prindi „Võta vastu” vajutamisel" (per device; until chosen it is on where printing is set up: "Prindi köögi arvutis" tablet or the kitchen computer). Tablet → kitchen computer queue (new kind `auto`, queued once per order), kitchen computer → prints itself. One print for all tablets via the print log claim (`auto`, first claim wins, same as the old auto print; a ticket already printed with "Prindi" is not printed again). Undo (Tagasi → accept again) and Valmis never print. "Prindi" stays for a copy. Hooked on a successful `api/kitchen-status.php` save only (`assets/launch-v1833.js`), so LIVE, timers and Valmis are unchanged.
- 6 · Peetri Pizza site, dry run: LIVE "Võta vastu" / "Valmis" now ask `api/official-status-gateway-v1768.php` in the background what WOULD be sent (it was never called before). `PP1768_OFFICIAL_WRITES` stays false, nothing is sent. Every attempt goes to the pizzeria's journal `private_data/official-dryrun-<id>.jsonl` (time, action, order number, wait time, the request path without secure id, the status the site shows, result; no customer data, last 300). New Halduskeskus card "Peetri Pizza sait" (`site-sync-v1833.php`, `api/official-dryrun-v1833.php`) shows it, so one real test order is enough before switching on.
- 4 · Every pizzeria: the name under the logo comes from the login (was always "KOLDE"; Kolde id 47 keeps "KOLDE"), also in old headers. Kept per pizzeria on a shared tablet as well: notification log, dough reminder (done today / snooze) and default wait time (`location-scope-v1815.js`). Server data, print queue and print log were already per pizzeria.
- 2 · Staff sheet (Estonian, A4): outside the app, in the project files.

## 18.32.0 — 2026-11-30 (receipt)
- Owner on a real POS-58 receipt: "Уберем MAKSE! И добавки как-то пологичнее".
- No "MAKSE: …" line on the receipt any more (KARBID stays).
- Owner: "добавки логичнее", then "не понятно всё равно, ещё может быть замена соуса". Under each pizza the changes are sorted into signed rows (black label + text): ILMA (leave out: "juust, sibul"), LISA (add: "juustuäär, jalapeño", "topelt juust"), and last VAHETUS (swap: "juust: mozzarella", "kaste: bbq"; owner: "Vahetus после пиццы"). Packaging is not repeated (KARBID). Sauces/drinks as separate products still go to LISAKS.
- LIVE: a sauce choice on a pizza is now read too (`sauce`/`sauceType`/`sauce_type`/`pizzaSauce`/`baseSauce` → "Kaste: …", field names guessed, read-only), so a sauce swap reaches the card and the receipt.
- Allergy box: items are no longer glued with a line break, so "Sibul: ilma" + next item "Garlic dip" no longer prints a false "ALLERGIA: ILMA GARLIC".
- `assets/print-v169.js`, `api/live-normalize-v150.php` (+ version). Same ticket for Prindi, auto print and the kitchen computer.

## 18.31.0 — 2026-11-30 (closed screen logo)
- Owner: «Тут поставим лого пеетри». The closed/night screen shows the square Peetri logo (`pp-logo-square.png`, 132 px, 96 px on low screens) instead of the red text "Peetri Pizza". KOLDE, clock, date and the "Suletud" pill are unchanged. CSS only (`assets/night-logo-v1831.css`), no animation.

## 18.30.0 — 2026-11-30 (login page)
- Owner after the login check: "текст слева замени чем-нибудь, список пиццерий сделай чтоб скрывалась, лого побольше".
- Left side: the feature list ("80 mm print" was wrong, the printer is 58 mm) and "Service App v17.67" are replaced by a greeting by the time of day ("Tere õhtust!") and one plain line. Logo 200 px (was 120), phone 84 px (was 64).
- Pizzeria list folds away: one row with the chosen pizzeria and "Muuda ▾"; tap opens the list, picking one closes it and puts the cursor in the password field. Nothing chosen yet → the list is open. Same radio inputs are posted, login logic unchanged (`assets/login-v1828.js/.css`).
- Date "Pühapäev, 29. november" (the month was capitalised by old CSS). Removed "LIVE on ainult lugemiseks" from the note under the button.

## 18.29.0 — workstation setup and kitchen workflow
- Offer setup per pizzeria and browser. Reopen it in Seaded, choose a print role, set text and sound, and try a labelled test ticket through the selected route.
- Keep a selected preparation time when a LIVE refresh replaces the card during acceptance. Group standalone and embedded sides by quantity in the existing ready reminder.
- Shorten connection messages, enlarge card actions, unify drawer icons and scope the offline order snapshot to its pizzeria and session.


## 18.28.0 — 2026-11-30 (audit pack: menu, Halduskeskus, Heli, texts, Prindi at the bottom)
- Owner asked to check the whole app and Halduskeskus (also with the Claude design / accessibility / copy / security plugins) and said "делаем все" to the six fixes, plus "Принт можно перенести в низ".
- 1: the "UUS TELLIMUS" bar (and the dough reminder) is hidden while the menu is open; it covered the top of the menu. Halduskeskus pages (settings-pro, devices, health, analytics-pro) with an expired session now go to the login page instead of showing raw JSON (`pp_require_login(false)`).
- 2: Halduskeskus pages in plain Estonian: no "V17.95", "DEVICE CONTROL CENTER", "SYSTEM HEALTH 2.0", "Analytics Pro"; one big "← Tellimused" button (48 px) on every page; devices named "Tahvel (Android) · Chrome" / "Arvuti (Windows)" instead of "muu"; darker grey text (contrast ≥ 4.5) and readable buttons (`assets/admin-v1828.css`).
- 3: Halduskeskus has three cards: Seadmed, Süsteemi tervis, Statistika. The "Rakenduse seaded" card (only went back to the dashboard) and the decorative banner are gone. check.php stays (it was not linked anywhere).
- 4: Süsteemi tervis shows one line on top: "Kõik töötab" or "Vaja tähelepanu" with the reason in words; PHP/JSON/cURL details folded under "Tehniline info".
- 5: Seaded → Heli: one switch, one signal list (old "Vana:" tones hidden unless one is chosen), volume, "Aktiveeri heli" + "Proovi heli"; urgent sound, repeat, overdue/offline sounds and test buttons are folded under "Lisaks" (moved, not removed). Status line shows only when it says more than the switch.
- 6: Taigna tellimine shows plain sentences instead of server codes (e.g. "after_cutoff_frozen_only"). Seaded hints: Valmistamisaeg, "Kaardi all / Eraldi veerus", Printer (was "Smart Print") with one line under each switch, "POS-58 = 58 mm" (the saved paper width is not changed).
- Owner 01:02 "звук сделай погромче и может другой оригинальный": found why it was quiet — since 17.87 the new-order sound went through a second "reliable" audio context that always played a quiet fixed sine (max gain .18) and ignored the chosen tone. Now that context plays the chosen tone through a compressor; master louder (−26 dB, ×12, gain 1.9, peak ≈ 1.0, no clipping). New tone "Peetri (uus, kõige kuuldavam)": bright G6–C7–E7 chime twice, bell body + square attack; default for tablets that never picked a tone (a saved choice stays). `sound-v141.js` + same text in `app-a-v1767.js` (bundle-drift PASS).
- Owner: "Prindi" moved from the header line to the bottom of the card next to price and payment, 56 px tall (`print-v1917.js`, `assets/ui-v1828.css`). The main button goes full width under it.
- New files: `assets/ui-v1828.js/.css`, `assets/admin-v1828.css`. Nothing is sent to Peetri Pizza. Tests not run (owner's rule).

## 18.27.0 — 2026-11-29 (Valmis one tap again)
- Owner after installing 18.26: "сделай как раньше, а то слишком много кнопок нажимать". The "ÄRA UNUSTA KAASA PANNA!" window on Valmis is off: `smart-order-check-v1825.js` is no longer loaded (file kept). Valmis is one tap again, and the old 10 s bottom panel "ÄRA UNUSTA" (ops-v1747, sauces/drinks/boxes) shows after it as before 18.25.
- Owner also: "и вот ootel и ahju" → chose to remove both. The "Ootel 1 SÕ · 2 VP" and "Ahju 1 Pere P" chips above the Uued and Valmistamisel columns are hidden by CSS (ops-v1746/v1747, ui-v1830 kept: they still count for other places).
- Väljastus stays hidden (owner asked for that in 18.25): `smart-order-check-v1825.css` still loads only for that.

## 18.26.0 — 2026-11-29 (fixes for the 18.25 Valmis reminder, Claude)
- Checked 18.25 in DEMO and LIVE (mocked) before install. Three fixes, nothing else changed:
- The old 10 s bottom panel "ÄRA UNUSTA" (ops-v1747) opened together with the new window, so the cook saw two reminders. It is now hidden by CSS (module stays, its one-tap Valmis still works).
- Other products were missed: the list used only a word filter (sauce/drink names), so e.g. "Brownie" or a dessert did not show, and a pizza line with "Kaste: …" in its options could be taken as an extra. Now the same split as the receipt (LISAKS) and the old panel: every non-pizza product (no size/code) is listed with its quantity, plus sauces/drinks added inside a pizza. Same names are summed.
- Title is "ÄRA UNUSTA KAASA PANNA!" as the owner wrote it. "✓ Valmis" finds the card's current button if a LIVE poll rebuilt the card while the window was open.

## 18.25.0 — 2026-11-29 (ready-order extras reminder, draft)
- Owner rejected a long checklist before handover. Pressing **Valmis** on an in-progress order now opens one short popup **Ära unusta kaasa panna** listing sauces, drinks and other accompanying items from that order, and the customer note if present. **Tagasi** cancels without changing status; **Valmis** continues the original readiness action.
- DEMO uses the existing local order; LIVE uses the current normalized live order (read-only upstream). No changes to print, kitchen-status APIs or external Peetri Pizza. Existing LIVE undo flow remains.
- Owner confirmed separate Väljastus screen is unnecessary. Its visible button, station and quick summary are hidden; underlying pickup API/DOM stays for compatibility.
- Checklist before Üle antud was removed. No checkboxes and no forced handover verification. Real-device test pending, not yet merged or deployed.

## 18.22.0 — 2026-11-29
- Owner: "а если я на планшете, то как там печатать?" The POS-58 is on USB at the kitchen PC (Chrome with `--kiosk-printing`). New print hub: Seaded → Printer has two switches per device: "See arvuti on köögi printer" (PC: takes tickets from the pizzeria's queue every 3 s and prints them silently with the same 18.21 ticket) and "Prindi köögi arvutis" (tablet: "Prindi" on the card and in the order window sends the ticket to the queue; toast "Saadetud köögi printerisse", or a warning when the PC has not been seen for 30 s). Both off = printing as before.
- New `api/print-queue-v1822.php` (login + CSRF, one queue per pizzeria in `private_data/print-queue-<id>.json`, ticket data deleted when printed or after 30 min, a job not reported back in 90 s goes out again, max 3 tries, max 30 waiting, same order twice in 5 s = one job). New `assets/print-hub-v1822.js/.css`. `print-monitor-v1714.js`: no "kas tšekk tuli välja?" bar on the PC for hub tickets. Auto print is unchanged (still prints on the device where it is switched on). Late loader cache key 18.22.0.

## 18.21.0 — 2026-11-29
- Owner: "распечатал сам, но окно вылезло всеравно" (Chrome on the kitchen PC runs with `--kiosk-printing`, so the print itself is silent). The ticket is now printed from a hidden frame inside the page instead of a pop-up window (`print-v169.js` `print()`); the frame is removed after printing. The pop-up stays only as a fallback. Print log, "Juba prinditud" question and auto-print are unchanged. Late loader cache key 18.21.0.

## 18.20.0 — 2026-11-29
- Owner (photo of a DEMO ticket): "где добавка juustuäär, пицца тонкой не может быть, только толстая". DEMO order Jaan: Pepperoni (family) now `Põhi: thick` (was thin with juustuäär). DEMO orders already saved on a tablet by 18.18/18.19 are fixed on load (any DEMO item with juustuäär and thin/whole grain dough becomes thick). DEMO data only; LIVE orders are shown as the site sends them. app-core cache key 18.20.0.
- Owner (photo of a real LIVE ticket): site's "Äär: Cheese" is shown as "Juustuäär" (card and ticket; the card hid the bare "Cheese" chip before); thick dough is called "panni" ("suur · panni"); the ticket prints the same ready time as the card (`orderDeadline` of the card's order, was the raw site time); sauces and drinks added to a pizza ("Lisandid: Garlic dipsauce") are printed as their own line under LISAKS. Late loader cache key 18.20.0.

## 18.19.0 — 2026-11-29
- Owner (photo of the real POS-58 tickets): "компактнее текст". The kitchen printer is 58 mm (≈48 mm printable), so the 18.17 ticket fonts were too big and words broke in the middle ("Pepp-eroni"). `print-v169.js` ticket CSS only: smaller type (items 13 px, number 15 px with a thin frame, name 17 px), logo 62 %, tighter spacing, KARBID/MAKSE as one line "KARBID: …", width follows the paper (`@page` without a fixed size), words wrap only at spaces. Content unchanged. Late loader cache key 18.19.0.

## 18.18.0 — 2026-11-29
- Owner: DEMO must always display one new order, one preparing and one ready. Local demo examples now maintain exactly one order in each status, including after accepting/finishing an example; additional example refreshes the new slot instead of creating a fourth order. Undo restores the prior three-order snapshot. Existing browser DEMO data is not imported into the new demo-only storage key. LIVE and read-only JSON previews stay unchanged.
- Cache-bust app-core to load the updated demo workflow without a stale browser bundle. No changes to approved kitchen design or live API.

## 18.17.0 — 2026-11-29
- Owner: "кнопочку чтоб распечатать заказ, чек красивым, лого и без DEMO текста". New `assets/print-v1917.js/.css`: small "Prindi" button with a printer icon next to the order number on every card (hidden on folded cards). Same print path as the order window (`PPPrint169.printManual`, asks "Juba prinditud" before a copy); window capture listener so the card does not fold/open. Card bottom untouched, no animation.
- 80 mm ticket redesigned (`print-v169.js` `html()`): black-and-white Peetri Pizza logo (inline PNG, no extra request), pizzeria + date + time line, big number, name, phone, black KAASA/KULLERIGA/KOHAPEAL label with "Valmis HH:MM", TELLIMUS / LISAKS sections, KARBID and MAKSE rows, MÄRKUS box. "DEMO" removed from name and number, the "Köögi sisemine väljavõte…" footer and the ⚑/⚠ symbols removed (plain ASCII -/+ marks). Late loader cache key bumped to 18.17.0 so tablets load the new ticket.

## 18.16.0 — 2026-11-28
- Owner 28.11 "все" (pack offered 24.11), new layers `assets/ui-v1916.js/.css`, `assets/dough-v1916.js`: (1) Väljastus: customer pickups first under "KLIENT TULEB", couriers below under "KULLER" (screen order only, sorting kept); (2) Taigna tellimine: "↺ Sama mis eelmine (dd.mm)" fills the amounts of the last order before today by pressing the page's own +/− buttons, saving stays manual; (3) today's orders show only the day's number, other days keep the small date (text unchanged); (4) 80 mm ticket: number 34 px, date small (`print-v169.js`); (5) ready card wait colour: grey under 30 min, amber 30+, red 60+; (6) empty Väljastus text ("Kõik tellimused on üle antud", existed) big and green.

## 18.15.0 — 2026-11-24
- Owner: "список пиццерий в логин, добавки свои в каждой пиццерии". Login shows every Peetri Pizza pizzeria (49) from the public list `https://peetripizza.ee/api/pizzeria-list` (id, name, town only; cached 6 h in `private_data/pizzeria-list.json`, old list kept if the site does not answer, server-configured locations always first and preselected when there is exactly one). Password is still checked by peetripizza.ee per pizzeria. Town in small text under the name; the pizzeria used last on the device moves to the top and is chosen. New `auth/pizzeria-list-v1815.php`, `assets/login-v1815.js/.css`.
- Checked per pizzeria: server data (orders status, Väljastus, wait time, dough, print log, analytics, site toppings/products marked missing) were already stored by pizzeria id. Not separated before: Tooted "Otsas" marks and couriers lived in one shared browser copy, so another pizzeria on the same tablet saw them. New `assets/location-scope-v1815.js` (runs before app-core) keeps one copy per pizzeria; the existing copy stays with the pizzeria the tablet already works for.

## 18.14.0 — 2026-11-24
- Owner "давай", new layers `assets/ui-v1914.js/.css`, `assets/dough-v1914.js`: (1) order number: date prefix small and grey, the running number big (text unchanged for other scripts); (2) ready cards: bag/car line icons instead of emoji; (3) Taigna tellimine: amber "Tellimine sulgub X h Y min pärast (kell 15:05)", red in the last 30 min, gone after the cut-off; (4) Väljastus: "Ootab X h Y min" / "Ootab üle 2 h", phone hidden until the name is tapped, courier orders "Kullerile antud"; (5) KOLDE in the header readable (15px, white); (6) ETTETELLIMUS strip blue.

## 18.13.0 — 2026-11-24
- Owner 21:50 "давай", new layers `assets/ui-v1913.js/.css`, `assets/dough-v1913.js`: (1) allergy words (marked on order cards since 17.17) now also as a red line on ready cards; (2) ready card: drinks and sauces under a small "KOTTI" label; (3) 5+ pizzas: purple "SUUR TELLIMUS" chip; (4) "Kellaaeg: HH:MM" in the customer note in bold; (5) Taigna tellimine: "Eelmine: N (dd.mm)" under each product from the last order before today (same read-only GET api/dough.php); (6) Tooted: green "✓ Kõik tooted saadaval" when nothing is switched off.

## 18.12.0 — 2026-11-24
- Owner 20:42 "давай", new layer `assets/ui-v1912.js/.css`: (1) grey pre-order card in the work column shows "Alusta HH:MM" (due minus Valmistamisaeg; the folded line in Uued already had it since 17.51); (2) courier ready card button reads "Kullerile antud" (label only, same action); (3) Ooteaeg box amber at 45 min or more; (4) new order not accepted for over 5 min gets an orange frame; (5) Tooted tabs show red "N otsas" (out-of-stock products were already red OTSAS and first in the list); (6) tapping the logo returns to Tellimused. No blinking.

## 18.11.0 — 2026-11-24
- Owner 20:25 "давай" (pack after the 18.10 check), new layer `assets/ui-v1911.css`: (1) side tab Valmis/Uued 52 px wide with a big count; (2) DEMO/LIVE buttons 44 px tall; (3) phone icon after the name on cards in progress, as on ready cards; (4) Logi välja is a quiet text link, not a green button; (5) payment chips one shape (KAART, SULARAHA, MAKSTUD, MAKSA KOHAL); (6) empty column text bigger and darker.

## 18.10.0 — 2026-11-23
- Owner 00:03 (photo): "CHEESE" was still visible on a ready card. Cause: 18.9 set display:none inline, but the .pp1870-cheese CSS rule (display:inline-flex !important) won. Now a bare cheese chip gets only the hiding class pp1900-gone. A real swap still shows its yellow line.
- Owner: "что за точки под именем". The dotted underline is gone; a small grey 📞 after the name shows that tapping it reveals the phone.
- Owner 00:07 "улучшай пока не скажу стоп", pack of six (ready cards and header): (1) ready card waiting over 2 h is dimmed and says "Ootab üle 2 h"; (2) wait text short: "Ootab 45 min" / "Ootab 1 h 5 min"; (3) MAKSTUD hidden on ready cards (unpaid stays red MAKSA KOHAL); (5) Valmis count is the same dark chip as the other columns; (6) header date "E, 23. nov" without a capital N.
- Owner 00:12 "го дальше", pack 2: (1) dark size chip without "+1 lisa" (drinks are listed below; "lisa" read like a topping); (2) Tooted tiles: names only, no identical pizza icon; (3) Seaded tabs: plain words, no ▣ ♫ ⎙ ⚙ glyphs; (4) menu: Halduskeskus has a line icon like the other items; (5) Taigna tellimine: the square logo like the main screen; (6) Taigna tellimine: total bar fits the card exactly (was 1–2 px wider, with a shadow edge). `assets/card-v1870.*`, `assets/dough-v1870.css`, `dough.php` cache key.
- Owner 24.11 "проверь всё": code review + WCAG check. Fixed: ready() no longer overwrites "ÜLE ANTUD · HH:MM" on handed cards and no longer adds a wait text in the first 10 min (only shortens pickup's own "N h M min" to "Ootab üle 2 h"); the repeated size chip on one-line ready cards is visible again (hiding it also lost the box count); dough total bar fits on phones (≤690px padding 12px); dead cheese code and a selector that never matched removed; stale ready cards 78% instead of 55% (text stayed below 4.5:1); drawer footer note 12px darker, Tooted tab counts 13px darker, menu close button 44px.

## 18.9.0 — 2026-11-22
- Owner 23:41: "телефон только если нажал на имя; не понятно что за Vaata tellimust". Phone on ready cards is hidden until you tap the customer name (name has a dotted underline when a phone exists; tap again hides it). A bare "Cheese" with no cheese type is no longer shown at all (it told the cook nothing); a real swap ("Juust: mozzarella") keeps its yellow line.

## 18.8.0 — 2026-11-22
- Owner 23:29 (photo after 18.7 was installed): "juust не понятно что это, замену надо выделить, отделить". The cheese swap is now its own line between the pizza and the toppings: a yellow chip with a thick border "⇄ JUUSTU VAHETUS MOZZARELLA". When the order only says "Cheese" with no type, the chip says "vaata tellimust" (check the order). `assets/card-v1870.js/.css`.
- Owner 23:30: "при выдаче нельзя телефон увидеть". Ready cards (Valmis column, Väljastus) show the customer phone as a blue tap-to-call chip under the name (from the card's own data-phone; only the signed-in kitchen sees it, nothing logged).
- Owner 23:34 "все кроме 6": (1) ready card shows the wait once, at the bottom; the VALMIS box shows only the time. (2) Pre-order for another day (Homme / date) is grey and folded (name, time, note), tap the card top to open. (3) Not paid yet: big red "MAKSA KOHAL · SULARAHA / KAART" on ready cards. (4) KULLERIGA chip blue on order and ready cards. (5) Customer note: Aadress / Kuupäev / Kellaaeg / Peoruum each on its own line.

## 18.7.0 — 2026-11-22
- Owner 22:58 (3 photos of the kitchen screen): "выровняй чтоб все ровненько было, очень громоздко; цена куда-то уехала; замена сыра как-то не так; в чёрном столбце сколько пицц в общем SÕ VÕ".
- Dark size chip on every card and the column heads now count by pizza code: "5 SÕ · 1 VÕ", "2 SP", "1 Pere Õ", "1 V täistera" (+N lisa stays). Was "1 väike · 5 suur". `assets/ui-v1830.js`; the box check still compares by size.
- Ready cards (Valmis column, Väljastus): price back on the left like on the order cards, "⏱ Ootab …" on the right, "Üle antud" under them. Type · payment · sizes in one row under the number.
- Cheese choice ("Juust: mozzarella", bare "Cheese") was grey text under the size chip; now one cheese chip "JUUST MOZZARELLA" at the start of the topping chips (`assets/card-v1870.js`, look only). "ILMA JUUSTUTA" (red) and extra cheese (green) keep their chips.
- Owner 23:12: "кнопки демо и лайв выезжают, kõik valmis кнопку убери, добавки сделай красиво". DEMO/LIVE buttons fit inside their frame in the header (the 44 px buttons stuck out of the 44 px frame). "Kõik valmis" button hidden (element stays). Topping chips now start under the size chip and run the full width under chip + name.
- Owner 23:14–23:16: "проверь заказ теста, добавки, настройки, бонусы; время ожидания по центру; шрифты супер читаемые". Ooteaeg (− 20 min +) now sits in the middle of the header on screens 1000 px and wider. Readability: no kitchen text under 14 px (order number 15 px and darker, topping chips 15 px, VALMIS/ootab/Ootab captions 15–16 px, header labels, DEMO/LIVE, date larger and brighter). Seaded: "Valmis tellimused" row no longer stretched tall. Menu: new square logo instead of the tiny wide one, Halduskeskus icon in the same box as the others. Boonused QR: title once, real buttons instead of bare browser buttons and a blue link. Taigna tellimine (new `assets/dough-v1870.css`): the total bar no longer covers the "salvestatakse ainult…" line, products closed after 15:05 are readable, small text 14 px. Tooted (Pitsad/Lisandid/Joogid) checked, no change needed.
- Owner 23:20–23:22: "в настройках много того, что работникам не надо; второй дизайн убирай; принтер упрости; Tooted правильно, нижнее Tooted LIVE не надо". Hidden only (elements stay): Seaded → Köök: Lukusta menüü, Tellimuse kaart switches, Veel seadeid; Heli: second sound studio and long help texts; Printer: only Automaatne printimine, Paberi laius, status and Testi printerit; Süsteem: Kujundus choice and backup restore (version check stays). Design 2 (Premium Clean) removed: every tablet goes back to Kujundus 1 (`card-v1870.js`). Tooted: "Tooted LIVE" block and the odd tab symbols hidden.
- Less bulky, one even grid: size chip 76 px (was 96), qty | chip | name in one line with toppings under the name on order and ready cards; thin divider line next to the chip removed; name 28 px, time box and VALMIS box smaller; duplicate "+ LISA" row on ready cards hidden. New `assets/card-v1870.css` (loaded after ui-v1830.css). Card bottom layout of the order cards unchanged.

## 18.6.0 — 2026-11-22
- Owner: "проверь все стили и js, очистить от дубликатов и остального". Nothing visible changes (28 screenshots, tablet + phone, both designs, compared pixel by pixel before/after).
- Removed 5 files that no page loads and no script references: `assets/login-v136.js`, `assets/login-v145.css`, `assets/official-readonly-probe-v1768.js`, `assets/official-status-observer-v1768.js`, `assets/stable-boot-v1693.js` (also dropped from the release manifest).
- `assets/app-v1767.css` and `assets/kitchen-design-two-v1799.css`: removed rules that are fully overridden later or match nothing (`tools/css-prune.py`), about 1 870 lines. A rebuild from the source files with `tools/css-bundle.py` brings them back harmlessly.
- `assets/ui-v1830.css`: merged the duplicated ready-card blocks (Klienti ootavad + Valmis list) into one, 41 -> 35 KB.
- Owner 17:10 "Сделай разборку" (go through the old scripts one by one). Stop loading 3 scripts that only drew blocks nobody can see, even on Seaded → Süsteem: `health-v169.js` (old health check), `ops-v1715.js` + `ops-v1715.css` (old update command, hidden since 17.52), `system-health-v1773.js` (second health card inside `#pp1782-health-home`, which never opens). Removed from the late loader (`late-v1714.js`, same text in app-b bundle), dashboard.php, the smoke check and the manifest.
- Kept on purpose: `ops-v1714.js` and `ops-v1719.js` (they send the day's numbers to api/kitchen-analytics.php, which Statistika reads; ops-v1714 also has the visible tablet speed mode), `print-monitor-v1714.js`, `ops-v1716.js` (auto update, 05:00 reload, backup), `ops-v1718.js` (night screen), `live-event-bridge-v1768.js` (LIVE refresh), `modules-v1769/1770.js` (Tooted + Boonused QR), heartbeat POST in ops-v1749.
- Removed 17 archive CSS files nothing loads or names (`kitchen-v137.css`, `kitchen-v145…156.css`, `home-v157/158.css`, `layout-v143.css`, `live-v149/150.css`, `live-status-v153.css`, `products-v140.css`, `sound-v141.css`, `style.css`): old sources of kitchen-release-v166.css, three bundle generations back; not in the manifest.

## 18.5.0 — 2026-11-22
- Owner 11:24 sent the new logo (white "Peetri Pizza" script on a green square). Header shows it as a rounded 48 px tile (42 px on phones; KOLDE stays beside it on the tablet, hidden on phones for space). New file `assets/peetri-logo-square-v185.png`; the old wide logo file stays (drawer, dough page).

## 18.4.0 — 2026-11-22
- Owner 02:29 (photo of the Valmis list): "ещё моднее, пропорционально, дорого, ровно; SÕ крупнее пиццы и добавок; Lisandid не работают; Link не нужен".
- Size chip (VP, SÕ, Pere Õ, Väike täistera) is now the biggest thing in a pizza line: solid green, white 24 px text, one width (96 px; 84 px on phones), text centred. Pizza name 21 px, toppings 14 px. On order, ready and Valmis-list cards.
- Valmis list (`#doneOrders`) gets the same premium card as "Klienti ootavad": white, hairline, soft shadow, no orange/blue side stripe, small grey number, plain quantities, drinks/sauces chips, cardboard boxes strip (hidden when it repeats the sizes).
- "🔗 Link" (tracking link) and the "± Lisandid" / "Peida kõik lisandid" toggles are hidden; toppings are always shown on a ready card. Elements stay in the page.
- Also on main: `tools/gen_full.py` + `patches/update-full-17.95-to-18.3-ssh.txt` (whole-file installer used when the server dashboard.php was edited by hand).

## 18.3.0 — 2026-11-22
- Owner: "Го" to the design pack (checked with the design-critique plugin + contrast/touch-size measurements); 6 (one design only) not taken — both Kujundus stay. New layer `assets/ui-v1830.css`, card bottom untouched.
- 1: the green UUS TELLIMUS strip and the orange "Tõsta 30 min?" hint get their own rows — column heads (Uued / Valmistamisel) and phone tabs are no longer covered; messages (toast) moved to the bottom of the screen.
- 2: "N tellimust töös" readable (dark, 13 px; was 2.4:1 at 9–11 px).
- 3: touch targets for gloves: menu, Statistika, Ooteaeg −/+ (phone was 32 px), DEMO/LIVE, hint buttons, phone icon, Väljastus buttons ≥ 44–48 px.
- 4: size chips (VP, SÕ, Pere P, Väike täistera) one width, pizza names line up.
- 5: Statistika without the big green banner; one title, period buttons in the strict style.
- 7 (owner 01:42 "раздели заказы, дизайн подороже"), Klassikaline only: columns are no longer a white panel with white cards inside — cards float on a calm sage-grey page with a hairline border and a soft two-layer shadow, 26 px between orders (20 on phones), 24 px between columns, finer green ring on new orders, calmer lines, tabular numbers.
- 8 (owner 01:47 "лого и обозначение пиццерии"), both designs: header brand lockup — bigger logo (36 px high on the tablet, 22 px on phones instead of 18), pizzeria name KOLDE beside it after a hairline with a green location dot (on phones under the logo, no longer hidden); the name no longer slides under the logo. Text unchanged (scripts read it).
- 9 (owner 01:49 "напитки и соусы выделить, коробки отдельно"), both designs: drinks are a blue chip, sauces an amber chip, other extras neutral; boxes (KARBID) are a cardboard-coloured strip with their own label, no longer green like the pizza size chips.
- 10 (owner 01:50 "номер заказа не бросался в глаза, выделить сколько позиций"): order number small and grey at the side; with drinks/sauces the dark chip shows the total ("4 TOODET") and "3 pitsat" beside it; pizzas only keeps "N PITSAT".
- 11 (owner 01:52 "карточку дорого и богато", ready cards in Klienti ootavad): same premium white card with hairline and soft shadow, small grey number, drinks blue / sauces amber (new `assets/ui-v1830.js` only tags those lines with data-pp1830), boxes as the cardboard strip. Footer (sum + Üle antud) unchanged.
- 12 (owner 02:03 "сколько маленьких, сколько больших — чтобы официант быстро сказал"): every order and ready card shows a dark size chip "2 väike · 1 suur" (from the size chips on the card, by `ui-v1830.js`); it replaces "N pitsat".
- 13 (owner 02:03 "верхнее меню более дизайнерское, лого новое"), Klassikaline: deep forest-green header, the chain logo on its own white badge (the mark itself unchanged), all buttons as translucent pills, active DEMO/LIVE a white pill, white tabular clock. Premium Clean keeps its white header.
- 14 (owner 02:11 "Давай" to six simplifications): (1) column heads say "Ootel / Ahju 2 väike · 1 suur" like the cards (the code list stays hidden in the page); (2) number small under the name, extras folded into the size chip as "+N lisa", the separate "N toodet" chip hidden; (3) KARBID row hidden when it repeats the size chip (shown for branded boxes, different counts, KOHAPEAL); (4) ready cards as tall as their content, "Klienti ootavad" on the grey page (Klassikaline); (5) order number #5f6b64 (4.9:1), whole-grain size chip text 12.5 px; (6) "Alusta valmistamist" fits next to MAKSTUD (smaller text only in that case).

## 18.2.0 — 2026-11-22
- Owner: "Го" to the simplification pack.
- 1: Võta vastu / Valmis no longer call the dry-run "official status" gateway (2 extra peetripizza.ee requests per click + an empty lock file each time): `official-status-observer-v1768.js` and `official-readonly-probe-v1768.js` are not loaded any more (files stay). LIVE poll back to 10 s.
- 2: unused Codex code removed from the repo: socket.io + `socket-*-v1768.js` (never loaded) and the CLI test scripts `tools/*-v1768.*`, `tools/test-gateway-stage37.js`. Server copies are left alone by the patch (it never deletes); they are not loaded.
- 3: Seaded → Kujundus is the last card of Süsteem instead of sitting above the tabs (tabs no longer jump).
- 4: Statistika keeps the Codex "Statistika ülevaade" (our old blocks were already hidden); the note no longer points to "local statistics below" that is not shown.
- 5: Tooted opens on the last chosen category, first time Pitsad (30 tiles instead of 71). Otsas items were already first.

## 18.1.0 — 2026-11-21 (Codex "18.01", finished)
- Cards: a topping that is already shown as a −/+ chip is no longer repeated in the "+ LISA" line of the same pizza (`assets/order-dedup-v1801.js`, display only; order data, LIVE, print untouched).
- Tooted: product list = names of the public Peetri Pizza menu (one menu for all pizzerias, Kolde Selver included). Fixed: "Pepperoni" is both a pizza and a topping — toggles now match category + name (before, toggling the topping showed "Salvestamine ebaõnnestus"); old names (Hawaii, Seened, Jalapeño, Coca-Cola 0,5 l, …) keep their Otsas state.
- Optional Kujundus 2 · Premium Clean (Seaded, per tablet; default stays Klassikaline).
- Dropped from Codex 18.01/18.02: search boxes, the public pizzeria list on the login page (`official-reference-v1801`), ZIP builders/installers and the ZIP workflow. Delivery stays the one SSH command.

## 17.96.0 — 2026-11-21
- No runtime change. Sources `sound-v141.js`, `kitchen-v155.js`, `kitchen-v156.js`, `ops-v1735.js`, `ops-v1749.js` now match what the bundles `app-a/app-b-v1767.js` already run (PRs #21, #22), so rebuilding the bundles keeps sound and heartbeat as they are. Read-only audit tools `tools/bundle-drift.py`, `tools/source-audit.py` and their checks (PR #20). The version bump keeps the server files equal to git for the next patches.

## 17.95.0 — 2026-11-21 (imported from the production server)
- 17.68–17.95 were made with ChatGPT/Codex directly on the server (13–14.11); this is that server snapshot (draft PR #12), no extra changes. LIVE, cards, timer, print, Väljastus and Taigna server code unchanged from 17.67.
- New: Boonused QR page, Statistika Pro, optional design switch, system health / devices / settings pages, read-only integration probes. Võta vastu / Valmis go through `api/official-status-gateway-v1768.php` as a DRY RUN only (`PP1768_OFFICIAL_WRITES=false`, nothing is written to peetripizza.ee). LIVE poll 7 s.
- Bundles `app-a/app-b-v1767.js` were edited by hand (sound PP1787, heartbeat on `pp150:live-synced`); sources `sound-v141.js`, `kitchen-v155/156.js`, `ops-v1735.js`, `ops-v1749.js` now match them (PRs #21, #22), so a rebuild keeps the behaviour. Audit tools from PR #20.

## 17.67.0 — 2026-11-13
- Owner picked the whole tech pack ("Давай все"). No design change.
- One shared clock (`assets/timer-v1767.js`, first script in `<head>`): every setInterval ≥ 500 ms (62 of them) runs from one 500 ms tick; while the screen is hidden short timers run at most every 10 s, everything runs once when it comes back. LIVE polling (own setTimeout chain) untouched. `window.PPTimer.stats()`.
- One stylesheet + four scripts: `assets/app-v1767.css` (= app-v1748.css + every later layer, `tools/css-bundle.py`), `assets/app-a-v1767.js` (plain scripts + defer files before app-core), `assets/app-core-v141.js` (own file: strict, shared globals), `assets/app-b-v1767.js` (every defer file after it); built by `tools/js-bundle.js`, each file wrapped in its own function + try/catch, run order unchanged. Originals listed in HTML comments; sources stay and are the files to edit (then rebuild).
- Offline: `sw.js` stores every file the page names right after a good load and drops older `?v=` copies (cache no longer grows per release).
- `tools/diag.php` (SSH only): kitchen JS errors grouped + the real structure of a LIVE order (field names, true/false flags, product/topping words; no names, phones, addresses, notes, prices, ids).
- Bugs: Taigna on phones scrolled sideways 128 px (`assets/dough-v1767.css`); the "6+ orders → Tõsta 30 min?" hint was invisible since 17.54 (inside the hidden old Ooteaeg box) — now under the header (`assets/ops-v1767.css`); menu backdrop above the sticky header.
- Tests: browser suite updated to owner decisions since 17.21 (Seaded tabs, no Valmis header button, "Alusta valmistamist" + time sheet, hidden Versioon, bottom sheets); `ONLY=regex` runs a subset.

## 17.66.0 — 2026-11-12
- Owner picked 1, 5, 6 (`assets/ops-v1766.css/.js`): Valmis/Väljastus cards like main cards (grey type chip, red −/green + toppings, no Brändikarp line, box icon instead of KARBID); dark "N PITSAT" chip on every card (main: app-core count shown again; Valmis cards: counted from lines with a size code); Valmis column head is "Valmis N".

## 17.65.0 — 2026-11-12
- Owner: the Valmis column must hide / page. Tablets in "Kolmas veerg" mode show two columns; swipe left (or the green "Valmis N" edge button) slides to Valmistamisel + Valmis, swipe right / "‹ Uued" goes back. `#pp157-columns-mount` uses overflow-x:clip so sticky heads keep working.

## 17.64.0 — 2026-11-12
- Owner: "эти сигналы не слышно". `assets/sound-v141.js`: amplitude cap .28 removed, master compressor + gain; new tones Kell (default), Häire, Piiks-piiks in 1–3 kHz; urgent = 2× four fast 2.4 kHz beeps; offline louder. Old tones kept as "Vana: …". New tone key `pp-sound-tone-v1764` so every tablet starts on Kell; default volume 80%.

## 17.63.0 — 2026-11-12
- Owner: ready orders either under the columns (as before) or as a third column next to Uued / Valmistamisel; on phones a third tab "Valmis". Switch in Seaded → Köök → "Valmis tellimused" (per tablet, localStorage `pp1763-valmis`). `assets/ops-v1763.js/.css` move the existing #pp157-ready-section node only.
- Fix: "karpi pole vaja" row really hidden now (17.60 rule lost on specificity).

## 17.62.0 — 2026-11-12
- Owner: "Heli" and "Valmis" hidden from the menu (`ops-v1761.css`). Sound is still switched in Seaded → Heli.

## 17.61.0 — 2026-11-12
- Owner picked 2 and 6: menu tighter without the "Juhtpaneel" title, sound item reads "Heli: väljas / sees" (`ops-v1761.css`, `ops-v1735.js`); Taigna history starts collapsed, refreshes itself every 2 min instead of the "Värskenda" button, empty history hidden (`dough-v1761.js/.css`).

## 17.60.0 — 2026-11-12
- Owner picked 1–5 of the "simpler" pack (`assets/ops-v1760.css`, app-core marks Brändikarp with `pp1760-brand`): no "N pitsat" on cards, no grey "Brändikarp" line, no "karpi pole vaja" row, Tooted without status filter and count texts, "Kodulehel otsas" only when something is out or the pizzeria is closed on the site.

## 17.59.0 — 2026-11-12
- Owner: sum, payment chip and main button back as in 17.57 (removed the 17.58 card-footer rules).

## 17.58.0 — 2026-11-12
- Owner: "красиво, строго и интуитивно" (`assets/ops-v1758.css/.js`): strict palette (green = ready, red = attention, rest grey; no orange 2×/KAART/Ootel), new-order strip under the header instead of the big pulsing window and screen frame (hides itself after 10 s), header controls in one style, one full-width main button on cards, icons instead of LISAKS/KARBID words, ⓘ hidden (tap name or number for details), Tooted: no green "Saadaval", OTSAS cards red.

## 17.57.0 — 2026-11-12
- Owner: whole-grain badge smaller again (10 px text).

## 17.56.0 — 2026-11-12
- Owner: whole-grain badge "SUUR TÄISTERA" smaller (one line height like other codes, `assets/ops-v1755.css`).

## 17.55.0 — 2026-11-12
- Owner: "Valmis" out of the header (`#pp171-ready` hidden, not removed); the menu has "Valmis" under Statistika that opens the same view (`assets/ops-v1755.js/.css`).
- Owner: "Kana-pesto" is shown as "Fit Lap Kanaga" (card, Väljastus, print and statistics use the same parser, `assets/app-core-v141.js` pp178Parse).
- Owner: whole-grain pizza badge reads "SUUR TÄISTERA" / "VÄIKE TÄISTERA" (PERE/KESKMINE too) instead of "S"/"V"; the separate FITLAP chip is gone. Summary chips (Ahju/Ootel/Kokkuvõte) keep the short code.

## 17.54.0 — 2026-11-12
- Owner: toppings the customer does not want = red chip with "−", added toppings = green chip with "+" (17.41 CSS had hidden the signs). "Ilma: x" → "− X"; "+ LISA" extras moved next to the other chips (they were squeezed under the quantity). `api/live-normalize-v150.php` now also reads removed toppings (removedToppings/excludedToppings/without… arrays, toppings[] with isRemoved/removed/excluded) — field names guessed, not yet seen in real LIVE data.
- Owner: Ooteaeg in the header wider with "−" and "+" (same select as before, saves the same way). Statistika stays in the header.
- Owner picked 2, 3, 4, 5 of the "simple" pack (all CSS, hidden not removed): Väljastus block on the main screen only when an order waits, no "VÄLJASTUSKESKUS / 03", "Ootel: N", technical note; no footer; Seaded/Statistika without small explanation lines; Taigna tellimine without the kicker/subtitle and history filters (`assets/ops-v1754.js/.css`, `assets/dough-v1754.css`).

## 17.53.0 — 2026-11-12
- Owner picked 1: on a phone (< 760 px) the header is one row: menu, small logo, Ooteaeg, DEMO/LIVE. Clock and full-screen hidden there (CSS only). Tablet unchanged (`assets/ops-v1753.css`).
- Owner: "search is not needed anywhere, remove it where it is" → all search boxes hidden by CSS, not removed: Tooted (`.pp140-search` + menu shortcut), orders filter (`.order-search`), Valmis history (`.pp112-history-search`), Väljastus station number search (pp156; sort stays).

## 17.52.0 — 2026-11-12
- Owner: remove the GitHub version from the page. Seaded → Süsteem → Versioon shows only this tablet and the server (`assets/ops-v1710.js`, no `?github=1`, so the server no longer asks GitHub). The old "Uuenda viimasele versioonile" command (ops-v1715, pointed at the old main) hidden by CSS in ops-v1751.css. late-v1714 cache key 17.52.0.

## 17.51.0 — 2026-11-12
- Owner picked 2, 5, 6.
- (2) Folded pre-order line shows "Alusta HH:MM" = ready time minus Seaded → Valmistamisaeg (`assets/ops-v1745.js`, chip style in ops-v1751.css because ops-v1745.css is inside the 17.48 bundle).
- (5) Statistika "⬇ CSV" next to Prindi: per day Kuupäev;Tellimusi;Pitsasid;Käive (€) + Kokku for the selected month/last month/all (Täna/Eile → this month). Excel format (BOM, ";", decimal comma). Our server only, LIVE days, no customer data (`assets/ops-v1751.js/.css`, `api/kitchen-analytics.php` days now carry pizzas).
- Fix (owner screenshot, phone): the scrolled header kept 54 px (ops-v1726) while on a narrow screen it has two rows, so Ooteaeg/DEMO/clock hung over Seaded tabs. Under 760 px the header grows; sticky bars sit under its real height (`--pp1751-hh`). Tablet unchanged.
- (6) Väljastus: "ootab N min" after 15 min turns the time box orange (ops-v1730 red was hidden by 17.48 card CSS). No blinking.

## 17.50.0 — 2026-11-12
- Owner picked 5 and 6.
- (5) Seaded → Heli "Korda uue tellimuse heli…" (existing checkbox #pp145-repeat-enabled, off by default): now every 30 s (was 2 min), also in DEMO, not for a pre-order more than an hour ahead, quiet while the night screen is on (`assets/features-v145.js`).
- (6) Night screen in the new look (`assets/ops-v1750.js/.css` on top of ops-v1718): "Peetri Pizza" + pizzeria name, big light clock, status pill, "Täna N tellimust · N pitsat" (LIVE from api/kitchen-analytics.php?period=today, DEMO from screen). No animation.

## 17.49.0 — 2026-11-12
- Owner picked 2, 3, 5, 6 (`assets/ops-v1749.js/.css`, `assets/dough-v1749.css`, `check.php`, `api/heartbeat.php`, `assets/check-v1749.js/.css`).
- (2) Seaded → Köök: Tahvli kiirrežiim, Suur köögiekraan, Kompaktne töölaud, Ülikompaktsed tellimused, Keri uue tellimuseni moved (same nodes) into folded "Veel seadeid".
- (3) Statistika: big line "N tellimust · N pitsat · N € käive" on top (Tellimusi/Käive/Pitsasid tiles only hidden), tiles and service chips without colour bars, charts in greens.
- (5) Owner check page `check.php` (login): tablets post a heartbeat each minute (random device id in localStorage `pp1749-device`, version, DEMO/LIVE, last LIVE data time, page, screen; no order data) to `api/heartbeat.php` → `private_data/heartbeat-<id>.json`, 7 days.
- (6) Taigna tellimine: products as cards in two columns, 52 px buttons, total + Salvesta sticky at the bottom.

## 17.48.0 — 2026-11-12
- Owner picked 1, 3, 4, 5, 6 of the whole-app pack.
- (1) Faster start: the 35 head stylesheets + inline drawer style are glued into `assets/app-v1748.css` (same order, comments stripped, `tools/css-bundle.py`); CSS requests 41 → 7, screenshots of Tellimused/Tooted/Statistika/Seaded identical pixel for pixel. Original links kept in an HTML comment after the new link; source files stay. Later layers keep their own `<link>` after it. ops-v1714 compression check also looks at app-v17*.css.
- (3) `api/dough-site.php` (GET, read-only): today's dough orders from the official panel (`/api/internal-orders/todays-orders`, x-session-id), cached 2 min. Taigna tellimine shows "Kodulehel tellitud täna 13:46 10× Jahutatud" (`assets/dough-v1748.js/.css`); the 14:00 reminder (ops-v179) also stops when the site already has an order today.
- (4) Väljastus cards look like order cards (`assets/ops-v1748.js/.css`): no colour bar, big name, light code chips, VALMIS time box, KARBID row from data-boxes, big "Üle antud"; duplicate type/payment chips hidden.
- (5) Menu already has only 7 items, nothing hidden.
- (6) Login lasts 14 days (2 days idle), was 12 h / 1 h idle; sessions in `private_data/sessions` (own folder, .htaccess deny) so the host's 24-min cleanup does not log out the tablet.

## 17.47.0 — 2026-11-12
- Owner picked 1, 2, 3, 4 (`assets/ops-v1747.js/.css`): (1) card "Valmis" is one tap in DEMO too (LIVE already was since 17.11): confirm() answers yes for that click, undo bars stay; (2) "ÄRA UNUSTA" panel at the bottom for 10 s after Valmis with drinks/sauces/boxes and icons, tap closes; (3) "Ootel" chips in the Uued head (folded pre-orders not counted); (4) new order: static green frame for the first 3 min. Off switch: `html.pp1747-off`.

## 17.46.0 — 2026-11-12
- Owner picked 1 and 4 from the next pack (3 "Kotti" already exists as "Ära unusta" in the Valmis sheet, ops-v1729). `assets/ops-v1746.js/.css`: (1) "Ahju" chips in the Valmistamisel column head = pizzas by size code over all cards in #activeOrders (SÕ, SP, VÕ, VP, KÕ, KP, Pere; Fitlap as S/V/K/Pere); (4) icons in the Lisaks row: cup for drinks, dip bowl for sauces (by name). Off switch: `html.pp1746-off`.

## 17.45.0 — 2026-11-12
- Owner picked 1, 3, 6 (`assets/ops-v1745.js/.css`, loaded before boot-v170): (1) thin bar at the bottom of the JÄÄNUD box shrinks from order time to deadline, orange when ≤5 min, hidden when late or pre-order; (3) ETTETELLIMUS cards in "Uued" fold into one line at the bottom (name, day+time, N pitsat), open by tap (sessionStorage `pp1745-open`) or by themselves when under an hour (state `pre` from ops-v1728 ends); (6) long customer/product names: font steps down to 62 %, then two lines at 72 % instead of "…"; name column may shrink next to the time box (it used to run under it). Off switch: `html.pp1745-off`.

## 17.44.0 — 2026-11-12
- Owner: time box shows minutes left big ("JÄÄNUD / 18 min") and the ready time small ("valmis 17:12"). Late stays "HILJA / +8 min / pidi 17:48", far pre-order stays "Homme / 17:30" (`assets/ops-v1728.js` timers).

## 17.43.0 — 2026-11-12
- Owner: "выровняй, чтобы не накладывалось". Card spacing by gaps instead of margins/divider bars: meta row (#id, type, N pitsat) and footer (price, payment, button) wrap cleanly, chips never touch the button, qty and size chips centred in their columns, Lisaks row aligned. Checked at 1024/1280/1366 for overlaps (`assets/ops-v1741.css`).

## 17.42.0 — 2026-11-12
- Owner: the picture was meant for the order cards only. Header (logo + KOLDE, Ootaeg, Statistika, Valmis, DEMO/LIVE), side menu and column heads are back exactly as in 17.40; the new card from 17.41 stays (`assets/ops-v1741.js/.css`).

## 17.41.0 — 2026-11-12
- Owner's picture of the main screen ("Давай сделаем вот так"). Header: "Kolde / Peetri Pizza" text instead of the logo, Ootaeg as a wide pill in the middle, status dot + clock + fullscreen on the right; Statistika / Valmis / DEMO-LIVE hidden from the header (elements kept) and reachable from the side menu (new items "Valmis tellimused" and "DEMO · vaheta LIVE peale" click the hidden buttons). Columns "Uued" / "Valmistamisel" with round counters. Card: white, no type stripe, outline handset + big name, meta row "#id | KAASA | N pitsat", soft time box (green; amber ≤5 min; red HILJA +N min / pidi; pre-order shows Täna/Homme + time, chip just ETTETELLIMUS), item rows qty | size | name with notes in grey and JUUST / ILMA as outlined chips, KARBID row with ⓘ (details) at its end, yellow Kliendi märkus, footer price | MAKSTUD | big green button; "Võta vastu" reads "Alusta valmistamist" (same button, same time sheet). Print mark and "saabus" hidden from the card (`assets/ops-v1741.js/.css`, small edits in `ops-v1728.js`, `ops-v1729.js`, `ops-v1725.js`).

## 17.40.0 — 2026-11-12
- Owner picked 1,2,3,4,6 (not the ticket logo). 1: `api/site-status.php` collects names from nested catalog answers (categories → items), keeps a nameless catalog only 5 min, `?debug=names` shows the answer shape (logged in, no secrets). 2: finished orders on Valmis styled like kitchen cards (`ops-v1740.js/.css`). 3: Taigna tellimine with a white sticky header (back, logo + location, clock), app buttons and history cards (`dough-v1740.css/.js`). 4: login in brand green with the square logo and wide pizzeria tile (`login-v1740.css`). 6: web app manifest + icons (home screen icon, green Android splash) and a 1-second green logo screen on load (fades by itself, not shown with reduced motion or Tahvli kiirrežiim). `tools/gen_patch.py` can ship binary files (base64).

## 17.39.0 — 2026-11-12
- Owner design pass ("ровно, в одном стиле, под бренд"): Tooted → "Kodulehel otsas" moved to the bottom and folded (tap the title, "N otsas · Näita"). Order details window like the card (no letter circle, no loud top badge, green phone chip, red-tinted ILMA chip). Statistika period tabs like Seaded tabs, Kaasa/Kulleriga/Kohapeal tiles tinted instead of solid colours. Side menu items one weight, footer shows the real version (was v17.15). Native selects styled. Valmis section title left. Taigna tellimine header uses the real logo and the location badge (`assets/ops-v1739.js/.css`, `assets/dough-v1739.css`, `dough.php`).

## 17.38.0 — 2026-11-12
- Owner: KOLDE centred under the logo, Uued/Töös counters hidden from the header (`#pp1722-counts`, element kept). Seaded → Köök: "Ekraani suurus" 80–130 % (A− / slider / A+ / tap the % to reset), CSS zoom on <html>, saved per tablet in localStorage `pp1738-zoom` (`assets/ops-v1738.js/.css`).

## 17.37.0 — 2026-11-12
- Owner: preparation time is chosen when a new order is accepted. "Võta vastu" opens a sheet (10–60 min, default = Ooteaeg); the card timer becomes now + N min. LIVE: `api/kitchen-status.php` takes optional `prep_minutes` (5–180) on new→active and stores `prep_minutes`/`prep_until` in the kitchen record (shared by tablets, never sent upstream); `live-status-v155.js` overlay uses it as the deadline until the order is done. DEMO: sets the demo order's deadline (`assets/ops-v1737.js/.css`).

## 17.36.0 — 2026-11-12
- Owner: green phone handset in front of the customer name ; the number is hidden until the handset is tapped, then shown next to the name (tap the number = call) (`assets/ops-v1736.js/.css`). No handset when the order has no phone.

## 17.35.0 — 2026-11-12
- Owner: "TOPELT JUUST" chip is now "JUUST", "Äär: juustuäär" is "Juustuäär" (app-core `pp178Parse`, + sign on card and ticket). Round initial at the name hidden. KOLDE under the Peetri Pizza logo. Fullscreen button in the header where the sound button was; sound on/off is a side-menu item that clicks the hidden `#soundBtn`. "Lõpeta vahetus" and the duplicate "Täisekraan" hidden from the menu (`assets/ops-v1735.js/.css`).

## 17.34.0 — 2026-11-12
- Owner: pizza lines ordered several at a time go first, then by size (Pere, Suur, Keskmine, Väike); same pizzas end up next to each other (`assets/ops-v1734.js`, DOM reorder only, LIVE/print untouched). Whole grain dough is shown as "FITLAP" (`pp178Parse` in app-core, also on the ticket). Customer phone sits right next to the name (`assets/ops-v1734.css`). Demo orders got phones and a Fitlap pizza.

## 17.33.0 — 2026-11-12
- Owner: print mark hidden on cards, the ILMA/allergy badge in the card header hidden (the "−" chip at the pizza stays), name 25 px with a round initial in the order-type colour (`assets/ops-v1733.js`), 18 px between order cards with a slightly stronger border and shadow (`assets/ops-v1733.css`).

## 17.32.0 — 2026-11-12
- Owner: payment chip moved to the sum in the card footer, "saabus" under the timer box, Kliendi märkus under the boxes (`assets/ops-v1732.js`, DOM move once per card). Additions / removals as round chips with a green "+" or red "−" badge, info (põhi, karp) quiet grey (`assets/ops-v1732.css`).

## 17.31.0 — 2026-11-12
- Owner: all size codes (SÕ, VÕ, SP, VP, Pere Õ/P, KÕ/KP) green with white text, also in details, Klienti ootavad and Väljastus (`assets/ops-v1731.css`). Thick-dough orange underline removed.

## 17.30.0 — 2026-11-12
- Owner picked 1, 2, 3, 6 (not Puhasta ekraan, not OTSAS on the card):
  1. "Klienti ootavad tellimused": copies decorated by `assets/ops-v1730.js` — type strip, type + payment chips, "ootab N min" (red from 15 min), bigger Üle antud. Buttons still forward to the real card (ops-v1711).
  2. 80 mm ticket (`assets/print-v169.js`): pizzas first, "LISAKS" for the rest, − / + on modifiers, KARBID moved under the products, "MAKSE: …" line. `late-v1714.js` version bumped so tablets reload the print module.
  3. Seaded → Köök → "Tellimuse kaart": switches for price, payment, print mark, summary, arrival time (localStorage `pp1730-card`, html.pp1730-no-*).
  6. Details sheet: time line saabus → vastu võetud → prinditud → valmis with minutes between steps (only the steps we know).

## 17.29.0 — 2026-11-12
- Order card pack 2 (owner: "Давай", all six), `assets/ops-v1729.js/css` + summary change in `ops-v1728.js`:
  1. Summary chip by size code: "1× SÕ · 2× VP · 1 lisa".
  2. Print mark in the card footer from PPPrintMonitor.record(id): "⎙ prinditud 13:05" (green) / "⎙ ei prinditud".
  3. Tap on the customer name folds the card to header + buttons (▸), again unfolds; remembered per order until reload.
  4. "ETTETELLIMUS · HH:MM" line when the official ready time is ≥ 90 min after the order arrived (no separate pre-order field known).
  5. Footer: small price, 40 px ⓘ, the action button takes the rest of the width.
  6. The Valmis sheet (17.24) lists "Ära unusta": non-pizza products and boxes.

## 17.28.0 — 2026-11-12
- Order cards clearer (owner: "Го все"), `assets/ops-v1728.js/css`, works on the DOM only (data, print, LIVE untouched); `html.pp1728-off` switches it off:
  1. Pizzas first; non-pizza lines (no size in the name) hidden and shown as one "Lisaks" row of chips.
  2. Timer box: "VALMIS / 13:22 / veel 17 min", late "HILJA / +3 min / pidi 13:22". Old label/timer only hidden, refreshTimers keeps running.
  3. Summary chip "3 pitsat · 1 lisa".
  4. Payment chip from `payment` (online/paid → MAKSTUD, cash → SULARAHA, card → KAART, other value shown as is). LIVE value of payment_type not yet seen on a real order.
  5. Modifiers: "ilma/vähem" get "−", "topelt/lisa/äär" and extras get "+" in green.
  6. KARBID / KOHAPEAL row moved to the bottom, above the buttons.

## 17.27.0 — 2026-11-12
- Calmer (owner: "как на ёлке все горит"), `assets/ops-v1727.css` only: no pulsing on Uued, new cards (plain orange border 10 s) or late cards (steady red border); type chips light with coloured text; sound-off flash is one soft thin blink; dough bar stays yellow, urgent = red title only.

## 17.26.0 — 2026-11-12
- Design pack 5, owner picked 1, 3, 5, 6 (not 2 queue numbers, not 4 empty screen) — `assets/ops-v1726.js/css`:
  1. Header sticky on every screen (`.shell>header.topbar.topbar.topbar` beats the old `position:relative!important`), 54 px with a shadow after 40 px of scroll.
  3. "Telli tainas!" reminder: a slim full-width bar at the bottom; the page gets 64 px bottom padding while it shows, so no card is covered.
  5. New order while sound is off or blocked (PPSound state not running): the screen frame flashes orange 3 times. Not during the first 8 s, not for more than 3 at once.
  6. Tooted: compact tiles (no category caption, no inner button, smaller icon), ~6 per row at 1280 px.

## 17.25.0 — 2026-11-12
- Design pack 4, owner picked 1, 2, 4, 5, 6 (`assets/ops-v1725.js/css`):
  1. Header: the Uued counter turns orange and pulses while a new order waits.
  2. A new order card slides in and glows orange for 10 s (not during the first 8 s after load, not when more than 3 arrive at once).
  4. Order details sheet: the card's name, number, type, boxes and products on top in big type; the office data small below; big Prindi + Võta vastu / Valmis buttons at the bottom (they press the card's own button, so the Valmis sheet still asks).
  5. Tooted: big counters, title and duplicate quick chips hidden; category tabs + search stick to the top while scrolling; the Otsas filter shows a red count.
  6. Line icons instead of emoji on cards, details, empty columns, dough reminder, Statistika and the sound button.
  Also: bigger text on 17.24 sheet buttons. Patches never touch CHANGELOG.md (not on the server).

## 17.24.0 — 2026-11-12
- Design pack 3, owner said "Давай" to all six (`assets/ops-v1724.js/css`):
  1. Late order: red frame around the whole card that slowly pulses (off in Tahvli kiirrežiim / reduced motion).
  2. Order type: the left strip of the card is the type colour (Kulleriga purple, Kaasa green, Kohapeal blue), the type chip filled in the same colour. Urgency stays in the timer box.
  3. Smooth move: after a tap on a card button the cards slide (FLIP) to their new place; a card that leaves the screen fades out.
  4. One toast: `window.toast` replaced; top centre, big, green / yellow / red by the words in the text, errors stay 5 s.
  5. Sheets: order details, share link, Lõpeta vahetus, print dialog, Ooteaeg tiles open from the bottom. `window.confirm` during a button click shows a bottom sheet instead of the browser window and re-clicks the same button on "Jah" (browser window froze timers and LIVE). Väljastus station unchanged. `html.pp1724-native-confirm` brings the browser window back.
  6. Statistika: tiles with coloured strip and bigger numbers, Kaasa/Kulleriga/Kohapeal as coloured tiles, green tabs.
  Tests not run (owner's choice); checked in Chromium at 1280 px.

## 17.23.0 — 2026-11-12
- Header: the separate LIVE plate from 17.22 is hidden (owner: "зачем вторая плашка live?"). The dot inside the DEMO|LIVE switch is now green / yellow / red; the LIVE button turns red after 3 min without data or without internet.
- Design pack 2, owner picked 1, 2, 5 (`assets/ops-v1723.js/css`):
  1. Card contents: bigger quantity chip and product name, size code coloured (Väike blue, Suur green, Pere purple), modifiers and extras on their own line.
  2. Order columns: orange (Uued) / green (Valmistamisel) strip on top and coloured counter; an empty column shows "Uusi tellimusi pole" / "Midagi ei valmistata".
  3. Tooted: big banner hidden, products as a tile grid; the whole tile is the button. First tap turns it orange ("Puuduta uuesti"), second tap within 4 s switches Otsas/Saadaval. Replaces the browser confirm() window that froze timers and LIVE. Out-of-stock tiles red and first. Still a local note only.
  Tests not run (owner's choice); checked in Chromium at 1280 px.

## 17.22.0 — 2026-11-12
- **Header** (owner: "Давай" = all six), `assets/ops-v1722.js/css`, loaded from `dashboard.php` (not late) so the header does not jump:
  1. LIVE status: green / orange / red dot with "uuendatud N s tagasi" (from `pp150:live-synced`); red and blinking after 3 min without data or with no internet. Hidden in DEMO (the DEMO|LIVE switch already says it).
  2. Counters Uued (blue, solid when there are new orders) and Töös (orange); Valmis button in green.
  3. Bigger clock (Tallinn time) with weekday and date.
  4. Ooteaeg as one big button; tap opens big tiles 15/20/30/45/60. It sets the same select and fires the same `change` event as before; the 17.18 hint makes the button orange.
  5. "TEENINDUS · KÖÖGI TÖÖLAUD" hidden; fullscreen button moved to the side menu ("Täisekraan").
  6. Phone: header in two rows, nothing falls out.
  Old header elements are only hidden. 17.21 tab font fixed (was a broken `font:` shorthand). Tests not run (owner's choice); checked in Chromium at 1280, 1024, 390 px.

## 17.21.0 — 2026-11-12
- **Seaded redesign** (owner picked design #6): four big tabs Köök · Heli · Printer · Süsteem instead of one 3700 px long column; the chosen tab is remembered on the tablet. Full width, equal white cards, Köök settings in two columns on the wide tablet, switches 30 % bigger, stepper/buttons/selects at least 50 px high, bigger checkboxes in Heli. Duplicate inner "Töölaua seaded / Seaded" heading hidden. No block removed: everything is only sorted and restyled (`assets/ops-v1721.js/css`, loaded by `late-v1714.js`). Tests not run (owner's choice); checked in Chromium at 1280×800 and 390×844.

## 17.20.0 — 2026-11-12
- **Login page on phones** (owner): no auto-focus on touch screens (the keyboard jumped up on load and covered the page); choosing a pizzeria scrolls to the password instead. Up to 600 px: pizzerias in one column without the inner scroll box (names were cut mid-word, "Mustamä e"), compact header, 16 px inputs (no iPhone zoom), safe-area padding, bigger submit button. New file `assets/login-v1720.css`. Tests not run (owner's choice); checked in Chromium as iPhone 13 / Pixel 5 / 360 px with 1 and 10 pizzerias.

## 17.19.0 — 2026-11-12
- **New Statistika** (owner: "first the day report, then month, choose all time, then charts and statistics"): on top a report with Täna · Eile · See kuu · Eelmine kuu · Kogu aeg — Tellimusi, Käive, Keskmine tšekk, Pitsasid, Keskmine valmimisaeg, Hilinenud, Kaasa/Kulleriga/Kohapeal, 🖨 Prindi (80 mm). Below: orders by hour, by day (by month for long periods), most popular products. DEMO shows only Täna (from the screen).
- `api/kitchen-analytics.php`: sync also takes amount (cents), service (k/d/h), pizza count and product counts (names only); daily totals in `private_data/analytics-days-<id>.json` are kept forever (the 35-day order list is unchanged), new periods month / lastmonth / all with a `report` object. Included in the daily backup.
- Old Statistika blocks (totals, Tellimuste näitajad, Tellimused ja pitsad, Päevaaruanne, Lõpeta vahetus, Köögi analüütika, Täna köögis) hidden; Lõpeta vahetus stays in the side menu.
- **Seaded** (owner): System Health, Köögitoimingute ajalugu, Ühendus ja LIVE, Andmed hidden (DOM kept, health checks still run).
- Owner asked to skip tests for now (12.11.2026); this release was still run: browser 35/35, API 129/129 (one test regex updated for the new backup file).

## 17.18.0 — 2026-11-12
- **Night screen** (owner picked #4): after closing time (today's hours from `api/site-status.php`, +30 min) and with no order in work, a dark full screen with a big clock and "Suletud · avame kell 11:00". A new order wakes it at once, a tap hides it for 15 min. Unknown hours = never dims. A web page cannot change the backlight, so the picture is only made dark.
- **Ooteaeg hint** (owner picked #6): 6+ orders in work → the Ooteaeg box turns orange with "Tõsta 30 min?" (10+ → 45). One tap saves through the normal Ooteaeg; ✕ hides it for 20 min. Never changes anything by itself.
- Statistika: "Päevaaruanne" and "Lõpeta vahetus" are visible again (owner asked).
- Files: `assets/ops-v1718.js/.css` (late loaded). Tests: browser 34/34.

## 17.17.0 — 2026-11-11
- **Allergies and "ilma …" in red** (owner picked #5 of the orders pack): words like allergia/pähkliallergia, gluteenivaba, laktoosivaba, piimavaba, vegan, vegetaar, "ilma <sõna>", "without <word>", "без <слово>", аллергия are marked red in the customer note and in product lines; the card gets a red frame and a badge "⚠ PÄHKLIALLERGIA · ILMA SIBULATA" next to the number. The 80 mm ticket gets a black box with the same words under KARBID. `window.PPAlert {find, mark}` in app-core, styles appended to card-v177.css (no extra request). Marks are applied when a card is built, so kept cards (17.16) keep them.
- Tests: browser 32/32 (+1), API 119/119.

## 17.16.0 — 2026-11-11
- **LIVE without needless redraws**: `renderOrders()` keeps the DOM node of every card whose order data did not change (`pp1716Patch` in app-core); only new or changed orders get a new card, removed ones go away, order is kept. Timers still tick via `refreshTimers()`. The "UUS" mark is taken off after 45 s (cards now live longer). `html.pp1716-full-render` switches back to the old full innerHTML way.
- **Tablet picks up a new version by itself**: `api/release.php` (login, returns only the version) is asked every 5 min; when the server is newer a yellow bar shows and the page reloads as soon as no order is in Uued/Valmistamisel, no dialog/typing, Tellimused view. LIVE is switched back on after the reload (sessionStorage `pp1716-resume`). Sound needs one tap after any reload (Chrome rule; the existing sound bar asks for it).
- **Night reload**: once a day 05:00–05:30 Tallinn, only if the page was open 6 h+ and the same "nothing in work" rule holds.
- **Daily data copy**: `api/backup.php` copies this pizzeria's internal-status, pickup, dough, wait, print-log, analytics files to `private_data/backups/<id>/<date>/` once a day (on the first tablet call), keeps 14 days. Seaded → "Andmete varukoopia": pick a copy → "Taasta valitud" (asks first; the current state is saved as `<date>-enne` so a restore can be undone). Per-file locks are respected.
- **LIVE silent 3 min**: red blinking bar on top + "offline" sound once a minute ("🔇 10 min" mutes the sound, the bar stays; "↻ Proovi uuesti"). Only in LIVE and while the screen is on.
- The old "↻ Reaalsed tellimused" button is hidden (still in the page: the DEMO|LIVE switch clicks it). "Lukusta menüü" is already in Seaded since 17.6.
- **Statistika** (owner's request): "Täna köögis" with "Karbid täna", "Köögi analüütika", "Päevaaruanne" and the "Lõpeta vahetus" button are hidden (CSS only, the blocks stay in the DOM; Lõpeta vahetus remains in the side menu). Remaining: totals, Tellimuste näitajad, Tellimused ja pitsad.
- Tests: API 119/119 (+17 backup/release checks), browser 31/31 (+5; the 17.4 "changed data" test now expects unchanged cards to stay).

## 17.15.0 — 2026-11-11
- **Faster load**: the page now uses `kitchen-release-v1715.css` (322 → 302 KB, gzip 59 → 51 KB): overridden duplicate declarations and never-matching selectors removed by `tools/css-prune.py`. Computed styles of every element compared with the original on 8 screens × 3 sizes (1280, 800, 390 px): identical. The original v166 file stays on the server.
- Settings-only modules (print-v169, operations-v168, health-v169, ops-v1710) load after first paint via `late-v1714.js`.
- **One permanent update command**: Seaded → Versioon shows `curl …/main/patches/update-latest-ssh.txt … && bash …` with a copy button. The GitHub workflow now also writes `patches/update-latest-ssh.txt` (= update-any-to-<new>) and attaches it to the Release; it no longer fails when the patch was already committed.
- Family pizza chip now reads "Pere Õ" (thin) / "Pere P" (thick), owner's wording (was PÕ/PP). Keskmine stays KÕ/KP.
- (Ahju nimekiri was built and removed again at the owner's request: the kitchen decides itself what goes in the oven.)

## 17.14.0 — 2026-11-11
- **Smart Print Monitor**: shared print log for all tablets (`api/print-log.php`; order id, number, time, kind, tablet label, outcome — no customer data). Auto-print is done by one tablet only (first claim wins); a blocked/failed print does not count, so another tablet may print it. Manual reprint asks "Juba prinditud … Prindi koopia?" (in-app dialog) and the ticket says KOOPIA / KORDUSPRINT. After printing a bar asks "kas tšekk tuli välja? Jah / Ei, prindi uuesti". A blocked popup shows a red bar with "Prindi nüüd". Seaded: "Printimise jälgimine" tiles + list + "Testi printerit"; order window: "Prinditud 2× · viimati 14:05". `print-v169.js` only got hooks.
- **System Health 2.0** (Seaded): cards for LIVE, Sünkroonimine, Internet, Printer, Salvestus, Versioon, Tahvel (battery, clock vs server, Wake Lock), Laadimiskiirus (are CSS/JS compressed), Server. `system-health.php` also returns private_data size, free disk, files near a read limit and server time. LIVE API test stays a manual button.
- **Tablet Performance**: `assets/.htaccess` turns on gzip for CSS/JS (inside IfModule mod_deflate + mod_filter); 17.14 layers load after the page is shown (`late-v1714.js`) so first paint is not slower; Seaded switch "Tahvli kiirrežiim" (off by default: no blur, no looping animations, lighter shadows, same layout); `content-visibility` for Väljastus lists. Memory checked over time in DEMO: no DOM/listener growth.
- **Taigna tellimine 4.0**: an order can be edited until the first 15:05 after it was created (server enforces, `edit_window_closed`), badge "✎ Muudetav kuni …" / "🔒 Muutmine suletud", edit bar with "Tühista muutmine", "● Salvestamata muudatused" and an in-app question before leaving with unsaved quantities, history open by default with a 7-day summary and per-edit details ("Külmutatud pitsapall 2 → 5"). No delivery calendar.
- **Kitchen Analytics** (Statistika): `api/kitchen-analytics.php` keeps id, number and four times per LIVE order (created, deadline, Võta vastu, Valmis) for 35 days; shows orders, average + median prep time, order→ready time, late orders (+ list), peak hour and load by hour for Täna / Eile / 7 päeva. DEMO computed from the screen. No staff names or ratings.
- Cards: the size chip shows only the code (SÕ, VÕ…); family and medium pizzas now get a code too (PÕ/PP = pere õhuke/paks, KÕ/KP = keskmine), so "õhuke põhi" no longer sits under the name. Ready cards ("Klienti ootavad") are more compact: one footer row, no "N tooterida", "⏱ Ootab 4 h 45 min", "± Lisandid", modifiers spaced ("Juust: mozzarella" no longer glued to the base).
- **Regression Guard**: API battery +27 checks (print claims/duplicates, analytics, dough edit window, health), browser +7 tests (print duplicate + KOOPIA, blocked print, health cards, analytics, speed mode, dough guard, no sideways scroll on 360 / 800 / 1280 px).

## 17.13.0 — 2026-11-11
- Compact, livelier order card (appended to `card-v177.css` so no extra request on slow tablets; CSS only, same markup and buttons): colour stripe on the left (new = orange, cooking = blue, soon = amber, late = red), one header line with a timer pill instead of the big ring (KIIRE / ÜLE AJA inside the pill, no corner ribbon), smaller chips, tight product rows, one footer row with ⓘ / 🔗 icon buttons (48 px) and the main action. Cards are ~25–30 % lower, so more orders fit on the tablet.
- Timer pill: caption (⏱ JÄÄNUD / KIIRE / HILJA), big time, "→ 20:50", thick progress line; late = solid red with "+01:35" (was "−01:35").
- Delivery label is now "KULLERIGA" (card and 80 mm ticket); labels: KAASA · KOHAPEAL · KULLERIGA.
- DEMO: three realistic orders (KAASA, KOHAPEAL, KULLERIGA) with SÕ/VÕ codes, boxes, a note, plus one ready order; "+ demo" rotates the three types. Demo storage key `pp-demo-orders-v2` so tablets get the new demo set.

## 17.12.0 — 2026-11-11
- Taigna tellimine: "Tarnekuupäev" row hidden (owner's request). The hidden input still defaults to tomorrow, so save/edit work as before (`dough-v1712.css`).
- Seaded: "Ekraani seaded / Personaalne töölaud" hidden; "Köögimeeskond" hidden in Seaded and menu even if a script adds it later (`ops-v1712.js/.css`). Hidden, not removed.

## 17.11.0 — 2026-11-11
- Home screen "Klienti ootavad tellimused": full ready cards (name, number, products, sum, "Ootab klienti N min", big Üle antud) for every waiting order, oldest first; red frame after 15 min. Cards are copies of the real `#doneOrders` cards and every button presses the original one. The old 3-row list stays in the DOM (hidden) for other scripts.
- "↶ Tagasi" bar for 10 s after LIVE Võta vastu / Valmis (reverts via `api/kitchen-status.php`) and after Üle antud (LIVE and DEMO). The LIVE "Kas tellimus on valmis?" question is no longer shown; the undo bar replaces it.
- "🧾 Lõpeta vahetus" (Statistika + menu): today's orders, sum, ready / late, average cook time (LIVE), handed over, average wait at the counter, boxes by size, top 5 products; 80 mm print. Read-only.
- New `assets/ops-v1711.js/.css`.

## 17.10.0 — 2026-11-11
- Seaded → "Versioon": version shown on this tablet, version installed on the server (+ file checksum check against `tools/release-manifest.php`) and the newest version in GitHub (latest Release, else `main`). Tells you to reload the page, finish the install or install the new release.
- New read-only `api/version.php` (login required). GitHub is asked by the server (page CSP stays `connect-src 'self'`), cached 10 min in `private_data/github-latest.json`.
- New `assets/ops-v1710.js/.css`.

## 17.9.0 — 2026-11-11
- New order you can see without sound: big green "UUS TELLIMUS #… name" banner + flashing screen edge until tapped or accepted (`ops-v179.js/.css`).
- Urgent orders (< 5 min or late) move to the top of their column, pulse and give one short "urgent" signal per order.
- Dough reminder on every tablet from 14:00 until the 15:05 cut-off when this pizzeria has no dough order created today; "15 min pärast" snooze, red in the last 20 min. Local only.

## 17.8.0 — 2026-11-11
- One order parser for card, print, Väljastus and Statistika: `window.PPOrderInfo` (parse, boxes) in `app-core-v141.js`.
- 80 mm ticket (`print-v169.js`): big system number, name, phone, KAASA/KOHALE/KOHAPEAL, ready time, box line, SÕ/VÕ codes, only non-default modifiers, extras, note.
- Väljastus (`kitchen-v155.js`): number + big name + phone + boxes per order; done cards carry `data-phone` / `data-boxes`.
- Statistika: "Karbid täna" (boxes by size, branded separately, dine-in count).
- `api/order-shape.php?view=html`: readable field check (keys + short code-like values only, no customer data); link in Seaded.
- New `assets/ops-v178.css`.

## 17.7.0 — 2026-11-11
- New order card: big name, number YYMMDD-N (261111-2), customer phone, box summary, only non-default modifiers, SÕ/VÕ captions, orange qty > 1, one big action button (`card-v177.css`).

## 17.6.0 — 2026-11-11
- Adaptive polling, site wait time / closed badge, "Kodulehel otsas" in Tooted, menu lock in Seaded, offline service worker, "Täna köögis" in Statistika.

## 17.2.0 — 2026-11-11
- Header is identical on every page (orders-view header rules re-applied to all pages via generated block in `assets/ui-v172.css`); never wraps; duplicate Uued/Töös totals hidden below 1500 px; stale "v16" sub-label removed.
- DEMO / LIVE switch in the header (`#pp172-mode`), replaces the read-only status chip; it clicks the original read-only LIVE button. Phones: one pill that toggles.
- "Tööriistad ja ülevaated" hidden on the home page (approved by user). DOM kept: health, reconcile, stale alert, filters and undo elements are still used by scripts.
- Drawer backdrop now dims the header.
- Settings: single heading scale, no double dividers, green form controls, one secondary button size, three bare checkboxes ("Sees" label shown even when off) now use the same switch look; emoji removed from two headings.

## 17.1.0 — 2026-11-11
- Boot guard now hides the whole `.shell` (legacy topbar flashed on slow tablets in 17.0).
- Timer tick cascade removed: `header-v132`, `home-v157`, `peetri-v160` write DOM only on change; `peetri-v160`/`peetri-v164` observers ignore countdown-only mutations and react to `.ordercard` class (urgency) changes.
- New `assets/header-v171.js|css`: Statistika and Valmis (N) header shortcuts reusing existing handlers; hidden on phones.
- Header no longer overflows at 768–1100 px.
- `tools/deploy.sh`: backup (app + private_data + external configs), unzip, checks, automatic code rollback; `--rollback`, `--list`.
- `tools/.htaccess`: deny web access to tools.
- Cache-busting `?v=17.1.0` on every changed asset; manifest regenerated.
- Browser regression suite kept outside the release (dev only): 9 Playwright tests.
