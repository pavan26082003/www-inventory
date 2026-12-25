<?php

namespace App\Models\AssetManagement;

use App\Libraries\AssetManagement\AmsFileStorage;

/**
 * Per-brand AMS workspace branding (company name + logo).
 */
class AmsBrandingSettingsModel extends AssetManagementBaseModel
{
    protected $table = 'amserp_branding_settings';
    protected $schemaReady = false;

    public function __construct()
    {
        parent::__construct();
        $this->ensureSchema();
        $this->schemaReady = $this->db->tableExists($this->table);
    }

    protected function ensureTable()
    {
        if (!$this->schemaReady) {
            throw new \RuntimeException('AMS branding schema is not installed. Run the controlled AMS schema upgrade.');
        }
    }

    protected function resolveFactorBrandId($brandId)
    {
        $brandId = (int) $brandId;
        if ($brandId <= 0) {
            $brandId = 1;
        }
        try {
            $map = (new AssetManagementTenantFactorMapModel())->findByLocalCompany($brandId, $brandId, 0);
            return strtoupper(trim((string) ($map['factor_brand_id'] ?? '')));
        } catch (\Throwable $e) {
            return '';
        }
    }

    protected function findSettingsRow($brandId)
    {
        $brandId = (int) $brandId;
        if ($brandId <= 0) {
            $brandId = 1;
        }
        if (!$this->db->tableExists($this->table)) {
            return null;
        }
        if ($this->db->fieldExists('brand_id', $this->table)) {
            $factorBrand = $this->resolveFactorBrandId($brandId);
            // brand_id is Factor VARCHAR after migration; fall back to legacy numeric match only if needed.
            if ($factorBrand !== '') {
                $row = $this->db->table($this->table)->where('brand_id', $factorBrand)->get(1)->getRowArray();
                if (is_array($row)) {
                    return $row;
                }
            }
            $row = $this->db->table($this->table)->where('brand_id', $brandId)->get(1)->getRowArray();
            return is_array($row) ? $row : null;
        }
        if ($this->db->fieldExists('factor_brand_id', $this->table)) {
            $factorBrand = $this->resolveFactorBrandId($brandId);
            if ($factorBrand === '') {
                return null;
            }
            $row = $this->db->table($this->table)->where('factor_brand_id', $factorBrand)->get(1)->getRowArray();
            return is_array($row) ? $row : null;
        }
        return null;
    }

    public function getForBrand($brandId, $fallbackName = '')
    {
        $brandId = (int) $brandId;
        if ($brandId <= 0) {
            $brandId = 1;
        }
        $fallbackName = trim((string) $fallbackName);
        if ($fallbackName === '') {
            $fallbackName = 'Brand ' . $brandId;
        }

        $row = null;
        try {
            $row = $this->findSettingsRow($brandId);
        } catch (\Throwable $e) {
            $row = null;
        }

        $company = trim((string) ($row['company_name'] ?? ''));
        if ($company === '') {
            $company = $fallbackName;
        }
        $logoPath = trim((string) ($row['logo_path'] ?? ''));
        $logoUrl = $this->publicLogoUrl($logoPath);

        return array(
            'brand_id' => $brandId,
            'factor_brand_id' => (string) ($row['factor_brand_id'] ?? $this->resolveFactorBrandId($brandId)),
            'company_name' => $company,
            'logo_path' => $logoPath,
            'logo_url' => $logoUrl,
            'has_custom_logo' => $logoUrl !== '',
            'has_saved_row' => !empty($row),
            'product_title' => 'Asset Management System',
        );
    }

    public function saveForBrand($brandId, array $user, array $input, $uploadedFile = null)
    {
        $this->ensureTable();
        $brandId = (int) $brandId;
        if ($brandId <= 0) {
            throw new \InvalidArgumentException('Brand is required.');
        }

        $company = trim((string) ($input['company_name'] ?? ''));
        if ($company === '') {
            throw new \InvalidArgumentException('Company name is required.');
        }
        if (function_exists('mb_strlen') ? mb_strlen($company) > 180 : strlen($company) > 180) {
            throw new \InvalidArgumentException('Company name must be 180 characters or fewer.');
        }

        $existing = null;
        try {
            $existing = $this->findSettingsRow($brandId);
        } catch (\Throwable $e) {
            $existing = null;
        }

        $logoPath = trim((string) ($existing['logo_path'] ?? ''));
        $removeLogo = !empty($input['remove_logo']) && (string) $input['remove_logo'] !== '0';

        if ($removeLogo) {
            $this->deleteLogoFile($logoPath);
            $logoPath = '';
        }

        if ($this->hasUpload($uploadedFile)) {
            $logoPath = $this->storeLogo($brandId, $user, $uploadedFile, $logoPath);
        }

        $now = date('Y-m-d H:i:s');
        $factorBrand = $this->resolveFactorBrandId($brandId);
        $data = array(
            'company_name' => $company,
            'logo_path' => $logoPath !== '' ? $logoPath : null,
            'updated_by_user_id' => $this->actorId($user),
            'updated_at' => $now,
        );
        if ($this->db->fieldExists('factor_brand_id', $this->table) && $factorBrand !== '') {
            $data['factor_brand_id'] = $factorBrand;
        }
        if ($this->db->fieldExists('brand_id', $this->table)) {
            $data['brand_id'] = $brandId;
        }

        if ($existing) {
            $this->db->table($this->table)->where('id', (int) $existing['id'])->update($data);
        } else {
            $data['created_at'] = $now;
            $this->db->table($this->table)->insert($data);
        }

        return $this->getForBrand($brandId, $company);
    }

    protected function hasUpload($file)
    {
        if ($file instanceof \CodeIgniter\HTTP\Files\UploadedFile) {
            return $file->isValid() && !$file->hasMoved();
        }
        if (!is_array($file)) {
            return false;
        }
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        return $error === UPLOAD_ERR_OK && !empty($file['tmp_name']);
    }

    protected function storeLogo($brandId, array $user, $file, $previousPath = '')
    {
        $isCi = $file instanceof \CodeIgniter\HTTP\Files\UploadedFile;
        if ($isCi) {
            if (!$file->isValid() || $file->hasMoved()) {
                throw new \InvalidArgumentException('Logo upload failed. Please try again.');
            }
            $tmp = (string) $file->getTempName();
            $original = (string) $file->getClientName();
            $size = (int) $file->getSize();
        } else {
            $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($error !== UPLOAD_ERR_OK) {
                throw new \InvalidArgumentException('Logo upload failed. Please try again.');
            }
            $tmp = (string) ($file['tmp_name'] ?? '');
            if ($tmp === '' || !is_uploaded_file($tmp)) {
                throw new \InvalidArgumentException('Invalid logo upload.');
            }
            $original = (string) ($file['name'] ?? 'logo');
            $size = (int) ($file['size'] ?? 0);
        }

        if ($size <= 0 || $size > 2 * 1024 * 1024) {
            throw new \InvalidArgumentException('Logo must be an image up to 2 MB.');
        }

        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        $allowed = array('png', 'jpg', 'jpeg', 'webp', 'gif', 'svg');
        if (!in_array($ext, $allowed, true)) {
            throw new \InvalidArgumentException('Logo must be PNG, JPG, WEBP, GIF, or SVG.');
        }

        if ($ext !== 'svg') {
            $info = @getimagesize($tmp);
            if ($info === false) {
                throw new \InvalidArgumentException('Uploaded file is not a valid image.');
            }
        }

        $stored = AmsFileStorage::storeUpload($file, $user, 'branding', (int) $brandId, 'logo');
        $this->deleteLogoFile($previousPath);
        return $stored['relative_path'];
    }

    protected function deleteLogoFile($relativePath)
    {
        $relativePath = ltrim(str_replace(array('..', '\\'), array('', '/'), (string) $relativePath), '/');
        if ($relativePath === '') {
            return;
        }
        $allowed = (
            strpos($relativePath, 'AssetManagementAssets/uploads/branding/') === 0
            || strpos($relativePath, 'files/Users/') === 0
        );
        if (!$allowed) {
            return;
        }
        AmsFileStorage::delete($relativePath);
    }

    protected function publicLogoUrl($relativePath)
    {
        return AmsFileStorage::publicUrl($relativePath);
    }
}
