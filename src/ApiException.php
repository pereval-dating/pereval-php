<?php
declare(strict_types=1);

namespace Pereval;

final class ApiException extends \RuntimeException
{
    public string $error;
    public string $detail;
    public ?string $field;
    public ?string $reason;
    public ?string $subject;
    public ?string $deletionId;

    public function __construct(int $status, string $error, string $detail, array $metadata = [])
    {
        $this->error = $error;
        $this->detail = $detail;
        $this->field = is_string($metadata['field'] ?? null) ? $metadata['field'] : null;
        $this->reason = is_string($metadata['reason'] ?? null) ? $metadata['reason'] : null;
        $this->subject = is_string($metadata['subject'] ?? null) ? $metadata['subject'] : null;
        $this->deletionId = is_string($metadata['deletion_id'] ?? null) ? $metadata['deletion_id'] : null;
        parent::__construct("Pereval HTTP $status $error", $status);
    }
}
