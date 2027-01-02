<?php

declare(strict_types=1);

namespace OCA\FlzAkut\Permission;

use DomainException;
use OCA\FlzAkut\Service\AkutCapability;
use OCA\FlzAkut\Service\PermissionSettingsService;
use OCA\FlzPermissionMatrix\PublicApi\V1\DetailedPermissionChangeHandler;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionChangeHandlerDescriptor;

/**
 * Schreib-Durchreichung für die Berechtigungsmatrix (right-change).
 *
 * Native Ablage: pro Akut-Capability die Rollenliste `permission_roles_*` in AppConfig.
 * grant/revoke bildet die gewählte Gruppe über PermissionSettingsService::setGroupAssigned()
 * auf die Organigrammrolle ab und schreibt ausschließlich diese native Liste.
 * DPO-/Admin-Zeilen bleiben read-only; base grant/revoke ohne Permission-Key wird abgelehnt.
 */
final class AkutPermissionChangeHandler implements DetailedPermissionChangeHandler
{
    public function __construct(
        private PermissionSettingsService $settings,
    ) {
    }

    public function descriptor(): PermissionChangeHandlerDescriptor
    {
        return new PermissionChangeHandlerDescriptor('flz_akut', 'Akutschichtvermittlung', '1.0', ['right-change']);
    }

    public function supports(string $objectType, string $object, string $appId): bool
    {
        return $appId === 'flz_akut';
    }

    public function supportsDetailed(string $objectType, string $object, string $permission, string $appId): bool
    {
        if ($appId !== 'flz_akut') return false;
        foreach (AkutCapability::DEFINITIONS as $definition) {
            if ($definition[0] === $permission) return true;
        }
        return false;
    }

    public function grant(string $object, string $appId, string $group): array
    {
        throw new DomainException('Ohne Permission-Key ist die Zeile nicht eindeutig; Detailed-Methode verwenden.');
    }

    public function revoke(string $object, string $appId, string $group): array
    {
        throw new DomainException('Ohne Permission-Key ist die Zeile nicht eindeutig; Detailed-Methode verwenden.');
    }

    public function grantDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array
    {
        return $this->settings->setGroupAssigned($permission, $group, true);
    }

    public function revokeDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array
    {
        return $this->settings->setGroupAssigned($permission, $group, false);
    }
}
