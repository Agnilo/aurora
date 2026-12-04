# Slapukų ir naršyklės saugyklų politika

**Juodraštis, v0.1. Nepublikuoti iki faktinės publikavimo aplinkos patikros.**

Valdytojas: [VALDYTOJAS]. Kontaktai: [KONTAKTAS]. Įsigaliojimas: [DATA].

Aurora naudoja naršyklėje saugomus duomenis prisijungimui, saugumui ir pasirinktoms sąsajos funkcijoms. Slapukai yra nedideli naršyklės saugomi įrašai; vietinė saugykla (localStorage) yra kita naršyklės duomenų saugojimo technologija.

| Pavadinimas | Paskirtis | Trukmė / sąlyga |
|---|---|---|
| [SESIJOS_SLAPUKAS] | Sesija, įvadinės apklausos laikini atsakymai ir prisijungimo būsena | Konfigūracijos numatyta 120 min. neveiklos; patvirtinti publikavimo trukmę |
| `XSRF-TOKEN` | Apsauga nuo suklastotų užklausų | Pagal sesijos nustatymus; patvirtinti faktinį galiojimą |
| `remember_web_*` | Prisiminti prisijungimą, tik pažymėjus atitinkamą parinktį | [FAKTINIS GALIOJIMAS]; patikrinti prisijungus ir atsijungus |
| `aurora.sidebar` (localStorage) | Išsaugoti naudotojo pasirinktą šoninio meniu būseną | Iki pakeitimo arba naršyklės duomenų išvalymo; patikrinti faktinį veikimą |

Pirmieji du slapukai reikalingi sesijai ir užklausų saugumui. Prisijungimo įsiminimo ir sąsajos nuostatos skirtos naudotojo pasirinktoms funkcijoms; jų būtinumą ir sutikimo poreikį reikia patvirtinti atskirai. Jei naudojamos nebūtinos saugojimo ar sekimo technologijos, jos turi būti išjungtos iki tinkamo sutikimo, kurį galima atšaukti.

24 puslapių izoliuotame vietiniame audite aptikti tik sesijos ir CSRF slapukai; išorinių užklausų nenustatyta. Šis auditas neapėmė visų sąveikų, HTTPS ar talpinimo infrastruktūros. Asmeninė sąveikų statistika yra atskirai pasirenkama serverio funkcija, ne reklaminiai slapukai.

Slapukus ir vietinę saugyklą galima valdyti naršyklės nustatymuose. Pašalinus būtinus slapukus gali tekti prisijungti iš naujo arba pakartoti įvadinę apklausą. Norėdami atsisakyti asmeninės sąveikų ar bendrosios statistikos, naudokite profilio privatumo nustatymus.
