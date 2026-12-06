# Aurora – personalizavimo realizacija ir patikrinimas

2026-12-06 | B.8 | Techninė projekto dokumentacija

Ši dokumentacija aprašo B.1–B.7 etapų realizaciją, remiantis `Agnilo/aurora` saugykloje patikrintais servisais, šablonais ir testais. Demonstraciniai duomenys yra sintetiniai. Jie skirti funkcionalumui pademonstruoti, o ne naudotojų motyvacijai empiriškai įvertinti.

## 1. Du nepriklausomi personalizavimo šaltiniai

- **Naudotojo nuostatos:** žaidybinimo matomumas, XP skaičiavimo režimas, dienų serijų matomumas, rodomos gyvenimo kategorijos. Kiekvieną nuostatą galima pasirinkti savarankiškai arba taikyti pagal pradinės apklausos rekomendaciją.
- **Motyvacinis profilis:** 12 klausimų, po du kiekvienam iš šešių HEXAD tipų. Kiekvienas atsakymas vertinamas nuo 1 iki 7, tipo balas yra dviejų atsakymų suma (2–14). Saugomi visi šeši balai, atsakymai, klausimyno ir skaičiavimo versijos bei aktyvaus profilio nuoroda. Pakartotinė motyvacinė apklausa sukuria naują įrašą; ji neperrašo pagrindinių naudotojo nuostatų.

Nuostatų pritaikymo prioritetas: individualus pasirinkimas → pradinės apklausos rekomendacija → sistemos numatytoji reikšmė. Numatyta: `subtle`, `manual`, serijos rodomos, visos kategorijos. Paslėpto žaidybinimo režimas slopina serijų rodymą neperrašydamas išsaugoto pasirinkimo. Pradinės apklausos rekomendacija paslėptam režimui normalizuojama į sistemos XP ir paslėptas serijas; individualus XP pasirinkimas gali būti kitoks.

### Duomenų ir servisų sąsajos

```mermaid
flowchart TD
  A[Pradinė nuostatų apklausa] --> B[UserAssessment: recommended_preferences]
  C[Individualios nuostatos] --> D[UserPreference]
  B --> E[SurveyPreferencesService]
  D --> E
  F[12 HEXAD klausimų] --> G[HexadScoringService]
  G --> H[UserAssessment: profile_scores]
  H --> I[MotivationProfileService]
  D --> I
  E --> J[Dashboard ir veiklų pateikimas]
  E --> K[TaskXpService]
  I --> L[AdaptiveGamificationService]
  L --> M[DashboardPersonalizationService]
  L --> N[AdaptiveFeedbackService]
  L --> O[LeaderboardService]
  M --> J
  M --> P[WeeklyRecommendationService]
  Q[Savaitinė refleksija] --> P
  R[Savanoriškai registruojami aktyvumo intervalai] --> P
```

`PreferenceUpdateService` transakcijoje taiko patvirtintas nuostatas. Keičiant XP režimą atsimenamos arba atkuriamos nebaigtų užduočių rankinės XP reikšmės; įpročių numatytosios reikšmės taip pat atnaujinamos. Užbaigtų užduočių atlygių istorija ir jau įrašytų įpročio periodų XP nėra perskaičiuojami dėl nuostatų keitimo.

## 2. HEXAD atrankos taisyklė

Kai nėra galiojančio administratoriaus nustatyto tipo, pirmiausia tikrinama, ar profilis turi tiksliai šešis sveikus balus intervale 2–14. Tada išrenkami visi didžiausią balą turintys tipai. Jei jų daugiau negu konkrečiam moduliui nustatyta riba, taikomas neutralus pateikimas; nėra atsitiktinio lygiųjų laimėtojo.

| Vienodai aukščiausių tipų | Dashboard | Motyvaciniai veiklos pranešimai | Bendruomenės akcentai |
|---|---|---|---|
| 1 | 1 | 1, tik ryškiu režimu | 1 |
| 2 | 2 | 2, tik ryškiu režimu | 2 |
| 3 | 3 | Neutralūs | Neutralūs |
| 4–6 | Neutralus | Neutralūs | Neutralūs |
| Nėra validžių balų | Neutralus | Neutralūs | Neutralūs |

Galiojantis administratoriaus `player_type_override` turi pirmenybę prieš balų atranką. Paslėptame režime visi trys moduliai atsisako HEXAD akcentų, įskaitant rankiniu būdu nustatytą tipą. Balai ir jų istorija nekeičiami. Riba yra Aurora realizacijos sprendimas, ne HEXAD metodikos reikalavimas.

## 3. Poveikis sąsajai

| Tipas (kodo raktas) | Dashboard kortelė | Duomenys / veiksmai | Prioritetinė sekcija ryškiu režimu |
|---|---|---|---|
| Filantropas (`philanthropist`) | Bendra pažanga | Dalyvaujančių bendruomenės narių užbaigtų tikslų skaičius, bendruomenė; srities nuoroda, kai tinkama sritis matoma | Tikslai |
| Bendrautojas (`socializer`) | Bendruomenė | Dalyvių skaičius, narių puslapis | Progresas |
| Laisvoji dvasia (`free_spirit`) | Tavo pasirinkimai | Mėgstamas aktyvus tikslas, tikslai, palydovo redaktorius | Tikslai |
| Pasiekimų siekėjas (`achiever`) | Artimiausias pasiekimas | Pradėtas aktyvus tikslas, progreso procentas, tikslų / progreso nuorodos | Tikslai |
| Žaidėjas (`player`) | Tavo apdovanojimai | Turimos monetos, palydovo redaktorius, ženkliukai | Progresas |
| Pokyčių iniciatorius (`disruptor`) | Išbandyk kitokią rutiną | Šiandienos dieninių įpročių atliktų ir suplanuotų skaičiai, įpročių valdymas | Įpročiai |

Tikslų kandidatų atranka neapsiriboja trimis pagrindinio sąrašo įrašais, tačiau gerbia rodomas kategorijas, naudotojo nuosavybę ir užbaigimo būseną. Bendruomenės skaitiniai rodikliai pateikiami tik dalyvaujančiam naudotojui; kitu atveju pateikiamas informacinis tekstas ir nuoroda. Dalyvavimas neprivalomas. Bendruomenės numatytasis skirtukas: vienam Žaidėjo tipui – savaitinė statistika, vienam Bendrautojo tipui – nariai, kitais atvejais – apžvalga; Filantropo tipas keičia asmeninės ir bendros pažangos akcentą. Aiškiai pasirinktas skirtukas turi pirmenybę.

| Savybė | Paslėptai | Santūriai | Ryškiai |
|---|---|---|---|
| HEXAD Dashboard kortelės | Ne | Taip, jei atrinkti tipai | Taip, jei atrinkti tipai |
| Sekcijų prioritetizavimas | Ne | Ne | Taip, jei atrinkti tipai |
| Veiklos atlikimo patvirtinimas | Taip | Taip | Taip |
| XP ir monetų toast pranešimai | Ne | Taip, kai atlygis teigiamas | Taip, kai atlygis teigiamas |
| Pasiekimo pateikimas | Be žaidybinio pranešimo | Toast | Modalas, su toast alternatyva, jei dialogas nepalaikomas |
| Animacijos | Ne | Ne | Taip, jei nėra sumažinto judesio nuostatos |
| HEXAD tekstas atlikus veiklą | Ne | Ne | Taip, jei atrinkti 1–2 tipai |

Standartinė Dashboard sekcijų tvarka: įpročiai, progresas, užduotys, tikslai. Ryškiu režimu prioritetinės sekcijos perkeliamos į pradžią, dubliuojamos sekcijos pašalinamos. Režimas keičia pateikimą, ne ekonomikos taisykles ir ne sukauptą istoriją.

## 4. Motyvacijos puslapis ir savaitinė refleksija

- Aktyvaus profilio šeši balai pateikiami radaro ir skaitinių rodiklių diagramomis. Rodoma iki 20 naujausių užbaigtų profilių; palyginimui reikia sutampančių klausimyno ir skaičiavimo versijų bei tinkamų balų.
- Refleksija saugoma pagal naudotoją ir savaitės pirmadienį. Naudotojas gali ją išsaugoti, keisti arba ištrinti ir be sąveikų registravimo.
- Rekomendacijos remiasi pasirinktos savaitės refleksija, o kai jos nėra – dabartiniu motyvaciniu profiliu, jei režimas ir tipų atranka leidžia. Atsakymų „Niekas“ ir „Nežinau“ HEXAD rekomendacijos neperrašo. Paslėpto režimo atveju su XP, ženkliukais ir palydovu susiję pasiūlymai nerodomi.
- Sąveikos registruojamos tik įjungus savanorišką registravimą; vienai sričiai skaičiuojamas daugiausia vienas aktyvumo intervalas per 15 min. Saugomos srities ir intervalo reikšmės, ne URL, laikas puslapyje ar kiekvienas paspaudimas. Duomenų aprėptis – 90 kalendorinių dienų. Išjungus registravimą ankstesni intervalai ištrinami, refleksijos išlieka. Dalinės saugojimo laikotarpio savaitės skaičiai rodomi statistikoje su paaiškinimu, bet ne rekomendacijų kortelėse.
- Aktyvumo skaičiai naudojami tik kaip rekomendacijos kontekstas; jie nenustato HEXAD balų ir nėra motyvacijos matas.

## 5. Realizacijos ir testų nuorodos

| Sritis | Pagrindiniai failai |
|---|---|
| Nuostatos | `app/Services/Preferences/SurveyPreferencesService.php`, `PreferenceUpdateService.php`, `CategoryVisibilityService.php`; `app/Services/TaskXpService.php` |
| Profilis | `app/Services/Preferences/HexadScoringService.php`, `MotivationProfileService.php`, `OnboardingAssessmentService.php` |
| Adaptyvus pateikimas | `app/Services/Preferences/AdaptiveGamificationService.php`, `DashboardPersonalizationService.php`, `AdaptiveFeedbackService.php`; `app/Services/DashboardService.php`, `LeaderboardService.php` |
| Pranešimai | `app/Services/CompletionCelebration.php`, `resources/js/aurora-system-toasts.js` |
| Refleksijos ir privatumas | `app/Services/Preferences/MotivationOverviewService.php`, `WeeklyReflectionService.php`, `WeeklyRecommendationService.php`; `app/Services/InteractionService.php` |

Testų paleidimas (projekto kataloge, izoliuotoje testinėje SQLite aplinkoje):

```powershell
php artisan test --filter=UserPersonalizationSettingsTest
php artisan test --filter=PersonalizationScenariosTest
php artisan test --filter=HexadPersonalization
php artisan test --filter=DashboardAdaptationTest
php artisan test --filter=DashboardRecommendationScopeTest
php artisan test --filter=AdaptiveFeedbackPolicyTest
php artisan test --filter=MotivationOverviewTest
php artisan test --filter=WeeklyRecommendationTest
php artisan test --filter=WeeklyReflectionTest
php artisan test --filter=InteractionStatisticsTest
php artisan test --filter=PersonalizationJourneyTest
php artisan test
vendor/bin/phpstan analyse --level=10
```

B.7 `PersonalizationJourneyTest` apima nuostatų pakeitimą, apklausos užpildymą, Dashboard rekomendacijas, užduoties atlygį, XP režimo atkūrimą, profilio pakartojimą, refleksijos prioritetą ir privatumą. Kiti testai tikrina atskiras taisykles bei ribinius atvejus. Naudotoja pranešė apie sėkmingus B.7 patikrinimus, tačiau šiame dokumente nepateikiami nepatikrinti viso rinkinio testų skaičiai. Dokumentavimo metu testai pakartotinai nepaleisti.

## 6. Vertinimo ribos

Automatiniai testai ir demonstracijos tikrina funkcinius reikalavimus, taisyklių nuoseklumą ir duomenų vientisumą. Jie neįrodo, kad žaidybinimas padidino realių naudotojų motyvaciją, pakeitė jų įpročius ar kad sutrumpintas klausimynas buvo atskirai psichometriškai validuotas. Šiame etape neatliekamas empirinis naudotojų tyrimas. Gynimui skirti scenarijai pateikti [DEMO.md](DEMO.md).
