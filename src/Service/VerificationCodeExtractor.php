<?php

namespace App\Service;

/**
 * Best-effort verification code extraction from an incoming email (subject + HTML body).
 * Works fully offline, no external calls.
 */
class VerificationCodeExtractor
{
    /**
     * Keyword followed by the code, e.g. "验证码：123456", "verification code is AB12CD".
     */
    private const KEYWORD_BEFORE_CODE = [
        '/(?:验证码|校验码|动态码|安全码|确认码|激活码|登录码|认证码|口令)\s*(?:为|是|:|：)?\s*([A-Za-z0-9]{4,8})(?![A-Za-z0-9])/u',
        '/(?:verification\s+code|verify\s+code|validation\s+code|confirmation\s+code|security\s+code|login\s+code|sign[-\s]?in\s+code|one[-\s]?time\s+(?:code|password|pin)|passcode|otp)\s*(?:is|:|：)?\s*([A-Za-z0-9]{4,8})(?![A-Za-z0-9])/i',
        '/(?:code|pin)\s*(?:is|:|：)\s*([A-Za-z0-9]{4,8})(?![A-Za-z0-9])/i',
    ];

    /**
     * Code followed by the keyword, e.g. "123456 是您的验证码", "Use 4821 to verify".
     */
    private const CODE_BEFORE_KEYWORD = [
        '/(?<![A-Za-z0-9])([A-Za-z0-9]{4,8})(?![A-Za-z0-9])\s*(?:是|为)?\s*(?:您的|你的)?\s*(?:[^\s，。,.]{0,12}\s*)?(?:验证码|校验码|动态码|安全码|确认码|激活码)/u',
        '/(?<![A-Za-z0-9])([A-Za-z0-9]{4,8})(?![A-Za-z0-9])\s+(?:is\s+)?(?:your\s+)?(?:verification\s+code|verify\s+code|confirmation\s+code|security\s+code|one[-\s]?time\s+code|otp)\b/i',
        '/(?<![A-Za-z0-9])([A-Za-z0-9]{4,8})(?![A-Za-z0-9])\s*(?:to|for)\s+(?:verify|confirm|log\s*in|sign\s*in|activate)\b/i',
    ];

    public static function extract(?string $subject, ?string $html): ?string
    {
        $subjectText = trim((string) $subject);
        $bodyText = self::htmlToText((string) $html);

        // 1. Keywords around a code in the body text first (most reliable).
        $bodyCode = self::findByPatterns($bodyText, self::KEYWORD_BEFORE_CODE)
            ?? self::findByPatterns($bodyText, self::CODE_BEFORE_KEYWORD);

        if ($bodyCode !== null) {
            return $bodyCode;
        }

        if ($subjectText !== '') {
            $subjectCode = self::findByPatterns($subjectText, self::KEYWORD_BEFORE_CODE)
                ?? self::findByPatterns($subjectText, self::CODE_BEFORE_KEYWORD);
            if ($subjectCode !== null) {
                return $subjectCode;
            }

            // 2. Subject is usually just the code or "xxx 验证码" — accept a standalone digit run.
            if (preg_match('/(?<![A-Za-z0-9])(\d{4,8})(?![A-Za-z0-9])/', $subjectText, $m) === 1) {
                return $m[1];
            }
        }

        // 3. Fallback: a standalone 6-digit number in the body (very common for OTP codes).
        if (preg_match('/(?<![A-Za-z0-9])(\d{6})(?![A-Za-z0-9])/', $bodyText, $m) === 1) {
            return $m[1];
        }

        return null;
    }

    /**
     * @param list<string> $patterns
     */
    private static function findByPatterns(string $text, array $patterns): ?string
    {
        if ($text === '') {
            return null;
        }

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $m) === 1) {
                $code = trim($m[1]);
                // Must contain at least one digit; pure words like "code" or "verify" are not codes.
                if (preg_match('/\d/', $code) === 1) {
                    return strtoupper($code);
                }
            }
        }

        return null;
    }

    public static function htmlToText(string $html): string
    {
        if ($html === '') {
            return '';
        }

        $html = preg_replace('/<(script|style|head|title)\b[^>]*>.*?<\/\1>/is', ' ', $html) ?? $html;
        $html = preg_replace('/<br\s*\/?>|<\/(p|div|tr|td|th|li|h[1-6]|table)>/i', " \n ", $html) ?? $html;
        $text = strip_tags($html);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[\x{00A0}\x{200B}]/u', ' ', $text) ?? $text;

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }
}