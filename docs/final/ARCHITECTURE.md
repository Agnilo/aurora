# Sistemos architektūra ir realizacija

2026-12-06 | Kodo revizija `0064386026a1d19b7f1dc0383919c6edf96d4a67`.

## 1. Paskirtis ir architektūrinis sprendimas

Aurora yra modulinė monolitinė interneto sistema. Viena Laravel programa aptarnauja naršyklės užklausas, vykdo veiklos taisykles ir naudoja SQLite duomenų bazę. Tai nėra mikroservisų architektūra ar atskira SPA. Blade formuoja HTML, o JavaScript papildo sąsają daliniais atnaujinimais, veiklų žymėjimu, kalendoriaus navigacija, laikmačiu, pranešimais ir palydovo redaktoriumi. Vite sujungia išteklius iš `resources/`.

```mermaid
flowchart TD
  U[Naudotojas] --> B[Naršyklė: Blade HTML, CSS, JS]
  A[Administratorius] --> B
  B -->|HTTP formos ir AJAX| R[Laravel maršrutai ir middleware]
  R --> C[Valdikliai: autorizacija ir validacija]
  C --> S[Veiklos servisai]
  S --> M[Eloquent modeliai ir DB užklausos]
  M --> D[(SQLite)]
  S --> C
  C -->|HTML arba JSON| B
  D --> T[TranslationService ir t helper]
  T --> C
  J[Artisan suplanuotos užduotys] --> S
```

Maršrutai apibrėžti `routes/web.php`, `routes/admin.php`, `routes/auth.php`, `routes/coin-rewards.php`. `bootstrap/app.php` registruoja kalbos, saugumo antraščių, validacijos, dienų serijų sinchronizavimo, onboarding ir savanoriško sąveikų registravimo middleware. Spatie role middleware riboja administravimo prieigą. Naudotojo duomenims būtina ir konkretaus objekto nuosavybės patikra, ne vien prisijungimas.

## 2. Moduliai

| Modulis | Atsakomybė / realizacijos orientyras |
|---|---|
| Paskyra | Registracija po pradinės apklausos, autentifikacija, slaptažodžiai, profilio duomenys; `RegisteredUserController`, `ProfileController` |
| Planavimas | `GoalController`, `TaskController`, `HabitController`, `TaskService`, `HabitService`; tikslai, etapai, užduotys ir pasikartojantys įpročiai |
| Pažanga | `DashboardService`, `PersonalProgressController`, `CalendarController`; veiklos ir atlygių statistika, laikotarpių atskyrimas |
| Žaidybinimas | `PointsService`, `GamificationService`, `LevelsService`, `CoinRewardService`, `BadgeAwardingService` |
| Personalizavimas | `app/Services/Preferences/`; nuostatos, HEXAD, rekomendacijos ir grįžtamasis ryšys |
| Susikaupimas | `FocusController`; sesijos, pauzė, tęsimas, istorijos eksportas |
| Bendruomenė | `LeaderboardService`, `LeaderboardController`; pasirenkamas dalyvavimas, bendri rodikliai |
| Palydovas | `MascotController`, palydovo katalogas, sluoksnių pasirinkimas ir pirkimai |
| Pranešimai | Pranešimų nuostatos, priminimai, skaitymas ir atšaukimas; `aurora-notifications.js` |
| Privatumas | Asmens duomenų eksportas, paskyros šalinimas, sąveikų ir agreguotos statistikos pasirinkimai |
| Administravimas | Katalogų, naudotojų, vertimų, žaidybinimo parametrų ir apklausos tekstų valdymas |
| Lokalizavimas | `TranslationService`, `app/Helpers/translation_helpers.php`; LT/EN, duomenų bazė, cache, CSV importas ir eksportas |

## 3. Veiklos modelis

Tikslas gali turėti etapus ir tiesiogines užduotis. Užduotis gali būti savarankiška arba susieta su tikslu; etapas yra neprivalomas. Įprotis yra savarankiškas modelis, ne užduoties potipis: jis gali būti susietas su tikslu, tačiau turi periodą ir atskirus atlikimo įrašus. Pasirinkto tikslo kategorija paveldima, kai veikla siejama su tikslu. Kategorijos duomenų bazėje kai kur nullable dėl istorijos bei FK šalinimo elgsenos; tai nereiškia, kad formos leidžia kurti veiklą be reikalaujamos kategorijos.

Kiekybinė veikla turi tikslinį kiekį, vienetą ir žingsnį. Atlikimas užregistruojamas pasiekus slenkstį; sumažinus kiekį žemiau slenksčio atlikimas atšaukiamas. Įpročių atlikimas siejamas su konkrečiu periodu. Savaitės įprotis nėra papildomas kiekvienos dienos įprotis. Tikslo ir etapo pažanga skaičiuojama pagal įtrauktų užduočių atlikimo santykį, suapvalintą žemyn procentais; jei užduočių nėra, pažanga 0.

## 4. Atlygių skaičiavimas

Sistemos XP režimo numatytosios užduoties sunkumo reikšmės: 5, 10 ir 20 XP. Administratorius gali jas konfigūruoti. Rankiniame režime saugoma naudotojo reikšmė, o pritaikomi galiojantys konteksto bonusai. Keičiant režimą, atnaujinamos atviros veiklos ir įpročių numatytos reikšmės; užbaigtų užduočių istorinis XP nekeičiamas dėl nuostatų pakeitimo.

Užbaigus etapą arba tikslą, papildomas XP pagal numatytą daugiklį yra `max(0, floor(S × (m − 1)))`, kur S – faktiškai užregistruotas priklausančių užduočių XP, m – 1,2 etapui ir 1,3 tikslui (jei nėra konfigūracijos pakeitimo). Realizacija apvalina tarpinę reikšmę iki 8 skaitmenų po kablelio prieš `floor`, kad išvengtų slankiojo kablelio paklaidos. Tikslui neįskaičiuojamos etapų premijos ir įpročių XP. Galima administratoriaus fiksuota premija.

Bendras XP perskaičiuojamas pagal `points_log`, o lygiai nustatomi pagal kumuliacinius slenksčius. `LevelsService` paskirsto intervalo XP tarp jo lygių naudodamas kosinuso kreivės korekciją ±25 %, tada apvalina iki sveiko skaičiaus (mažiausiai 1 XP). Jau pasiektas lygis nesumažinamas atšaukus veiklos atlikimą. `levelProgress()` rodo pažangą esamo lygio intervale, apribotą 0–100 %, nekeisdamas sukaupto XP.

Monetų suteikimas idempotentiškas pagal `(user_id, award_type, awardable_id)`. Veiklos atlikimo atšaukimas gali panaikinti XP įrašą, bet neleidžia pakartotinai gauti tos pačios monetų premijos. Serijos skaičiuoja aktyvumo dienas, ne veiklų skaičių. Ženkliukai ir monetų išlaidos valdomi atskiromis taisyklėmis. Žaidybinimo matomumas nėra atlygių skaičiavimo taisyklė.

```mermaid
flowchart LR
  A[Atlikimo būsenos pakeitimas] --> B[Validacija ir nuosavybė]
  B --> C[Transakcija]
  C --> D[XP istorijos sinchronizavimas]
  C --> E[Monetos ir serijos]
  C --> F[Tikslo ir etapo pažanga]
  D --> G[Bendras ir kategorijų XP]
  G --> H[Lygiai ir ženkliukai]
  H --> I[Atlikimo pranešimai]
  E --> I
  P[Nuostatos ir aktyvus profilis] --> I
```

## 5. Personalizavimas

Nuostatos (pateikimo režimas, XP režimas, dienų serijos, kategorijos) atskirtos nuo motyvacinio profilio. Nuostatų sprendimas: individualus pasirinkimas → pradinė apklausa → numatytoji reikšmė. HEXAD trumpą realizaciją sudaro 12 klausimų, du kiekvienam iš šešių tipų, atsakymas 1–7 ir balas 2–14. Išsaugomi visi balai ir versijos. Dashboard atrenka iki trijų vienodai aukščiausių tipų; ryškaus grįžtamojo ryšio ir bendruomenės akcentams – iki dviejų. Daugiau lygiųjų lemia neutralų pateikimą. Paslėptas režimas slopina žaidybinius akcentus. Visas taisykles žr. [B.8 dokumentacijoje](../personalization/README.md).

Refleksija turi pirmenybę prieš profilio rekomendacijas; „Niekas“ ir „Nežinau“ nėra perrašomi. Savanoriška sąveikų statistika skaičiuoja 15 min. aktyvumo intervalus, ne puslapio peržiūras ar motyvaciją. Duomenų saugojimo laikotarpis – 90 dienų. Motyvacinis profilis nėra automatiškai keičiamas pagal sąveikas.

## 6. Saugumo ir privatumo ribos

Serveris validuoja įvestis, taiko autentifikaciją, administravimo roles, objektų nuosavybės patikras, užklausų dažnio ribojimą bei CSRF apsaugą; svarbūs būsenos pakeitimai transakciniai. Viešas profilis šiame projekte reiškia kitam prisijungusiam naudotojui rodomą profilį, priklausomai nuo privatumo nuostatų. Bendruomenės dalyvavimas ir sąveikų rinkimas neprivalomi. Automatizuotas testavimas nėra penetracijos testas, o naršyklės privatumo patikra nėra visapusiškas teisinės atitikties vertinimas.
