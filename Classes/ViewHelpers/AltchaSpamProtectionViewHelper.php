<?php

declare(strict_types=1);

namespace Fnn\FnnPowermailAltcha\ViewHelpers;

use Fnn\FnnPowermailAltcha\Service\AltchaService;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * Creates an Altcha challenge for the powermail field partial
 *
 * Usage: <f:variable name="altchaConfig" value="{pa:altchaSpamProtection(settings: settings)}" />
 */
class AltchaSpamProtectionViewHelper extends AbstractViewHelper
{
    public function initializeArguments(): void
    {
        parent::initializeArguments();
        $this->registerArgument('settings', 'array', 'Powermail settings', false, []);
    }

    /**
     * @return array{altchaChallenge: ?\AltchaOrg\Altcha\Challenge, langLabels: array, lifetime: int, configuration: array, hmacKey: string}
     *               hmacKey is "error" if no key is configured (the key itself is never handed to the template)
     */
    public function render(): array
    {
        $settings = (array)$this->arguments['settings'];
        $configuration = (array)($settings['spamshield']['methods'][2025]['configuration'] ?? []);
        $hmacKey = AltchaService::resolveHmacKey($configuration);
        $expires = AltchaService::resolveExpires($configuration);
        $pid = (int)($settings['main']['pid'] ?? 0);

        $langLabels = [];
        if (is_array($configuration['labels'] ?? null)) {
            foreach (['error', 'expired', 'label', 'verified', 'verifying', 'waitAlert'] as $key) {
                $langLabels[$key] = LocalizationUtility::translate((string)($configuration['labels'][$key] ?? '')) ?? '';
            }
        }

        $altchaChallenge = null;
        if ($hmacKey !== '') {
            $altchaService = GeneralUtility::makeInstance(
                AltchaService::class,
                $hmacKey,
                AltchaService::resolveMaxNumber($configuration),
                $expires,
                $pid > 0 ? $pid : 0
            );
            $altchaChallenge = $altchaService->createChallenge();
        }

        return [
            'altchaChallenge' => $altchaChallenge,
            'langLabels' => $langLabels,
            'lifetime' => $expires,
            'configuration' => array_diff_key($configuration, ['hmacKey' => '']),
            'hmacKey' => $hmacKey === '' ? 'error' : 'ok',
        ];
    }
}
