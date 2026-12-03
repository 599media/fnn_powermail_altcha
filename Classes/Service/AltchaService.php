<?php

declare(strict_types=1);

namespace Fnn\FnnPowermailAltcha\Service;

use AltchaOrg\Altcha\Altcha;
use AltchaOrg\Altcha\ChallengeOptions;
use Fnn\FnnPowermailAltcha\Domain\Model\Challenge;
use Fnn\FnnPowermailAltcha\Domain\Repository\ChallengeRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * The AltchaService class provides methods to create and verify challenges using
 * the Altcha library. It integrates with a repository to persist and manage challenges.
 */
class AltchaService
{
    /**
     * Placeholder of the hmacKey constant; it counts as "not set"
     */
    public const HMAC_KEY_PLACEHOLDER = '[YOUR_UNIQUE_KEY_HERE]';

    public const DEFAULT_MAX_NUMBER = 1000000;

    public const DEFAULT_EXPIRES = 86400;

    protected ChallengeRepository $challengeRepository;

    public function __construct(
        protected string $hmacKey,
        protected int $maxNumber,
        protected int $expires,
        protected int $pid = 0
    ) {
        $this->challengeRepository = GeneralUtility::makeInstance(ChallengeRepository::class);
    }

    /**
     * HMAC key of the spam shield method configuration; falls back to the TYPO3 encryption key.
     * Returns an empty string if neither is set.
     *
     * @param array $configuration plugin.tx_powermail.settings.setup.spamshield.methods.2025.configuration
     */
    public static function resolveHmacKey(array $configuration): string
    {
        $hmacKey = trim((string)($configuration['hmacKey'] ?? ''));
        if ($hmacKey !== '' && $hmacKey !== self::HMAC_KEY_PLACEHOLDER) {
            return $hmacKey;
        }
        return (string)($GLOBALS['TYPO3_CONF_VARS']['SYS']['encryptionKey'] ?? '');
    }

    public static function resolveMaxNumber(array $configuration): int
    {
        $maxNumber = (int)($configuration['maxNumber'] ?? 0);
        return $maxNumber > 0 ? $maxNumber : self::DEFAULT_MAX_NUMBER;
    }

    /**
     * Lifetime of a challenge in seconds (0 or empty: 24 hours)
     */
    public static function resolveExpires(array $configuration): int
    {
        $expires = (int)($configuration['expires'] ?? 0);
        return $expires > 0 ? $expires : self::DEFAULT_EXPIRES;
    }

    /**
     * Creates a new challenge based on the configured options and repository.
     *
     * @return \AltchaOrg\Altcha\Challenge The created challenge instance from the Altcha library.
     */
    public function createChallenge(): \AltchaOrg\Altcha\Challenge
    {
        $options = new ChallengeOptions(
            maxNumber: $this->maxNumber,
            expires: (new \DateTimeImmutable())->add(new \DateInterval('PT' . $this->expires . 'S')),
        );

        $altcha = new Altcha($this->hmacKey);
        $altchaChallenge = $altcha->createChallenge($options);
        $challenge = new Challenge(
            $altchaChallenge->challenge,
            $options->expires->getTimestamp()
        );
        $challenge->setPid($this->pid);

        $this->challengeRepository->add($challenge);
        $this->challengeRepository->persistAll();

        return $altchaChallenge;
    }

    /**
     * Verifies the solution to a given challenge from the provided payload.
     * A challenge can only be solved once (it has to exist and be unsolved).
     *
     * @param array $payload An associative array containing the challenge data to verify.
     * @return bool Returns true if the solution is valid, false otherwise.
     */
    public function verifySolution(array $payload): bool
    {
        if (!is_string($payload['challenge'] ?? null)) {
            return false;
        }
        $challenge = $this->challengeRepository->findByChallenge($payload['challenge']);

        if (is_null($challenge)) {
            return false;
        }

        $altcha = new Altcha($this->hmacKey);
        $checkResult = $altcha->verifySolution($payload, true);
        if ($checkResult) {
            $challenge->setSolved(true);
            $this->challengeRepository->update($challenge);
            $this->challengeRepository->persistAll();
        }

        $this->challengeRepository->removeObsolete();

        return $checkResult;
    }
}
