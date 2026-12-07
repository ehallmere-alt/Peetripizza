<?php
declare(strict_types=1);
/* v18.62 owner (07.12): «памятка Pappa со своими пиццами». Pizza examples for a Pappa Pizza point use pizzas from the
   Pappa menu (pappapizza.ee: Margherita, Pepperoni, Quattro Stagioni, Mexicana, Fitlap Pizza kanaga) instead of Peetri ones.
   Fixed strings only, no input. 'rows' = card line per example (name, extra), 'ex' = explanation per language,
   'swap' = brand words in the help table and footer (the official panel and site are not called "Peetri Pizza" there). */
return [
  'rows'=>[
    2=>['Quattro Stagioni','<span class="minus">− šampinjonid</span>'],
    3=>['Mexicana',''],
    4=>['Fitlap Pizza kanaga',''],
  ],
  'et'=>[
    'ex'=>['kaks väikest panni Margheritat, peale lisajuust','suur õhuke Pepperoni, pepperoni kaks korda juurde','suur panni Quattro Stagioni juustuäärega, ilma šampinjonideta','pere õhuke Mexicana','suur täisterapõhjaga Fitlap Pizza kanaga','suur Margherita gluteenivabal põhjal'],
    'swap'=>['vaata Peetri Pizza ametlikku paneeli'=>'vaata ametlikku tellimuste paneeli','Peetri Pizza saidil'=>'saidil'],
  ],
  'ru'=>[
    'ex'=>['две маленькие панни Margherita, сверху ещё сыр','большая тонкая Pepperoni, пепперони добавить дважды','большая панни Quattro Stagioni с сырным бортиком, без шампиньонов','семейная тонкая Mexicana','большая цельнозерновая Fitlap Pizza kanaga','большая Margherita на тесте без глютена'],
    'swap'=>['официальную панель Peetri Pizza'=>'официальную панель заказов','на сайте Peetri Pizza'=>'на сайте'],
  ],
  'en'=>[
    'ex'=>['two small pan Margheritas, extra cheese on top','large thin Pepperoni, pepperoni added twice','large pan Quattro Stagioni with cheese crust, no mushrooms','family thin Mexicana','large whole grain Fitlap Pizza kanaga','large Margherita on gluten-free base'],
    'swap'=>['the official Peetri Pizza panel'=>'the official order panel','on the Peetri Pizza site'=>'on the site'],
  ],
];
