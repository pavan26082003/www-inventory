<?php

namespace App\Services\HRMS\Employees;

use Config\HRMS_Database;
use mysqli;

/**
 * Brand-scoped authorization for Factor-backed Employee Master assets.
 *
 * Linked identities are authorized only through hrms_users in the current
 * brand. An unlinked identity may be used for the approved create-employee
 * workflow only after the same actor verifies ID + email + mobile; that grant
 * is kept in the actor's server session for a short period.
 *
 * PHP 7.4 compatible.
 */
class EmployeeFactorAssetAccessService
{
    private const SESSION_KEY = 'hrms_employee_factor_asset_grants';
    private const GRANT_TTL_SECONDS = 900;

    /** @var mysqli */
    private $db;

    /** @var object */
    private $session;

    /**
     * @param object|null $session CodeIgniter session or compatible test double.
     */
    public function __construct(?mysqli $db = null, $session = null)
    {
        $this->db = $db !== null ? $db : HRMS_Database::connect();
        $this->session = $session !== null ? $session : \Config\Services::session();
    }

    /**
     * Record a verification grant when this brand does not already link the
     * Factor user to a different employee. The same Factor account may be an
     * employee in other brands; those rows do not block this brand.
     */
    public function grantVerifiedIdentity(
        $brandId,
        int $actorEmployeeId,
        int $factorUserId,
        int $expectedEmployeeId = 0
    ): bool {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $actorEmployeeId <= 0 || $factorUserId <= 0) {
            return false;
        }

        $links = $this->findEmployeeLinks($factorUserId);
        if (!$this->linksPermitCurrentBrand($links, $brandId, $expectedEmployeeId)) {
            return false;
        }

        $grants = $this->activeGrants();
        $grants[$this->grantKey($brandId, $actorEmployeeId, $factorUserId)] = array(
            'brand_id' => $brandId,
            'actor_employee_id' => $actorEmployeeId,
            'factor_user_id' => $factorUserId,
            'employee_id' => $expectedEmployeeId > 0 ? $expectedEmployeeId : 0,
            'expires_at' => time() + self::GRANT_TTL_SECONDS,
        );
        $this->session->set(self::SESSION_KEY, $grants);

        return true;
    }

    /**
     * @return array{allowed:bool,source:string,employee_id:int}
     */
    public function authorize($brandId, int $actorEmployeeId, int $factorUserId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $actorEmployeeId <= 0 || $factorUserId <= 0) {
            return array('allowed' => false, 'source' => 'invalid', 'employee_id' => 0);
        }

        $links = $this->linksForBrand($this->findEmployeeLinks($factorUserId), $brandId);
        if (count($links) === 1) {
            return array(
                'allowed' => true,
                'source' => 'current_brand_employee',
                'employee_id' => (int) $links[0]['id'],
            );
        }
        if (count($links) > 1) {
            return array('allowed' => false, 'source' => 'brand_mismatch', 'employee_id' => 0);
        }

        $grants = $this->activeGrants();
        $key = $this->grantKey($brandId, $actorEmployeeId, $factorUserId);
        if (isset($grants[$key])) {
            return array('allowed' => true, 'source' => 'verified_session', 'employee_id' => 0);
        }

        return array('allowed' => false, 'source' => 'unverified', 'employee_id' => 0);
    }

    public function clearGrant($brandId, int $actorEmployeeId, int $factorUserId): void
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $actorEmployeeId <= 0 || $factorUserId <= 0) {
            return;
        }

        $grants = $this->activeGrants();
        unset($grants[$this->grantKey($brandId, $actorEmployeeId, $factorUserId)]);

        if (empty($grants)) {
            $this->session->remove(self::SESSION_KEY);
            return;
        }

        $this->session->set(self::SESSION_KEY, $grants);
    }

    /**
     * @return array<int,array{id:int,brand_id:int}>
     */
    private function findEmployeeLinks(int $factorUserId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, brand_id
             FROM hrms_users
             WHERE factor_user_id = ?
             ORDER BY id ASC'
        );
        if (!$stmt) {
            throw new \RuntimeException('Unable to prepare employee Factor-link lookup.');
        }

        $stmt->bind_param('i', $factorUserId);
        if (!$stmt->execute()) {
            $stmt->close();
            throw new \RuntimeException('Unable to execute employee Factor-link lookup.');
        }

        $rows = array();

        // get_result() exists only when PHP is built with mysqlnd; fall back to
        // bind_result() so linked-identity checks still run on libmysqlclient hosts.
        $result = method_exists($stmt, 'get_result') ? @$stmt->get_result() : false;

        if ($result instanceof \mysqli_result) {
            while ($row = $result->fetch_assoc()) {
                $rows[] = array(
                    'id' => (int) ($row['id'] ?? 0),
                    'brand_id' => \App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? ''),
                );
            }
            $stmt->close();

            return $rows;
        }

        if (!$stmt->store_result()) {
            $stmt->close();
            throw new \RuntimeException('Unable to read employee Factor-link lookup.');
        }

        $id = null;
        $brandId = null;
        $stmt->bind_result($id, $brandId);
        while ($stmt->fetch()) {
            $rows[] = array(
                'id' => (int) $id,
                'brand_id' => \App\Services\HRMS\FactorOrganizationKey::id($brandId),
            );
        }
        $stmt->close();

        return $rows;
    }

    /**
     * The employee already linked to this Factor user inside the current brand.
     * Links in other brands are ignored. An empty result means this brand can
     * create its own employee for the same Factor account.
     *
     * @return array{id?:int,brand_id?:string,ambiguous?:bool}
     */
    public function currentBrandLink($brandId, int $factorUserId): array
    {
        if ($factorUserId <= 0) {
            return array();
        }
        $links = $this->linksForBrand($this->findEmployeeLinks($factorUserId), $brandId);
        if (count($links) > 1) {
            return array('ambiguous' => true);
        }
        return count($links) === 1 ? $links[0] : array();
    }

    /**
     * Other brands may already employ this Factor user. This brand may link
     * them only when it has no employee yet, or when the link is the employee
     * being verified.
     *
     * @param array<int,array{id:int,brand_id:string}> $links
     */
    private function linksPermitCurrentBrand(array $links, $brandId, int $expectedEmployeeId): bool
    {
        $here = $this->linksForBrand($links, $brandId);
        if (empty($here)) {
            return true;
        }
        if (count($here) !== 1 || $expectedEmployeeId <= 0) {
            return false;
        }
        return (int) $here[0]['id'] === $expectedEmployeeId;
    }

    /**
     * @param array<int,array{id:int,brand_id:string}> $links
     * @return array<int,array{id:int,brand_id:string}>
     */
    private function linksForBrand(array $links, $brandId): array
    {
        $brandId = strtoupper(trim((string) $brandId));
        $matched = array();
        foreach ($links as $link) {
            if (!is_array($link)) {
                continue;
            }
            if (strtoupper(trim((string) ($link['brand_id'] ?? ''))) === $brandId) {
                $matched[] = $link;
            }
        }
        return $matched;
    }

    /** @return array<string,array<string,int>> */
    private function activeGrants(): array
    {
        $stored = $this->session->get(self::SESSION_KEY);
        $grants = is_array($stored) ? $stored : array();
        $now = time();

        foreach ($grants as $key => $grant) {
            if (!is_array($grant) || (int) ($grant['expires_at'] ?? 0) < $now) {
                unset($grants[$key]);
            }
        }

        if (empty($grants)) {
            $this->session->remove(self::SESSION_KEY);
        } else {
            $this->session->set(self::SESSION_KEY, $grants);
        }

        return $grants;
    }

    private function grantKey($brandId, int $actorEmployeeId, int $factorUserId): string
    {
        return hash('sha256', $brandId . ':' . $actorEmployeeId . ':' . $factorUserId);
    }
}
