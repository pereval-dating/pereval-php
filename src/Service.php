<?php
declare(strict_types=1);

namespace Pereval;

/** @internal */
abstract class Service
{
    protected Http $http;

    final public function __construct(Http $http)
    {
        $this->http = $http;
    }

    /** @param bool|null $value Unknown playback support is omitted. */
    protected function playbackHeaders($value): array
    {
        if ($value === null) {
            return [];
        }
        // A scalar type hint would coerce "false" to true for non-strict callers.
        if (!is_bool($value)) {
            throw new \InvalidArgumentException('profileVideoPlayback must be a boolean or null');
        }
        return ['X-Profile-Video-Playback' => $value ? 'true' : 'false'];
    }

    protected function feedFilters(array $input): array
    {
        if (isset($input['intent']) && $input['intent'] !== '') {
            throw new \InvalidArgumentException('Feed intent was removed. Use conditions in attributes->feed (attribute-feed).');
        }
        unset($input['intent']);
        return $input;
    }

    protected function segment(string $id): string
    {
        if (in_array($id, ['', '.', '..'], true)) {
            throw new \InvalidArgumentException('Invalid path segment');
        }
        return rawurlencode($id);
    }
}
