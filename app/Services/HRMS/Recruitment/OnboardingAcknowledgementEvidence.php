<?php

namespace App\Services\HRMS\Recruitment;

/**
 * Deterministic snapshot and acceptance evidence hashes for onboarding letters.
 * PHP 7.4 compatible.
 */
class OnboardingAcknowledgementEvidence
{
    /** @param array<string,mixed> $mergeValues */
    public function snapshotHash(
        string $bodyHtml,
        int $templateVersion,
        array $mergeValues,
        int $candidateId,
        int $onboardingId
    ): string {
        return hash('sha256', $this->encode(array(
            'schema_version' => 2,
            'body_html' => $bodyHtml,
            'template_version_no' => max(1, $templateVersion),
            'merge_values' => $this->normalize($mergeValues),
            'candidate_id' => $candidateId,
            'onboarding_id' => $onboardingId,
        )));
    }

    /** @param array<string,mixed> $evidence */
    public function acceptanceHash(string $snapshotHash, array $evidence): string
    {
        return hash('sha256', $this->encode(array(
            'snapshot_hash' => strtolower(trim($snapshotHash)),
            'evidence' => $this->normalize($evidence),
        )));
    }

    /** @param mixed $value @return mixed */
    private function normalize($value)
    {
        if (!is_array($value)) {
            return is_scalar($value) || $value === null ? $value : (string) $value;
        }
        if ($this->isList($value)) {
            return array_map(array($this, 'normalize'), $value);
        }
        ksort($value, SORT_STRING);
        foreach ($value as $key => $item) {
            $value[$key] = $this->normalize($item);
        }
        return $value;
    }

    /** @param array<mixed> $value */
    private function isList(array $value): bool
    {
        return array_keys($value) === range(0, count($value) - 1);
    }

    /** @param array<string,mixed> $value */
    private function encode(array $value): string
    {
        $json = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (!is_string($json)) {
            throw new \RuntimeException('Unable to serialize acknowledgement evidence.');
        }
        return $json;
    }
}
