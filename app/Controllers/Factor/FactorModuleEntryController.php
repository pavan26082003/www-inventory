<?php

namespace App\Controllers\Factor;

use App\Controllers\Security_Controller;

/**
 * Opens a catalogue module that has no separate screen yet.
 * Authorization is FactorEntryAuthorizationService, in process.
 * HRMS and inventory keep their own module doors.
 * PHP 7.4.33 compatible.
 */
class FactorModuleEntryController extends Security_Controller
{
    public function apiGuide()
    {
        return $this->open('api_guide', 'API Guide');
    }

    public function customerSupport()
    {
        return $this->open('customer_support', 'Customer Support');
    }

    /**
     * @param string $moduleKey
     * @param string $label
     * @return string
     */
    protected function open($moduleKey, $label)
    {
        $userId = (!empty($this->login_user->id)) ? (int) $this->login_user->id : (int) $this->request->getGet('user_id');
        $email = (!empty($this->login_user->email)) ? (string) $this->login_user->email : (string) $this->request->getGet('appuser');
        $brand = strtoupper(trim((string) ($this->request->getGet('brand_id') ?: $this->request->getGet('brand_code') ?: '')));
        $branch = trim((string) ($this->request->getGet('branch_id') ?: $this->request->getGet('branch_code') ?: ''));
        if ($brand !== '' && ctype_digit($brand)) {
            $brand = '';
        }
        if ($branch !== '' && ctype_digit($branch)) {
            $branch = '';
        }

        $decision = array('allowed' => false, 'message' => 'Sign in is required.');
        if ($userId > 0) {
            try {
                $launch = (new \App\Services\Factor\FactorModuleLaunchService())->fill($userId, array($moduleKey), $brand, $branch);
                if ($brand === '' && !empty($launch['brand_id'])) {
                    $brand = (string) $launch['brand_id'];
                    if ($branch === '') {
                        $branch = (string) $launch['branch_id'];
                    }
                }
                $decision = (new \App\Services\Factor\FactorEntryAuthorizationService())->decide($userId, $email, $brand, $branch, $moduleKey);
            } catch (\Throwable $e) {
                $decision = array('allowed' => false, 'message' => 'Factor authorization is unavailable.');
            }
        }

        $allowed = !empty($decision['allowed']);
        $message = (string) ($decision['message'] ?? ($allowed ? 'Factor access granted.' : 'Factor access was denied.'));
        $brandOut = htmlspecialchars((string) ($decision['brand_id'] ?? $brand), ENT_QUOTES, 'UTF-8');
        $branchOut = htmlspecialchars((string) ($decision['branch_id'] ?? $branch), ENT_QUOTES, 'UTF-8');
        $messageOut = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        $labelOut = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
        $state = $allowed ? 'Authorized' : 'Not authorized';

        return '<!DOCTYPE html><html><head><meta charset="utf-8"><title>' . $labelOut . '</title></head><body style="font-family:sans-serif;margin:40px">'
            . '<h1>' . $labelOut . '</h1>'
            . '<p>' . htmlspecialchars($state, ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p>' . $messageOut . '</p>'
            . '<p>Brand ' . $brandOut . '<br>Branch ' . $branchOut . '</p>'
            . '</body></html>';
    }
}
