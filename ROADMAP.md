# Roadmap

- Entscheidung zur Wirkung späterer DSB-Friständerungen auf bereits gespeicherte Ablaufzeitpunkte treffen (`PRIVACY-DECISION-REQUIRED`).
- Die Schichttransaktion zusätzlich mit echter Datenbank auf Rollback und zwei konkurrierende Änderungen prüfen. Die bisherigen In-Memory- und DB-Adaptertests weisen diese Laufzeitgrenze nicht nach; ein schreibender Runtime-Test benötigt einen ausdrücklich freigegebenen isolierten Testlauf.
- Spätere optionale, versionierte Verknüpfung einer offenen Schicht mit einem konkreten FlzPlaner-Planobjekt getrennt entscheiden.
- Den weiterhin in LocalBase führenden Produktkatalog und Standalone-Navigationsdienst erst im eigenen Kategorie-B-Migrationsschritt ablösen; die Organisations- und Feiertagsgateways verwenden bereits ausschließlich flz_organization.

Erledigt und nachgewiesen: Privacy-/Permission-Consumer-Contract-Matrix gegen den öffentlichen flz_data_protection-V1-Vertrag (`tests/Contract/AppProviderContractsTest.php`, in DDEV sind `flz_data_protection` und `flz_permission_matrix` installiert und aktiv); Bedienoberfläche ohne Browser-Prompts (Aktions-Dialoge für Teilen/AS eintragen/Kontakt, inkl. DDEV-Browser-Smoke).
