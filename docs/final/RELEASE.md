# Bakalauro demonstracinės versijos fiksavimas

## Revizija

2026-12-06 kodo atskaitos taškas: [`0064386026a1d19b7f1dc0383919c6edf96d4a67`](https://github.com/Agnilo/aurora/commit/0064386026a1d19b7f1dc0383919c6edf96d4a67), `Finalize system regression and accessibility fixes`. Dokumentacijos commit bus vėlesnis; ši nuoroda fiksuoja aprašomą programinį kodą. Pilnos ir tikslinės regresijos skirtumai nurodyti [VERIFICATION.md](VERIFICATION.md).

A (ekonomika), B (personalizavimas), C (funkcionalumo regresija), D (UI ir lokalizavimo regresija), E (švari instaliacija ir build) bei F (techninė dokumentacija) sudaro realizacijos užbaigimo planą. F dokumentų pridėjimas nekeičia aplikacijos veikimo. Nesiūloma kurti naujų modulių ar dar kartą vykdyti jau atlikto vertimų audito.

## Versijos žymėjimas

Pridėjus dokumentus, peržiūrėti `git status --short` ir `git diff --stat`, įtraukti tik dokumentaciją ir reikalingus anksčiau patikrintus failus. Siūloma anotacinė žyma `thesis-demo-v1.0`. Prieš kuriant patikrinti, ar tokia žyma neegzistuoja (`git tag --list thesis-demo-v1.0`); esamos žymos neperrašyti. Jeigu žymėjimas tinkamas:

```powershell
git add README.md docs/final
git commit -m "Document Aurora thesis implementation and verification"
git push
git tag -a thesis-demo-v1.0 -m "Aurora thesis demonstration baseline"
git push origin thesis-demo-v1.0
```

Žyma pasirenkama naudotojos; ji nėra jau sukurta. Demonstracijai naudoti testines paskyras ir duomenis. Paskui keisti kodą tik dėl konkrečios rastos klaidos ar būtinos studijų užduoties.

## Kas neturėtų būti deklaruojama kaip atlikta

- Viešas paleidimas ir teisinių tekstų patvirtinimas. Registracija `RegisteredUserController` leidžiama tik `local` ir `testing`, teisiniai dokumentai `docs/legal/` yra peržiūros juodraščiai. Viešam paleidimui reikia patvirtintų valdytojo duomenų, dokumentų ir teisėtos registracijos realizacijos; neapeiti šios apsaugos.
- Autorinių teisių ir licencijų užbaigimas: `docs/licensing/REVIEW.md` turi atvirų priklausomybių pranešimų, turto kilmės ir autorinės licencijos klausimų. Nepriskirti Aurora MIT licencijos vien dėl Laravel šablono. Patikrinti, kurios istorinės pastabos jau uždarytos, prieš publikavimą.
- Nepriklausomas saugumo, prieinamumo ar teisinės atitikties auditas. 29 axe `incomplete` instancijos ir 11 nutrūkusių vietinių pranešimų užklausų liko nepatvirtinti rankiniu būdu. Lokalios patikros nepatvirtina viešos HTTPS aplinkos konfigūracijos.
- Produkcinio serverio, el. pašto, atsarginių kopijų, atkūrimo, apkrovos ir kelių naršyklių testavimas. Prieš viešą diegimą turi būti patikrinti atskirai; vietiniai testai jų nepakeičia.
- Empirinis naudotojų tyrimas. HEXAD adaptacijos veikimas patikrintas programiškai su sintetiniais scenarijais. Negalima teigti, kad įrodytas realių naudotojų motyvacijos padidėjimas ar klausimyno psichometrinis validumas.

Šie apribojimai nėra naujų funkcijų sąrašas bakalauro demonstracinei versijai. Tai aiški riba tarp baigtos programinės realizacijos ir būsimo viešo paslaugos teikimo.
