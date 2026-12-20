<?php

declare(strict_types=1);

// Gemeinsames Berechtigungsformular (Erststart-Seite und Admin-Einstellungen).
// Erwartet: $settings (capability => roleKeys), $selection (mit options), $options.

use OCA\FlzAkut\Service\AkutCapability;

?>
<form id="flz-akut-permission-settings">
    <div class="flz-akut-table-wrap flz-table-wrap">
        <table class="flz-akut-matrix flz-table">
            <caption><?php p($l->t('Berechtigungsmatrix')); ?></caption>
            <thead><tr>
                <th scope="col"><?php p($l->t('Berechtigung')); ?></th>
                <?php foreach ($options as $option): ?>
                    <?php $roleKey = (string)($option['roleKey'] ?? ''); ?>
                    <th scope="col"><?php p((string)($option['label'] ?? $roleKey)); ?> <small><?php p((string)($option['groupId'] ?? '')); ?><?php if (!($option['exists'] ?? false)): ?> – <?php p($l->t('Gruppe fehlt')); ?><?php endif; ?></small></th>
                <?php endforeach; ?>
            </tr></thead>
            <tbody>
            <?php foreach (AkutCapability::DEFINITIONS as $capability => [$permissionId, $label, $description]): ?>
                <?php $selectedRoles = is_array($settings[$capability] ?? null) ? $settings[$capability] : []; ?>
                <tr data-capability="<?php p((string)$capability); ?>">
                    <th scope="row"><?php p($label); ?> <small><?php p($description); ?></small></th>
                    <?php foreach ($options as $option): ?>
                        <?php $roleKey = (string)($option['roleKey'] ?? ''); $exists = (bool)($option['exists'] ?? false); $optionLabel = (string)($option['label'] ?? $roleKey); ?>
                        <td><label>
                            <input type="checkbox" name="<?php p((string)$capability); ?>[]" value="<?php p($roleKey); ?>" <?php if (in_array($roleKey, $selectedRoles, true)): ?>checked<?php endif; ?> <?php if (!$exists): ?>disabled<?php endif; ?> aria-label="<?php p($l->t('%1$s: %2$s', [$label, $optionLabel])); ?>">
                            <?php p($optionLabel); ?>
                        </label></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <button type="submit" class="primary" <?php if (!($selection['available'] ?? false)): ?>disabled<?php endif; ?>><?php p($l->t('Berechtigungen speichern')); ?></button>
    <p id="flz-akut-permission-settings-status" role="status" aria-live="polite"></p>
</form>
