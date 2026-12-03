<?php

declare(strict_types=1);

namespace Fnn\FnnPowermailAltcha\Domain\Validator\SpamShield;

use Fnn\FnnPowermailAltcha\Service\AltchaService;
use In2code\Powermail\Domain\Model\Answer;
use In2code\Powermail\Domain\Validator\SpamShield\AbstractMethod;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Altcha-based spam protection for powermail.
 *
 * Powermail passes the method configuration (plugin.tx_powermail.settings.setup.spamshield.methods.2025.configuration)
 * as $this->configuration: hmacKey, maxNumber, expires.
 */
class AltchaMethod extends AbstractMethod
{
    public const FIELD_TYPE = 'altchaSpamProtection';

    /**
     * Checks if the mail contains a spam protection field and validates it.
     *
     * @return bool true if the mail is spam
     */
    public function spamCheck(): bool
    {
        // Only the create actions are checked
        $action = $this->arguments['action'] ?? '';
        if ($action !== 'create' && $action !== 'checkCreate') {
            return false;
        }

        $require = false;
        foreach ($this->mail->getForm()->getPages() as $page) {
            foreach ($page->getFields() as $field) {
                if ($field->getType() === self::FIELD_TYPE) {
                    $require = true;
                }
            }
        }

        if (!$require) {
            return false;
        }

        /** @var Answer $answer */
        foreach ($this->mail->getAnswers() as $answer) {
            if ($answer->getField()?->getType() === self::FIELD_TYPE) {
                return !$this->altchaCheck(is_string($answer->getValue()) ? $answer->getValue() : '', $answer);
            }
        }

        // form has an Altcha field, but the mail has no answer for it
        return true;
    }

    /**
     * Validates the Altcha solution and stores the result ("valid"/"invalid") as answer value.
     *
     * @param string $value The base64 encoded solution of the widget.
     * @param Answer $answer The answer of the Altcha field.
     * @return bool true if the solution is valid
     */
    protected function altchaCheck(string $value, Answer $answer): bool
    {
        $checkResult = false;
        $hmacKey = AltchaService::resolveHmacKey($this->configuration);
        $payload = json_decode((string)base64_decode($value, true), true);

        if ($hmacKey !== '' && is_array($payload)) {
            $altchaService = GeneralUtility::makeInstance(
                AltchaService::class,
                $hmacKey,
                AltchaService::resolveMaxNumber($this->configuration),
                AltchaService::resolveExpires($this->configuration)
            );
            $checkResult = $altchaService->verifySolution($payload);
        }

        $answer->setValue($checkResult ? 'valid' : 'invalid');
        return $checkResult;
    }
}
