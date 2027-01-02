<?php

declare(strict_types=1);

namespace OCA\FlzAkut\AppInfo;

use OCA\FlzAkut\Listener\SuiteViewProviderListener;
use OCA\OrgSuite\PublicApi\V1\RegisterSuiteViewProvidersEvent;

use OCA\FlzAkut\Listener\DemoContentStateChangedListener;
use OCA\FlzAkut\Listener\OrganizationRoleUsageQueryListener;
use OCA\FlzOrganization\PublicApi\V1\OrganizationRoleUsageQueryEvent;
use OCA\FlzAkut\Listener\StandaloneNavigationListener;
use OCA\FlzAkut\Vendor\Filzmann\Shared\Event\DemoContentStateChangedEvent;
use OCA\FlzAkut\Repository\DbShiftStore;
use OCA\FlzAkut\Repository\ShiftStore;
use OCA\FlzAkut\Privacy\AkutPrivacySource;
use OCA\FlzAkut\Privacy\NextcloudAkutPrivacySource;
use OCA\FlzAkut\Privacy\AkutProviderListener;
use OCA\FlzAkut\Permission\AkutPermissionChangeHandlerListener;
use OCA\FlzAkut\Permission\AkutPermissionProviderListener;
use OCA\FlzDataProtection\PublicApi\V1\RegisterPersonalDataProvidersEvent;
use OCA\FlzDataProtection\PublicApi\V1\RegisterProcessingMetadataProvidersEvent;
use OCA\FlzDataProtection\PublicApi\V1\RegisterRetentionProvidersEvent;
use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionChangeHandlersEvent;
use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionProvidersEvent;
use OCP\App\IAppManager;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OC\CapabilitiesManager;
use OCP\IL10N;
use OCP\INavigationManager;
use OCP\IURLGenerator;
use OCP\IUserSession;
use OCP\Navigation\Events\LoadAdditionalEntriesEvent;
use Throwable;

final class Application extends App implements IBootstrap {
    public const APP_ID='flz_akut';
    public function __construct(array $urlParams=[]){require_once dirname(__DIR__,2).'/vendor/flz-shared/php/vendor/autoload.php';parent::__construct(self::APP_ID,$urlParams);}
    public function register(IRegistrationContext $context): void
    {
        $context->registerEventListener(RegisterSuiteViewProvidersEvent::class, SuiteViewProviderListener::class);
        $context->registerCapability(\OCA\FlzAkut\Capability\ProductFamilyCapability::class);$context->registerServiceAlias(ShiftStore::class,DbShiftStore::class);$context->registerService(\OCA\FlzAkut\Vendor\Filzmann\Shared\Dpa\V1\DpaDMarkClient::class,static function($c):\OCA\FlzAkut\Vendor\Filzmann\Shared\Dpa\V1\DpaDMarkClient{return new \OCA\FlzAkut\Vendor\Filzmann\Shared\Dpa\V1\DpaDMarkClient($c->get(IAppManager::class),$c->get(\OCP\IServerContainer::class));});$context->registerService(\OCA\FlzAkut\Vendor\Filzmann\Shared\Capacity\V1\CapacityQueryClient::class,static function($c):\OCA\FlzAkut\Vendor\Filzmann\Shared\Capacity\V1\CapacityQueryClient{return new \OCA\FlzAkut\Vendor\Filzmann\Shared\Capacity\V1\CapacityQueryClient($c->get(\OCP\EventDispatcher\IEventDispatcher::class),$c->get(\OCP\IConfig::class));});$context->registerService(\OCA\FlzAkut\Service\DpaOfferLogger::class,static function($c):\OCA\FlzAkut\Service\DpaOfferLogger{return new \OCA\FlzAkut\Service\DpaOfferLogger($c->get(\OCA\FlzAkut\Vendor\Filzmann\Shared\Dpa\V1\DpaDMarkClient::class),$c->get(ShiftStore::class),$c->get(\OCA\FlzAkut\Vendor\Filzmann\Shared\Capacity\V1\CapacityQueryClient::class));});$context->registerService(\OCA\FlzAkut\Domain\ShiftWorkflow::class,static function($c):\OCA\FlzAkut\Domain\ShiftWorkflow{return new \OCA\FlzAkut\Domain\ShiftWorkflow($c->get(ShiftStore::class),null,null,$c->get(\OCA\FlzAkut\Service\DpaOfferLogger::class));});$context->registerServiceAlias(AkutPrivacySource::class,NextcloudAkutPrivacySource::class);$context->registerService(StandaloneNavigationListener::class,static function($c):StandaloneNavigationListener{try{$capabilities=$c->get(CapabilitiesManager::class);}catch(Throwable){$capabilities=null;}return new StandaloneNavigationListener($c->get(IUserSession::class),$c->get(IAppManager::class),$c->get(INavigationManager::class),$capabilities,$c->get(IURLGenerator::class),$c->get(IL10N::class));});$context->registerEventListener(LoadAdditionalEntriesEvent::class,StandaloneNavigationListener::class);$context->registerEventListener(RegisterPersonalDataProvidersEvent::class,AkutProviderListener::class);$context->registerEventListener(RegisterProcessingMetadataProvidersEvent::class,AkutProviderListener::class);$context->registerEventListener(RegisterRetentionProvidersEvent::class,AkutProviderListener::class);$context->registerEventListener(RegisterPermissionProvidersEvent::class,AkutPermissionProviderListener::class);$context->registerEventListener(RegisterPermissionChangeHandlersEvent::class,AkutPermissionChangeHandlerListener::class);$context->registerEventListener(DemoContentStateChangedEvent::class,DemoContentStateChangedListener::class);
        // Unbedingt registrieren (kein class_exists-Guard): Beim App-Boot ist der flz_organization-
        // Autoloader je nach Ladereihenfolge noch nicht aktiv, ein Guard würde den Listener
        // dauerhaft verlieren. Standalone (flz_organization fehlt) schadet die Registrierung
        // nicht — das Event wird dann nie dispatcht, der Listener prüft per instanceof.
        $context->registerEventListener(OrganizationRoleUsageQueryEvent::class,OrganizationRoleUsageQueryListener::class);
    }
    public function boot(IBootContext $context):void{}
}
