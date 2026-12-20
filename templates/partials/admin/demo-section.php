<?php

declare(strict_types=1);

/** @var bool $demoActive */
$demoActive = (bool)($demoActive ?? false);
?>
<section class="flz-akut-admin-panel flz-box" aria-labelledby="flz-akut-demo-heading">
    <h3 id="flz-akut-demo-heading"><?php p($l->t('Demo-Pack')); ?></h3>
    <p><?php p($l->t('Das Pack legt ein synthetisches Demokonto (flz-demo-akut-bo) und markierte Demo-Schichten im Demo-Büro an. Es wird ausschließlich nach dieser Bestätigung installiert.')); ?></p>
    <p><?php p($l->t('Fremde Konten, fremde Gruppen und read-only LDAP-Gruppen werden vor der ersten Änderung abgewiesen.')); ?></p>
    <p id="flz-akut-demo-status" class="flz-akut-admin-status" role="status" aria-live="polite"><?php p($demoActive ? $l->t('Demo-Pack ist aktiv.') : $l->t('Demo-Pack ist nicht aktiv.')); ?></p>
    <p id="flz-akut-demo-notice" class="flz-akut-admin-notice" role="status" aria-live="polite" hidden></p>
    <label class="flz-akut-demo-confirm"><input id="flz-akut-demo-confirm" type="checkbox"> <?php p($l->t('Ich bestätige die Installation synthetischer Demodaten.')); ?></label>
    <button id="flz-akut-demo-install" type="button" class="primary" disabled><?php p($l->t('Akut-Demo-Pack installieren')); ?></button>
    <label class="flz-akut-demo-confirm"><input id="flz-akut-demo-cleanup-confirm" type="checkbox"> <?php p($l->t('Ich bestätige die Entfernung der synthetischen Demodaten.')); ?></label>
    <button id="flz-akut-demo-cleanup" type="button" disabled><?php p($l->t('Akut-Demo-Pack entfernen')); ?></button>
</section>
