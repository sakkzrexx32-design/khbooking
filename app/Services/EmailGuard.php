<?php

namespace App\Services;

use InvalidArgumentException;

class EmailGuard
{
    private const SHORTENERS = ['bit.ly', 'tinyurl.com', 't.co', 'is.gd', 'cutt.ly', 'goo.gl', 'rebrand.ly'];

    private const CRED_ASK = [
        'reply with your password', 'reply with the code', 'send your password', 'cvv',
        'send us your password', 'enter your password below', 'confirm your card number',
        'your full card number', 'seed phrase', 'recovery phrase', 'verify your card',
        'social security number', 'confirm your bank details',
    ];

    public static function assertSafe(string $subject, string $html): void
    {
        if (preg_match('/<\s*(form|input|textarea|select)\b/i', $html)) {
            throw new InvalidArgumentException('No forms or input fields in email (G2)');
        }
        $body = mb_strtolower($subject."\n".$html);
        foreach (self::CRED_ASK as $phrase) {
            if (str_contains($body, $phrase)) {
                throw new InvalidArgumentException("Email asks the recipient for credentials: {$phrase} (G2)");
            }
        }

        preg_match_all('/\b(?:href|src)\s*=\s*(["\'])(.*?)\1/is', $html, $matches);
        foreach ($matches[2] as $url) {
            $low = strtolower(trim(html_entity_decode($url)));
            if (preg_match('/^(mailto:|tel:|cid:|#)/', $low)) {
                continue;
            }
            if (! str_starts_with($low, 'https://')) {
                throw new InvalidArgumentException("Email links/assets must be absolute https: {$url} (G3)");
            }
            if (! self::hostOk((string) parse_url($low, PHP_URL_HOST)) || parse_url($low, PHP_URL_USER) !== null) {
                throw new InvalidArgumentException("Shortened, numeric-host or credential-bearing URL: {$url} (G3)");
            }
        }

        preg_match_all('/<a\b[^>]*\bhref\s*=\s*(["\'])(.*?)\1[^>]*>(.*?)<\/a>/is', $html, $anchors, PREG_SET_ORDER);
        foreach ($anchors as $anchor) {
            $real = (string) parse_url(strtolower(trim(html_entity_decode($anchor[2]))), PHP_URL_HOST);
            if ($real === '') {
                continue;
            }
            preg_match_all('/\b(?:https?:\/\/)?((?:[a-z0-9-]+\.)+[a-z]{2,})/i', html_entity_decode(strip_tags($anchor[3])), $shown);
            foreach ($shown[1] as $host) {
                $host = strtolower($host);
                if ($host !== $real && ! str_ends_with($real, '.'.$host) && ! str_ends_with($host, '.'.$real)) {
                    throw new InvalidArgumentException("Anchor text {$host} does not match link host {$real} (G3)");
                }
            }
        }
    }

    private static function hostOk(string $host): bool
    {
        if ($host === '' || str_contains($host, 'xn--') || filter_var(trim($host, '[]'), FILTER_VALIDATE_IP)) {
            return false;
        }
        foreach (self::SHORTENERS as $s) {
            if ($host === $s || str_ends_with($host, '.'.$s)) {
                return false;
            }
        }

        return true;
    }
}
