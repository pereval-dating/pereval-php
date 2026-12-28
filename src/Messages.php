<?php
declare(strict_types=1);

namespace Pereval;

final class Messages extends Service
{
    public function send(string $match, array $message): array
    {
        return $this->http->request('POST', '/v2/matches/' . $this->segment($match) . '/messages', $message);
    }

    public function list(string $match, string $as, ?string $before = null, ?int $limit = null): array
    {
        return $this->http->request(
            'GET',
            '/v2/matches/' . $this->segment($match) . '/messages',
            null, compact('as', 'before', 'limit')
        );
    }

    public function markRead(string $match, string $as, string $upTo): array
    {
        return $this->http->request(
            'POST',
            '/v2/matches/' . $this->segment($match) . '/read',
            ['as' => $as, 'up_to' => $upTo]
        );
    }

    public function sendPhoto(string $match, array $message): array
    {
        return $this->http->request('POST', '/v2/matches/' . $this->segment($match) . '/photos', $message);
    }

    public function sendVoice(string $match, array $message): array
    {
        return $this->http->request('POST', '/v2/matches/' . $this->segment($match) . '/voice', $message);
    }

    public function sendVideoNote(string $match, array $message): array
    {
        return $this->http->request('POST', '/v2/matches/' . $this->segment($match) . '/video-note', $message);
    }

    public function getPhoto(string $match, string $message, string $viewer): array
    {
        return $this->getMedia($match, $message, $viewer, 'photo', 'image/jpeg', null);
    }

    public function getVoice(string $match, string $message, string $viewer, ?string $range = null): array
    {
        return $this->getMedia($match, $message, $viewer, 'voice', 'audio/mp4', $range);
    }

    public function getVideoNote(string $match, string $message, string $viewer, ?string $range = null): array
    {
        return $this->getMedia($match, $message, $viewer, 'video-note', 'video/mp4', $range);
    }

    public function setLike(string $match, string $message, string $viewer, bool $liked): array
    {
        return $this->http->request('PUT', $this->messagePath($match, $message) . '/like', ['as' => $viewer, 'liked' => $liked]);
    }

    private function getMedia(string $match, string $message, string $viewer, string $kind, string $type, ?string $range): array
    {
        return $this->http->request('GET', $this->messagePath($match, $message) . '/' . $kind,
            null, ['as' => $viewer], ['Range' => $range], [$type]);
    }

    private function messagePath(string $match, string $message): string
    {
        return '/v2/matches/' . $this->segment($match) . '/messages/' . $this->segment($message);
    }

    public function remove(string $matchId, string $messageId, $localId): array
    {
        return $this->http->request('DELETE', '/v2/matches/' . $this->segment($matchId) . '/messages/' . $this->segment($messageId), null, ['local_id' => $localId]);
    }

    public function markReadWithSharing(string $matchId, $localId, string $upTo, bool $share): array
    {
        return $this->http->request('POST', '/v2/matches/' . $this->segment($matchId) . '/read', ['local_id' => $localId, 'up_to' => $upTo, 'share' => $share]);
    }

    /** Supports local_id, include, before, after and limit. */
    public function page(string $matchId, array $filters): array
    {
        return $this->http->request(
            'GET', '/v2/matches/' . $this->segment($matchId) . '/messages',
            null, $filters
        );
    }
}
