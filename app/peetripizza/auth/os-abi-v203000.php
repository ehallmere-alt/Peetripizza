<?php
declare(strict_types=1);
/*
 * Peetri Pizza v20.30 — Robinsoni OS «?» (owner 25.12, pack 1 item 5): what the open page is for and what to press, three lines,
 * in Estonian, Russian and English. Only texts. A renamed button or tab must be renamed here in the same PR.
 */
const PP203000_LANG=['et'=>'EST','ru'=>'RUS','en'=>'ENG'];

/** view => [et => [3 lines], ru => [3 lines], en => [3 lines]] */
function pp203000_help_texts(): array {
    static $t=null;
    return $t??=[
    'punktid'=>['et'=>['Tänane käive ja tellimused kõigist pitseeriatest.','Vajuta pitseeriale, et näha selle päeva kella kaupa.','„Muuda seda lehte” all valid, mida siin näha ja mis järjekorras.'],
        'ru'=>['Сегодняшний оборот и заказы всех пиццерий.','Нажми на пиццерию, чтобы увидеть её день по часам.','Внизу «Muuda seda lehte»: выбираешь, что здесь видеть и в каком порядке.'],
        'en'=>['Today’s turnover and orders of all pizzerias.','Tap a pizzeria to see its day hour by hour.','“Muuda seda lehte” below: choose what to see here and in which order.']],
    'koht'=>['et'=>['Üks pitseeria: käive, tellimused, pitsad ja hinded.','Graafikul saad vahetada eurosid ja tellimusi.','„Seaded” avab selle pitseeria lülitid.'],
        'ru'=>['Одна пиццерия: оборот, заказы, пиццы и оценки.','На графике можно переключать евро и заказы.','«Seaded» открывает выключатели этой пиццерии.'],
        'en'=>['One pizzeria: turnover, orders, pizzas and ratings.','The chart switches between euros and orders.','“Seaded” opens the switches of this pizzeria.']],
    'aruanne'=>['et'=>['Müük valitud ajal, võrreldud eelmise sama pika ajaga.','Vali üleval periood: täna, 7 päeva, 30 päeva.','„Veel aruandeid” all avaneb iga rida puudutusega.'],
        'ru'=>['Продажи за выбранное время в сравнении с таким же прошлым.','Выбери период сверху: сегодня, 7 дней, 30 дней.','В «Veel aruandeid» каждая строка открывается нажатием.'],
        'en'=>['Sales of the chosen time compared with the same time before.','Choose the period on top: today, 7 days, 30 days.','Under “Veel aruandeid” every line opens with a tap.']],
    'kuu'=>['et'=>['Ühe kuu aruanne ühel lehel.','Vali kuu ja vajuta „Prindi”.','Sama lehe saab salvestada PDF-ina.'],
        'ru'=>['Отчёт за месяц на одном листе.','Выбери месяц и нажми «Prindi».','Этот же лист можно сохранить в PDF.'],
        'en'=>['One month on one sheet.','Choose the month and press “Prindi”.','The same sheet can be saved as a PDF.']],
    'aasta'=>['et'=>['Kogu aasta kuude kaupa.','„Kuu lõpuks” on hinnang, mitte eesmärk.','Lehe saab printida ühele A4-le.'],
        'ru'=>['Весь год по месяцам.','«Kuu lõpuks» это оценка, а не цель.','Страница печатается на один A4.'],
        'en'=>['The whole year month by month.','“Kuu lõpuks” is an estimate, not a target.','The page prints on one A4.']],
    'tooted'=>['et'=>['Mida müüdi ja mis on täna otsas.','Vajuta toote nimele: hind, retsept ja müük päevade kaupa.','Tooraine kulu arvutatakse retseptide grammidest.'],
        'ru'=>['Что продали и чего сегодня нет.','Нажми на название товара: цена, рецепт и продажи по дням.','Расход продуктов считается по граммам из рецептов.'],
        'en'=>['What was sold and what is out today.','Tap a product name: price, recipe and sales by day.','Ingredient use is counted from the grams in the recipes.']],
    'toode'=>['et'=>['Kõik ühe toote kohta: hind, retsept ja müük.','Tulp graafikul on üks päev, puuduta seda.','Kui retsept on tühi, vajuta „Lisa grammid”.'],
        'ru'=>['Всё об одном товаре: цена, рецепт и продажи.','Столбик на графике это один день, нажми на него.','Если рецепт пустой, нажми «Lisa grammid».'],
        'en'=>['Everything about one product: price, recipe and sales.','A bar in the chart is one day, tap it.','If the recipe is empty, press “Lisa grammid”.']],
    'grammid'=>['et'=>['Kõigi pitsade grammid ühes tabelis.','Täida üks pitsa ja kopeeri „Võta pitsalt” abil teistele.','Midagi ei salvestu enne, kui vajutad „Salvesta”.'],
        'ru'=>['Граммы всех пицц в одной таблице.','Заполни одну пиццу и скопируй на другие через «Võta pitsalt».','Ничего не сохраняется, пока не нажмёшь «Salvesta».'],
        'en'=>['Grams of all pizzas in one table.','Fill one pizza and copy it to others with “Võta pitsalt”.','Nothing is saved until you press “Salvesta”.']],
    'allergeenid'=>['et'=>['Kõigi pitsade allergeenid ühel lehel.','Puuduta nime, paranda ja märgi „Õige”.','Kinnitamata pitsa allergeene ei näidata kusagil.'],
        'ru'=>['Аллергены всех пицц на одной странице.','Нажми на название, исправь и отметь «Õige».','Без подтверждения аллергены нигде не показываются.'],
        'en'=>['Allergens of all pizzas on one page.','Tap a name, correct it and tick “Õige”.','Until confirmed, allergens are not shown anywhere.']],
    'ost'=>['et'=>['Kui palju toorainet pitseeria nädalas vajab.','Arvutatakse viimase 7 päeva müügist ja retseptide grammidest.','Prindi ja kirjuta juurde, mis köögis juba on.'],
        'ru'=>['Сколько продуктов нужно пиццерии на неделю.','Считается по продажам за 7 дней и граммам из рецептов.','Распечатай и допиши, что уже есть на кухне.'],
        'en'=>['How much of each ingredient a pizzeria needs for a week.','Counted from the sales of the last 7 days and the grams in the recipes.','Print it and write down what the kitchen already has.']],
    'kontroll'=>['et'=>['Millised lülitid on päriselt proovitud.','Iga lüliti all on üks proov ja mida peab nägema.','See leht ise midagi sisse ei lülita.'],
        'ru'=>['Какие выключатели проверены по-настоящему.','Под каждым один тест и что должно получиться.','Сама страница ничего не включает.'],
        'en'=>['Which switches have been tested for real.','Under each there is one test and what you must see.','This page itself switches nothing on.']],
    'hinnad'=>['et'=>['Menüü, hinnad ja pakkumised nii, nagu klient neid kodulehel näeb.','Vali bränd ja pitseeria.','Siit hindu muuta ei saa, seda teeb kodulehe haldaja.'],
        'ru'=>['Меню, цены и акции так, как их видит клиент на сайте.','Выбери бренд и пиццерию.','Менять цены отсюда нельзя, это делает администратор сайта.'],
        'en'=>['Menu, prices and offers exactly as a customer sees them on the site.','Choose the brand and the pizzeria.','Prices can’t be changed here, the site administrator does that.']],
    'retseptid'=>['et'=>['Kõik pitsad: koostis, ahi ja sammud.','Vajuta pitsale ja siis „Muuda”, et lisada grammid.','„Prindi kõik” prindib ainult täidetud retseptid.'],
        'ru'=>['Все пиццы: состав, печь и шаги.','Нажми на пиццу, потом «Muuda», чтобы добавить граммы.','«Prindi kõik» печатает только заполненные рецепты.'],
        'en'=>['All pizzas: ingredients, oven and steps.','Tap a pizza, then “Muuda” to add grams.','“Prindi kõik” prints only the recipes that are filled in.']],
    'retsept'=>['et'=>['Ühe pitsa retsept suuruste kaupa.','„Muuda”: kirjuta ühe suuruse grammid, teised arvutab OS ette.','„Seinale A4” prindib suure kaardi köögi seinale.'],
        'ru'=>['Рецепт одной пиццы по размерам.','«Muuda»: впиши граммы одного размера, остальные OS предложит.','«Seinale A4» печатает крупную карточку на стену кухни.'],
        'en'=>['One pizza’s recipe by size.','“Muuda”: write the grams of one size, OS suggests the others.','“Seinale A4” prints a large card for the kitchen wall.']],
    'kuupitsa'=>['et'=>['OS soovitab kolme pitsat sinu müügi järgi, esimene sobib kõige paremini.','„Vali …” teeb kampaania, plakati, postituse ja köökidele ülesande.','Kuu lõpus näed, mitu tükki müüdi enne ja ajal.'],
        'ru'=>['OS советует три пиццы по твоим продажам, первая подходит лучше всего.','«Vali …» сразу делает акцию, плакат, пост и задачу кухням.','В конце месяца видно, сколько штук продали до и во время.'],
        'en'=>['OS suggests three pizzas from your sales, the first one fits best.','“Vali …” makes the campaign, the poster, the post and a task for the kitchens.','At the end of the month you see how many were sold before and during.']],
    'uuspitsa'=>['et'=>['Kirjuta uue pitsa nimi ja esimene müügipäev.','Sammud märgitakse tehtuks ise, nupp viib õigesse kohta.','4 nädala pärast on näha, mitmes ta teiste seas on: jätta või lõpetada.'],
        'ru'=>['Напиши имя новой пиццы и первый день продажи.','Шаги отмечаются сами, кнопка ведёт в нужное место.','Через 4 недели видно, какая она среди других: оставить или убрать.'],
        'en'=>['Write the name of the new pizza and its first day of sale.','The steps tick themselves, the button takes you to the right place.','After 4 weeks you see its place among the others: keep it or stop.']],
    'tulemused'=>['et'=>['Mitu korda plakati ja lauamenüü QR-koodi avati ning mitu vastust tuli karbilt.','Käibe kõrval on muutus võrreldes sama pika ajaga enne.','Avamine pole tellimus, vaata mõlemat numbrit koos.'],
        'ru'=>['Сколько раз открыли QR-код плаката и меню на столе и сколько ответов пришло с коробок.','Рядом с выручкой изменение к такому же сроку до этого.','Открытие ещё не заказ, смотри на оба числа вместе.'],
        'en'=>['How often the QR codes of posters and table menus were opened, and answers from the boxes.','Next to the sales: the change against the same length of time before.','An opening is not an order, look at both numbers together.']],
    'kampaaniad'=>['et'=>['Kampaaniad: mis käib, mis tuleb ja mis on lõppenud.','„+ Uus kampaania” avab vormi, valmis mallid on ees. Kampaania lehel on nimekiri „Kas kampaania on valmis?”.','„Reklaam” teeb pildi, plakati, stendi, video ja teksti. Seal on ka sinu fotod, lehe kaanepildid ja pildid Woltile.'],
        'ru'=>['Акции: что идёт, что скоро и что закончилось.','«+ Uus kampaania» открывает форму, сверху готовые шаблоны. На странице акции есть список «Kas kampaania on valmis?».','«Reklaam» делает картинку, плакат, стенд, видео и текст. Там же твои фото, обложки и картинки для Wolt.'],
        'en'=>['Campaigns: running, coming and finished.','“+ Uus kampaania” opens the form with ready templates on top. The page of a campaign has the list “Kas kampaania on valmis?”.','“Reklaam” makes the picture, poster, stand, video and text. Your photos, covers and pictures for Wolt are there too.']],
    'plakat'=>['et'=>['Kampaania plakat QR-koodiga.','Vali A4 või A3 ja vajuta „Prindi või salvesta PDF”.','Ühe pitseeria plakatil on ainult selle aadress.'],
        'ru'=>['Плакат акции с QR-кодом.','Выбери A4 или A3 и нажми «Prindi või salvesta PDF».','На плакате одной пиццерии только её адрес.'],
        'en'=>['A campaign poster with a QR code.','Choose A4 or A3 and press “Prindi või salvesta PDF”.','A poster of one pizzeria shows only its address.']],
    'trykised'=>['et'=>['Kõik, mida prindid: menüü, plakatid, uksesilt, kleebised, retseptid köögi seinale.','Vali trükis ja pitseeria, siis „Prindi või salvesta PDF” või „Fail trükikojale”. Mitu trükist korraga: „Tellimus trükikojale”.','„Vanad hinnad” näitab, mis tuleb uuesti printida, sest kodulehe hind muutus.'],
        'ru'=>['Всё, что печатаешь: меню, плакаты, табличка на дверь, наклейки, рецепты на стену кухни.','Выбери, что печатать, и пиццерию, потом «Prindi või salvesta PDF» или «Fail trükikojale» для типографии. Много листов сразу: «Tellimus trükikojale».','«Vanad hinnad» показывает, что напечатать заново, потому что цена на сайте изменилась.'],
        'en'=>['Everything you print: menu, posters, door sign, stickers, recipes for the kitchen wall.','Choose what to print and the pizzeria, then “Prindi või salvesta PDF”, or “Fail trükikojale” for a print shop. Many sheets at once: “Tellimus trükikojale”.','“Vanad hinnad” shows what to print again because a price on the site has changed.']],
    'ekraanid'=>['et'=>['Siin otsustad, mida pitseeriate ekraanid näitavad.','Valmis kavad: hommik, lõuna, õhtu, püha või mitu ekraani kõrvuti. Käiv kampaania tuleb ekraanile ise.','Muudatus jõuab ekraanile ühe minuti jooksul. Kui ekraan kustub, näitab seda kelluke.'],
        'ru'=>['Здесь решаешь, что показывают экраны в пиццериях.','Готовые программы: утро, обед, вечер, праздник или несколько экранов рядом. Идущая акция выходит на экран сама.','Изменение доходит до экрана за минуту. Если экран погас, это видно в колокольчике.'],
        'en'=>['Decide here what the screens in the pizzerias show.','Ready programmes: morning, lunch, evening, holiday or several screens side by side. A running campaign comes by itself.','A change reaches the screen within a minute. The bell tells when a screen goes off.']],
    'kalender'=>['et'=>['Ühe kuu plaanid koos: kampaaniad, postitused, pühad, uued pitsad ja lepingute lõpud.','Vajuta reale, siis avaneb õige leht.','Midagi eraldi sisestada pole vaja, kõik tuleb OS-ist.'],
        'ru'=>['Планы месяца вместе: акции, посты, праздники, новые пиццы и окончание договоров.','Нажми на строку, откроется нужная страница.','Отдельно ничего вводить не надо, всё берётся из OS.'],
        'en'=>['The plans of a month together: campaigns, posts, holidays, new pizzas and ends of contracts.','Tap a line to open its page.','Nothing to type in, everything comes from OS.']],
    'paevapilt'=>['et'=>['Päeva numbrid ühe pildina.','Vali päev ja pitseeria. Tiimile saab teha pildi ilma rahata.','Salvesta pilt ja saada see ise, OS ei saada midagi.'],
        'ru'=>['Числа дня одной картинкой.','Выбери день и пиццерию. Для команды можно сделать без денег.','Сохрани картинку и отправь сам, OS ничего не отправляет.'],
        'en'=>['The numbers of a day as one picture.','Choose the day and the pizzeria. For the team you can leave the money out.','Save the picture and send it yourself, OS sends nothing.']],
    'kohad'=>['et'=>['Kõik pitseeriad: kas töötab, tahvel, printer ja koduleht.','Vajuta reale, et avada selle pitseeria lülitid.','Uus tahvel: ava pitseeria, „Tahvel”, „Uus tahvel QR-iga”.'],
        'ru'=>['Все пиццерии: работает ли, планшет, принтер и сайт.','Нажми на строку, чтобы открыть выключатели пиццерии.','Новый планшет: открой пиццерию, «Tahvel», «Uus tahvel QR-iga».'],
        'en'=>['All pizzerias: working or not, tablet, printer and site.','Tap a line to open the switches of that pizzeria.','New tablet: open the pizzeria, “Tahvel”, “Uus tahvel QR-iga”.']],
    'koduleht'=>['et'=>['Mida klient kodulehel näeb: avatud või kinni ja mis on otsas.','Siit saad mitu pitseeriat korraga sulgeda või toote otsa märkida.','Muudatus läheb kodulehele ainult seal, kus lüliti on sees.'],
        'ru'=>['Что видит клиент на сайте: открыто или закрыто и чего нет.','Отсюда можно закрыть сразу несколько пиццерий или отметить, чего нет.','На сайт уходит только там, где включён выключатель.'],
        'en'=>['What a customer sees on the site: open or closed and what is out.','Close several pizzerias at once or mark a product as out.','It reaches the site only where the switch is on.']],
    'tainas'=>['et'=>['Kes kui palju tainast tellis ja kui palju on vaja.','„Kui palju tellida” on soovitus müügi järgi.','OS ise midagi ei telli, tellib köök E, K ja R kuni 15:05.'],
        'ru'=>['Кто сколько теста заказал и сколько нужно.','«Kui palju tellida» это совет по продажам.','OS сама ничего не заказывает, заказывает кухня в пн, ср и пт до 15:05.'],
        'en'=>['Who ordered how much dough and how much is needed.','“Kui palju tellida” is advice based on sales.','OS orders nothing itself, the kitchen orders Mon, Wed and Fri until 15:05.']],
    'tervis'=>['et'=>['Kas kõik tehnika töötab.','Probleem on alati üleval kaardina.','Üks rida tähendab, et selles pitseerias on kõik korras.'],
        'ru'=>['Работает ли вся техника.','Проблема всегда сверху отдельной карточкой.','Одна строка значит, что в этой пиццерии всё в порядке.'],
        'en'=>['Whether all the equipment works.','A problem is always a card on top.','One line means everything is fine in that pizzeria.']],
    'uus'=>['et'=>['Uue pitseeria avamine sammude kaupa.','Enamik samme märgib OS ise.','Käsitsi märgid ainult osa „Enne avamist”.'],
        'ru'=>['Открытие новой пиццерии по шагам.','Большинство шагов OS отмечает сама.','Руками отмечаешь только часть «Enne avamist».'],
        'en'=>['Opening a new pizzeria step by step.','OS ticks most of the steps itself.','You tick only the part “Enne avamist”.']],
    'kaebused'=>['et'=>['Klientide kaebused ja vastused.','Vajuta kaebusele, et lugeda ja vastata.','Punane tähtaeg tähendab, et vastus on hiljaks jäänud.'],
        'ru'=>['Жалобы клиентов и ответы.','Нажми на жалобу, чтобы прочитать и ответить.','Красный срок значит, что с ответом опоздали.'],
        'en'=>['Customer complaints and replies.','Tap a complaint to read and answer it.','A red deadline means the reply is overdue.']],
    'pitseeriad'=>['et'=>['Kogu süsteemi seaded.','Vali vasakult või ülevalt teema.','Lüliti, mis saadab midagi kodulehele, on alguses alati väljas.'],
        'ru'=>['Настройки всей системы.','Выбери тему слева или сверху.','Выключатель, который отправляет что-то на сайт, сначала всегда выключен.'],
        'en'=>['Settings of the whole system.','Choose a topic on the left or on top.','A switch that sends anything to the site is always off at first.']],
    'video'=>['et'=>['Lühike pakkumise video Facebooki ja Instagrami jaoks.','Vali pitsa, hind ja pitseeria, siis salvesta video.','Midagi ei postitata ise.'],
        'ru'=>['Короткое видео с предложением для Facebook и Instagram.','Выбери пиццу, цену и пиццерию, потом сохрани видео.','Само ничего не публикуется.'],
        'en'=>['A short offer video for Facebook and Instagram.','Choose the pizza, price and pizzeria, then save the video.','Nothing is posted by itself.']],
    'frantsiis'=>['et'=>['Kõik partnerile: bränd, retseptid, koolitus ja lepingud.','Vajuta plaadile, et see avada.','Juhataja näeb ainult oma pitseeriate asju.'],
        'ru'=>['Всё для партнёра: бренд, рецепты, обучение и договоры.','Нажми на плитку, чтобы открыть.','Juhataja видит только своё.'],
        'en'=>['Everything for a partner: brand, recipes, training and contracts.','Tap a tile to open it.','A manager sees only their own pizzerias.']],
    'brand'=>['et'=>['Logo, värvid ja kuidas neid kasutada.','Juhataja kinnitab lehe lõpus, et on lugenud.','Peetri ja Pappa värve ei segata.'],
        'ru'=>['Логотип, цвета и как их использовать.','Juhataja внизу страницы подтверждает, что прочитал.','Цвета Peetri и Pappa не смешиваются.'],
        'en'=>['Logo, colours and how to use them.','A manager confirms at the bottom that they have read it.','Peetri and Pappa colours are never mixed.']],
    'menuu'=>['et'=>['Fotodega menüükaart, mille saab printida.','Vali bränd ja paber A4 või A3.','Kaardil on ainult fotoga pitsad.'],
        'ru'=>['Меню с фотографиями, которое можно напечатать.','Выбери бренд и бумагу A4 или A3.','На карте только пиццы с фото.'],
        'en'=>['A menu card with photos, ready to print.','Choose the brand and A4 or A3 paper.','Only pizzas with a photo are on the card.']],
    'esitlus'=>['et'=>['Esitlus uuele partnerile päris numbritega.','„Näita slaididena” avab selle täisekraanil.','Teksti saad muuta nupuga „Muuda”.'],
        'ru'=>['Презентация для нового партнёра с настоящими цифрами.','«Näita slaididena» открывает её на весь экран.','Текст меняется кнопкой «Muuda».'],
        'en'=>['A presentation for a new partner with real numbers.','“Näita slaididena” opens it full screen.','Change the text with “Muuda”.']],
    'teekond'=>['et'=>['Kes tahab pitseeriat avada ja millisel sammul ta on.','Vajuta partnerile, pane kuupäev ja märgi samm tehtuks.','Seda lehte näeb ainult omanik.'],
        'ru'=>['Кто хочет открыть пиццерию и на каком он шаге.','Нажми на партнёра, поставь дату и отметь шаг сделанным.','Эту страницу видит только владелец.'],
        'en'=>['Who wants to open a pizzeria and which step they are on.','Tap a partner, set a date and mark the step done.','Only the owner sees this page.']],
    'eksam'=>['et'=>['Kümme küsimust pärast õppetunde.','Vajuta „Alusta eksamit” ja anna seade töötajale.','Kes läbib, saab A4 tunnistuse.'],
        'ru'=>['Десять вопросов после уроков.','Нажми «Alusta eksamit» и дай устройство работнику.','Кто сдал, получает сертификат A4.'],
        'en'=>['Ten questions after the lessons.','Tap “Alusta eksamit” and hand the device to the worker.','Whoever passes gets an A4 certificate.']],
    'raamat'=>['et'=>['Kõik standardid ühes raamatus: bränd, töö, koolitus ja retseptid.','„Salvesta PDF” teeb sellest faili.','Raamat uueneb ise, kui retseptid või õppetunnid muutuvad.'],
        'ru'=>['Все стандарты в одной книге: бренд, работа, обучение и рецепты.','«Salvesta PDF» делает из неё файл.','Книга обновляется сама, когда меняются рецепты или уроки.'],
        'en'=>['All standards in one book: brand, work, training and recipes.','“Salvesta PDF” turns it into a file.','The book updates itself when recipes or lessons change.']],
    'kaart'=>['et'=>['Kõik pitseeriad Eesti kaardil.','Vajuta ringile, et näha selle linna pitseeriaid.','Suurem ring tähendab suuremat müüki, tühi täpp linna, kus meid pole.'],
        'ru'=>['Все пиццерии на карте Эстонии.','Нажми на круг, чтобы увидеть пиццерии города.','Чем больше круг, тем больше продажи, пустая точка это город без нас.'],
        'en'=>['All pizzerias on the map of Estonia.','Tap a circle to see the pizzerias of that town.','A bigger circle means more sales, an empty dot is a town without us.']],
    'arved'=>['et'=>['Frantsiisitasu arved.','Kontrolli summat ja siis koosta arve.','Koostatud arvet enam muuta ei saa.'],
        'ru'=>['Счета за франшизу.','Проверь сумму и потом выпиши счёт.','Выписанный счёт изменить уже нельзя.'],
        'en'=>['Franchise fee invoices.','Check the amount, then issue the invoice.','An issued invoice can’t be changed.']],
    'veel'=>['et'=>['Ülejäänud lehed.','Vajuta reale, et leht avada.','Samad lehed on ka alumises menüüs.'],
        'ru'=>['Остальные страницы.','Нажми на строку, чтобы открыть.','Эти же страницы есть в нижнем меню.'],
        'en'=>['The other pages.','Tap a line to open the page.','The same pages are in the bottom menu.']],
    'ekraan'=>['et'=>['Suur ekraan kontorisse: tänane päev ühe pilguga.','Numbrid uuenevad ise.','Midagi vajutada pole vaja.'],
        'ru'=>['Большой экран для офиса: сегодняшний день с одного взгляда.','Цифры обновляются сами.','Нажимать ничего не нужно.'],
        'en'=>['A big screen for the office: today at a glance.','The numbers refresh by themselves.','Nothing to press.']],
    ];
}
/** Pages that share a text with another page. */
function pp203000_help_key(string $view): string {
    if($view==='kampaaniad'&&in_array($_GET['osa']??'',['kuupitsa','uuspitsa','tulemused'],true))return (string)$_GET['osa']; // v20.41
    return ['kaebus'=>'kaebused','fr'=>'frantsiis','muuk'=>'kohad'][$view]??$view;
}
/** The logo with a small «?»: a tap opens the three lines. Works without JS (Estonian first); the JS only remembers the language. */
function pp203000_help(string $view,string $title,string $logo): string {
    $e=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES,'UTF-8');
    $img='<img src="../assets/'.$e($logo).'" alt="Robinsoni OS" width="40" height="40">';
    $t=pp203000_help_texts()[pp203000_help_key($view)]??null;
    if(!$t)return '<span class="h58-logo">'.$img.'</span>';
    $o='<details class="d30 abi30" id="abi30"><summary class="h58-logo" aria-label="Abi: '.$e($title).'">'.$img.'<b aria-hidden="true">?</b></summary><div class="p30" role="group" aria-label="Abi">';
    foreach(PP203000_LANG as $k=>$n)$o.='<input type="radio" name="abi30k" id="abi30-'.$k.'" value="'.$k.'"'.($k==='et'?' checked':'').'>';
    $o.='<div class="k30">';foreach(PP203000_LANG as $k=>$n)$o.='<label for="abi30-'.$k.'">'.$n.'</label>';
    $o.='</div><b class="h30">'.$e($title).'</b>';
    foreach(PP203000_LANG as $k=>$n){$o.='<ol class="t30-'.$k.'" lang="'.$k.'">';foreach($t[$k] as $l)$o.='<li>'.$e($l).'</li>';$o.='</ol>';}
    return $o.'</div></details>';
}
