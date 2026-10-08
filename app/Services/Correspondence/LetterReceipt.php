<?php

namespace App\Services\Correspondence;

readonly class LetterReceipt
{
    public function __construct(public string $trackingCode, public string $secret, public string $receivedAt) {}

    /** @return array<string, string> */
    public function toArray(): array
    {
        return ['tracking_code' => $this->trackingCode, 'receipt_secret' => $this->secret, 'received_at' => $this->receivedAt];
    }
}
