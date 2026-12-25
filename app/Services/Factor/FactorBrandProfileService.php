<?php

namespace App\Services\Factor;

/**
 * Read-only Factor brand profile for modules.
 * Logo, tax identifiers, and contact details come from factor_db2.brands.
 * The access table is not written. Aadhaar and uploaded proof files are not returned.
 * PHP 7.4 compatible.
 */
class FactorBrandProfileService
{
    /**
     * @return array<string,mixed>
     */
    public function forUser($userId, $brandId)
    {
        $userId = (int) $userId;
        $brandId = strtoupper(trim((string) $brandId));
        if ($userId <= 0 || $brandId === '') {
            return array('ok' => false, 'message' => 'A signed-in user and Factor brand are required.');
        }
        if (!$this->mayRead($userId, $brandId)) {
            return array('ok' => false, 'message' => 'This brand is not available to the signed-in user.');
        }
        $row = $this->loadBrand($brandId);
        if (!$row) {
            return array('ok' => false, 'message' => 'Factor brand was not found.');
        }
        if (strtolower((string) ($row['status'] ?? '')) !== 'active') {
            return array('ok' => false, 'message' => 'Factor brand is not active.');
        }
        return array('ok' => true, 'brand' => $this->profile($row));
    }

    /**
     * Store the public logo path already saved by the calling module.
     * The path is a relative file location, not an uploaded binary.
     *
     * @param mixed $userId
     * @param mixed $brandId
     * @param string $path
     * @return array<string,mixed>
     */
    public function updateLogo($userId, $brandId, $path)
    {
        $userId = (int) $userId;
        $brandId = strtoupper(trim((string) $brandId));
        $path = trim(str_replace('\\', '/', (string) $path));
        if ($userId <= 0 || $brandId === '' || $path === '' || strpos($path, '..') !== false) {
            return array('ok' => false, 'message' => 'A brand and logo path are required.');
        }
        if (preg_match('#^https?://#i', $path) || $path[0] === '/' || strpos($path, ':') !== false) {
            return array('ok' => false, 'message' => 'Logo path must be a relative file path.');
        }
        if (!$this->mayRead($userId, $brandId)) {
            return array('ok' => false, 'message' => 'This brand is not available to the signed-in user.');
        }
        $db = FactorConnection::mysqli();
        $stmt = $db->prepare('UPDATE brands SET brandlogo = ? WHERE brand_id = ? LIMIT 1');
        if (!$stmt) {
            return array('ok' => false, 'message' => 'Factor brand logo could not be saved.');
        }
        $stmt->bind_param('ss', $path, $brandId);
        $ok = $stmt->execute();
        $stmt->close();
        if (!$ok) {
            return array('ok' => false, 'message' => 'Factor brand logo could not be saved.');
        }
        return array('ok' => true, 'logo_path' => $path);
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function profile(array $row)
    {
        $logoPath = trim((string) ($row['brandlogo'] ?? ''));
        if ($logoPath === '') {
            $logoPath = trim((string) ($row['img_path'] ?? ''));
        }
        $address = trim(implode(', ', array_filter(array(
            trim((string) ($row['address_line1'] ?? '')),
            trim((string) ($row['address_line2'] ?? '')),
        ))));
        return array(
            'brand_id' => (string) ($row['brand_id'] ?? ''),
            'name' => (string) ($row['name'] ?? ''),
            'legal_name' => (string) ($row['legal_name'] ?? ''),
            'status' => (string) ($row['status'] ?? ''),
            'logo_path' => $logoPath,
            'logo_url' => $this->publicUrl($logoPath),
            'website' => (string) ($row['website_url'] ?? ''),
            'industry' => (string) ($row['industry'] ?? ''),
            'description' => (string) ($row['brand_description'] ?? ''),
            'email' => (string) ($row['contact_email'] ?? ''),
            'phone' => (string) ($row['phone'] ?? ''),
            'contact_person' => (string) ($row['contact_person'] ?? ''),
            'gstin' => (string) ($row['gstin'] ?? ''),
            'pan' => (string) ($row['pan'] ?? ''),
            'tax_id' => (string) ($row['tax_id'] ?? ''),
            'address' => $address,
            'city' => (string) ($row['city'] ?? ''),
            'state' => (string) ($row['state'] ?? ''),
            'country' => (string) ($row['country'] ?? ''),
            'pincode' => (string) ($row['pincode'] ?? ''),
            'headquarters' => (string) ($row['headquarters_location'] ?? ''),
            'year_established' => (string) ($row['year_established'] ?? ''),
            'timezone' => (string) ($row['timezone'] ?? ''),
        );
    }

    private function mayRead($userId, $brandId)
    {
        $grid = \App\Services\Factor\FactorGridIdentity::clean(\App\Services\Factor\FactorActorGrid::forUserId($userId));
        if ($grid === '') {
            return false;
        }
        $db = FactorConnection::mysqli();
        $grant = $db->prepare(
            "SELECT id FROM user_module_access
             WHERE grid_id = ? AND brand_id = ? AND access_status = 'active' LIMIT 1"
        );
        if ($grant) {
            $grant->bind_param('ss', $grid, $brandId);
            $grant->execute();
            $found = $grant->get_result();
            $row = $found ? $found->fetch_assoc() : null;
            $grant->close();
            if (!empty($row['id'])) {
                return true;
            }
        }
        $access = $db->prepare(
            "SELECT id FROM access
             WHERE grid_id = ? AND brand_id = ? AND access_status = 'active' LIMIT 1"
        );
        if (!$access) {
            return false;
        }
        $access->bind_param('ss', $grid, $brandId);
        $access->execute();
        $found = $access->get_result();
        $row = $found ? $found->fetch_assoc() : null;
        $access->close();
        return !empty($row['id']);
    }

    /**
     * @return array<string,mixed>|null
     */
    private function loadBrand($brandId)
    {
        $db = FactorConnection::mysqli();
        $sql = "SELECT brand_id, name, legal_name, status, brandlogo, img_path, website_url,
                       industry, brand_description, contact_email, phone, contact_person,
                       gstin, pan, tax_id, address_line1, address_line2, city, state, country,
                       pincode, headquarters_location, year_established, timezone
                FROM brands WHERE brand_id = ? LIMIT 1";
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param('s', $brandId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        return is_array($row) ? $row : null;
    }

    private function publicUrl($path)
    {
        $path = trim(str_replace('\\', '/', (string) $path));
        if ($path === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }
        $relative = ltrim($path, '/');
        if ($relative === '' || strpos($relative, '..') !== false) {
            return '';
        }
        if (defined('FCPATH')) {
            $full = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            if (!is_file($full)) {
                return '';
            }
        }
        if (function_exists('base_url')) {
            return rtrim((string) base_url(), '/') . '/' . $relative;
        }
        return '/' . $relative;
    }
}
