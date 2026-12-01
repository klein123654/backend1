<?php

namespace App\Services;

/**
 * Warns the reader of a message that asks for money before a viewing, a common
 * rental scam. Keyword rules catch candidates (English, Filipino, Cebuano);
 * the AI then gives a second opinion so honest questions like "Is a deposit
 * required?" are not flagged. Clear payment requests ("can you give me money")
 * keep a warning even if the AI is unavailable; general money talk such as a
 * quoted price is only flagged when the AI judges it risky. Messages are never
 * blocked, only marked.
 */
class MessageSafety
{
    public const GENERIC_WARNING = 'This message mentions sending money or payment details.';

    /**
     * Payment requests, payment words and payment channels used in the Philippines.
     * A match is always checked, and still warned about if the AI is unavailable.
     */
    private const PATTERNS = [
        '/\b(deposit|reservation|reserve)\s*(fee|money|payment)?\b/i',
        '/\b(down\s*payment|downpayment|advance\s*(payment|rent)|processing\s*fee|holding\s*fee)\b/i',
        '/\b(send|transfer|pay|wire|deposit)\b.{0,40}\b(money|payment|amount|fee|php|₱|pesos?)\b/iu',
        '/\b(g-?cash|maya|paymaya|bank\s*transfer|bdo|bpi|metrobank|landbank|western\s*union|palawan|cebuana|m\s*lhuillier|remittance)\b/i',
        '/\b(account\s*(number|no\.?|name)|acct\s*no)\b/i',
        '/\b(bayad|magbayad|ipadala|padala|hulog|ihulog)\b/iu',
        // Direct requests for money: "can you give me money", "lend me cash", "pahiram ng pera", "hatagi ko og kwarta".
        '/\b(give|lend|loan|send|wire|spare)\b.{0,20}\b(me|us)\b.{0,30}\b(money|cash|funds?|pera|kwarta|kuwarta)\b/iu',
        '/\b(need|want|asking\s+for)\b.{0,20}\b(money|cash|funds?)\b/i',
        '/\b(pahiram|pautang|utang|padalhan|bigyan|hatagi|ihatag|pahulam)\b.{0,30}\b(pera|kwarta|kuwarta|cash|money)\b/iu',
    ];

    /**
     * General money talk (amounts, "pera", "cash"). Sent to the AI to judge, but
     * not warned about on its own when the AI is unavailable, so ordinary price
     * questions are not flagged.
     */
    private const MONEY_TALK = [
        '/\b(money|cash|funds?|pera|kwarta|kuwarta|salapi)\b/iu',
        '/(₱|\bphp\b)\s*\d|\bp\s?\d{1,3}(,\d{3})+\b|\b\d+(\.\d+)?\s?k\b/iu',
    ];

    public function __construct(private DeepSeekService $deepSeek) {}

    /** Returns a short warning for the recipient, or null when nothing looks wrong. */
    public function check(string $message): ?string
    {
        $paymentRequest = $this->mentionsPayment($message);
        if (! $paymentRequest && ! $this->mentionsMoney($message)) {
            return null;
        }

        $assessment = $this->deepSeek->assessPaymentRisk($message);
        if ($assessment === null) {
            // Without the AI, only clear payment requests get the generic warning.
            return $paymentRequest ? self::GENERIC_WARNING : null;
        }

        if (! $assessment['risky']) {
            return null;
        }

        return $assessment['reason'] !== '' ? $assessment['reason'] : self::GENERIC_WARNING;
    }

    public function mentionsMoney(string $message): bool
    {
        foreach (self::MONEY_TALK as $pattern) {
            if (preg_match($pattern, $message)) {
                return true;
            }
        }

        return false;
    }

    public function mentionsPayment(string $message): bool
    {
        foreach (self::PATTERNS as $pattern) {
            if (preg_match($pattern, $message)) {
                return true;
            }
        }

        return false;
    }
}
