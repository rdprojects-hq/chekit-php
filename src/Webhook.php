<?php

declare(strict_types=1);

namespace Chekit;

use Chekit\Exception\SignatureVerificationException;
use Chekit\Model\Event;

/**
 * Verifies and parses incoming webhooks.
 *
 *     $event = Webhook::constructEvent(file_get_contents('php://input'),
 *         $_SERVER['HTTP_X_CHEKIT_SIGNATURE'] ?? '', getenv('CHEKIT_WEBHOOK_SECRET'));
 *
 * Header: "t=<unix seconds>,v1=<hex HMAC-SHA256(secret, '<t>.<raw body>')>", one v1 per secret
 * while a rotation lasts. Pass the raw body: re-encoded JSON no longer matches.
 */
final class Webhook
{
    public const SIGNATURE_HEADER = 'X-Chekit-Signature';
    public const DEFAULT_TOLERANCE = 300;

    /**
     * Checks the signature and returns the event.
     *
     * @param string|string[] $secret One whsec_… secret, or several (the old and new during your own rotation)
     * @param int|null $now Unix time to check against (tests); defaults to time()
     *
     * @throws SignatureVerificationException When the signature is missing, malformed, too old or wrong
     */
    public static function constructEvent(string $payload, string $signatureHeader, $secret, int $tolerance = self::DEFAULT_TOLERANCE, ?int $now = null): Event
    {
        self::verifySignature($payload, $signatureHeader, $secret, $tolerance, $now);

        $data = json_decode($payload, true);
        if (!is_array($data) || ($data['object'] ?? null) !== 'event') {
            throw new SignatureVerificationException('The webhook body is not a Chekit event.');
        }
        return Event::from($data);
    }

    /**
     * @param string|string[] $secret
     *
     * @throws SignatureVerificationException
     */
    public static function verifySignature(string $payload, string $signatureHeader, $secret, int $tolerance = self::DEFAULT_TOLERANCE, ?int $now = null): void
    {
        $secrets = array_values(array_filter((array) $secret, static function ($s): bool {
            return is_string($s) && $s !== '';
        }));
        if ($secrets === []) {
            throw new \InvalidArgumentException('A webhook signing secret (whsec_…) is required.');
        }

        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $signatureHeader) as $part) {
            $pair = explode('=', trim($part), 2);
            if (count($pair) !== 2) {
                continue;
            }
            if ($pair[0] === 't' && ctype_digit($pair[1])) {
                $timestamp = (int) $pair[1];
            } elseif ($pair[0] === 'v1') {
                $signatures[] = $pair[1];
            }
        }
        if ($timestamp === null || $signatures === []) {
            throw new SignatureVerificationException('The X-Chekit-Signature header is missing or malformed.');
        }

        $now = $now ?? time();
        if (abs($now - $timestamp) > $tolerance) {
            throw new SignatureVerificationException('The webhook is too old (or the clocks differ by more than ' . $tolerance . ' seconds).');
        }

        foreach ($secrets as $s) {
            $expected = hash_hmac('sha256', $timestamp . '.' . $payload, $s);
            foreach ($signatures as $signature) {
                if (hash_equals($expected, $signature)) {
                    return;
                }
            }
        }
        throw new SignatureVerificationException('No signature matches: wrong secret, or the body was changed.');
    }
}
