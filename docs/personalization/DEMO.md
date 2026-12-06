# Aurora – demonstraciniai personalizavimo scenarijai

B.8 | 2026-12-06

## Pasiruošimas

Naudoti atskirą demonstracinę aplinką ar testines paskyras, ne realių naudotojų duomenis. Paskyras sukurti per esamą registracijos formą. Pradinėje nuostatų apklausoje abiem pasirinkti tą patį XP režimą, tą patį žaidybinimo intensyvumą ir visas kategorijas. Jei reikia, nuostatas koreguoti profilio personalizavimo puslapyje. Nustatyti „Ryškiai“, „Nustato sistema“, dienų serijas rodyti. Sukurti panašią pradinių veiklų struktūrą, kad skirtumus būtų galima priskirti personalizavimo taisyklėms, o ne skirtingai veiklų struktūrai.

Nėra būtina kurti naujo demonstracinio seederio. Visi toliau aprašyti veiksmai atliekami esama naudotojo sąsaja. Pavyzdžiai ir laukiami rezultatai nėra užfiksuoti faktiniai demonstracijos matavimai.

## 1. Dvi paskyros – skirtingas motyvacinis profilis (pagrindinė gynimo demonstracija)

| | A: Pasiekimų siekėjas | B: Žaidėjas |
|---|---|---|
| HEXAD atsakymai | Su Achiever susijusiems dviem klausimams 7, likusiems 3 | Su Player susijusiems dviem klausimams 7, likusiems 3 |
| Dominuojantis balas | 14 | 14 |
| Likę penki balai | 6 | 6 |
| Dashboard | Artimiausias pasiekimas | Tavo apdovanojimai |
| Rodiklis | Pradėto tikslo pažanga | Monetų likutis |
| Pirmoji iš keturių sekcijų | Tikslai | Progresas |
| Atlikus užduotį | Dar vienas žingsnis arčiau tavo tikslo. | Tavo pastangos atsiperka. |

Klausimų kodai pagal `HexadScoringService::ITEMS` (klausimai sąsajoje gali būti permaišyti): Achiever – `hexad_a2`, `hexad_a4`; Player – `hexad_r2`, `hexad_r4`. Orientuotis pagal klausimo turinį, ne jo poziciją. Koduose pateikti balai skirti tik sintetinei demonstracijai, ne tikro naudotojo profiliui imituoti.

Veiksmai:

1. Abiejose paskyrose sukurti po tikslą „Perskaityti knygą“ su dviem užduotimis, pvz., „Perskaityti pirmą skyrių“ ir „Perskaityti antrą skyrių“. Pirmąją atlikti, kad būtų matomas pradėtas tikslas. Jei reikia, pažymėti tikslą svarbiu.
2. Užpildyti motyvacines apklausas pagal lentelę. Atidaryti motyvacijos puslapį ir parodyti balus. Atsidaryti Dashboard abiejose paskyrose.
3. Palyginti rekomendacijų korteles, jų rodomus duomenis ir sekcijų eiliškumą.
4. Abiejose paskyrose atlikti papildomą atskirą vidutinio sudėtingumo užduotį. Parodyti pranešimus. Bazinis sistemos XP vienodas (10, jei taisyklės nepakeistos); faktinis bendras prieaugis gali skirtis dėl serijų, lygių ir kitų pasiekimų. Motyvacinis tipas pats savaime neskiria skirtingo XP.

**Laukiama:** skiriasi rekomendacijos, eiliškumas ir motyvacinis tekstas, bet ne veiklų atlikimo galimybės ar atlygio taisyklės.

## 2. Autonomija ir grįžtamasis ryšys

Naudoti A paskyrą iš pirmojo scenarijaus.

1. Užsirašyti XP, monetų likutį ir lygį. Profilio personalizavimo puslapyje pakeisti „Ryškiai“ į „Santūriai“. Dashboard kortelė išlieka, sekcijų tvarka standartinė; naujos užduoties atlikimo pranešime nebėra HEXAD teksto. Pasiekimai pateikiami toast pranešimais.
2. Prieš kitą režimo keitimą vėl užsirašyti dabartinius atlygius. Pasirinkti „Paslėptai“. Dashboard neberodo HEXAD rekomendacijų, XP ir lygių pateikimas slopinamas, serijos paslepiamos. Įprastas planavimo funkcionalumas išlieka. Patikrinti, kad vien režimo pakeitimas nekeičia sukauptų XP, monetų ir lygio (jei reikia, patikrinti atkūrus „Ryškiai“, neatliekant naujų veiklų tarp patikrų).
3. Atkurti „Ryškiai“. Ankstesnis profilis vėl pritaikomas. Pakartoti motyvacinę apklausą, šį kartą parenkant Žaidėjo atsakymus. Motyvacijos puslapyje palyginti abu profilius. Ankstesnio profilio istorija išlieka, o individualios nuostatos neperrašomos.

Papildoma XP režimo demonstracija: rankiniu režimu nebaigtai vidutinio sudėtingumo užduočiai nustatyti 37 XP. Perjungti į sistemos režimą – užduočiai taikoma administruojama vidutinio sudėtingumo reikšmė (numatyta 10 XP). Grįžus į rankinį režimą, dar nebaigta užduotis vėl turi 37 XP. Jau užbaigtos užduoties atlygio įrašas dėl šio perjungimo nepasikeičia.

## 3. Savaitinė refleksija turi pirmenybę

Naudoti B paskyrą, pasirinkti naują savaitę be refleksijos ir atidaryti Motyvacijos puslapį.

- Be refleksijos: Žaidėjo profilis siūlo palydovo kūrimą.
- Pasirinkus „Susikaupimas“ ir išsaugojus: pasiūlymas veda į susikaupimo modulį, o ne į palydovą.
- Pasirinkus vien „Niekas“: ankstesnis pasiūlymas nepakeičiamas priverstine HEXAD rekomendacija.
- Išjungus sąveikų registravimą privatumo nustatymuose: sąveikų statistika neberodoma, išsaugota refleksija išlieka. Motyvacinis profilis nesikeičia.

**Laukiama:** tiesiogiai pateikta naudotojo refleksija turi pirmenybę prieš profilio pasiūlymus, o sąveikų skaičiai nėra naudojami spręsti, kas jį motyvuoja.

## 4. Papildomi scenarijai, jei reikia

| Scenarijus | Sintetiniai atsakymai | Laukiama |
|---|---|---|
| Du vienodi dominuojantys tipai | Achiever ir Player klausimai po 7, kiti po 3 | Dvi Dashboard kortelės, du motyvaciniai akcentai ryškiu režimu |
| Trys vienodi dominuojantys tipai | Achiever, Player ir Free Spirit klausimai po 7, kiti po 3 | Trys Dashboard kortelės, bet standartinis veiklos pranešimas ir bendruomenės pateikimas |
| Visi balai vienodi | Visi atsakymai po 4 | Visi šeši balai 8; neutralus adaptyvus pateikimas |
| Be HEXAD apklausos | Pradinė nuostatų apklausa užbaigta, motyvacinė atidėta | Naudotojo nuostatos veikia, standartinis pateikimas |
| Kategorijų filtravimas | Viena pasirinkta kategorija, kitur svarbus aktyvus tikslas | Paslėptos kategorijos tikslas nepatenka į Dashboard rekomendaciją |

## 5. Ką užfiksuoti bakalauro darbui

Rekomenduojami ekrano vaizdai: dviejų profilių balai; abiejų Dashboard rekomendacijos; skirtingi pranešimai už tą pačią veiklą; personalizavimo nuostatos; savaitinė refleksija ir po jos pasikeitęs pasiūlymas. Ekrano vaizdus daryti iš realiai veikiančios demonstracinės sistemos. Nenurodyti sintetinės informacijos kaip realių respondentų duomenų.

Trumpa gynimo mintis: „Aurora atskiria naudotojo pasirinkimus nuo motyvacinio profilio. Profilis naudojamas turinio akcentams ir grįžtamajam ryšiui pritaikyti, tačiau naudotojas pats valdo žaidybinimo matomumą. Savaitinė refleksija turi pirmenybę prieš profilio rekomendacijas. Integraciniais testais tikriname šių taisyklių veikimą ir duomenų vientisumą; tai nėra empirinis motyvacijos poveikio tyrimas.“
