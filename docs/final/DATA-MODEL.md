# Duomenų modelis

Fizinės schemos šaltinis: [`database/baseline/aurora-sqlite.sql`](../../database/baseline/aurora-sqlite.sql), revizija `0064386026a1d19b7f1dc0383919c6edf96d4a67`. Žemiau – konceptualiai suskirstytas loginis modelis, o ne naujas SQL. 62 aplikacijos lentelės, 67 aiškiai apibrėžti indeksai (neįtraukiant Laravel migracijų registro ir SQLite vidinių objektų).

## 1. Pagrindinis veiklos modelis

```mermaid
erDiagram
 USERS ||--o{ GOALS : turi
 USERS o|--o{ TASKS : turi
 USERS ||--o{ HABITS : turi
 CATEGORIES o|--o{ GOALS : grupuoja
 CATEGORIES o|--o{ TASKS : grupuoja
 CATEGORIES o|--o{ HABITS : grupuoja
 GOALS ||--o{ MILESTONES : skirstomas
 GOALS o|--o{ TASKS : sieja
 MILESTONES o|--o{ TASKS : sieja
 GOALS o|--o{ HABITS : sieja
 TASKS o|--o{ HABITS : saltinis
 HABITS ||--o{ HABIT_COMPLETIONS : periodai
```

Diagrama atspindi fizinių FK galimą null reikšmę. Programos kūrimo formose veiklos turi savininką ir reikalaujamą kategoriją. Tikslą pašalinus jo etapai bei susietos užduotys šalinamos, susietų įpročių `goal_id` tampa null. XP istorijos tvarkymą papildomai užtikrina servisai. `points_log.goal_id` ir `milestone_id` yra loginės nuorodos be fizinio FK; negalima jų vaizduoti kaip DB garantuojamų FK.

## 2. Personalizavimas ir atlygių modelis

```mermaid
erDiagram
 USERS ||--o{ USER_ASSESSMENTS : istorija
 USERS ||--o| USER_PREFERENCES : nuostatos
 USER_ASSESSMENTS o|--o{ USER_PREFERENCES : aktyvus_profilis
 USER_ASSESSMENTS ||--o{ USER_ASSESSMENT_ANSWERS : atsakymai
 ASSESSMENT_QUESTIONS ||--o{ USER_ASSESSMENT_ANSWERS : klausimas
 USERS ||--o{ WEEKLY_REFLECTIONS : savaites
 USERS ||--o| INTERACTION_PREFERENCES : pasirinkimas
 INTERACTION_PREFERENCES ||--o{ INTERACTION_BUCKETS : intervalai
 USERS ||--o{ POINTS_LOG : xp
 USERS ||--o{ USER_COIN_AWARDS : monetos
 USERS ||--o{ USER_STREAKS : dienos
 USERS ||--o| USER_GAME_DETAILS : suvestine
 USERS ||--o{ CATEGORY_LEVELS : kategoriju_pazanga
 CATEGORIES ||--o{ CATEGORY_LEVELS : sritis
 BADGE_CATEGORIES ||--o{ BADGES : katalogas
 BADGES ||--o{ BADGE_USER : suteikimas
 USERS ||--o{ BADGE_USER : gauna
 USERS ||--o{ USER_MASCOT_ITEMS : nuosavybe
 MASCOT_ITEMS ||--o{ USER_MASCOT_ITEMS : elementas
 USERS ||--o| USER_MASCOTS : pasirinkimai
```

Aktyvios apklausos nuoroda turi FK į `user_assessments`; savininko atitikimas ir tinkamų balų validumas tikrinami servisuose. `user_preferences.active_assessment_id` pašalinus apklausą tampa null. `interaction_buckets` priklauso registravimo nuostatai, kurios panaikinimas pašalina intervalus, tačiau ne refleksijas.

## 3. Visų 62 lentelių grupės

| Grupė | Lentelės | Paskirtis |
|---|---|---|
| Paskyra, teisės ir privatumas (13) | `users`, `user_details`, `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`, `sessions`, `password_reset_tokens`, `legal_document_versions`, `user_legal_confirmations`, `account_asset_deletions`, `aggregate_statistics_consents` | Paskyros, rolės, sesijos, teisinių dokumentų versijos, šalinimas ir agreguotos statistikos pasirinkimas |
| Planavimas (12) | `categories`, `goals`, `milestones`, `tasks`, `habits`, `habit_completions`, `goal_priorities`, `goal_statuses`, `goal_types`, `task_priorities`, `task_statuses`, `task_types` | Veiklos, periodai, kategorijos ir klasifikatoriai |
| Žaidybinimas (12) | `points_log`, `user_game_details`, `category_levels`, `levels`, `xp_rules`, `bonus_contexts`, `bonuses`, `coin_reward_settings`, `user_coin_awards`, `user_streaks`, `badges`, `badge_categories` | XP istorija, konfigūracija, lygiai, monetų premijos ir ženkliukai |
| Ženkliukų ryšys (1) | `badge_user` | Gautų ženkliukų ryšys su naudotojais |
| Personalizavimas (7) | `assessment_questions`, `user_assessments`, `user_assessment_answers`, `user_preferences`, `weekly_reflections`, `interaction_preferences`, `interaction_buckets` | Apklausos, istorija, nuostatos ir pasirinkta statistika |
| Palydovas (4) | `mascot_items`, `mascot_character_defaults`, `user_mascot_items`, `user_mascots` | Katalogas, pradiniai sluoksniai, nuosavybė ir pasirinkta išvaizda |
| Papildomos funkcijos (5) | `community_participants`, `focus_preferences`, `focus_sessions`, `notification_preferences`, `notifications` | Bendruomenė, laikmatis ir pranešimai |
| Lokalizavimas (3) | `languages`, `translation_groups`, `translations` | LT/EN raktų reikšmės ir administravimas |
| Infrastruktūra (5) | `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` | Laravel podėlis ir užduočių eilės |

## 4. Svarbūs vientisumo invariantai

- Viena veiklos monetų premija vienam naudotojui ir premijos objektui; įpročio įrašas susietas su periodu. XP ir monetų operacijos skirtingos paskirties.
- `user_coin_awards.awardable_id` yra loginis įvairių premijos objektų identifikatorius, ne vienos lentelės FK.
- Vertimų raktai susiejami pagal grupę, raktą ir kalbos kodą; `translations` neturi FK į `languages` ar `translation_groups`. Administravimo servisas ir katalogo validacija užtikrina nuoseklumą.
- Palydovo sluoksnių keliai saugomi kataloge; numatytosios reikšmės susiejamos pagal veikėjo tipą, slot ir elemento raktą. Vaizdo failai nėra BLOB stulpeliai.
- SQLite baseline patikrina schemos kontrolinę sumą ir istorinių migracijų sąrašą prieš prijungiant seną DB. 89 istorinės migracijos saugomos archyve, jų iš naujo vykdyti negalima. Pradinės schemos destruktyvus rollback nenumatytas.

Žr. [baseline aktyvavimo aprašą](../database/L82B3B-baseline-activation.md). Faktinės švarios instaliacijos reikšmės pateiktos [VERIFICATION.md](VERIFICATION.md).
