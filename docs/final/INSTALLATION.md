# Vietinis paleidimas ir demonstracija

## 1. Priklausomybės

PHP 8.2 ar suderinama naujesnė versija, Composer, Node.js (suderinama su Vite 6 ir Playwright versijomis), npm, SQLite PDO tvarkyklė ir PHP plėtiniai, kurių reikalauja Composer lock failas. Naudokite `composer install` ir `npm ci`, ne nekontroliuojamą priklausomybių atnaujinimą. Žr. `composer.lock`, `package-lock.json`. Naršyklės testams reikia įdiegto Chromium (`npx.cmd playwright install chromium`).

## 2. Nauja vietinė instaliacija (Windows PowerShell)

Komandos skirtos **atskirai naujai projekto kopijai su tuščia DB**, ne jau veikiančiai naudotojos duomenų bazei. Pirmiausia patikrinkite, ar nėra esamo `.env` arba SQLite failo; jei yra, šių failų neperrašykite ir nesugeneruokite naujo APP_KEY.

```powershell
composer install
npm.cmd ci
if (!(Test-Path .env)) { Copy-Item .env.example .env } else { throw 'Existing .env: inspect before continuing' }
if (Test-Path database/database.sqlite) { throw 'Existing database: do not overwrite' }
New-Item -ItemType File database/database.sqlite
```

Naujame `.env` nustatykite `APP_NAME=Aurora`, `APP_ENV=local`, `APP_URL=http://127.0.0.1:8000`, `APP_LOCALE=lt`, `APP_FALLBACK_LOCALE=en`, `APP_DEBUG=true` tik vietoje, `DB_CONNECTION=sqlite`. `DB_DATABASE` nurodykite absoliutų naujai sukurto SQLite failo kelią, naudodami `/` skyriklius. Palikite `DB_URL` nenustatytą. Tik šiai naujai kopijai generuokite raktą.

```powershell
php artisan key:generate
php artisan config:clear
php artisan migrate --seed
php artisan storage:link
```

Paleiskite dviejuose terminaluose:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

```powershell
npm.cmd run dev
```

Vite vietinis prievadas 5300, `predev` sugeneruoja skeleton šablonus. Atverkite `http://127.0.0.1:8000/lt`. Nauja paskyra kuriama po nuostatų apklausos. Numatytoje `.env.example` konfigūracijoje paštas registruojamas į logą (`MAIL_MAILER=log`); vietinę el. pašto patvirtinimo nuorodą naudokite tik su savo testine paskyra. Nesiųskite testinių laiškų realiems gavėjams. Jei reikia administratoriaus demonstracijos, priskirkite `admin` rolę tik savo atskirai sintetinei paskyrai per patikimą vietinę administratoriaus procedūrą; seederis naudotojams rolės automatiškai nesuteikia. Tiksliai patikrintai paskyrai `php artisan tinker` galima vykdyti:

```php
$user = \App\Models\User::where('email', 'demo-admin@example.test')->firstOrFail();
$user->assignRole('admin');
```

Šį pavyzdį vykdyti tik atskiroje demo DB, prieš tai sukūrus atitinkamą testinę paskyrą. Prisijungimo duomenų neįrašyti į repozitoriją.

## 3. Testai ir build

Esamoje kūrimo kopijoje galima kartoti patikras. `tests/TestCase.php` reikalauja `testing`, SQLite `:memory:`, be DB URL ir be cached config. Įprasta duomenų bazė nėra testų taikinys. `tests/e2e/run.mjs` sukuria laikiną kopiją, atskirą DB ir vietinius 18081/15300 serverius. `tests/Audit/run-fresh-install.mjs` atskirai patikrina migraciją ir reseed. Testų aplinkos paruošimas pakartotinai naudoja įdiegtas priklausomybes.

```powershell
php artisan test
vendor/bin/phpstan analyse --level=10
node --test tests/e2e/mascot-scene-loading.unit.mjs tests/e2e/admin-reward-skeletons.unit.mjs
node tests/Audit/run-fresh-install.mjs
node tests/e2e/run.mjs
```

Jei saugomas bendras CDE regresijos paleidiklis `run-final-regression.mjs`, naudokite `node run-final-regression.mjs`. Įtraukiamos visos aukščiau minėtos patikros ir izoliuotas Vite build. Ataskaitos laikomos `test-results/aurora-final/`; Playwright rezultatai `test-results/aurora-e2e/`. HTML ataskaita atveriama `npx.cmd playwright show-report playwright-report/aurora-e2e`. Ataskaitų katalogų, `.env`, duomenų bazės, ZIP, vartotojų failų ir laikinų diegimo skriptų nekomitinti.

Įprastas `npm.cmd run dev` lieka kūrimo režimu. Produkcinis `npm.cmd run build` naudoja `prebuild` skeleton eksportą ir Vite išteklių paketą; vykdyti demo ar atskiroje patikros kopijoje, jei nenorite keisti darbo aplinkos.

## 4. Periodinės užduotys

`routes/console.php` registruoja pranešimų atnaujinimą kas valandą (`aurora:notifications:refresh`), sąveikų valymą kasdien (`aurora:interactions:prune`), paskyros išteklių valymą kas valandą (`aurora:accounts:purge-assets`) ir autentifikavimo duomenų valymą kas valandą (`aurora:privacy:prune-auth`). Vietinei demonstracijai, jei reikia, naudokite `php artisan schedule:work` papildomame terminale. Viešoje aplinkoje reiktų suplanuoto `schedule:run`, patikrintos eilės konfigūracijos ir darbuotojo, jei naudojama asinchroninė eilė.

## 5. Jau esanti DB ir viešo diegimo ribos

Esamos DB pirmiausia atsarginė kopija. Nenaudoti `migrate:fresh`, `migrate:reset`, `migrate:rollback` ar `db:seed` kaip įprasto atnaujinimo procedūros. Baseline tikrina senų migracijų istoriją ir fizinę schemą; žr. [baseline aprašą](../database/L82B3B-baseline-activation.md). Šiuo metu registracija kode apribota `local` / `testing` aplinkomis; viešai jos neįjungti keičiant `APP_ENV` į `local`. Viešam diegimui būtinos papildomos sąlygos nurodytos [RELEASE.md](RELEASE.md).
