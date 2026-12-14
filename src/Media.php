<?php
declare(strict_types=1);

namespace Pereval;

final class Media extends Service
{
    public function getVideo(string $asset, ?string $range = null): array
    {
        return $this->video('GET', $asset, $range);
    }

    public function headVideo(string $asset, ?string $range = null): array
    {
        return $this->video('HEAD', $asset, $range);
    }

    private function video(string $method, string $asset, ?string $range): array
    {
        return $this->http->request($method, '/v1/media/video/' . $this->segment($asset), null,
            [], ['Range' => $range], ['video/mp4', 'image/jpeg', 'image/png', 'image/webp']);
    }
}
