# Realizuotų reikalavimų atsekamumas

Toliau pateikiami realizacijos pagrindu suformuluoti reikalavimai, skirti bakalauro darbo techninei daliai. Identifikatoriai FR ir NFR sukurti šiai suvestinei; jie nėra ankstesnio patvirtinto reikalavimų dokumento numeracija. Jei bakalauro tekste jau naudojama kita numeracija, ją reikia susieti su šia lentele, o ne deklaruoti, kad sutampa.

## Funkciniai reikalavimai

| ID | Realizuotas reikalavimas | Realizacijos vieta | Automatinės patikros pavyzdžiai |
|---|---|---|---|
| FR-01 | Užregistruoti naudotoją po pradinės nuostatų apklausos, prisijungti ir valdyti paskyrą | `RegisteredUserController`, `ProfileController`, auth maršrutai | `RegistrationTest`, `AuthenticationTest`, `ProfileTest`, `LegalRegistrationTest` |
| FR-02 | Kurti, redaguoti ir šalinti tikslus su neprivalomais etapais ir užduotimis | `GoalController`, veiklos modeliai | `ActivityLifecycleTest` |
| FR-03 | Valdyti savarankiškas ir su tikslu susietas užduotis, jų atlikimą bei archyvavimą | `TaskService`, `TaskController` | `ActivityLifecycleTest`, `AuroraWorkflowTest` |
| FR-04 | Planuoti ir žymėti dieninius bei savaitinius įpročius; palaikyti kiekybinius tikslus | `HabitService`, `HabitController`, `habit_completions` | `ActivityLifecycleTest`, `AuroraWorkflowTest`, `AdditionalModuleCoverageTest` |
| FR-05 | Rodyti veiklas Dashboard, planų sąraše, kalendoriuje ir pažangos diagramose | `DashboardService`, `CalendarController`, `PersonalProgressController` | `ProgressAccuracyTest`, `ProgressChartsTest`, `AdditionalModulesTest`, `AdditionalModuleCoverageTest` |
| FR-06 | Skirti XP pagal pasirinktą režimą ir apskaičiuoti etapų bei tikslų premijas | `TaskXpService`, `PointsService`, `GamificationService` | `SystemXpBalanceTest`, `HierarchicalXpBalanceTest`, `EconomyIntegrationTest` |
| FR-07 | Apskaičiuoti bendrą bei kategorijų pažangą ir išlaikyti pasiektą lygį | `LevelsService`, `category_levels`, `user_game_details` | `LevelProgressionBalanceTest`, `GamificationEconomyTest`, `EconomyIntegrationTest` |
| FR-08 | Skirti monetas, serijų premijas ir ženkliukus, nedubliuojant tos pačios premijos | `CoinRewardService`, `GamificationService`, `BadgeAwardingService` | `CoinEconomyBalanceTest`, `GamificationEconomyTest`, `BadgeChronologyTest` |
| FR-09 | Pritaikyti palydovo išvaizdą ir įsigyti pasirenkamus elementus už virtualias monetas | `MascotController`, palydovo katalogas | `MascotPurchaseTest`, `MascotCatalogCoverageTest`, `MascotPriceBalanceTest` |
| FR-10 | Leisti savarankiškai keisti nuostatas arba taikyti pradinės apklausos rekomendacijas | `SurveyPreferencesService`, `PreferenceUpdateService`, `CategoryVisibilityService` | `UserPersonalizationSettingsTest`, `PersonalizationScenariosTest`, `PersonalizationJourneyTest` |
| FR-11 | Apskaičiuoti šešis motyvacinius balus, saugoti aktyvų profilį ir ankstesnes apklausas | `HexadScoringService`, `MotivationProfileService`, `MotivationOverviewService` | `HexadPersonalizationPolicyTest`, `HexadPersonalizationIntegrationTest`, `MotivationOverviewTest` |
| FR-12 | Pritaikyti Dashboard korteles, sekcijų eiliškumą ir grįžtamąjį ryšį pagal nuostatas bei profilį | `AdaptiveGamificationService`, `DashboardPersonalizationService`, `AdaptiveFeedbackService` | `DashboardAdaptationTest`, `DashboardRecommendationScopeTest`, `AdaptiveFeedbackPolicyTest`, `PersonalizationJourneyTest` |
| FR-13 | Leisti pildyti savaitinę refleksiją ir pateikti neprivalomus pasiūlymus pagal atsakymus | `WeeklyReflectionService`, `WeeklyRecommendationService` | `WeeklyReflectionTest`, `WeeklyRecommendationTest`, `PersonalizationJourneyTest` |
| FR-14 | Leisti savanoriškai įjungti ar išjungti asmeninių sąveikų statistiką | `InteractionService`, `RecordInteraction` | `InteractionStatisticsTest`, `WeeklyReflectionTest` |
| FR-15 | Valdyti susikaupimo laikmatį ir sesijų istoriją | `FocusController`, `focus_sessions`, `focus_preferences` | `AdditionalModulesTest`, `AuroraWorkflowTest`, `AdditionalModuleCoverageTest` |
| FR-16 | Pateikti priminimus ir pranešimus pagal naudotojo nuostatas | Pranešimų servisas ir `notifications` | `AdditionalModulesTest`, `NotificationPreferenceVisibilityTest`, `AdditionalModuleCoverageTest` |
| FR-17 | Leisti savanoriškai dalyvauti bendruomenėje ir valdyti profilio matomumą | `LeaderboardService`, profilio privatumo nuostatos | `AdditionalModulesTest`, `PublicProfilePrivacyTest`, `ProfileMediaPrivacyTest` |
| FR-18 | Eksportuoti asmens duomenis ir ištrinti paskyrą | `PersonalDataExportController`, `ProfileController`, paskyros šalinimo servisai | `PersonalDataExportTest`, `AccountDeletionCleanupTest`, `ProfileDataMinimizationTest` |
| FR-19 | Administruoti vertimus, kalbas, klasifikatorius, naudotojus, klausimų tekstus ir atlygių taisykles | `routes/admin.php`, `routes/coin-rewards.php`, administravimo valdikliai | `AdminHttpCoverageTest`, `AdminCatalogTest`, `RewardAdministrationTest`, `XpRuleAdministrationTest`, `CoinRewardAdminTest`, `StreakRewardAdministrationTest` |
| FR-20 | Pateikti autorizuotą administravimo statistiką, atskiriant asmeninę ir agreguotą statistiką | `AdminAggregateStatisticsService`, `AdminDashboardStatisticsService`, sutikimų nuostatos | `AdminAggregateStatisticsTest`, `AdminDashboardStatisticsTest`, `AdminStatisticsPrivacyTest` |

## Nefunkciniai reikalavimai ir patikros ribos

| ID | Reikalavimas | Patikra / įrodymai | Ribos |
|---|---|---|---|
| NFR-01 | Duomenų vientisumas ir pakartojamumas | Transakcijos, FK, izoliuotas fresh install, pakartotinis seed; `SystemSeederIntegrationTest` | Tik SQLite; nėra apkrovos garantijos |
| NFR-02 | Prieigos kontrolė ir validacija | `SecurityRegressionTest`, `ValidationSecurityTest`, objekto savininko ir administratoriaus testai | Ne nepriklausomas saugumo auditas |
| NFR-03 | Lokalizuojama sąsaja LT/EN | `TranslationCatalogSeederTest`, `AdminHttpCoverageTest`, kalbų naršyklės scenarijai | Ne kiekvieno teksto lingvistinė peržiūra |
| NFR-04 | Pasirenkama, nespaudžianti žaidybinimo patirtis | `EthicalGamificationAuditTest`, `RewardTransparencyTest`, `PersonalizationJourneyTest` | Ne empirinė motyvacijos ar poveikio studija |
| NFR-05 | Prieinamumas ir adaptyvi sąsaja | 17 axe skenavimų, mobilios ir darbalaukio Chromium situacijos | 29 neįvertintos taisyklių instancijos; ne WCAG sertifikatas |
| NFR-06 | Privatumo kontrolė ir vietiniai ištekliai | 3 naršyklės privatumo scenarijai, duomenų atskyrimo testai | Tik izoliuota vietinė HTTP/Vite aplinka; ne teisinės atitikties patvirtinimas |
| NFR-07 | Prižiūrimas kodas ir paleidžiamas paketas | PHPStan level 10, PHPUnit, JS unit testai, Vite build | Ne visų eilučių padengimo procentas ir ne formalus kodo įrodymas |

Testų rezultatai ir jų data pateikiami [VERIFICATION.md](VERIFICATION.md). Testų pavadinimai nurodo aprėpties pavyzdžius, o ne teiginį, kad kiekvienas reikalavimo aspektas automatiškai įrodytas.
