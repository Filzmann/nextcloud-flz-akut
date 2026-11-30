<?php

declare(strict_types=1);

namespace OCA\FlzAkut\Privacy;

use OCA\FlzAkut\Service\AssistantInfoService;
use OCA\FlzDataProtection\PublicApi\V1\PersonalDataEntry;
use OCA\FlzDataProtection\PublicApi\V1\PersonalDataPage;
use OCA\FlzDataProtection\PublicApi\V1\PersonalDataProvider;
use OCA\FlzDataProtection\PublicApi\V1\PersonalDataRequest;
use OCA\FlzDataProtection\PublicApi\V1\ProviderDescriptor;

final class AkutPersonalDataProvider implements PersonalDataProvider
{
    public function __construct(private AkutPrivacySource $source)
    {
    }

    public function descriptor(): ProviderDescriptor
    {
        return new ProviderDescriptor('flz_akut', 'Akutschichtvermittlung', '1.0', ['nextcloud-user'], ['personal-data'], 500);
    }

    public function collect(PersonalDataRequest $request): PersonalDataPage
    {
        if ($request->subject()->subjectType() !== 'nextcloud-user')
        {
            return new PersonalDataPage('not_applicable');
        }
        if ($request->cursor() !== null)
        {
            throw new \InvalidArgumentException('Cursor-Paging wird nicht unterstützt.');
        }
        $rows = $this->source->forSubject($request->subject()->subjectId(), $request->pageLimit() + 1);
        $limited = count($rows) > $request->pageLimit();
        if ($limited)
        {
            $rows = array_slice($rows, 0, $request->pageLimit());
        }
        $entries = [];
        $withheld = false;
        foreach ($rows as $row)
        {
            $attributes = null;
            if (($row['kind'] ?? '') === 'user-config')
            {
                [$attributes, $restricted] = $this->profileProjection($row);
                $withheld = $withheld || $restricted;
            }
            $entries[] = $this->entry($row, $attributes);
        }
        $restrictions = $limited ? ['Ausgabelimit erreicht.'] : [];
        if ($withheld)
        {
            $restrictions[] = 'Freitext- und Kürzelinhalte benötigen vor der Auskunft eine gesonderte Drittpersonenprüfung.';
        }
        return $entries === []
            ? new PersonalDataPage('not_applicable')
            : new PersonalDataPage($limited || $withheld ? 'partial' : 'complete', $entries, $restrictions);
    }

    /** @return array{array<string,string>,bool} */
    private function profileProjection(array $row): array
    {
        $key = (string)$row['key'];
        $raw = (string)$row['value'];
        $attributes = ['Schlüssel' => $key];
        if ($key !== AssistantInfoService::KEY_INFO)
        {
            return [$attributes, $raw !== ''];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded))
        {
            return [$attributes, $raw !== ''];
        }
        $rawTags = is_array($decoded['tags'] ?? null) ? $decoded['tags'] : [];
        // Only the app's fixed vocabulary can be disclosed without reviewing other people's text.
        $tags = array_values(array_filter($rawTags, static fn(mixed $tag): bool => is_string($tag) && in_array($tag, AssistantInfoService::TAGS, true)));
        $attributes['Verfügbarkeitstags'] = implode(', ', $tags);
        $restricted = ($decoded['note'] ?? '') !== ''
            || count($tags) !== count($rawTags)
            || (isset($decoded['tags']) && !is_array($decoded['tags']))
            || array_diff(array_keys($decoded), ['tags', 'note']) !== [];
        return [$attributes, $restricted];
    }

    private function entry(array $row, ?array $profileAttributes): PersonalDataEntry
    {
        if (($row['kind'] ?? '') === 'user-config')
        {
            return new PersonalDataEntry(
                categoryId: 'user-config',
                categoryLabel: 'App-Profildaten',
                reference: 'user-config:' . (string)$row['key'],
                summary: 'Beim Nutzer selbst gespeicherte App-Profildaten (AS-Info, interner Kommentar, persönliches Kürzel)',
                purpose: 'Interne Verfügbarkeitshinweise und Kommentare zur Assistenz im Akutdienst',
                source: 'Eingaben fachlich berechtigter Bürorollen; Speicherung direkt beim AS-Nutzer (Nextcloud-UserConfig)',
                recipientCategories: ['Für die konkrete Aktion berechtigte Bürorollen des zuständigen Büros'],
                retention: 'Löschung mit dem Nextcloud-Nutzerkonto bzw. auf Antrag; keine app-eigene Retention',
                thirdCountryTransfer: 'Die App selbst übermittelt keine Daten an Drittländer.',
                automatedDecision: 'Keine automatisierte Personalentscheidung; Vermittlung erfolgt durch berechtigte Mitarbeitende.',
                thirdPartyContentNotice: 'Freitext und Kürzel werden nicht automatisch ausgegeben. Bekannte strukturierte Verfügbarkeitstags bleiben enthalten; zurückgehaltene Inhalte benötigen eine gesonderte Drittpersonenprüfung.',
                attributes: $profileAttributes ?? [],
            );
        }
        $contact = $row['kind'] === 'contact';
        return new PersonalDataEntry(
            categoryId: $contact ? 'contact-attempt' : 'acute-shift',
            categoryLabel: $contact ? 'Kontaktversuch' : 'Akutschicht',
            reference: ($contact ? 'contact:' : 'shift:') . (int)$row['id'],
            summary: $contact ? 'Kontaktversuch per ' . (string)$row['channel'] : 'Akutschicht ' . (string)$row['team_code'],
            purpose: 'Kurzfristige Besetzung offener Assistenzschichten',
            source: 'Eingaben fachlich berechtigter Bürorollen und read-only Planer-Teambezug',
            recipientCategories: ['Für die konkrete Aktion berechtigte Bürorollen des zuständigen Büros'],
            retention: 'Standard 180 Tage; durch Datenschutzbeauftragte innerhalb 30 bis 365 Tagen konfigurierbar, jedoch nie vor einem Monat nach Monatsende.',
            thirdCountryTransfer: 'Die App selbst übermittelt keine Daten an Drittländer.',
            automatedDecision: 'Keine automatisierte Personalentscheidung; Vermittlung erfolgt durch berechtigte Mitarbeitende.',
            thirdPartyContentNotice: 'Freie Kommentare und Angaben anderer Personen werden nicht ausgegeben.',
            attributes: $contact ? [
                'Kanal' => (string)$row['channel'],
                'Ergebnis' => (string)$row['outcome'],
                'Zeitpunkt' => (string)$row['contacted_at'],
            ] : [
                'Team' => (string)$row['team_code'],
                'Beginn' => (string)$row['starts_at'],
                'Ende' => (string)$row['ends_at'],
                'Status' => (string)$row['state'],
            ],
        );
    }
}
