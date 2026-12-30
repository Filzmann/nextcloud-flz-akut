# Manuelle Abnahme

- [ ] App lässt sich frisch installieren und die drei Tabellen sowie der tägliche Retention-Job existieren.
- [ ] BO, EB, Büroleitung und Stellvertretende Büroleitung erhalten im Ausgangszustand alle acht Einzelrechte ausschließlich in ihren Bürobereichen; Mehrbüro-Konten sehen nur ihre zugeordneten Bereiche.
- [ ] Im Nextcloud-Adminbereich lässt sich jede der acht Berechtigungen unabhängig einer oder mehreren der vier Organigrammrollen zuordnen; es gibt keine Freitexteingabe für Gruppen.
- [ ] Entzug eines einzelnen Rechts entfernt nur die zugehörige Aktion aus der Oberfläche und wird am API-Endpunkt serverseitig verweigert, ohne Daten zu ändern.
- [ ] Eine fachlich berechtigte Person mit fremdem Bürobereich kann einen Fall weder lesen noch verändern.
- [ ] Fehlende flz_organization-Verträge, Rollen oder Nextcloud-Gruppen führen sichtbar und serverseitig zum Rechteentzug.
- [ ] Ausschließlich aktive Mitglieder des ASN-Teams sind als AS auswählbar; für AS wird keine Bürozuordnung vorausgesetzt oder ausgewertet.
- [ ] „+ Neue Lücke“ öffnet ein Overlay mit editierbarer Tabelle (ASN, Datum, Von, Bis, Kommentar je Zeile); „+ Zeile hinzufügen“ übernimmt die Werte der Vorzeile; geschlossene Overlays überlagern den Inhalt nicht.
- [ ] Teilen, AS eintragen und Kontaktversuch arbeiten ohne Browser-Prompts über eigene Dialoge; Tastaturbedienung und Fokus sind geprüft.
- [ ] Liegt „Bis“ vor „Von“, endet die Nachtschicht am nächsten Tag; gleiche Start- und Endzeit wird mit Fehler abgelehnt.
- [ ] Schichtvorschlag kann übernommen und danach verändert werden.
- [ ] Eine Schicht kann an beliebigen inneren Zeitpunkten lückenfrei geteilt werden; der Ursprung bleibt unvermittelbar und erscheint nicht mehr in der Übersicht (nur die beiden neuen Teile bleiben übrig; der Ursprung bleibt serverseitig als `split` für Audit/Retention erhalten). Der Teilen-Dialog vorbefüllt das Schichtdatum, bietet einen 15-Minuten-Schieberegler zwischen Anfang und Ende und die entstehenden Teile sind zwei komplett getrennte offene Schichten.
- [ ] Mehrere Telefon-/SMS-Versuche je AS und Schicht bleiben mehrzeilig erhalten; optionale Gründe und kurze Bemerkungen funktionieren.
- [ ] Vermittlung, Wiederöffnung, HyCare und Papierakte funktionieren; Text erklärt jede Farbmarkierung. HyCare/Akte ist erst nach Vermittlung möglich; HyCare färbt Datum, Von und Bis lila. Vermittelter AS steht als UID/Freitext im AS-Suchfeld; „Erneut öffnen“ nur mit AS.
- [ ] SZ-Schichten zeigen direkt vor dem AS-Suchfeld ein „SZ“-Badge (Titel erklärt die Dringlichkeit); die übrige Statuszeile (Name · Status) wird nicht mehr ausgegeben.
- [ ] Das Kürzelfeld ist klein (maxlength 6, Pattern 3–6 Buchstaben) und serverseitig auf 3–6 Buchstaben (`\p{L}`, inkl. Umlaute) begrenzt; ungültige Kürzel (z. B. „AB“, „AB1“, „EB/ASN“) werden mit Fehler abgelehnt, leer löscht das Kürzel.
- [ ] Wird eine Schicht besetzt (AS eingetragen/geändert), erscheint in der Spalte „Vermittelt“ (links vom Kürzel) nur das kurze Datum <dd.mm/hh:mm> ohne „besetzt am“-Label (voller Zeitstempel per title); reine Kürzel-/Kommentar-Änderungen verändern den Besetzungszeitpunkt nicht; nach HyCare+Akte bleibt die Besetzungszeit unverändert.
- [ ] Zeit-Konsistenz: Eingetragene und geteilte Zeiten (lokal) stimmen mit der Anzeige überein; der Suchbogen zeigt Spalten als „dd.mm. hh:mm“ statt Roh-ISO-UTC; die Bis-Spalte zeigt kein Datum, sondern Endzeit + Tag/Nacht-Icon; Nachtschicht = überwiegend (mehr als die Hälfte) zwischen 00:00 und 06:00 Uhr in der Instanz-Zeitzone — 22:00–06:00 Uhr ist Nacht (Mond), 20:00–02:00 Uhr ist Tag (Sonne, aber „endet am Folgetag“); DB speichert UTC, API liefert UTC (+00:00), Client zeigt lokal.
- [ ] SZ-Badge und AS-Suchfeld passen in die AS-Zelle (Flex-Zeile, das Suchfeld schrumpft statt überzulaufen).
- [ ] „Erneut öffnen“ erscheint als Stift-Icon im AS-Suchfeld (nicht als Text-Button) und bleibt auch an gesperrten/begonnenen Schichten klickbar.
- [ ] Ab Schichtbeginn sind AS-, Kürzel- und Kommentarfelder deaktiviert und serverseitig gesperrt (`update`/`accept` → Fehler); HyCare/Akte, Erneut öffnen (Stift) und Kontaktversuche funktionieren weiter.
- [ ] Wird eine Schicht wieder geöffnet (Stift-Icon), öffnet sich zuerst eine Sicherheitsabfrage („Schicht erneut öffnen?“ mit Hinweis auf entfernte AS/Kürzel/Besetzungszeit/HyCare-Akte); erst „Erneut öffnen“ sendet `/reopen`. Danach ist das AS-Suchfeld wieder aktiv (state `open`, Markierungen serverseitig zurückgesetzt).
- [ ] Jede Schichtzeile zeigt inline das AS-Suchfeld (Vorschläge: Team, dann Vertretung; Freitext wie „abgesagt“/„privat“ wird serverseitig übernommen), das Kürzelfeld, die Buttons „HyCare“ und „Akte“ sowie ganz rechts das Kommentarfeld. AS und Kürzel speichern beim Verlassen des Feldes (Update-Endpunkt), der Kommentar ebenfalls. Das AS-Feld bleibt bis HyCare UND Akte bearbeitbar und wird danach deaktiviert; serverseitig ist die Assistenz dann nicht mehr änderbar (Kürzel/Kommentar schon). Der Split-Ursprung ist unveränderlich.
- [ ] Profileinstellungen (Persönlich → Akutdienst): eigenes Kürzel pflegen — max. 4 Zeichen (Buchstaben groß/klein und Punkt), eineindeutig (case-insensitiv). Vorbelegung aus Nachname (erste zwei Buchstaben) bzw. Initialen. Ist das Wunschkürzel vergeben, erscheinen freie Vorschläge als Buttons; Anklicken übernimmt und speichert. Leer löscht.
- [ ] Mail-Overlay: Button „Mail versendet“ setzt bei allen aktuell sichtbaren Schichten ganz am Anfang des Kommentars `MTV <dd.mm.> <Kürzel des eingeloggten Mitarbeiters>|` (z. B. `MTV 26.11. DI|`), auch bei bereits begonnenen Schichten; Split-Ursprung bleibt unberührt.
- [ ] Der Mail-Button je ASN öffnet ein Overlay mit vorbefüllter Mail an Team und Vertretung (Sammelanrede „Liebe Kolleg*innen,“, alle offenen Schichten des ASN — SZ-Schichten mit `SZ` markiert, Ende `LG <Vorname der eingeloggten Person>`); der Text ist zum Rauskopieren, es wird nichts versendet. Die Vorlage ist in den Admin-Einstellungen bearbeitbar (Platzhalter {team}, {recipients}, {shifts}, {date}, {sender}); leer = Standard.
- [ ] Freitag, Wochenende und Feiertag ergeben den nächsten Büroarbeitstag korrekt; fehlende Feiertage zeigen keine falsche SZ-Aussage.
- [ ] Nur `Datenschutzbeauftragte` können 30 bis 365 Tage konfigurieren.
- [ ] Abgelaufene Fälle, Kontakte und Auditdaten werden gemeinsam gelöscht.
- [ ] Die Übersicht gruppiert alphabetisch nach ASN (Gruppenzeile mit „Suchbogen öffnen“); Schichtzeilen zeigen dd.mm, Von, Bis sowie AS und Aktionen.
- [ ] Schichten, die **vor Bürotagbeginn beginnen**, werden weder in der Übersicht noch im Suchbogen oder in der Mail angezeigt (serverseitig nur `starts_at >= Bürotagbeginn heute`, plus clientseitiger Filter am Schichtbeginn gegen den konfigurierten Bürotagbeginn) — auch eine noch laufende Schicht, die vor Bürotagbeginn begann, ist für die Vermittlung erledigt (Besetzung muss vor Schichtanfang erfolgen). Schichten, die ab Bürotagbeginn beginnen, bleiben bis zum nächsten Bürotagbeginn sichtbar. Der Split-Ursprung (`state = 'split'`) bleibt ebenfalls unsichtbar.
- [ ] In den App-Admin-Einstellungen ist der Bürotagbeginn mit kurzer Erklärung konfigurierbar (Standard 06:00 Uhr in der Instanz-Zeitzone, Format HH:MM); ungültige Eingaben (z. B. 24:00, 6:00) werden mit Fehler abgelehnt, leer setzt den Standard. Der gespeicherte Wert greift serverseitig im Listing und clientseitig über `GET /api/state` (`officeDayStart`).
- [ ] Zeitzone: In den Nextcloud-Systemeinstellungen (config.php `timezone`) hinterlegte Instanz-Zeitzone wird überall verwendet — serverseitig für Bürotagbeginn und SZ-Klassifikation, clientseitig (über `timezone` im State) für Anzeige, Datums-/Zeiteingabe und Bürotags-Stichtag; nicht Browser-lokal, nicht hartkodiert. Beispiel: Instanz-Zeitzone America/New_York zeigt Schichten und Bürotagsgrenze in New-York-Zeit an, auch bei Browser in anderer Zeitzone.
- [ ] Die App nutzt die komplette Fensterbreite; „Suchbogen öffnen“ legt die Suchbogen-Seite in einem neuen Browser-Tab an (dort ohne Schichttabelle, mit Kontaktversuchen).
- [ ] Suchbogen: Über der Tabelle werden alle offenen Schichten des Teams gesammelt angezeigt (Chips mit Tag/Nacht-Icon); besetzte/vermittelte Schichten erscheinen nicht. Spalten: Name links fixiert (mit Info-Icon je AS), dann die offenen Schichten, rechts fixiert Tel / SMS / Kommentar. Tel/SMS-Labels und Checkboxen brechen nicht um, die Zeilen bleiben schmal. Zeilen nur für Assistentinnen des Teams.
- [ ] Suchbogen: Jede Schichtzelle enthält Ja / Nein (bucht genau diese Schicht: phone/accepted bzw. phone/declined). Rechts fixiert zwei Spalten: „Tel“ mit Checkboxen n.e. und AB, „SMS“ mit einer Checkbox — schichtübergreifend für alle offenen Schichten (phone/not_reached, phone/ab, sms/open). Eine gehakte Checkbox zeigt die gespeicherte Kontaktzeit als Hover (title); SMS öffnet zusätzlich das Overlay mit vorformuliertem Text (kopierbar): Empfänger wird mit Vorname angesprochen, Schichten kompakt ohne `:00`-Minuten, unter 160 Zeichen, Ende `LG <Vorname der eingeloggten Person>`. Abwählen bucht nichts nach.
- [ ] Suchbogen Kommentarspalte: Textfeld je AS für interne Kommentare, wird beim Verlassen direkt beim AS-Nutzer gespeichert (PUT /api/assistants/{uid}/meta).
- [ ] Metadaten-API: Info (`tagsJson`/`note`) und Kommentar werden getrennt gespeichert und erhalten die jeweils andere Feldgruppe. Ein Request mit Info und Kommentar wird mit HTTP 400 abgelehnt, ohne einen der gespeicherten Werte zu verändern.
- [ ] Suchbogen Info-Icon je AS: Hover (title) zeigt die AS-Info (nur Tag / nur Nacht / nur Früh + Freitext); der Stift-Button öffnet ein Overlay zum Bearbeiten; Speichern legt die Daten direkt beim AS-Nutzer ab und der Hover-Titel aktualisiert sich.
- [ ] Urlaub: Ist die Urlaubs-App verfügbar und eine Abwesenheit bekannt, die eine offene Schicht überlappt, wird die Assistenz im Suchbogen mit „Urlaub“-Badge markiert (über `absences` im State); ohne Urlaubs-App bleibt die Liste leer und es wird nichts markiert.
- [ ] Tastatur, Fokus, responsives Layout, vertikaler App-Scroll und horizontaler Tabellenscroll sind geprüft.

## Automatischer Gateway-Nachweis

`php tests/Integration/OrganizationGatewayIntegrationTest.php` führt beide echten Gatewayklassen mit synthetischen öffentlichen Providerdoubles aus. Gültige Rollen und Feiertage bleiben verfügbar; deaktivierte, ungültige, inkompatible und fehlerhafte Provider liefern keine Ersatzdaten aus LocalBase. Fehler werden ohne Exceptionpayload protokolliert. Der Test war vor Entfernung des Fallbacks rot (Exit 255) und besteht danach (Exit 0). Er ersetzt keinen Browser- oder Provider-Lifecycle-Test.

Der lokale read-only DI-Nachweis wird ausschließlich aus dem dokumentierten `nextcloud-dev`-Root gestartet:

```bash
bash ../flz_akut/tests/runtime/validate-flz-organization-integration.sh
```

Bei der letzten lokalen DDEV-Prüfung meldete der Organisationsgateway `AVAILABLE`; der `HolidayGateway` ließ sich per Nextcloud-DI auflösen. Der Nachweis ruft den Feiertagsprovider nicht ab und prüft weder HTTP-Abruf noch Cacheinhalt. Browserbedienung und Provider-Aktivierungs-/Deaktivierungs-Lifecycle wurden damit nicht erneut abgenommen.
- [ ] Suchbogen: Passende Kapazitätsmeldungen aus flz_kapazitaet erscheinen als Badge (•/F/S/T/N) in der Schichtzelle — nacht nur an Nachtschichten (> Hälfte 00:00–06:00 Uhr Instanz-Zeitzone), tag nur an Tagschichten, früh/spät nach Beginn vor/ab 12:00 Uhr; ohne installierte flz_kapazitaet erscheinen keine Badges und kein Fehler.
- [ ] Suchbogen: „+ Zeile hinzufügen“ ergänzt eine manuelle AS-Zeile (UID oder Name) mit Ja/Nein je offener Schicht, Tel/SMS/Kommentar; „Entf.“ entfernt sie wieder.

- [ ] Selbstauskunft mit synthetischer Drittpersonennotiz und internem AS-Kommentar: keine Rohtexte oder Kürzel in der automatischen Ausgabe; bekannte Verfügbarkeitstags bleiben enthalten und der Bericht meldet `partial` mit Drittpersonenprüfhinweis.

## Bedienungsregression (Release-Gate)

Verbindliches Prinzip ab 2026-12-04: „Was funktioniert, darf bleiben“. Vor
jedem Release ist eine nachvollziehbare Auswirkungsanalyse des erlernten
Bedienablaufs zu dokumentieren; unbegründete Bedienungsregressionen oder
fehlende verpflichtende Nachweise blockieren die reguläre Freigabe. Details
stehen im lokalen Skill `work-in-nextcloud-app` (Abschnitt „UI and
accessibility contract“).

Dokumentierter Referenzstand bei Einführung (2026-12-04): kein freigegebener Tag vorhanden; Entwicklungsreferenzstand `5fba142` (HEAD), Nextcloud 35.0.3 (lokale DDEV-Runtime) – als Entwicklungsstand, nicht als freigegeben, kennzeichnen.

Automatisierter semantischer Browser-Smoke (lokales DDEV, synthetischer Testnutzer `flz-smoke`, 2026-12-04, Stand `5fba142`, Nextcloud 35.0.3, synthetische Daten, keine Pixelvergleiche): BESTANDEN – HTTP 200; Menüpunkt „Akut“/App-Root sichtbar, Bezeichnung korrekt (semantischer Smoke; repo-eigenes Modul bleibt das tiefere Legacy-Flow). Flow: `tests/js/browser-ddev-smoke.mjs` über `scripts/browser-ddev-smoke.sh` (Parent).

| Feld | Eintrag |
|---|---|
| Referenzstand (Release/Tag/Commit) | |
| Plattformversion (Nextcloud) | |
| Referenzstand freigegeben? | [ ] ja [ ] nein – dann eindeutig als Entwicklungsreferenzstand kennzeichnen, nicht als freigegeben ausgeben |
| Betroffene Rollen | |
| Betroffene Kernabläufe | |


Kernabläufe anhand stabiler semantischer Merkmale prüfen: notwendige Aktionen
auffindbar, Bezeichnungen und Reihenfolge nachvollziehbar, Navigation und
Kernabläufe erhalten, Berechtigungsgrenzen korrekt; bei relevanter Änderung
zusätzlich Tastatur/Fokus, responsive Ansicht, Fehlersituationen und fachliche
Standardwerte. Visuelle Vergleiche nur mit synthetischen Testdaten und nach
bewusster Prüfung. Ergebnis je Kernablauf dokumentieren (bestanden /
fehlgeschlagen / nicht geprüft / nicht betroffen mit Begründung); die
projektspezifischen Statusbegriffe dieses Formulars haben Vorrang.

| ID | Kernablauf | Geprüfte semantische Merkmale | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|
| R1 | App lässt sich frisch installieren und die drei Tabellen sowie der tägliche Retention-Job existieren. | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R2 | BO, EB, Büroleitung und Stellvertretende Büroleitung erhalten im Ausgangszustand alle acht Einzelrechte ausschließlic... | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R3 | Im Nextcloud-Adminbereich lässt sich jede der acht Berechtigungen unabhängig einer oder mehreren der vier Organigramm... | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R4 | Entzug eines einzelnen Rechts entfernt nur die zugehörige Aktion aus der Oberfläche und wird am API-Endpunkt serverse... | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R5 | Eine fachlich berechtigte Person mit fremdem Bürobereich kann einen Fall weder lesen noch verändern. | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R6 | Fehlende flz_organization-Verträge, Rollen oder Nextcloud-Gruppen führen sichtbar und serverseitig zum Rechteentzug. | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |

## DDEV-Abnahmelauf 2026-12-19 (maschinell prüfbarer Anteil)

Maschinell geprüft in diesem Lauf (DDEV `nextcloud-dev`, Nextcloud 35.0.3.2, `occ status`: maintenance false, needsDbUpgrade false):

- App ist enabled (`occ config:app:get flz_akut enabled` = yes).
- PHP-Suite `php tests/run.php`: OK. JS-Suite `node tests/run-js.mjs`: OK.
- Browser (headless Chrome, synthetischer Account `brwcheck`): `GET /index.php/apps/flz_akut/` → HTTP 200, App-Root vorhanden; keine JS-Konsolenfehler außer den umgebungsbedingten Theming-Favicon-500ern (appdata-Theming in DDEV nicht schreibbar) und fachlich erwarteten 403s (fehlende Berechtigung des synthetischen Accounts).

- `tests/browser-ddev-smoke.sh`: CSS-Regression gefunden und gefixt (allgemeine `#flz-akut-app th/td{padding:8px}` stand nach der Create-Table-Regel und überschrieb sie; umgeordnet, Commit siehe CHANGELOG). Verbleibender Fehlschlag am Kürzel-Schritt: „SMK“ ist in der Demo-Instanz bereits vergeben (Datenkollision, kein App-Fehler). `+ Neue Lücke` inkl. Doppelklick/close-reopen/anderer-Dialog-offen per CDP verifiziert (showModal-Guard, Commit).

In diesem Lauf behobene Befunde (separate Commits, lokal): showModal-Guard gegen InvalidStateError bei bereits offenem Dialog (flz_akut, flz_kapazitaet, brsprechstundenbuch, flzcalendar, flzrecruitment, flzroom); orgsuite-Katalog-Test; flz_prognose-Template-Parsefehler; flz_kapazitaet-Locale; flz_akut-CSS-Reihenfolge.

Manuelle Browser-Feinschritte (Tastatur/Fokus im Detail, reale Smartphone-Ansicht) bleiben außerhalb dieses Laufs und sind — soweit nicht oben als bestanden belegt — als „nicht geprüft“ zu werten.

---

## Automatisierte Abnahme (DDEV)

Die oben aufgeführten Fälle werden – soweit automatisierbar – per DDEV abgenommen:

```bash
# im Parent-Workspace (br-nextcloud-apps), alle Apps:
bash scripts/check-manual-acceptance-ddev.sh
# nur diese App:
bash scripts/check-manual-acceptance-ddev.sh flz_akut
```

App-spezifische Prüfschritte liegen in `tests/acceptance-ddev.cases.sh` dieser App
(`handle_case <ID> ...`, Rückgabe 0 = automatisiert bestanden, 2 = manuell).
Rein fachliche UI-/API-Flows (Anlegen/Bearbeiten/Löschen von Fachobjekten,
Berechtigungsworkflows mit mehreren Akteuren) bleiben manuelle Abnahmefälle;
der Lauf weist sie als „manuell ausstehend" aus und schlägt nur bei echten
Fehlern (FAIL) fehl. Synthetische Akzeptanz-Konten (`flz-accept-*`) werden
vor dem Lauf angelegt und danach entfernt.
