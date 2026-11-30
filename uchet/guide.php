<!doctype html>
<html lang="ru"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Serkin Auto · Инструкция / Guide / Заавар</title>
<style>
:root{--bg:#F4ECE0;--card:#FFFCF6;--ink:#2B2420;--muted:#6E6157;--line:#E6DAC8;--accent:#D0612C;--good:#2f8f57;--bad:#c0432c}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font:15.5px/1.6 "Segoe UI",system-ui,-apple-system,Arial,sans-serif}
.wrap{width:min(860px,100%);margin:0 auto;padding:22px 16px 80px}
.top{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:8px}
.brand{font-weight:800}.brand span{color:var(--accent)}
.langs{display:flex;gap:6px}
.langs button{font:inherit;font-weight:650;font-size:14px;border:1px solid var(--line);background:var(--card);color:var(--ink);border-radius:20px;padding:6px 14px;cursor:pointer}
.langs button.on{background:var(--ink);color:var(--bg);border-color:var(--ink)}
h1{font-size:26px;margin:14px 0 4px}
.lead{color:var(--muted);margin:0 0 18px}
section{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:16px 20px;margin-bottom:14px}
h2{font-size:18px;margin:0 0 8px;display:flex;gap:10px;align-items:center}
h2 .n{flex:none;width:28px;height:28px;border-radius:50%;background:var(--accent);color:#fff;display:grid;place-items:center;font-size:14px}
ol,ul{padding-left:22px;margin:6px 0}
li{margin:4px 0}
table{width:100%;border-collapse:collapse;font-size:14px;margin:8px 0}
th,td{text-align:left;padding:7px 8px;border-bottom:1px solid var(--line);vertical-align:top}
th{font-size:12px;color:var(--muted);text-transform:uppercase;letter-spacing:.04em}
code{font-family:ui-monospace,Consolas,monospace;background:#fbf3e7;border:1px solid var(--line);border-radius:5px;padding:1px 6px;font-size:13px}
.req{color:var(--bad);font-weight:700}
.tip{background:#fbf3e7;border-left:4px solid var(--accent);border-radius:8px;padding:10px 14px;margin:10px 0;font-size:14.5px}
.ok{border-left-color:var(--good)}
[data-l]{display:none}
body.ru [data-l=ru],body.en [data-l=en],body.mn [data-l=mn]{display:block}
body.ru span[data-l=ru],body.en span[data-l=en],body.mn span[data-l=mn]{display:inline}
.tablewrap{overflow-x:auto}
@media print{.langs{display:none}section{break-inside:avoid}}
</style></head>
<body class="ru">
<div class="wrap">
<div class="top">
  <div class="brand">Serkin · <span>Auto</span></div>
  <div class="langs"><button data-set="ru" class="on">RU</button><button data-set="en">EN</button><button data-set="mn">MN</button></div>
</div>

<!-- ======================= RU ======================= -->
<div data-l="ru">
<h1>Инструкция менеджера склада</h1>
<p class="lead">Как каждый день обновлять список машин на сайте serkinauto.ru: таблица, фото, отметка о продаже.</p>

<section><h2><span class="n">1</span>Вход</h2>
<ol>
<li>Евгений присылает вам <b>ссылку-приглашение</b>. Откройте её и придумайте пароль (минимум 6 символов).</li>
<li>Дальше входите по адресу <code>https://serkinauto.ru/uchet/</code> — логин и пароль. Откроется страница <b>«Склад»</b>.</li>
<li>Язык меняется переключателем вверху справа: EN / RU / 中文 / MN.</li>
</ol>
<div class="tip">Пароль никому не передавайте. Забыли — напишите Евгению, он пришлёт новую ссылку.</div>
</section>

<section><h2><span class="n">2</span>Таблица Excel</h2>
<p>Используйте шаблон <code>Stock_template_SerkinAuto.xlsx</code> (на листе «How to fill» — подсказки). Можно и свою таблицу: колонки узнаются по заголовкам, порядок не важен.</p>
<div class="tablewrap"><table>
<tr><th>Колонка</th><th>Что писать</th><th>Пример</th></tr>
<tr><td>Chassis No (VIN) <span class="req">*</span></td><td>Номер кузова точно как на машине. <b>Обязательно.</b> По нему сайт узнаёт машину.</td><td><code>ZSU60-0084561</code></td></tr>
<tr><td>Brand / Vehicle Model</td><td>Марка и модель</td><td>Toyota / Harrier</td></tr>
<tr><td>Year-Month</td><td>Год-месяц <b>текстом</b></td><td><code>2023-06</code></td></tr>
<tr><td>Mileage (KM)</td><td>Пробег</td><td><code>57K</code> или <code>57000</code></td></tr>
<tr><td>Landed Price (RUB)</td><td>Цена в рублях</td><td><code>2520000</code></td></tr>
<tr><td>Status</td><td><code>AVAILABLE</code> — в наличии, <code>SOLD</code> — продана</td><td><code>SOLD</code></td></tr>
<tr><td>Auction / source, Lot No, Auction date</td><td>Где куплена машина, номер лота, дата торгов</td><td>USS Tokyo · 12345 · 2026-10-15</td></tr>
<tr><td>Auction link</td><td>Ссылка на страницу лота или аукционный лист</td><td><code>https://…</code></td></tr>
<tr><td>Photos</td><td>Ссылки на фото через пробел</td><td><code>https://… https://…</code></td></tr>
</table></div>
<div class="tip">Пустая ячейка <b>не стирает</b> то, что уже внесено. Ссылки и фото, добавленные вручную, сохраняются.</div>
</section>

<section><h2><span class="n">3</span>Загрузка таблицы (каждый день)</h2>
<ol>
<li>Раздел <b>«1. Загрузка таблицы»</b> → «Выбрать файл» (или перетащите .xlsx).</li>
<li>Появится проверка: <b>Новые</b>, <b>Изменились</b> (цена, пробег…), <b>Стали проданными</b>, <b>Пропали из файла</b>. Просмотрите.</li>
<li>Для машин, которых нет в файле, выберите: <i>снять с сайта</i>, <i>отметить проданными</i> или <i>оставить как есть</i>.</li>
<li>Нажмите <b>«Применить»</b>. Сайт обновится сразу.</li>
</ol>
<div class="tip ok">Продали машину — отметьте <code>SOLD</code> в тот же день. На сайте она получит печать «Продано».</div>
</section>

<section><h2><span class="n">4</span>Фото</h2>
<p>Нужно <b>минимум 4 фото</b>: спереди, сзади, салон, аукционный лист (или одометр). Лучше всего — ваши собственные фото машины на складе. Три способа:</p>
<ul>
<li><b>Ссылками в таблице</b> — колонки <i>Auction link</i> или <i>Photos</i>. После загрузки таблицы нажмите <b>«⤓ Фото по ссылкам (все)»</b>.</li>
<li><b>Файлами</b> — раздел <b>«2. Загрузка фото»</b>. В имени файла должен быть номер кузова: <code>ZSU60-0084561_1.jpg</code>, <code>ZSU60-0084561_2.jpg</code>… Можно выбрать сразу много файлов на разные машины.</li>
<li><b>Вручную в карточке</b> — кнопка ✎ у машины → «+ Добавить фото». Там же: ★ — главное фото, ✕ — удалить.</li>
</ul>
<div class="tip">Файл не привязался? Значит, в имени нет номера кузова или номер с ошибкой — система покажет список таких файлов.</div>
</section>

<section><h2><span class="n">★</span>Что публикуется сразу, а что — после проверки</h2>
<p><b>Вы</b> загружаете таблицу и фото. <b>Цену на сайте, наценку и публикацию</b> настраивает Евгений — вам эти настройки не видны.</p>
<ul>
<li>Строка <b>без вопросов</b> — сразу появляется на сайте.</li>
<li>Строка <b>с вопросами</b> — получает значок <b>«⏳ На проверке»</b> и ждёт Евгения. Вопросы такие:
  <ul><li>нет марки/модели, цены, пробега или года;</li><li>год/месяц непонятный (например, <code>2023.1</code>);</li><li>странный номер кузова или код модели не совпадает с номером кузова;</li>
  <li>цена изменилась больше чем на 15% — до проверки на сайте остаётся старая цена;</li><li>проданная машина снова отмечена «в наличии».</li></ul></li>
</ul>
<div class="tip">Перед «Применить» система показывает, какие строки уйдут на проверку и почему. Исправьте ошибку в Excel и загрузите файл снова — вопрос снимется сам.</div>
</section>

<section><h2><span class="n">5</span>Правка одной машины</h2>
<p>Кнопка <b>✎</b> в строке машины: аукцион, номер лота, дата, цвет, ссылка на аукцион, ссылки на фото, сами фото. Затем <b>«Сохранить»</b>.</p>
<p><b>Цена, пробег, год и статус</b> в карточке не меняются — только через Excel-файл.</p>
<p>Фильтры над таблицей: <b>«Без фото»</b> — где не хватает фото, <b>«На проверке»</b> — что ждёт Евгения.</p>
</section>

<section><h2><span class="n">6</span>Важно</h2>
<ul>
<li>Не меняйте номер кузова — иначе сайт посчитает это новой машиной.</li>
<li>Один номер кузова — одна строка.</li>
<li>Вопросы — Евгению в Telegram: <b>@SerkinEvgeny</b>.</li>
</ul>
</section>
</div>

<!-- ======================= EN ======================= -->
<div data-l="en">
<h1>Stock manager guide</h1>
<p class="lead">How to update the car list on serkinauto.ru every day: the spreadsheet, photos and marking cars as sold.</p>

<section><h2><span class="n">1</span>Sign in</h2>
<ol>
<li>Evgeny sends you an <b>invite link</b>. Open it and set your password (at least 6 characters).</li>
<li>After that sign in at <code>https://serkinauto.ru/uchet/</code> with your login and password. The <b>Stock</b> page opens.</li>
<li>Switch the language at the top right: EN / RU / 中文 / MN.</li>
</ol>
<div class="tip">Do not share your password. Forgot it? Ask Evgeny for a new link.</div>
</section>

<section><h2><span class="n">2</span>The Excel file</h2>
<p>Use the template <code>Stock_template_SerkinAuto.xlsx</code> (sheet “How to fill” has hints). Your own file also works: columns are recognised by their header names, the order does not matter.</p>
<div class="tablewrap"><table>
<tr><th>Column</th><th>What to write</th><th>Example</th></tr>
<tr><td>Chassis No (VIN) <span class="req">*</span></td><td>Chassis number exactly as on the car. <b>Required.</b> The site identifies the car by it.</td><td><code>ZSU60-0084561</code></td></tr>
<tr><td>Brand / Vehicle Model</td><td>Make and model</td><td>Toyota / Harrier</td></tr>
<tr><td>Year-Month</td><td>Year-month <b>as text</b></td><td><code>2023-06</code></td></tr>
<tr><td>Mileage (KM)</td><td>Mileage</td><td><code>57K</code> or <code>57000</code></td></tr>
<tr><td>Landed Price (RUB)</td><td>Price in roubles</td><td><code>2520000</code></td></tr>
<tr><td>Status</td><td><code>AVAILABLE</code> or <code>SOLD</code></td><td><code>SOLD</code></td></tr>
<tr><td>Auction / source, Lot No, Auction date</td><td>Where the car was bought, lot number, auction date</td><td>USS Tokyo · 12345 · 2026-10-15</td></tr>
<tr><td>Auction link</td><td>Link to the lot page or the auction sheet</td><td><code>https://…</code></td></tr>
<tr><td>Photos</td><td>Photo links separated by spaces</td><td><code>https://… https://…</code></td></tr>
</table></div>
<div class="tip">An empty cell <b>does not erase</b> data already entered. Links and photos added manually are kept.</div>
</section>

<section><h2><span class="n">3</span>Uploading the file (every day)</h2>
<ol>
<li>Section <b>“1. Upload stock file”</b> → “Choose file” (or drag the .xlsx in).</li>
<li>A check appears: <b>New</b>, <b>Changed</b> (price, mileage…), <b>Became sold</b>, <b>Not in the file any more</b>. Review it.</li>
<li>For cars missing from the file choose: <i>remove from site</i>, <i>mark as sold</i> or <i>keep as is</i>.</li>
<li>Press <b>“Apply”</b>. The website updates immediately.</li>
</ol>
<div class="tip ok">A car is sold — mark it <code>SOLD</code> the same day. On the site it gets a “SOLD” stamp.</div>
</section>

<section><h2><span class="n">4</span>Photos</h2>
<p>We need <b>at least 4 photos</b>: front, rear, interior, auction sheet (or odometer). Best of all — your own photos of the car at the warehouse. Three ways:</p>
<ul>
<li><b>Links in the spreadsheet</b> — columns <i>Auction link</i> or <i>Photos</i>. After uploading the file press <b>“⤓ Photos from links (all)”</b>.</li>
<li><b>Files</b> — section <b>“2. Upload photos”</b>. The file name must contain the chassis number: <code>ZSU60-0084561_1.jpg</code>, <code>ZSU60-0084561_2.jpg</code>… You can select many files for different cars at once.</li>
<li><b>Manually in the card</b> — the ✎ button → “+ Add photos”. There: ★ — main photo, ✕ — remove.</li>
</ul>
<div class="tip">A file was not attached? The name has no chassis number or it has a typo — the system lists such files.</div>
</section>

<section><h2><span class="n">★</span>What is published at once and what after review</h2>
<p><b>You</b> upload the spreadsheet and photos. <b>The site price, markup and publishing</b> are set by Evgeny — you do not see these settings.</p>
<ul>
<li>A row <b>without questions</b> appears on the site immediately.</li>
<li>A row <b>with questions</b> gets the <b>“⏳ Pending review”</b> badge and waits for Evgeny. Questions are:
  <ul><li>no make/model, price, mileage or year;</li><li>unclear year/month (e.g. <code>2023.1</code>);</li><li>unusual chassis number, or the model code does not match the chassis number;</li>
  <li>price changed by more than 15% — until reviewed the site keeps the old price;</li><li>a sold car is marked available again.</li></ul></li>
</ul>
<div class="tip">Before “Apply” the system shows which rows go to review and why. Fix the mistake in Excel and upload again — the question clears by itself.</div>
</section>

<section><h2><span class="n">5</span>Editing one car</h2>
<p>The <b>✎</b> button in the car row: auction, lot number, date, colour, auction link, photo links, the photos themselves. Then <b>“Save”</b>.</p>
<p><b>Price, mileage, year and status</b> cannot be changed in the card — only through the Excel file.</p>
<p>Filters above the table: <b>“No photos”</b> — cars that still need photos, <b>“Pending review”</b> — what waits for Evgeny.</p>
</section>

<section><h2><span class="n">6</span>Important</h2>
<ul>
<li>Do not change the chassis number — the site will treat it as a new car.</li>
<li>One chassis number — one row.</li>
<li>Questions — Evgeny on Telegram: <b>@SerkinEvgeny</b>.</li>
</ul>
</section>
</div>

<!-- ======================= MN ======================= -->
<div data-l="mn">
<h1>Агуулахын менежерийн заавар</h1>
<p class="lead">serkinauto.ru сайт дээрх машины жагсаалтыг өдөр бүр хэрхэн шинэчлэх вэ: хүснэгт, зураг, зарагдсан тэмдэглэгээ.</p>

<section><h2><span class="n">1</span>Нэвтрэх</h2>
<ol>
<li>Евгений танд <b>урилгын холбоос</b> илгээнэ. Түүнийг нээгээд нууц үгээ үүсгэнэ үү (хамгийн багадаа 6 тэмдэгт).</li>
<li>Цаашид <code>https://serkinauto.ru/uchet/</code> хаягаар нэвтрэх нэр, нууц үгээрээ орно. <b>«Агуулах»</b> хуудас нээгдэнэ.</li>
<li>Хэлийг баруун дээд буланд сольж болно: EN / RU / 中文 / MN.</li>
</ol>
<div class="tip">Нууц үгээ хэнд ч бүү өг. Мартсан бол Евгенийд хэлбэл шинэ холбоос илгээнэ.</div>
</section>

<section><h2><span class="n">2</span>Excel хүснэгт</h2>
<p><code>Stock_template_SerkinAuto.xlsx</code> загварыг ашиглана уу («How to fill» хуудсанд тайлбар бий). Өөрийн хүснэгтээр ч болно: баганыг толгойн нэрээр нь танина, дараалал хамаагүй.</p>
<div class="tablewrap"><table>
<tr><th>Багана</th><th>Юу бичих</th><th>Жишээ</th></tr>
<tr><td>Chassis No (VIN) <span class="req">*</span></td><td>Арлын дугаар — машин дээр байгаагаар яг адил. <b>Заавал.</b> Сайт машиныг үүгээр нь танина.</td><td><code>ZSU60-0084561</code></td></tr>
<tr><td>Brand / Vehicle Model</td><td>Марк, загвар</td><td>Toyota / Harrier</td></tr>
<tr><td>Year-Month</td><td>Он-сар, <b>текстээр</b></td><td><code>2023-06</code></td></tr>
<tr><td>Mileage (KM)</td><td>Гүйлт</td><td><code>57K</code> эсвэл <code>57000</code></td></tr>
<tr><td>Landed Price (RUB)</td><td>Үнэ (рубль)</td><td><code>2520000</code></td></tr>
<tr><td>Status</td><td><code>AVAILABLE</code> — бэлэн, <code>SOLD</code> — зарагдсан</td><td><code>SOLD</code></td></tr>
<tr><td>Auction / source, Lot No, Auction date</td><td>Машиныг хаанаас авсан, лотын дугаар, худалдааны огноо</td><td>USS Tokyo · 12345 · 2026-10-15</td></tr>
<tr><td>Auction link</td><td>Лотын хуудас эсвэл үнэлгээний хуудасны холбоос</td><td><code>https://…</code></td></tr>
<tr><td>Photos</td><td>Зургийн холбоосууд (зайгаар тусгаарлана)</td><td><code>https://… https://…</code></td></tr>
</table></div>
<div class="tip">Хоосон нүд өмнө оруулсан мэдээллийг <b>устгахгүй</b>. Гараар нэмсэн холбоос, зураг хадгалагдана.</div>
</section>

<section><h2><span class="n">3</span>Хүснэгт оруулах (өдөр бүр)</h2>
<ol>
<li><b>«1. Агуулахын хүснэгт оруулах»</b> хэсэг → «Файл сонгох» (эсвэл .xlsx файлаа чирж оруулна).</li>
<li>Шалгалт гарна: <b>Шинэ</b>, <b>Өөрчлөгдсөн</b> (үнэ, гүйлт…), <b>Зарагдсан болсон</b>, <b>Файлд байхгүй болсон</b>. Нягталж харна уу.</li>
<li>Файлд байхгүй машинуудад сонгоно: <i>сайтаас хасах</i>, <i>зарагдсан гэж тэмдэглэх</i> эсвэл <i>хэвээр үлдээх</i>.</li>
<li><b>«Хэрэглэх»</b> товчийг дарна. Сайт шууд шинэчлэгдэнэ.</li>
</ol>
<div class="tip ok">Машин зарагдвал тэр өдөртөө <code>SOLD</code> гэж тэмдэглэнэ үү. Сайт дээр «Зарагдсан» тамга дарагдана.</div>
</section>

<section><h2><span class="n">4</span>Зураг</h2>
<p><b>Хамгийн багадаа 4 зураг</b> хэрэгтэй: урдаас, араас, салон, үнэлгээний хуудас (эсвэл гүйлтийн заалт). Хамгийн сайн нь — агуулахад байгаа машины өөрсдийн авсан зураг. Гурван арга:</p>
<ul>
<li><b>Хүснэгтэд холбоосоор</b> — <i>Auction link</i> эсвэл <i>Photos</i> багана. Хүснэгтээ оруулсны дараа <b>«⤓ Бүх холбоосоос зураг татах»</b> товчийг дарна.</li>
<li><b>Файлаар</b> — <b>«2. Зураг оруулах»</b> хэсэг. Файлын нэрэнд арлын дугаар байх ёстой: <code>ZSU60-0084561_1.jpg</code>, <code>ZSU60-0084561_2.jpg</code>… Өөр өөр машины олон файлыг нэг дор сонгож болно.</li>
<li><b>Картанд гараар</b> — машины ✎ товч → «+ Зураг нэмэх». Тэнд: ★ — үндсэн зураг, ✕ — устгах.</li>
</ul>
<div class="tip">Файл холбогдоогүй юу? Нэрэнд нь арлын дугаар алга эсвэл алдаатай байна — систем ийм файлуудын жагсаалтыг харуулна.</div>
</section>

<section><h2><span class="n">★</span>Юу шууд нийтлэгдэх, юу шалгалтын дараа</h2>
<p><b>Та</b> хүснэгт, зургаа оруулна. <b>Сайт дээрх үнэ, нэмэгдэл, нийтлэлийн тохиргоог</b> Евгений хийнэ — эдгээр тохиргоо танд харагдахгүй.</p>
<ul>
<li><b>Асуудалгүй</b> мөр сайтад шууд гарна.</li>
<li><b>Асуудалтай</b> мөр <b>«⏳ Шалгагдаж байна»</b> тэмдэг авч Евгенийг хүлээнэ. Асуудал гэдэг нь:
  <ul><li>марк/загвар, үнэ, гүйлт эсвэл он алга;</li><li>он/сар тодорхойгүй (жишээ нь <code>2023.1</code>);</li><li>арлын дугаар хэвийн бус эсвэл загварын код арлын дугаартай таарахгүй;</li>
  <li>үнэ 15%-иас илүү өөрчлөгдсөн — шалгах хүртэл сайтад хуучин үнэ үлдэнэ;</li><li>зарагдсан машин дахин «бэлэн» гэж тэмдэглэгдсэн.</li></ul></li>
</ul>
<div class="tip">«Хэрэглэх»-ээс өмнө систем аль мөр шалгалтад орох, яагаад гэдгийг харуулна. Excel-дээ алдаагаа засаад дахин оруулбал асуудал өөрөө арилна.</div>
</section>

<section><h2><span class="n">5</span>Нэг машиныг засах</h2>
<p>Машины мөрөн дэх <b>✎</b> товч: дуудлага худалдаа, лотын дугаар, огноо, өнгө, дуудлага худалдааны холбоос, зургийн холбоос, зургууд. Дараа нь <b>«Хадгалах»</b>.</p>
<p><b>Үнэ, гүйлт, он, төлөвийг</b> картанд өөрчлөх боломжгүй — зөвхөн Excel файлаар.</p>
<p>Хүснэгтийн дээрх шүүлтүүр: <b>«Зураггүй»</b> — зураг дутуу машин, <b>«Шалгагдаж байна»</b> — Евгенийг хүлээж буй мөр.</p>
</section>

<section><h2><span class="n">6</span>Анхаарах зүйл</h2>
<ul>
<li>Арлын дугаарыг бүү өөрчил — эс бөгөөс сайт үүнийг шинэ машин гэж үзнэ.</li>
<li>Нэг арлын дугаар — нэг мөр.</li>
<li>Асуулт байвал — Евгений, Telegram: <b>@SerkinEvgeny</b>.</li>
</ul>
</section>
</div>
</div>
<script>
(function(){
  var set=function(l){document.body.className=l;document.documentElement.lang=l;
    [].forEach.call(document.querySelectorAll('.langs button'),function(b){b.classList.toggle('on',b.getAttribute('data-set')===l);});
    try{localStorage.setItem('stk_lang',l);}catch(e){}};
  [].forEach.call(document.querySelectorAll('.langs button'),function(b){b.onclick=function(){set(b.getAttribute('data-set'));};});
  var q=(location.hash||'').slice(1),s=null;try{s=localStorage.getItem('stk_lang');}catch(e){}
  var l=['ru','en','mn'].indexOf(q)>=0?q:(['ru','en','mn'].indexOf(s)>=0?s:((navigator.language||'').slice(0,2)==='mn'?'mn':((navigator.language||'').slice(0,2)==='ru'?'ru':'en')));
  set(l);
})();
</script>
</body></html>
