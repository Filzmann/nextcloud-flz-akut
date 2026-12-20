<?php

declare(strict_types=1);

// Vertragstest: Erststart-Seite und Defer-Endpunkt der Akutschichtvermittlung.
// - page#firstStart ist eine reine GET-Route, braucht NoCSRFRequired (lesend), aber
//   KEIN NoAdminRequired: die Erststart-Seite ist Nextcloud-Admins vorbehalten.
// - permission_settings#defer ist POST und darf weder NoCSRFRequired noch NoAdminRequired
//   tragen (schreibend, admin-only wie permission_settings#save).
// - PageController::index leit nur Admins auf die Erststart-Seite um, solange der
//   Erststart offen ist.

$root = dirname(__DIR__, 2);
$page = (string)file_get_contents($root . '/lib/Controller/PageController.php');
$permissionSettings = (string)file_get_contents($root . '/lib/Controller/PermissionSettingsController.php');
$routeDefinition = require $root . '/appinfo/routes.php';

$attributesFor = static function (string $source, string $method): string {
    $pattern = '/(?<attributes>(?:#\\[[^\\]]*\\]\\s*)*)public function '
        . preg_quote($method, '/') . '\\(/s';
    if (preg_match($pattern, $source, $matches) !== 1) {
        throw new RuntimeException("Controller-Methode {$method} fehlt.");
    }
    return $matches['attributes'];
};

$routes = [];
foreach ($routeDefinition['routes'] ?? [] as $route) {
    if (isset($route['name'])) {
        $routes[$route['name']] = $route;
    }
}

if (($routes['page#firstStart']['verb'] ?? null) !== 'GET' || ($routes['page#firstStart']['url'] ?? null) !== '/erststart') {
    throw new RuntimeException('Die Erststart-Seite fehlt als GET-Route /erststart.');
}
$firstStartAttributes = $attributesFor($page, 'firstStart');
if (!str_contains($firstStartAttributes, 'NoCSRFRequired')) {
    throw new RuntimeException('Die lesende Erststart-Seite braucht NoCSRFRequired.');
}
if (str_contains($firstStartAttributes, 'NoAdminRequired')) {
    throw new RuntimeException('Die Erststart-Seite darf nicht für beliebige Nutzer freigegeben sein (kein NoAdminRequired).');
}
if (!str_contains($page, 'firstStartDone()')) {
    throw new RuntimeException('PageController::index muss den Erststart-Stand prüfen.');
}
if (!str_contains($page, 'RedirectResponse') || !str_contains($page, 'page.firstStart')) {
    throw new RuntimeException('PageController::index muss Admins bei offenem Erststart auf die Erststart-Seite umleiten.');
}

if (($routes['permission_settings#defer']['verb'] ?? null) !== 'POST') {
    throw new RuntimeException('Der Defer-Endpunkt muss POST sein.');
}
$deferAttributes = $attributesFor($permissionSettings, 'defer');
if (str_contains($deferAttributes, 'NoCSRFRequired') || str_contains($deferAttributes, 'NoAdminRequired')) {
    throw new RuntimeException('Der Defer-Endpunkt umgeht CSRF- oder Nextcloud-Adminschutz.');
}
if (!str_contains($permissionSettings, '$this->settings->defer()')) {
    throw new RuntimeException('Der Defer-Endpunkt muss den Erststart im Service abschließen.');
}

$template = (string)file_get_contents($root . '/templates/first-start.php');
if (!str_contains($template, "script(Application::APP_ID, 'first-start')")) {
    throw new RuntimeException('Die Erststart-Seite lädt ihr eigenes JS-Modul.');
}
if (!str_contains($template, "permission-form.php")) {
    throw new RuntimeException('Die Erststart-Seite bindet das gemeinsame Berechtigungsformular ein.');
}
$formPartial = (string)file_get_contents($root . '/templates/partials/frontend/permission-form.php');
if (!str_contains($formPartial, 'id="flz-akut-permission-settings"')) {
    throw new RuntimeException('Das gemeinsame Berechtigungsformular fehlt.');
}

echo "flz_akut page first-start contract tests passed\n";
