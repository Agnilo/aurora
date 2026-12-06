# Sistemos verifikacija – 2026-12-06

Šaltiniai: naudotojos pateikti `aurora-final.zip` (`summary.json`, `php-tests.log`, `phpstan.log`, `js-unit.log`, `fresh-install.json`, `browser-regression.log`), pradiniai `aurora-e2e.zip` ir pakartotiniai `aurora-e2e(1).zip` naršyklės auditų JSON. Ataskaitos apibendrintos be asmeninių katalogų kelių ir neįtraukiant originalių žurnalų į Git.

## 1. Pilna regresija prieš galutines UI pataisas

Ataskaitoje įrašytas commit: `68067cd60353d576143a1ca3ec79c2044c61a1b8`. Vietinė darbinė kopija taip pat turėjo regresijos aplinkos pataisas, todėl commit identifikatorius nėra visų vykdyto medžio baitų kontrolinė suma. Pradžia 20:33:27, pabaiga 20:39:48 Lietuvos laiku; trukmė apie 6 min. 21 sek.

| Etapas | Faktinis rezultatas | Trukmė |
|---|---|---:|
| PHPUnit Unit + Feature | 490 praėjo; 10 039 assertions | 75,68 s (testų laikas) |
| PHPStan, level 10 | 179 failai; 0 klaidų | 2,05 s (etapas) |
| Node unit | 5 praėjo; 0 nepraėjo | 0,14 s (etapas) |
| Švari SQLite instaliacija | Migracijos, seed, pakartotinis seed – praėjo | 31,00 s |
| Vite build ir naršyklės regresija | Build sėkmingas; 42 Playwright testai praėjo | 271,28 s (visas etapas) |

42 Playwright testai apima 19 funkcinių scenarijų, 3 etinio žaidybinimo patikras, 17 axe skenavimų ir 3 privatumo patikras. Axe inventorizacijos režimo testo sėkmė reiškia sėkmingai atliktą skenavimą, ne pažeidimų nebuvimą. Testuojami sintetiniai duomenys izoliuotoje Chromium aplinkoje, ne realių naudotojų elgesys.

## 2. Švarios instaliacijos rezultatai

| Rodiklis | Rezultatas |
|---|---:|
| SQLite versija | 3.53.4 |
| Aplikacijos lentelės (be migracijų registro) | 62 |
| Aiškiai apibrėžti indeksai | 67 |
| Katalogo lentelės | 23 |
| Katalogo įrašai | 4 813 |
| Kalbos | 2 |
| Vertimų grupės / vertimai | 44 / 4 566 |
| Gyvenimo kategorijos | 4 |
| Apklausos klausimai | 16 (4 nuostatų ir 12 motyvaciniai) |
| Ženkliukų įrašai / patikrinti paveikslėliai | 27 / 27 |
| Palydovo katalogo įrašai / patikrinti PNG | 69 / 90 |
| Lygių konfigūracijos intervalai | 7 |
| XP taisyklės / monetų konfigūracijos įrašai | 3 / 12 |
| Užsienio raktų pažeidimai | 0 |
| SQLite integrity check | ok |
| Naudotojai po pradinio seed | 0 |

Pakartotinis seed nepakeitė audituoto katalogo ir vaizdų momentinės būsenos. Abiejų būsenų SHA-256: `ab29c1df29fa91a3bee7e5f04cada99cfa7eefd4072f34e39cd7cfeeadf250d0`. Tai konkrečios patikros momentinės būsenos reikšmė, ne visos aplikacijos kontrolinė suma. Vite build sugeneravo 47 skeleton šablonus. Priklausomybės buvo pakartotinai naudojamos iš įdiegtos aplinkos; nebuvo naujai tikrinamas jų parsisiuntimas iš paketų registrų.

## 3. Prieinamumas ir privatumas prieš ir po UI pataisų

| Rodiklis | Prieš | Po |
|---|---:|---:|
| Axe skenavimų | 17 | 17 |
| Pažeistų taisyklių instancijos | 1 | 0 |
| Pažeisti elementai (kalendoriaus kontrastas) | 8 | 0 |
| Neužbaigtos taisyklių instancijos (`incomplete`) | 31 | 29 |
| Išorinių HTTP užklausų grupės | 0 | 0 |
| Išoriniai WebSocket ryšiai | 0 | 0 |
| Išorinių išteklių nuorodos | 0 | 0 |
| Nutrūkusios vietinės užklausos | 8 | 11 |

Po pataisymų 29 `incomplete` instancijos: 17 `color-contrast`, 12 `label-content-name-mismatch`. Tai rankinio vertinimo atvejai, ne 29 patvirtintos klaidos. Visos 11 pakartotinės privatumo patikros nutrūkusios užklausos yra pranešimų atnaujinimo / peržiūros `net::ERR_ABORTED`. Tikėtina priežastis – navigacija vykstant asinchroninei užklausai, tačiau priežastinis ryšys nėra įrodytas. Pakartotinis archyvas rodo 17 prieinamumo ir 3 privatumo ataskaitas, be nepavykusių testų (`.last-run.json`).

Pataisytas kalendoriaus kontrastas, patikslinta profilio mygtuko prieinama žymė, pašalinta netinkama onboarding ARIA nuoroda, patikslinta palydovo likučio semantika ir pakeista viena neapibrėžta vertimo nuoroda. Pakeitimai įkelti commit `0064386026a1d19b7f1dc0383919c6edf96d4a67`. Po jų atlikta tik tikslinė naršyklės patikra; 490 PHP testų ir pilnas 42 scenarijų rinkinys nėra naujai vykdyti būtent šio commit pagrindu.

## 4. Interpretacija bakalauro darbui

Rezultatai patvirtina, kad patikrinti sistemos scenarijai ir nurodyta švarios instaliacijos procedūra sėkmingai įvykdyti. Jie nepagrindžia išvados, jog sistema didina realių naudotojų motyvaciją, yra be klaidų, atitinka visus WCAG kriterijus arba yra parengta viešam diegimui. Demonstraciniai profiliai, atlygių reikšmės ir testinės paskyros yra sintetiniai. Testų skaičius nėra kodo aprėpties procentas. Nebuvo atliekamas empirinis naudotojų tyrimas.

Pakartojimo komandos ir aplinkos saugos sąlygos – [INSTALLATION.md](INSTALLATION.md). Prieš viešą naudojimą atliktinos patikros – [RELEASE.md](RELEASE.md).
