<?php
declare(strict_types=1);

namespace Pereval;

final class Webhooks
{
    private string $secret;

    public function __construct(string $secret)
    {
        $this->secret = $secret;
    }

    public function verify(string $body, string $signature): bool
    {
        return $this->secret !== '' && hash_equals(
            'sha256=' . hash_hmac('sha256', $body, $this->secret),
            $signature
        );
    }

    /** Pass the unmodified request body and X-Network-Signature. */
    public function parse(string $body, string $signature): array
    {
        if (!$this->verify($body, $signature)) {
            throw new \UnexpectedValueException('Invalid webhook signature');
        }
        $event = json_decode($body, false, 512, JSON_THROW_ON_ERROR);
        if (!is_string($event->id ?? null) || $event->id === ''
            || !is_string($event->type ?? null) || $event->type === ''
            || !is_string($event->created_at ?? null)
            || !preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d(?:\.\d+)?(?:Z|[+-]\d\d:\d\d)$/D', $event->created_at)
            || !is_object($event->data ?? null)) {
            throw new \UnexpectedValueException('Incomplete event');
        }
        $date = date_parse($event->created_at);
        if ($date['error_count'] || $date['warning_count']) {
            throw new \UnexpectedValueException('Invalid event timestamp');
        }
        return json_decode($body, true, 512, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
    }
}
