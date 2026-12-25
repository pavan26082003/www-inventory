<?php
declare(strict_types=1);

namespace App\Models;

require_once __DIR__ . '/RestBaseModel.php';

use mysqli;
use mysqli_result;
use mysqli_stmt;
use RuntimeException;
use Throwable;

final class RestMainModel extends RestBaseModel
{
    public function getMainContext(string $brandId, string $branchId): array
    {
        return [
            'brand_id'  => $brandId,
            'branch_id' => $branchId,
            'brand'     => $this->getBrandContext($brandId),
            'branch'    => $this->getBranchContext($brandId, $branchId),
            'stats'     => $this->getStats($brandId, $branchId),
        ];
    }

    private function getBrandContext(string $brandId): array
    {
        $fallback = [
            'id'                 => $brandId,
            'name'               => 'Restaurant System',
            'legal_name'         => '',
            'slug'               => '',
            'logo'               => '',
            'favicon'            => '',
            'mail_id'            => '',
            'mobile'             => '',
            'status'             => 'active',
            'timezone'           => 'Asia/Kolkata',
            'currency'           => 'INR',
            'subscription_plan'  => 'starter',
            'is_setup_completed' => 0,
        ];

        $row = $this->fetchOne(
            "SELECT
                id,
                name,
                legal_name,
                logo,
                favicon,
                mail_id,
                mobile,
                status,
                timezone,
                currency,
                subscription_plan,
                is_setup_completed
             FROM brands
             WHERE id = ?
             LIMIT 1",
            's',
            [$brandId]
        );

        if ($row === null) {
            return $fallback;
        }

        return [
            'id'                 => (string) ($row['id'] ?? $brandId),
            'name'               => trim((string) ($row['name'] ?? 'Restaurant System')),
            'legal_name'         => trim((string) ($row['legal_name'] ?? '')),
            'logo'               => $this->normalizeAssetPath((string) ($row['logo'] ?? '')),
            'favicon'            => $this->normalizeAssetPath((string) ($row['favicon'] ?? '')),
            'mail_id'            => trim((string) ($row['mail_id'] ?? '')),
            'mobile'             => trim((string) ($row['mobile'] ?? '')),
            'status'             => strtolower(trim((string) ($row['status'] ?? 'active'))),
            'timezone'           => trim((string) ($row['timezone'] ?? 'Asia/Kolkata')),
            'currency'           => strtoupper(trim((string) ($row['currency'] ?? 'INR'))),
            'subscription_plan'  => strtolower(trim((string) ($row['subscription_plan'] ?? 'starter'))),
            'is_setup_completed' => (int) ($row['is_setup_completed'] ?? 0),
        ];
    }

    private function getBranchContext(string $brandId, string $branchId): array
    {
        $fallback = [
            'id'       => $branchId,
            'brand_id' => $brandId,
            'name'     => 'Main Branch',
            'code'     => '',
            'city'     => '',
            'address'  => '',
            'status'   => 'active',
            'phone'    => '',
            'email'    => '',
        ];

        $row = $this->fetchOne(
            "SELECT
                id,
                brand_id,
                name,
                code,
                city,
                address,
                status,
                phone,
                email
             FROM branches
             WHERE id = ?
               AND brand_id = ?
             LIMIT 1",
            'ss',
            [$branchId, $brandId]
        );

        if ($row === null) {
            return $fallback;
        }

        return [
            'id'       => (string) ($row['id'] ?? $branchId),
            'brand_id' => (string) ($row['brand_id'] ?? $brandId),
            'name'     => trim((string) ($row['name'] ?? 'Main Branch')),
            'code'     => trim((string) ($row['code'] ?? '')),
            'city'     => trim((string) ($row['city'] ?? '')),
            'address'  => trim((string) ($row['address'] ?? '')),
            'status'   => strtolower(trim((string) ($row['status'] ?? 'active'))),
            'phone'    => trim((string) ($row['phone'] ?? '')),
            'email'    => trim((string) ($row['email'] ?? '')),
        ];
    }

    private function getStats(string $brandId, string $branchId): array
    {
        return [
            'branches_count' => $this->countByQuery(
                "SELECT COUNT(*) AS total
                 FROM branches
                 WHERE brand_id = ?",
                's',
                [$brandId]
            ),
            'total_tables' => $this->countByQuery(
                "SELECT COUNT(*) AS total
                 FROM tables
                 WHERE brand_id = ?
                   AND branch_id = ?",
                'ss',
                [$brandId, $branchId]
            ),
            'active_tables' => $this->countByQuery(
                "SELECT COUNT(*) AS total
                 FROM tables
                 WHERE brand_id = ?
                   AND branch_id = ?
                   AND LOWER(COALESCE(status, '')) IN ('occupied', 'reserved', 'running', 'filled')",
                'ss',
                [$brandId, $branchId]
            ),
            'today_orders' => $this->countByQuery(
                "SELECT COUNT(*) AS total
                 FROM orders
                 WHERE brand_id = ?
                   AND branch_id = ?
                   AND DATE(created_at) = CURDATE()",
                'ss',
                [$brandId, $branchId]
            ),
            'pending_requests' => $this->countByQuery(
                "SELECT COUNT(*) AS total
                 FROM service_requests
                 WHERE brand_id = ?
                   AND branch_id = ?
                   AND LOWER(COALESCE(status, 'pending')) IN ('pending', 'new', 'open', 'accepted')",
                'ss',
                [$brandId, $branchId]
            ),
            'live_kitchen_tickets' => $this->countByQuery(
                "SELECT COUNT(*) AS total
                 FROM orders
                 WHERE brand_id = ?
                   AND branch_id = ?
                   AND LOWER(COALESCE(status, '')) IN ('placed', 'accepted', 'preparing', 'ready')",
                'ss',
                [$brandId, $branchId]
            ),
        ];
    }

    private function countByQuery(string $sql, string $types, array $params): int
    {
        $row = $this->fetchOne($sql, $types, $params);

        if ($row === null) {
            return 0;
        }

        return (int) ($row['total'] ?? 0);
    }

    private function fetchOne(string $sql, string $types = '', array $params = []): ?array
    {
        try {
            $stmt = $this->prepareStatement($sql);
            $this->bindParams($stmt, $types, $params);
            $stmt->execute();

            $result = $stmt->get_result();
            if (!$result instanceof mysqli_result) {
                $stmt->close();
                return null;
            }

            $row = $result->fetch_assoc();
            $stmt->close();

            return is_array($row) ? $row : null;
        } catch (Throwable $e) {
            return null;
        }
    }

    private function prepareStatement(string $sql): mysqli_stmt
    {
        if (!isset($this->db) || !$this->db instanceof mysqli) {
            throw new RuntimeException('Restaurant database connection is not available.');
        }

        $stmt = $this->db->prepare($sql);

        if (!$stmt instanceof mysqli_stmt) {
            throw new RuntimeException('Failed to prepare SQL statement.');
        }

        return $stmt;
    }

    private function bindParams(mysqli_stmt $stmt, string $types, array $params): void
    {
        if ($types === '' || $params === []) {
            return;
        }

        $refs = [];
        foreach ($params as $key => $value) {
            $refs[$key] = &$params[$key];
        }

        array_unshift($refs, $types);

        if (!call_user_func_array([$stmt, 'bind_param'], $refs)) {
            throw new RuntimeException('Failed to bind SQL parameters.');
        }
    }

    private function normalizeAssetPath(string $path): string
    {
        $path = trim($path);

        if ($path === '') {
            return '';
        }

        if (
            str_starts_with($path, 'http://') ||
            str_starts_with($path, 'https://') ||
            str_starts_with($path, '//') ||
            str_starts_with($path, 'data:')
        ) {
            return $path;
        }

        $path = str_replace('\\', '/', $path);
        $path = trim($path);

        if ($path === '') {
            return '';
        }

        $restaurantAssetsPos = stripos($path, 'RestaurantAssets/');
        if ($restaurantAssetsPos !== false) {
            $path = substr($path, $restaurantAssetsPos);
        }

        $path = ltrim($path, '/');

        if (stripos($path, 'RestaurantAssets/') === 0) {
            $path = substr($path, strlen('RestaurantAssets/'));
        }

        return ltrim($path, '/');
    }
}