<?php

namespace App\Domain\Alerts;

final readonly class AlertDraft
{
    public function __construct(
        public string $type,
        public string $severity,
        public string $title,
        public string $message,
        public array $payload = [],
    ) {
    }
}
