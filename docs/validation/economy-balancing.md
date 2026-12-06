# Aurora – žaidybinimo ekonomikos balansavimo vertinimas (A.10)

## Tikslas ir metodas

Deterministinis scenarijų modelis skirtas patikrinti, kaip pakeistos numatytosios XP ir monetų taisyklės veikia skirtingo aktyvumo atveju. Tai nėra empirinis tyrimas, realių naudotojų stebėjimas ar motyvacijos poveikio įrodymas. Modelis naudoja fiksuotą A.1 pradinės konfigūracijos ir A.2–A.7 pakeistos konfigūracijos atvaizdą; neskaito veikiančios SQLite duomenų bazės. Jeigu administratorius pakeičia taisykles, rezultatai gali skirtis.

## Scenarijai

| Profilis | Aktyvios dienos per savaitę | Užduotys per aktyvią dieną (L/V/S) | Įpročiai (L/V/S) | Naujas bazinis XP/d. |
|---|---:|---|---|---:|
| Ramus | 3 | 1/0/0 | 1/0/0 | 10 |
| Reguliarus | 5 | 1/1/0 | 1/0/0 | 20 |
| Kasdienis | 7 | 0/2/0 | 1/0/0 | 25 |
| Aktyvus | 6 | 1/2/1 | 1/1/0 | 60 |

L/V/S – lengvas, vidutinis, sunkus. Pirmoji diena – pirmadienis. Aktyvios dienos eina iš eilės nuo savaitės pradžios. Kiekvienas scenarijus pradedamas nuo 0 XP, 0 monetų ir 1 lygio. Veiklos baigiamos vieną kartą, neatšaukiamos, įpročiai laikomi kasdieniais. Nėra pirkimų. Atskirai modeliuojamos užduotys ir įpročiai; tikslų, etapų premijos ir ženkliukai neįtraukiami, kad bazinių veiklų palyginimas būtų vienodas. Scenarijai nėra naudotojų tipų (HEXAD) klasifikacija.

## Taisyklės

| Parametras | Prieš | Po |
|---|---|---|
| Sistemos XP už L/V/S veiklą | 5/15/40 | 5/10/20 |
| Monetos už užduotį / įprotį | 2/1 | 1/1 |
| Monetos už etapą / tikslą (neįtrauktos į scenarijų) | 5/10 | 3/5 |
| Serijų XP (1, 2, 3, 5, 7, 14, 30, 60 d.) | 5, 5, 5, 10, 15, 30, 60, 100 | Tie patys |
| Serijų monetos | 5, 5, 5, 10, 15, 30, 60, 100 | 2, 2, 2, 3, 5, 8, 12, 20 |
| Maksimalus bendras lygis | 19 | 34 |
| XP pasiekti maksimalų lygį | 6 150 | 36 100 |
| Katalogo mokamų elementų suminė kaina | 670 | 735 |

Lygių intervalo kiekvieno perėjimo XP poreikis: `max(1, round((X/n) * (1 - 0.25*cos(pi*i/(n-1)))))`, kai n > 1, X – intervalo XP, i – lygio indeksas nuo 0, n – lygių skaičius intervale. Kai n = 1, taikomas intervalo XP be modifikatoriaus. Slenksčiai kaupiami. Atlygis skiriamas už naujai pasiektą lygį, ne už pradinį 1 lygį. Pasiekus didžiausią sukonfigūruotą lygį, XP kaupimas gali tęstis, tačiau lygis nebedidėja. Serijų premijos suteikiamos tik pirmą kartą pasiekus kiekvieną taisyklę; praleista diena nutraukia seriją.

## Rezultatai

| Profilis | Dienos | Aktyvios d. | XP prieš → po | Lygis prieš → po | Monetos prieš → po |
|---|---:|---:|---:|---:|---:|
| Ramus | 7 | 3 | 45 → 45 | 1 → 1 | 24 → 12 |
| Ramus | 30 | 14 | 155 → 155 | 2 → 2 | 57 → 39 |
| Ramus | 90 | 39 | 405 → 405 | 4 → 4 | 132 → 99 |
| Ramus | 365 | 157 | 1585 → 1585 | 9 → 9 | 536 → 385 |
| Reguliarus | 7 | 5 | 150 → 125 | 2 → 2 | 50 → 29 |
| Reguliarus | 30 | 22 | 575 → 465 | 5 → 5 | 145 → 100 |
| Reguliarus | 90 | 65 | 1650 → 1325 | 10 → 8 | 450 → 259 |
| Reguliarus | 365 | 261 | 6550 → 5245 | 19 → 17 | 2630 → 1007 |
| Kasdienis | 7 | 7 | 285 → 215 | 3 → 3 | 75 → 45 |
| Kasdienis | 30 | 30 | 1180 → 880 | 8 → 7 | 320 → 169 |
| Kasdienis | 90 | 90 | 3380 → 2480 | 14 → 12 | 980 → 434 |
| Kasdienis | 365 | 365 | 13005 → 9355 | 19 → 22 | 3355 → 1489 |
| Aktyvus | 7 | 6 | 595 → 385 | 5 → 4 | 95 → 60 |
| Aktyvus | 30 | 26 | 2495 → 1585 | 12 → 9 | 485 → 230 |
| Aktyvus | 90 | 78 | 7435 → 4705 | 19 → 16 | 2105 → 667 |
| Aktyvus | 365 | 313 | 29760 → 18805 | 19 → 28 | 4455 → 2377 |

## Monetų šaltiniai po 365 dienų

| Profilis | Veiklos | Serijos | Lygiai | Iš viso |
|---|---:|---:|---:|---:|
| Ramus | 314 | 6 | 65 | 385 |
| Reguliarus | 783 | 9 | 215 | 1007 |
| Kasdienis | 1095 | 54 | 340 | 1489 |
| Aktyvus | 1878 | 9 | 490 | 2377 |

## Parduotuvės prieinamumas

Pirmoji kalendorinė diena, kai sukaupta bent nurodyta suma (be ankstesnių išlaidų):

| Kaina | Ramus | Reguliarus | Kasdienis | Aktyvus |
|---:|---:|---:|---:|---:|
| 10 | 3 | 2 | 2 | 2 |
| 15 | 9 | 3 | 3 | 2 |
| 20 | 15 | 4 | 3 | 2 |
| 25 | 15 | 5 | 5 | 3 |
| 35 | 24 | 9 | 7 | 4 |
| 40 | 31 | 10 | 7 | 4 |
| 735 | >365 | 261 | 164 | 100 |

735 monetos – bendra abiejų personažų tipams skirto mokamo katalogo kaina, ne privalomas išlaidų tikslas. Personažų suderinamumas, pirkimo pasirinkimai ir individualūs administratoriaus pakeitimai gali pakeisti konkretaus naudotojo išlaidas.

## Integracinio testavimo pagrindimas

A.9 `tests/Feature/EconomyIntegrationTest.php` naudoja tikrąsias atnaujinto katalogo reikšmes per Laravel testavimo duomenų bazę. Pirmasis scenarijus patikrina užduotis, etapus, tikslus, įpročius, serijas, lygius ir pakartotinį įvykdymą. Pagal patvirtintą scenarijų pasiekta 88 XP, 23 monetos ir 2 lygis. Atšaukus tikslo paskutinę užduotį XP sumažėja iki 58, o monetos ir lygis išlieka. Atkūrus užduoties įvykdymą, XP vėl 88, monetos lieka 23. Antrasis scenarijus patikrina 123 XP rankiniu režimu bei visas 16 monetų už 16 užduočių per vieną dieną. Naudotoja patvirtino, kad po A.9 pataisos testai ir statinė analizė praėjo; šiame dokumente testai nebuvo vykdyti dar kartą.

## Vertinimas ir ribotumai

- Reguliaraus scenarijaus progresija per 365 dienas pasiekia 17 lygį, o aktyvaus – 28 lygį. Pradinėje konfigūracijoje abu pasiekia 19 lygio ribą. Nauja progresija suteikia daugiau pasiekiamų lygių.
- Monetų pasiūla sumažėja, bet modeliuojant net retesnį naudojimą pirmas 10 monetų elementas pasiekiamas trečią dieną.
- Aktyvaus scenarijaus monetų suma per 100 dienų viršija viso esamo mokamo katalogo vertę. Tai gali būti argumentas ateityje papildyti katalogą, tačiau nėra priežastis riboti naudotojo aktyvumą.
- Rankinis XP režimas išlaiko naudotojo autonomiją. Dienos XP ir monetų limitai nenustatyti.
- Simuliacijos neparodo realaus naudotojų elgesio, pasitenkinimo ar motyvacijos pokyčių. Rezultatai priklauso nuo fiksuoto veiklų ritmo ir pasirinktų taisyklių. Jie naudojami techniniam balansui įvertinti, ne empirinėms išvadoms.

## Atkuriamumas

Iš projekto šaknies paleisti `php scripts/simulate-economy.php`. CSV išvestį generuoti `php scripts/simulate-economy.php --csv`. Skriptas nekeičia duomenų bazės ir neturi Laravel priklausomybių. `docs/validation/economy-simulation.csv` yra tuo pačiu skriptu sugeneruotas rezultatų rinkinys. PHP sintaksė ir pakartotinio vykdymo rezultatai patikrinti.
