<?php

declare(strict_types=1);

namespace OCA\FlzAkut\Service;

use OCP\IL10N;
use OCP\IUser;

/** Nur Berechtigungen und statische UI-Texte für die OrgSuite-Vorschau. */
final class SuiteViewProvider
{
    public function __construct(
        private AccessService $access,
        private IL10N $l10n,
    )
    {
    }

    /** @return array{visible:bool,sections:list<array{label:string,controls:list<string>}>,complete:bool} */
    public function __invoke(IUser $target, bool $includeControls): array
    {
        $bureaux = $this->access->bureauKeysFor($target, AkutCapability::READ);
        $sections = [];
        if ($bureaux !== [] && $includeControls)
        {
            $controls = [];
            foreach ([
                AkutCapability::CREATE => $this->l10n->t('+ Neue Lücke'),
                AkutCapability::SPLIT => $this->l10n->t('Schicht teilen'),
            ] as $capability => $label)
            {
                if (array_intersect($bureaux, $this->access->bureauKeysFor($target, $capability)) !== [])
                {
                    $controls[] = $label;
                }
            }
            $sections[] = [
                'label' => $this->l10n->t('Offene und vermittelte Schichten'),
                'controls' => $controls,
            ];
        }
        return ['visible' => $bureaux !== [], 'sections' => $sections, 'complete' => $bureaux === []];
    }
}
