<?php

declare(strict_types=1);

use OCA\FlzAkut\Service\AssistantTeamGuard;

require_once dirname(__DIR__) . '/bootstrap.php';

$team = [
    'teamCode' => 'asn-1',
    'bureauKey' => 'buero-a',
    'assistants' => [
        ['uid' => 'assistant-a', 'displayName' => 'Assistenz A'],
        ['uid' => 'assistant-b', 'displayName' => 'Assistenz B'],
    ],
];

// Positiv: Teammitglied darf vermittelt werden.
AssistantTeamGuard::assertInTeam($team, 'assistant-b');

// Negativ: fremde UID darf nicht vermittelt werden.
foreach (['assistant-c', '', 'assistant-a ', '0', 'assistant-a<script>'] as $foreign) {
    try {
        AssistantTeamGuard::assertInTeam($team, $foreign);
        throw new RuntimeException('Fremde AssistenzUID "' . $foreign . '" wurde nicht abgelehnt.');
    } catch (DomainException) {}
}

// Negativ: Team ohne Assistentenliste lehnt ab (fail closed).
try {
    AssistantTeamGuard::assertInTeam(['teamCode' => 'asn-1'], 'assistant-a');
    throw new RuntimeException('Team ohne Assistenten darf keine Vermittlung erlauben.');
} catch (DomainException) {}

// Negativ: strikte Typprüfung — numerische UID in der Liste darf nicht per Typumwandlung matchen.
try {
    AssistantTeamGuard::assertInTeam(['assistants' => [['uid' => 0]]], '0');
    throw new RuntimeException('Nicht-string UID darf nicht per Koercion matchen.');
} catch (DomainException) {}

echo "flz_akut assistant team guard tests passed\n";
