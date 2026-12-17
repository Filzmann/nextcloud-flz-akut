<?php

declare(strict_types=1);

namespace OCA\FlzAkut\Controller;

use OCA\FlzAkut\AppInfo\Application;
use OCA\FlzAkut\Service\PermissionSettingsService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\RedirectResponse;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IGroupManager;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCP\IUserSession;

final class PageController extends Controller {
    public function __construct(
        IRequest $request,
        private ?IUserSession $userSession = null,
        private ?IGroupManager $groups = null,
        private ?IURLGenerator $url = null,
        private ?PermissionSettingsService $settings = null,
    ) {parent::__construct(Application::APP_ID,$request);}

    #[NoAdminRequired, NoCSRFRequired]
    public function index(): TemplateResponse|RedirectResponse {
        // Erststart: Admins landen bei offenem Erststart zuerst auf der Erststart-Seite.
        if ($this->settings !== null && !$this->settings->firstStartDone() && $this->isCurrentUserAdmin()) {
            return new RedirectResponse($this->url?->linkToRoute('flz_akut.page.firstStart') ?? '/apps/flz_akut/erststart');
        }
        return new TemplateResponse(Application::APP_ID,'index');
    }

    #[NoCSRFRequired]
    public function firstStart(): TemplateResponse {
        return new TemplateResponse(Application::APP_ID, 'first-start', [
            'permissionSettings' => $this->settings?->current() ?? [],
            'roleSelection' => $this->settings?->selection() ?? ['available' => false, 'complete' => false, 'message' => '', 'options' => []],
        ]);
    }

    #[NoAdminRequired, NoCSRFRequired]
    public function search():TemplateResponse{return new TemplateResponse(Application::APP_ID,'search');}

    private function isCurrentUserAdmin(): bool {
        $user = $this->userSession?->getUser();
        return $user !== null && $this->groups !== null && $this->groups->isAdmin($user->getUID());
    }
}
