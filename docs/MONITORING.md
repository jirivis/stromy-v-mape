# Dočasné měření a kontrola hostingu

Správce systému otevře Dashboard → Diagnostika hostingu a odezvy a zvolí Zapnout na 7 dní. Měření se automaticky zastaví po sedmi dnech; lze vypnout dříve. Žádná placená služba ani cron nejsou potřeba. Nejprve ověřte na testovací instalaci, potom zapněte na hlavní.

Běžně pracujte na PC a mobilu: načtení projektu, mapa, tabulka, filtry, karta, fotografie, nový strom/plocha, uložení a export. Pro každý pomalý krok si poznamenejte čas, velikost projektu a zařízení. Pro srovnání opakujte ráno a večer. Po několika dnech stáhněte JSON statistiku.

Server měří PHP požadavky načítající app/bootstrap.php (včetně API). Statické soubory a čekání před zahájením PHP nejsou serverovým měřením pokryty. SQL čas zahrnuje query, prepare a execute přes hlavní spojení v map/public/api/db.php, ne jiné přímé databázové spojení či multi_query/execute_query. Dotazy, parametry, hesla, IP ani obsah formulářů se nezapisují. Požadavky se seskupují podle souboru bez query stringu; různé akce téhož API zatím nejsou rozlišeny.

Prohlížeč měří pouze správce systému na hlavní mapě a stránkách se společnou administrační hlavičkou. Resource Timing zahrnuje čekání a přenos, nikoli dobu vykreslování či odezvu každého kliknutí. Zapisují se pouze cesty existujících PHP/JS/CSS souborů vlastní aplikace, bez parametrů. Fotografie a externí mapové podklady se neposílají. Maximálně 300 vzorků na načtení stránky. Browser a server vzorky se nepárují; jejich percentily nelze přímo odečítat.

Statistika uvádí počet, chyby (server), medián, P95 a průměry SQL/připojení. P95 znamená, že přibližně 95 % zaznamenaných volání bylo rychlejších. Málo vzorků nebo rozdílné velikosti projektů mohou výsledek zkreslit. Součet SQL je součástí serverového času. Vysoký SQL čas vyžaduje další cílené EXPLAIN a kontrolu indexů; vysoký zbytek může být PHP, relace, filesystem či externí služba. Samotná statistika neprokazuje chybu poskytovatele hostingu.

Soukromé soubory private/monitor/YYYY-MM-DD.jsonl: nejvýše 5 MB denně, po naplnění se vzorky zahazují. Zápis používá neblokující zámek; při souběhu může vzorek chybět. Starší soubory se mažou při novém zapnutí. Po skončení lze logy ručně smazat. Monitoring má malou vlastní režii; není účetním či úplným auditním logem.

## Požadavky pro správce cizího hostingu

- Samostatná doména/subdoména s HTTPS, PHP 8.3+ a MariaDB; Apache s účinným .htaccess.
- PHP mysqli/mysqlnd, mbstring, fileinfo, gd, zip, sqlite3, dom a openssl.
- Omezený SFTP/FTP přístup do složky aplikace; vlastní prázdná databáze a databázový uživatel pro instalaci.
- Zápis do private, private/storage/area_photos, map/public/photos a map/public/uploads. Aktualizátor musí smět nahradit soubory aplikace.
- Odchozí HTTPS pro GitHub aktualizace; případně SMTP pro poštu.
- Dohodnuté zálohy databáze a fotografií včetně zkoušky obnovy.

Na prázdném hostingu nejdřív otevřete /install/ pro předběžnou kontrolu PHP a adresářů; databáze se vytvoří až po potvrzení instalace. Po instalaci Diagnostika navíc ověří skutečný zápis do složek a SELECT 1. Neprovádí destruktivní testy práv ani automatickou instalaci.

Ruční přejímka: ověřit, že přístup přes web do private je zakázán (nikdy netestovat stažením skutečného config.php), HTTPS a směrování, nahrání fotografie, odeslání testovacího mailu a tlačítko Zkontrolovat vydání. Výsledek PHP testu sám o sobě nepotvrzuje funkčnost .htaccess ani ochranu souborů. Test není samostatný univerzální skript pro libovolný prázdný hosting.
