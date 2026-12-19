<?php

declare(strict_types=1);

use OCA\FlzAkut\AppInfo\Application;

script(Application::APP_ID, 'shared/api-client');
script(Application::APP_ID, 'shared/l10n');
script(Application::APP_ID, 'first-start');
style(Application::APP_ID, 'app');

$settings = is_array($_['permissionSettings'] ?? null) ? $_['permissionSettings'] : [];
$selection = is_array($_['roleSelection'] ?? null) ? $_['roleSelection'] : [];
$options = is_array($selection['options'] ?? null) ? $selection['options'] : [];
?>
<main id="flz-akut-first-start" class="section" aria-labelledby="flz-akut-first-start-heading">
    <h1 id="flz-akut-first-start-heading"><?php p($l->t('Erststart: Grundeinstellungen der Akutschichtvermittlung festlegen')); ?></h1>
    <p><?php p($l->t('Ordnen Sie hier einmalig zu, welche Organigrammrollen welche der acht Akutrechte erhalten. Jedes Recht gilt dabei immer nur für das eigene Büro des jeweiligen Bereichs; die Bürobereiche selbst werden nicht einzeln berechtigt. Die Zuordnung erscheint anschließend in der Berechtigungsmatrix.')); ?></p>
    <p><strong><?php p($l->t('Standard:')); ?></strong><?php p($l->t(' Büroorganisation, Einsatzbegleitung, Büroleitung und Stellvertretende Büroleitung erhalten alle acht Rechte jeweils nur in ihrem Bürobereich.')); ?></p>

    <?php if (($selection['message'] ?? '') !== ''): ?>
        <p role="alert"><?php p((string)$selection['message']); ?></p>
    <?php endif; ?>

    <?php require __DIR__ . '/partials/frontend/permission-form.php'; ?>

    <form id="flz-akut-first-start-defer">
        <button type="submit"><?php p($l->t('Später einrichten')); ?></button>
        <p id="flz-akut-first-start-status" role="status" aria-live="polite"></p>
    </form>
</main>
