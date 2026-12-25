<?php

namespace App\Models\ERP;

class ERPProfileModel extends ERPBaseModel
{
    public function getProfileBundle(int $userId, int $brandId): array
    {
        $user = $this->getUserById($userId);
        $brand = $brandId > 0 ? $this->fetchOne(
            'SELECT * FROM ' . $this->tableName('brands') . ' WHERE id=? AND status<>\'archived\' LIMIT 1',
            array($brandId)
        ) : array();

        return array(
            'user' => $this->safeUser($user),
            'company' => $this->safeBrand($brand),
        );
    }

    public function updateMyProfile(int $userId, array $input): array
    {
        if ($userId <= 0 || empty($this->getUserById($userId))) {
            return array('success' => false, 'message' => 'ERP user was not found.', 'data' => array());
        }
        $first = $this->cleanText($input['first_name'] ?? '', 100);
        $last = $this->cleanText($input['last_name'] ?? '', 100);
        $display = $this->cleanText($input['display_name'] ?? trim($first . ' ' . $last), 180);
        $email = trim((string) ($input['email'] ?? ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return array('success' => false, 'message' => 'Enter a valid email address.', 'data' => array());
        }
        $data = array(
            'first_name' => $first,
            'last_name' => $last,
            'display_name' => $display,
            'email' => $email !== '' ? $email : null,
            'phone' => $this->cleanText($input['phone'] ?? '', 50),
            'updated_at' => $this->now(),
        );
        if (!$this->updateRows($this->tableName('users'), $data, array('id' => $userId))) {
            return array('success' => false, 'message' => 'Unable to update ERP profile.', 'data' => array());
        }
        return array('success' => true, 'message' => 'Profile updated.', 'data' => array('user' => $this->safeUser($this->getUserById($userId))));
    }

    public function updateProfilePhoto(int $userId, string $storageReference): array
    {
        if ($userId <= 0 || $storageReference === '') {
            return array('success' => false, 'message' => 'Profile photo could not be saved.', 'data' => array());
        }
        if (!$this->updateRows($this->tableName('users'), array('profile_photo_path' => $storageReference, 'updated_at' => $this->now()), array('id' => $userId))) {
            return array('success' => false, 'message' => 'Unable to update ERP profile photo.', 'data' => array());
        }
        return array('success' => true, 'message' => 'Profile photo updated.', 'data' => array('profile_photo_path' => $storageReference));
    }

    public function updateCompany(int $brandId, int $actorUserId, array $input): array
    {
        if ($brandId <= 0) {
            return array('success' => false, 'message' => 'Company context is required.', 'data' => array());
        }
        $brand = $this->fetchOne('SELECT id FROM ' . $this->tableName('brands') . ' WHERE id=? LIMIT 1', array($brandId));
        if (empty($brand)) {
            return array('success' => false, 'message' => 'ERP company was not found.', 'data' => array());
        }
        $email = trim((string) ($input['email'] ?? ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return array('success' => false, 'message' => 'Enter a valid company email address.', 'data' => array());
        }
        $website = trim((string) ($input['website'] ?? ''));
        if ($website !== '' && !filter_var($website, FILTER_VALIDATE_URL)) {
            return array('success' => false, 'message' => 'Enter a valid company website URL.', 'data' => array());
        }
        $data = array();
        foreach (array(
            'brand_name' => 160, 'legal_name' => 200, 'brand_code' => 60, 'phone' => 50,
            'industry' => 120, 'address_line1' => 255, 'address_line2' => 255,
            'city' => 120, 'state' => 120, 'country' => 120, 'pincode' => 30, 'timezone' => 80,
        ) as $key => $max) {
            $data[$key] = $this->cleanText($input[$key] ?? '', $max);
        }
        $data['email'] = $email !== '' ? $email : null;
        $data['website'] = $website !== '' ? $website : null;
        $data['updated_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
        $data['updated_at'] = $this->now();
        if (!$this->updateRows($this->tableName('brands'), $data, array('id' => $brandId))) {
            return array('success' => false, 'message' => 'Unable to update ERP company profile.', 'data' => array());
        }
        $fresh = $this->fetchOne('SELECT * FROM ' . $this->tableName('brands') . ' WHERE id=? LIMIT 1', array($brandId));
        return array('success' => true, 'message' => 'Company profile updated.', 'data' => array('company' => $this->safeBrand($fresh)));
    }

    public function updateCompanyLogo(int $brandId, int $actorUserId, string $storageReference): array
    {
        if ($brandId <= 0 || $storageReference === '') {
            return array('success' => false, 'message' => 'Company logo could not be saved.', 'data' => array());
        }
        $data = array('logo_path' => $storageReference, 'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null, 'updated_at' => $this->now());
        if (!$this->updateRows($this->tableName('brands'), $data, array('id' => $brandId))) {
            return array('success' => false, 'message' => 'Unable to update ERP company logo.', 'data' => array());
        }
        return array('success' => true, 'message' => 'Company logo updated.', 'data' => array('logo_path' => $storageReference));
    }

    private function safeUser(array $row): array
    {
        if (empty($row)) return array();
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'external_user_id' => (int) ($row['id'] ?? 0),
            'display_name' => (string) ($row['display_name'] ?? ''),
            'first_name' => (string) ($row['first_name'] ?? ''),
            'last_name' => (string) ($row['last_name'] ?? ''),
            'email' => (string) ($row['email'] ?? ''),
            'external_email' => (string) ($row['external_email'] ?? ''),
            'phone' => (string) ($row['phone'] ?? ''),
            'profile_photo_path' => (string) ($row['profile_photo_path'] ?? ''),
            'user_type' => (string) ($row['user_type'] ?? ''),
        );
    }

    private function safeBrand(array $row): array
    {
        if (empty($row)) return array();
        $keys = array('id','brand_name','legal_name','brand_code','logo_path','email','phone','website','industry','address_line1','address_line2','city','state','country','pincode','timezone','current_owner_user_id','status');
        $out = array();
        foreach ($keys as $key) $out[$key] = $row[$key] ?? null;
        $out['id'] = (int) ($out['id'] ?? 0);
        $out['current_owner_user_id'] = (int) ($out['current_owner_user_id'] ?? 0);
        return $out;
    }

    private function cleanText($value, int $max): string
    {
        $value = trim((string) $value);
        return function_exists('mb_substr') ? mb_substr($value, 0, $max) : substr($value, 0, $max);
    }
}
