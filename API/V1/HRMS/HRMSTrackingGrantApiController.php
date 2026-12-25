<?php

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;
use App\Services\HRMS\HrmsTrackingGrantService;
use RuntimeException;
use Throwable;

/**
 * HRMS issues Tracking grants. Tracking does not decide Work Presence or field eligibility.
 * PHP 7.4 compatible.
 */
class HRMSTrackingGrantApiController extends HRMSBaseController
{
    public function authorize()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $service = new HrmsTrackingGrantService();
        $diagnosticId = $this->correlationId();
        $payload = array();
        try {
            $context = $this->getHrmsContext();
            $context['hrms_user_id'] = $this->getHrmsUserId();
            $context['brand_id'] = $this->getHrmsBrandId();
            $payload = $this->requestJson();
            $grant = $service->issue($context, $payload);
            $this->logDecision('grant_issued', $diagnosticId, $service->decision(), array(
                'token_issued' => !empty($grant['authorization_token']),
                'expires_at' => (string) ($grant['expires_at'] ?? ''),
            ));
            $grant['diagnostic_id'] = $diagnosticId;
            return $this->hrmsJsonSuccess($grant, 'Tracking authorization issued.');
        } catch (RuntimeException $e) {
            $decision = $service->decision();
            $this->logDecision('grant_refused', $diagnosticId, $decision, array('refusal' => $e->getMessage()));
            return $this->hrmsJsonError(
                $e->getMessage(),
                403,
                array(
                    'reason' => (string) ($decision['reason'] ?? 'grant_refused'),
                    'diagnostic_id' => $diagnosticId,
                )
            );
        } catch (Throwable $e) {
            $this->logDecision('grant_error', $diagnosticId, $service->decision(), array('error_class' => get_class($e), 'error_code' => (int) $e->getCode()));
            error_log('[HRMS][tracking-grant] unexpected failure [' . $diagnosticId . '] ' . get_class($e) . ': ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to authorize tracking.', 500, array(
                'reason' => 'grant_error',
                'diagnostic_id' => $diagnosticId,
            ));
        }
    }

    /** Correlation id supplied by the browser client, or generated. */
    private function correlationId(): string
    {
        $given = '';
        try {
            $given = $this->request ? trim((string) $this->request->getHeaderLine('X-Tracking-Correlation-Id')) : '';
        } catch (Throwable $e) {
            $given = '';
        }
        if ($given !== '' && preg_match('/^[A-Za-z0-9._-]{8,48}$/', $given)) {
            return $given;
        }
        try {
            return 'TRK-' . strtoupper(bin2hex(random_bytes(5)));
        } catch (Throwable $e) {
            return 'TRK-' . strtoupper(dechex(mt_rand(0x100000, 0xffffff)));
        }
    }

    /**
     * Secret-free decision log: ids, org/branch codes and booleans only.
     *
     * @param array<string,mixed> $decision
     * @param array<string,mixed> $extra
     */
    private function logDecision(string $event, string $diagnosticId, array $decision, array $extra = array()): void
    {
        $line = array_merge(array(
            'event' => $event,
            'diagnostic_id' => $diagnosticId,
            'owning_app' => 'hrms',
        ), $decision, $extra);
        foreach (array('token', 'authorization_token', 'token_hash', 'cookie', 'password', 'api_key') as $secret) {
            unset($line[$secret]);
        }
        // CI's logger can be disabled (threshold 0); the PHP error log is where the
        // standalone Tracking API writes its matching [Tracking][auth] lines.
        error_log('[HRMS][tracking-grant] ' . json_encode($line, JSON_UNESCAPED_SLASHES));
    }

    /**
     * @return array<string,mixed>
     */
    private function requestJson(): array
    {
        $payload = array();
        try {
            $json = $this->request ? $this->request->getJSON(true) : null;
            if (is_array($json)) {
                $payload = $json;
            }
        } catch (Throwable $e) {
            $payload = array();
        }
        if ($this->request) {
            $post = $this->request->getPost();
            if (is_array($post)) {
                $payload = array_merge($payload, $post);
            }
        }
        return $payload;
    }
}
