<?php

declare(strict_types=1);

namespace App\Services\HRMS\Attendance;

use App\Services\HRMS\Authorization\FactorApiV1Client;
use App\Services\HRMS\Authorization\FactorBranchId;
use App\Services\HRMS\FactorOrganizationKey;

/**
 * Turns the caller's requested Factor brand and branch into an authorized scope.
 * Authentication of the static token is separate and already completed.
 * A canonical identifier is not a grant. Explicitly trusted platform tokens may
 * access eligible scopes; restricted tokens must also list the brand and branch.
 */
final class AttendanceExternalScopeResolver
{
    /**
     * @param \CodeIgniter\HTTP\RequestInterface $request
     * @param array<string,mixed> $token
     * @return array<string,mixed>
     */
    public function resolve($request, array $token, string $permission = ''): array
    {
        $queryBrand = trim((string) (is_object($request) && method_exists($request, 'getGet') ? ($request->getGet('brand_id') ?: '') : ''));
        $queryBranch = trim((string) (is_object($request) && method_exists($request, 'getGet') ? ($request->getGet('branch_id') ?: '') : ''));
        $bodyBrand = '';
        $bodyBranch = '';
        $method = strtoupper((string) (is_object($request) && method_exists($request, 'getMethod') ? $request->getMethod() : 'GET'));
        if (in_array($method, array('POST', 'PUT', 'PATCH', 'DELETE'), true) && is_object($request) && method_exists($request, 'getJSON')) {
            $contentType = method_exists($request, 'getHeaderLine')
                ? strtolower(trim(explode(';', (string) $request->getHeaderLine('Content-Type'), 2)[0])) : '';
            if ($permission === 'face.enroll' && $method === 'POST' && $contentType === 'multipart/form-data') {
                $body = $request->getPost();
            } else {
                $body = $request->getJSON(true);
            }
            if (is_array($body)) {
                foreach (array('brand_id', 'branch_id') as $key) {
                    if (isset($body[$key]) && !is_scalar($body[$key])) {
                        throw new AttendanceExternalAuthException($key . ' must be a scalar identifier.', 422, 'SCOPE_INVALID');
                    }
                }
                $bodyBrand = trim((string) ($body['brand_id'] ?? ''));
                $bodyBranch = trim((string) ($body['branch_id'] ?? ''));
            }
        }
        if ($queryBrand !== '' && $bodyBrand !== '' && $queryBrand !== $bodyBrand) {
            throw new AttendanceExternalAuthException('brand_id in the query and body do not match.', 422, 'SCOPE_CONFLICT');
        }
        if ($queryBranch !== '' && $bodyBranch !== '' && $queryBranch !== $bodyBranch) {
            throw new AttendanceExternalAuthException('branch_id in the query and body do not match.', 422, 'SCOPE_CONFLICT');
        }
        $brandRaw = $bodyBrand !== '' ? $bodyBrand : $queryBrand;
        $branchRaw = $bodyBranch !== '' ? $bodyBranch : $queryBranch;
        if ($brandRaw === '' || $branchRaw === '') {
            throw new AttendanceExternalAuthException(
                'brand_id and branch_id are required. Call GET /api/v1/hrms/attendance/scopes to list brands and branches with names.',
                422,
                'SCOPE_REQUIRED',
                array(
                    'discovery' => array(
                        'method' => 'GET',
                        'path' => '/api/v1/hrms/attendance/scopes',
                        'note' => 'Returns Factor brand_id/brand_name and nested branch_id/branch_name values for subsequent employee calls.',
                    ),
                )
            );
        }
        $brand = FactorOrganizationKey::id($brandRaw);
        $branch = FactorBranchId::normalize($branchRaw);
        if (!$this->canonical($brand) || !$this->canonical($branch)) {
            throw new AttendanceExternalAuthException('brand_id and branch_id must be canonical Factor identifiers.', 422, 'SCOPE_INVALID');
        }
        $this->assertCompanyGrant($token, $brand, $branch);
        try {
            $pairs = (new FactorApiV1Client())->attendanceScope($brand, $branch);
            $eligible = (count($pairs) === 1 && !empty($pairs[0]['subscribed'])) ? $pairs[0] : null;
        } catch (\Throwable $e) {
            log_message('error', 'External attendance scope authorization failed: ' . get_class($e));
            throw new AttendanceExternalAuthException('Company authorization is temporarily unavailable.', 503, 'SCOPE_AUTHORIZATION_UNAVAILABLE');
        }
        if ($eligible === null) {
            throw new AttendanceExternalAuthException('The company/branch is not active or is not entitled to HRMS.', 403, 'HRMS_SCOPE_NOT_ELIGIBLE');
        }
        $token['brand_id'] = $brand;
        $token['branch_id'] = $branch;
        return $token;
    }

    /**
     * @param array<string,mixed> $token
     */
    private function assertCompanyGrant(array $token, string $brand, string $branch): void
    {
        $mode = (string) ($token['company_access_mode'] ?? 'restricted');
        if ($mode === 'all_hrms_companies') {
            return; // Factor eligibility is still mandatory in resolve().
        }
        if ($mode !== 'restricted') {
            throw new AttendanceExternalAuthException('Invalid integration access mode.', 403, 'COMPANY_NOT_GRANTED');
        }
        $grants = is_array($token['company_grants'] ?? null) ? $token['company_grants'] : array();
        if (!$grants) {
            throw new AttendanceExternalAuthException(
                'This API token has no company grant.',
                403,
                'COMPANY_NOT_GRANTED'
            );
        }
        $allowed = null;
        foreach ($grants as $grantedBrand => $branches) {
            if ((string) $grantedBrand === $brand && is_array($branches)) {
                $allowed = $branches;
                break;
            }
        }
        if ($allowed === null) {
            throw new AttendanceExternalAuthException(
                'This API token is not granted this brand.',
                403,
                'BRAND_NOT_GRANTED'
            );
        }
        foreach ($allowed as $grantedBranch) {
            if ((string) $grantedBranch === $branch) {
                return;
            }
        }
        throw new AttendanceExternalAuthException(
            'This API token is not granted this branch.',
            403,
            'BRANCH_NOT_GRANTED'
        );
    }

    private function canonical(string $value): bool
    {
        return $value !== '' && (bool) preg_match('/^[A-Za-z][A-Za-z0-9_-]{3,59}$/', $value);
    }
}
