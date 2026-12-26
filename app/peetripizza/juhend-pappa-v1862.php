<?php
declare(strict_types=1);
/* v18.62 owner (07.12): «памятка Pappa со своими пиццами». Pizza examples for a Pappa Pizza point use pizzas from the
   Pappa menu (pappapizza.ee: Margherita, Pepperoni, Quattro Stagioni, Mexicana, Fitlap Pizza kanaga) instead of Peetri ones.
   Fixed strings only, no input. 'rows' = card line per example (name, extra), 'ex' = explanation per language,
   'swap' = brand words in every text of the sheet (v19.14: the official panel is not called "Peetri" there;
   v20.23: the kitchen of a Pappa point has red buttons and a red frame on a new order, brand-pappa-v20160.css);
   v20.63: the Peetri logo itself is green or red, on the Pappa logo it is a mark on the corner. */
return [
  'rows'=>[
    2=>['Quattro Stagioni','<span class="minus">− šampinjonid</span>'],
    3=>['Mexicana',''],
    4=>['Fitlap Pizza kanaga',''],
  ],
  'et'=>[
    'ex'=>['kaks väikest panni Margheritat, peale lisajuust','suur õhuke Pepperoni, pepperoni kaks korda juurde','suur panni Quattro Stagioni juustuäärega, ilma šampinjonideta','pere õhuke Mexicana','suur täisterapõhjaga Fitlap Pizza kanaga','suur Margherita gluteenivabal põhjal'],
    'swap'=>['Peetri paneelist'=>'ametlikust paneelist','Peetri paneelis'=>'ametlikus paneelis','Peetri paneeli'=>'ametlikku paneeli','Roheline = uus'=>'Punane = uus','rohelist nuppu'=>'punast nuppu','Logo üleval vasakul'=>'Märk logo nurgas','Logo punane'=>'Märk logol punane','Logo roheline'=>'Märk logol roheline','Logo on roheline'=>'Märk logol on roheline'],
  ],
  'ru'=>[
    'ex'=>['две маленькие панни Margherita, сверху ещё сыр','большая тонкая Pepperoni, пепперони добавить дважды','большая панни Quattro Stagioni с сырным бортиком, без шампиньонов','семейная тонкая Mexicana','большая цельнозерновая Fitlap Pizza kanaga','большая Margherita на тесте без глютена'],
    'swap'=>['панели Peetri'=>'официальной панели','панель Peetri'=>'официальную панель','Зелёная = новый'=>'Красная = новый','зелёную кнопку'=>'красную кнопку','Логотип слева вверху'=>'Значок на логотипе','Логотип красный'=>'Значок на логотипе красный','Логотип зелёный'=>'Значок на логотипе зелёный'],
  ],
  'en'=>[
    'ex'=>['two small pan Margheritas, extra cheese on top','large thin Pepperoni, pepperoni added twice','large pan Quattro Stagioni with cheese crust, no mushrooms','family thin Mexicana','large whole grain Fitlap Pizza kanaga','large Margherita on gluten-free base'],
    'swap'=>['the Peetri panel'=>'the official panel','Green = new'=>'Red = new','green button'=>'red button','The logo at the top left'=>'The mark on the logo','Logo red'=>'Mark on the logo red','Logo green'=>'Mark on the logo green'],
  ],
];
