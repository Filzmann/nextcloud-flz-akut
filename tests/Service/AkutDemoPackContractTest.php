<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$service = file_get_contents($root . '/lib/Service/AkutDemoPackService.php');
$command = file_get_contents($root . '/lib/Command/SeedDemoCommand.php');
$cleanupCommand = file_get_contents($root . '/lib/Command/CleanupDemoCommand.php');
$controller = file_get_contents($root . '/lib/Controller/DemoAdminController.php');
$routes = file_get_contents($root . '/appinfo/routes.php');
$info = file_get_contents($root . '/appinfo/info.xml');
$application = file_get_contents($root . '/lib/AppInfo/Application.php');
$listener = file_get_contents($root . '/lib/Listener/DemoContentStateChangedListener.php');
$template = file_get_contents($root . '/templates/admin.php');
$partial = file_get_contents($root . '/templates/partials/admin/demo-section.php');
$settings = file_get_contents($root . '/lib/Settings/Admin.php');
if (in_array(false, [$service, $command, $cleanupCommand, $controller, $routes, $info, $application, $listener, $template, $partial, $settings], true)) throw new RuntimeException('Akut-Demo-Pack ist unvollständig.');
foreach (['DemoContentPackInterface', 'DemoAccountProvisioningService', "->provision(self::PACK_ID", "PACK_ID = 'flz-akut-demo'", "'flz-demo-akut-bo'", 'ShiftStore', 'listDemoShiftIds', 'deleteShiftsWithDependents'] as $contract) if (!str_contains($service, $contract)) throw new RuntimeException("Akut-Demo-Vertrag fehlt: {$contract}");
foreach (['function packId(', 'function install(', 'function cleanup(', 'function isActive(', 'function setActive(', "->cleanup(self::PACK_ID)", 'demo_content_active'] as $contract) if (!str_contains($service, $contract)) throw new RuntimeException("DemoContentPackInterface-Vertrag fehlt: {$contract}");
foreach (['AkutDemoPackService', '->install()', 'flz_akut:demo:seed'] as $contract) if (!str_contains($command, $contract)) throw new RuntimeException("Demo-Seed-Command delegiert nicht: {$contract}");
foreach (['AkutDemoPackService', '->cleanup()', 'flz_akut:demo:cleanup'] as $contract) if (!str_contains($cleanupCommand, $contract)) throw new RuntimeException("Demo-Cleanup-Command delegiert nicht: {$contract}");
foreach (['/api/admin/demo-pack/install', '/api/admin/demo-pack/cleanup', "'verb'=>'POST'", 'demo_admin#install', 'demo_admin#cleanup'] as $contract) if (!str_contains($routes, $contract)) throw new RuntimeException("Demo-Route fehlt: {$contract}");
foreach (['DemoContentStateChangedEvent', 'DemoContentStateChangedListener'] as $contract) if (!str_contains($application, $contract)) throw new RuntimeException("DemoContentStateChangedEvent-Listener-Registrierung fehlt: {$contract}");
foreach (['DemoContentStateChangedEvent', 'setActive(', 'isActive()'] as $contract) if (!str_contains($listener, $contract)) throw new RuntimeException("Demo-Event-Listener fehlt: {$contract}");
foreach (['<command>OCA\\FlzAkut\\Command\\SeedDemoCommand</command>', '<command>OCA\\FlzAkut\\Command\\CleanupDemoCommand</command>'] as $contract) if (!str_contains($info, $contract)) throw new RuntimeException("Command-Registrierung in info.xml fehlt: {$contract}");
foreach (['private function isAdmin()', '$this->groups->isAdmin(', 'Http::STATUS_FORBIDDEN', 'function install(', 'function cleanup(', '$confirmed !== true', 'Http::STATUS_BAD_REQUEST'] as $contract) if (!str_contains($controller, $contract)) throw new RuntimeException("Adminschutz fehlt: {$contract}");
if (str_contains($controller, 'NoCSRFRequired')) throw new RuntimeException('Demo-Installation umgeht CSRF.');
if (str_contains($controller, 'temporaryAdminAccess')) throw new RuntimeException('Der ausschließlich synthetische Demo-Pack darf keine fachliche Adminfreigabe verlangen.');
foreach (['id="flz-akut-demo-status"', 'id="flz-akut-demo-install"', 'id="flz-akut-demo-cleanup"', 'id="flz-akut-demo-confirm"', 'id="flz-akut-demo-cleanup-confirm"', 'aria-live="polite"', 'role="status"'] as $contract) if (!str_contains($partial, $contract)) throw new RuntimeException("Demo-Adminoberfläche fehlt: {$contract}");
if (!str_contains($template, "partials/admin/demo-section.php")) throw new RuntimeException('Admin-Template bindet das Demo-Partial nicht ein.');
if (!str_contains($settings, 'demoActive')) throw new RuntimeException('Admin-Settings liefern den Demo-Status nicht als Template-Variable.');

echo "AkutDemoPackContractTest: OK\n";
