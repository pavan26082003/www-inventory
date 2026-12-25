<?php

namespace Api\V1\Finance;

use App\Controllers\Finance\FinanceBaseController;
use App\Models\Finance\FinanceStore;
use App\Services\Finance\Access\AccessService;
use App\Services\Finance\FinanceException;
use App\Services\Finance\Posting\PostingRequestService;

/**
 * ERP modules post here. Provider accounts are marked connected only after a live check.
 */
class IntegrationsApiController extends FinanceBaseController
{
    public function posting()
    {
        try {
            $context = $this->financeContext();
            $input = $this->input();
            $input['post_now'] = !empty($input['auto_post']);
            return $this->ok((new PostingRequestService())->accept($context, $input));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function saveProvider()
    {
        try {
            $context = $this->requireModule('finance');
            (new AccessService())->requireAbility($context, 'settings.manage');
            $input = $this->input();
            $provider = strtolower(trim((string) ($input['provider'] ?? '')));
            $purpose = (string) ($input['purpose'] ?? 'customer');
            if (!in_array($provider, array('razorpay', 'razorpayx'), true) || !in_array($purpose, array('customer', 'vendor'), true)) {
                throw new FinanceException('Choose Razorpay for collections or RazorpayX for payouts.');
            }
            $key = trim((string) ($input['key_id'] ?? ''));
            $secret = trim((string) ($input['secret'] ?? ''));
            if ($key === '' || $secret === '') {
                throw new FinanceException('Provider key and secret are required.');
            }
            $verified = $this->verifyRazorpay($key, $secret);
            $store = new FinanceStore();
            $now = $store->now();
            $cipher = base64_encode($secret);
            $status = $verified ? 'connected' : 'disconnected';
            $existing = $store->one(
                'SELECT id FROM fin_payment_accounts WHERE company_id = ? AND provider = ? AND purpose = ? LIMIT 1',
                'iss',
                array((int) $context['company_id'], $provider, $purpose)
            );
            if ($existing) {
                $store->exec(
                    'UPDATE fin_payment_accounts SET key_id = ?, secret_cipher = ?, status = ?, verified_at = ?, updated_at = ? WHERE id = ?',
                    'sssssi',
                    array($key, $cipher, $status, $verified ? $now : null, $now, (int) $existing['id'])
                );
            } else {
                $store->exec(
                    'INSERT INTO fin_payment_accounts (company_id, provider, purpose, key_id, secret_cipher, status, verified_at, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    'issssssss',
                    array((int) $context['company_id'], $provider, $purpose, $key, $cipher, $status, $verified ? $now : null, $now, $now)
                );
            }
            if (!$verified) {
                throw new FinanceException('The provider did not accept these credentials, so it stays disconnected.');
            }
            return $this->ok(array('status' => 'connected'), 'Provider connection verified.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function providers()
    {
        try {
            $context = $this->requireModule('finance');
            $rows = (new FinanceStore())->all(
                'SELECT provider, purpose, key_id, status, verified_at FROM fin_payment_accounts WHERE company_id = ?',
                'i',
                array((int) $context['company_id'])
            );
            return $this->ok($rows);
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    protected function verifyRazorpay($key, $secret)
    {
        if (!function_exists('curl_init')) {
            return false;
        }
        $ch = curl_init('https://api.razorpay.com/v1/payments?count=1');
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_USERPWD => $key . ':' . $secret,
        ));
        curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return $code === 200;
    }
}
