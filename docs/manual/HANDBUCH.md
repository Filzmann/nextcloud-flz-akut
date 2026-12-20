# Filzmann Akutschichtvermittlung

Die Akutschichtvermittlung zeigt freie Dienste („Lücken“) in der Akutbesetzung und
vermittelt passende Assistenzkräfte — inklusive Suchbogen und Team-/Bereichsfilter.

## Für Anwenderinnen und Anwender

### Lücken-Übersicht (Hauptansicht)

Die Hauptansicht listet akute Lücken mit Datum, Zeitraum, Team und Bereich. Ein
Beispiel mit Sprechstundenzimmer (SZ) und eines ohne SZ sind farblich unterscheidbar;
über den Team-Filter (z. B. `?team=B`) schränken Sie die Ansicht auf ein Team ein.

![Hauptansicht mit synthetischen Demo-Daten](screenshots/hauptansicht.png)

### Suchbogen und Vermittlung (Bedienung)

Über den Suchbogen filtern Sie Lücken nach Zeitraum, Bereich und Schichtart und sehen
pro Lücke die möglichen Assistenzkräfte mit ihren Kapazitäten. Eine Vermittlung bucht
die gewählte Kraft in den Dienst — Kollisionen mit Urlaub oder anderen Diensten
werden dabei berücksichtigt.

![Bedienung mit synthetischen Demo-Daten](screenshots/bedienung.png)

## Für Administratorinnen und Administratoren

### Einrichtung

Aktivieren Sie die App. Die Akutschichtvermittlung gehört zum Full-Suite- und
Einzelprodukt-Bundlevertrag. Fachrechte ( wer Lücken sehen/vermitteln darf) werden
serverseitig über die konfigurierten Gruppen geprüft; die Berechtigungsmatrix ist
optional.

![Admin-Bereich mit synthetischen Demo-Daten](screenshots/admin.png)

### Demo-Content

`occ flz_akut:demo:seed` legt synthetische Akutlücken und Demokonten an,
`occ flz_akut:demo:cleanup` räumt auf. Zentral (de-)aktivierbar über den
Admin-Bereich von `flz_organization` durch den Datenschutzbeauftragten.

### Querverträge zu anderen Apps

- **flz_kapazitaet** liefert über den öffentlichen V1-Event `CapacityQueryEvent` die
  freien Kapazitäten der Assistenzen — ohne diesen Provider arbeitet die Vermittlung
  fail-closed mit leerer Liste (gültiger Standalone-Zustand). Es ist ratsam, Akut junto
  mit der Kapazitätsmeldung zu betreiben.
- **flzplaner** stellt über `AcuteShiftCatalogProvider` den Katalog akuter Schichten
  bereit; **flz_organization** liefert Organisations- und Kalenderkontext.
- **flz_data_protection** und **flz_permission_matrix** bündeln Auskunft bzw.
  Berechtigungen.

## Anhang für Entwicklerinnen und Entwickler: offene Verträge (V1)

- Eigene Capability: `AkutCapability`; Produktfamilie über `ProductFamilyCapability`
  (Version 1.0).
- Consumer von `CapacityQueryEvent` (flz_kapazitaet, V1) — fail-closed ohne Listener.
- Demo-Content-Vertrag DC-01: `flz_akut:demo:seed` / `flz_akut:demo:cleanup`.
- Vertragsregeln (Handshake, fail-closed, additive Änderungen) siehe
  `docs/contracts/public-v1-registry.md` im Parent.

Alle Screenshots in diesem Handbuch zeigen ausschließlich synthetische Demo-Daten.
