# Hexabee

Tímová platforma (tímy, projekty, Kanban úlohy, kalendár). PHP 8 + MariaDB, beží na XAMPP.

## Spustenie (XAMPP)
1. Skopíruj priečinok do `xampp/htdocs/hexabee` a spusti Apache + MySQL.
2. V phpMyAdmin vytvor databázu `tim_projekt_hexabee2` (utf8mb4).
3. Import -> `database/tim_projekt_hexabee2.sql` (jediná schéma).
4. Nepovinne import `database/demo_data.sql` (ukážkové dáta, všetci majú heslo `test1234`):
   lea@test.sk, tomas@test.sk, oleksandr@test.sk, jozef@test.sk, ucitel@test.sk
5. Ak máš heslo k DB: skopíruj `config/config.example.php` na `config/config.php` a uprav ho (nedáva sa na GitHub).
6. Otvor `http://localhost/hexabee/login.php`.

## Pravidlá
- Jedno pripojenie k DB: `includes/database.php` (`db()` / `$pdo`).
- Každá stránka okrem login/register volá `require_login()`.
- E-mail max. 37 znakov (kontrola v PHP + `maxlength`).
- Integritu (člen tímu, projekt patrí tímu, riešiteľ je v tíme) kontroluje PHP v `includes/queries.php`.

## Nie je hotové
Nahrávanie súborov, odosielanie webhookov, real-time.
