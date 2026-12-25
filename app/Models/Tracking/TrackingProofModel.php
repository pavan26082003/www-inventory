<?php

declare(strict_types=1);

namespace App\Models\Tracking;

class TrackingProofModel extends TrackingBaseModel
{
    protected string $table = 'tracking_proofs';

    public function insertProof(array $data): int
    {
        return $this->insertRow($this->table, $data);
    }

    public function proofsForSession(int $sessionId): array
    {
        return $this->fetchAll(
            "SELECT * FROM {$this->table} WHERE session_id = ? ORDER BY uploaded_at_server DESC, id DESC",
            array($sessionId)
        );
    }
}
