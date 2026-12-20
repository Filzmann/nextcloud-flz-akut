# Roadmap

- Entscheidung zur Wirkung späterer DSB-Friständerungen auf bereits gespeicherte Ablaufzeitpunkte treffen (`PRIVACY-DECISION-REQUIRED`).
- Die Schichttransaktion zusätzlich mit echter Datenbank auf Rollback und zwei konkurrierende Änderungen prüfen. Die bisherigen In-Memory- und DB-Adaptertests weisen diese Laufzeitgrenze nicht nach; ein schreibender Runtime-Test benötigt einen ausdrücklich freigegebenen isolierten Testlauf.
- Spätere optionale, versionierte Verknüpfung einer offenen Schicht mit einem konkreten FlzPlaner-Planobjekt getrennt entscheiden.
- Produktkatalog und Standalone-Navigationsdienst liegen seit der LocalBase-Auflösung (2026-11-28) in OrgSuite bzw. dem flz_shared-SuiteNavigation-Modul; die Organisations- und Feiertagsgateways verwenden ausschließlich flz_organization.

Erledigt und nachgewiesen: Privacy-/Permission-Consumer-Contract-Matrix gegen den öffentlichen flz_data_protection-V1-Vertrag (`tests/Contract/AppProviderContractsTest.php`, in DDEV sind `flz_data_protection` und `flz_permission_matrix` installiert und aktiv); Bedienoberfläche ohne Browser-Prompts (Aktions-Dialoge für Teilen/AS eintragen/Kontakt, inkl. DDEV-Browser-Smoke).

## Marktanalyse 2026-12-06 (Quelle: Parent docs/market-analysis/, siehe roadmap-empfehlungen.md, produkte/flz_akut.md, review-2026-12-06.md)

### MKT-AKUT-01 – Uncommitted Worktree (25 Dateien, u. a. FirstStart-Feature) klären

Den uncommitted Worktree (25 Dateien, u. a. FirstStart-Feature) klären: nach Freigabe committen oder nach Entscheidung verwerfen. Begründung: Der kritische Review hat den dirty Tree als Reproduzierbarkeitsmangel des Repo-Stands markiert (Parent `docs/market-analysis/review-2026-12-06.md` F-1, `docs/market-analysis/produkte/flz_akut.md`).
Status: offen. Gate: Freigabe Simon.

### MKT-AKUT-02 – Store-Readiness-Doku und schreibender DB-Rollback-/Konkurrenz-Test vor Store-Ziel

Vor einem Store-Ziel die Store-Readiness-Doku erstellen und einen schreibenden DB-Rollback-/Konkurrenz-Test durchführen; dafür ist ausdrücklich ein freigegebener isolierter Testlauf erforderlich (siehe bestehende Roadmap oben). Begründung: Store-Compliance verlangt Zertifikate und nachweisbare Rollback-/Konkurrenzsicherheit vor öffentlicher Vermarktung (Parent `docs/market-analysis/roadmap-empfehlungen.md` §6, `docs/market-analysis/produkte/flz_akut.md`).
Status: offen. Gate: Freigabe Simon (isolierter Testlauf).

### MKT-AKUT-03 – Positionierung nur als Bundle-/Suite-Komponente

flz_akut nur als Bundle-/Suite-Komponente positionieren — der Wert entsteht ausschließlich über die flzplaner-V1- und flz_kapazitaet-V1-Consumer; kein Store-Einzelprodukt vor Store-Readiness. Begründung: P3 der Vermarktungsreihenfolge — flz_akut wird nur als Suite-/Bundle-Komponente weiterentwickelt, nie als Einzelprodukt (Parent `docs/market-analysis/roadmap-empfehlungen.md` §1 P3 und §2, `docs/market-analysis/produkte/flz_akut.md`).
Status: zurückgestellt (Store-Einzelprodukt vor Store-Readiness).
