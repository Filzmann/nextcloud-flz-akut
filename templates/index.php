<?php
script('flz_akut','shared/api-client');
script('flz_akut','shared/l10n');
script('flz_akut','shared/app-shell');
script('flz_akut','shared/components');
script('flz_akut','app');
style('flz_akut','app');
?>
<main id="flz-akut-app" class="flz-app-shell" aria-labelledby="flz-akut-title">
<?php require __DIR__ . '/partials/frontend/header.php'; ?>
<?php require __DIR__ . '/partials/frontend/create-overlay.php'; ?>
<?php require __DIR__ . '/partials/frontend/action-overlay.php'; ?>
<?php require __DIR__ . '/partials/frontend/mail-overlay.php'; ?>
<?php require __DIR__ . '/partials/frontend/panel-shifts.php'; ?>
</main>
