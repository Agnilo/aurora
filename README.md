# Aurora

**Gamifikuota gyvensenos sistema** – bakalauro darbo „Gamifikuotos gyvensenos sistemos kūrimas“ programinė realizacija.

Aurora skirta asmeniniams tikslams, užduotims ir įpročiams planuoti, pažangai stebėti bei pasirenkamai žaidybinimo patirčiai pritaikyti. Naudotojo pasirinkimai ir motyvacinis profilis lemia sąsajos akcentus; jie nėra asmenybės diagnozė ir nekeičia jau sukauptų atlygių istorijos.

## Technologijos

PHP ^8.2, Laravel 12.75.0, SQLite, Eloquent, Blade, Vite 6.4.6, Bootstrap 5.3.3, Alpine.js 3.15.1, Lucide. Vertimai valdomi duomenų bazėje (LT ir EN). Tikslios priklausomybių versijos nustatytos `composer.lock` ir `package-lock.json`.

## Dokumentacija

| Dokumentas | Paskirtis |
|---|---|
| [Architektūra](docs/final/ARCHITECTURE.md) | Sistemos sluoksniai, moduliai ir pagrindiniai algoritmai |
| [Duomenų modelis](docs/final/DATA-MODEL.md) | Lentelių grupės, loginė ER diagrama ir vientisumas |
| [Reikalavimų atsekamumas](docs/final/REQUIREMENTS.md) | Realizuotų funkcijų ir patikrų sąsajos |
| [Testavimo rezultatai](docs/final/VERIFICATION.md) | Faktiniai regresijos ir švarios instaliacijos rezultatai |
| [Paleidimas](docs/final/INSTALLATION.md) | Saugi vietinė instaliacija, demonstracija ir diegimo ribos |
| [Versijos fiksavimas](docs/final/RELEASE.md) | Patikrinta kodo revizija ir likusios publikavimo sąlygos |
| [Personalizavimas](docs/personalization/README.md) | Išsamios HEXAD ir nuostatų taisyklės |
| [Personalizavimo demonstracija](docs/personalization/DEMO.md) | Sintetiniai demonstraciniai scenarijai |

## Būsena

Vietinė bakalauro darbo demonstracinė versija. 2026-12-06 pilnoje regresijoje praėjo 490 PHP testų, 5 JS testai ir 42 naršyklės testai; PHPStan 10 lygis klaidų nenustatė. Po UI pataisymų atlikta atskira prieinamumo ir privatumo patikra. Tiksli aprėptis ir apribojimai – testavimo dokumente.

**Tai nėra viešai parengta paslauga.** Registracija leidžiama vietinėje ir testavimo aplinkoje; teisiniai dokumentai yra juodraščiai. Trečiųjų šalių licencijos ir vaizdų kilmė nagrinėjamos `THIRD_PARTY_NOTICES.md` ir `docs/licensing/`. Laravel karkaso MIT licencija savaime nenustato Aurora autorinio kodo licencijos.
