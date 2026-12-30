<?php

declare(strict_types=1);

namespace OCA\FlzAkut\Listener;

use OCA\FlzAkut\Service\PermissionSettingsService;
use OCA\FlzOrganization\PublicApi\V1\OrganizationRoleUsageQueryEvent;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;

/**
 * Meldet flz_organization, welche Organisations-Rollenschlüssel die Akut-App-Logik
 * persistiert verwendet (AppConfig-Rechtezuordnungen je Action-Capability).
 * Standalone-Zustand: Provider-Klasse fehlt -> es wird nichts gemeldet.
 *
 * @template-implements IEventListener<OrganizationRoleUsageQueryEvent>
 */
final class OrganizationRoleUsageQueryListener implements IEventListener {
    public function __construct(private PermissionSettingsService $permissions) {}

    public function handle(Event $event): void {
        if (!$event instanceof OrganizationRoleUsageQueryEvent) return;
        // Literal statt Application::APP_ID: so bleibt der Listener ohne NC-Framework testbar.
        $event->provideUsedRoleKeys('flz_akut', $this->permissions->allUsedRoleKeys());
    }
}
