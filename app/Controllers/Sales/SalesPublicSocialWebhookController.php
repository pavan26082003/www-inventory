<?php

namespace App\Controllers\Sales;

use CodeIgniter\Controller;
use App\Models\Sales\SalesBaseModel;
use App\Services\Crm\Social\InstagramDiagnostics;
use App\Services\Crm\Social\InstagramWebhookService;

/**
 * Provider webhooks. Invalid signatures are rejected before storage.
 * Facebook/Meta events keep the previous log path after a valid signature check.
 */
class SalesPublicSocialWebhookController extends Controller
{
    public function meta()
    {
        $challenge = $this->hubChallenge(array('facebook', 'instagram', 'messenger', 'whatsapp'));
        if ($challenge !== null) {
            return $challenge;
        }
        $raw = (string) $this->request->getBody();
        $json = json_decode($raw, true);
        $object = is_array($json) ? strtolower((string) ($json['object'] ?? '')) : '';
        if ($object === 'instagram') {
            return $this->instagramPost($raw);
        }
        return $this->facebookPost($raw, $json);
    }

    public function instagram()
    {
        $svc = new InstagramWebhookService();
        $method = strtolower((string) $this->request->getMethod());
        // php://input captured by the request. Do not decode or re-encode before HMAC.
        $raw = (string) $this->request->getBody();
        $cid = (new InstagramDiagnostics())->open('webhook');
        InstagramDiagnostics::write($cid, 'WEBHOOK_REQUEST_RECEIVED', 'PASS', array(
            'http_method' => $method === 'post' ? 'POST' : 'GET',
            'body_bytes' => strlen($raw),
            'signature_header_present' => $this->signatureHeader() !== '',
        ));
        $mode = $this->hubValue('hub_mode', 'hub.mode');
        $token = $this->hubValue('hub_verify_token', 'hub.verify_token');
        $challenge = $this->hubValue('hub_challenge', 'hub.challenge');
        $verified = $svc->verifyChallenge($mode, $token, $challenge);
        if ($verified !== null) {
            InstagramDiagnostics::write($cid, 'WEBHOOK_VERIFY_CHALLENGE', 'PASS', array('http_method' => 'GET'));
            return $this->response->setBody($verified);
        }
        if ($method === 'get') {
            $reason = ($mode === '' && $token === '' && $challenge === '') ? 'not_a_subscribe_request' : 'verify_rejected';
            InstagramDiagnostics::write($cid, 'WEBHOOK_VERIFY_CHALLENGE', 'FAIL', array('reason' => $reason));
            return $this->response->setStatusCode(403)->setBody('Verification failed');
        }
        return $this->instagramPost($raw);
    }

    public function provider($provider = '')
    {
        $provider = strtolower(preg_replace('/[^a-z0-9_]/', '', (string) $provider));
        if ($provider === 'instagram') {
            return $this->instagram();
        }
        if ($provider === 'meta' || $provider === 'facebook') {
            return $this->meta();
        }
        return $this->store($provider, (string) $this->request->getBody(), json_decode((string) $this->request->getBody(), true));
    }

    protected function instagramPost(string $raw)
    {
        // Diagnostic capture starts here — before HMAC — so a rejected signature still leaves a trail.
        $cid = InstagramDiagnostics::current();
        if ($cid === '' && InstagramDiagnostics::enabled()) {
            $cid = (new InstagramDiagnostics())->open('webhook');
        }
        $sigHeader = $this->signatureHeader();
        $sigPresent = $sigHeader !== '';
        // Same raw php://input string later hashed by ingest(). Compared before any 403 is returned.
        $probe = (new \App\Services\Crm\Social\InstagramLoginService())->signatureProbe($raw, $sigHeader);
        InstagramDiagnostics::write($cid, 'POST_CONTROLLER_REACHED', 'PASS', array(
            'http_method' => 'POST',
            'body_bytes' => strlen($raw),
            'signature_header_present' => $sigPresent,
        ));
        InstagramDiagnostics::write($cid, 'WEBHOOK_REQUEST_RECEIVED', 'PASS', array(
            'http_method' => 'POST',
            'body_bytes' => strlen($raw),
            'signature_header_present' => $sigPresent,
        ));
        InstagramDiagnostics::write(
            $cid,
            $sigPresent ? 'SIGNATURE_HEADER_PRESENT' : 'SIGNATURE_HEADER_MISSING',
            $sigPresent ? 'PASS' : 'FAIL',
            array_merge(
                array('signature_header_present' => $sigPresent, 'reason' => $sigPresent ? '' : 'signature_header_missing'),
                $probe
            )
        );

        try {
            (new InstagramWebhookService())->ingest($raw, $sigHeader);
            InstagramDiagnostics::write($cid, 'FINAL_HTTP_STATUS', 'PASS', array('http_status' => 200));
            return $this->response->setJSON(array('ok' => true));
        } catch (\RuntimeException $e) {
            $code = (int) $e->getCode();
            if ($code === 403) {
                InstagramDiagnostics::write($cid, 'FINAL_HTTP_STATUS', 'FAIL', array_merge(array(
                    'http_status' => 403,
                    'reason' => 'invalid_signature',
                ), $probe));
                return $this->response->setStatusCode(403)->setBody('Invalid signature');
            }
            InstagramDiagnostics::write($cid, 'FINAL_HTTP_STATUS', 'FAIL', array(
                'http_status' => 400,
                'reason' => 'rejected',
            ));
            return $this->response->setStatusCode(400)->setBody('Rejected');
        } catch (\Throwable $e) {
            InstagramDiagnostics::write($cid, 'FINAL_HTTP_STATUS', 'FAIL', array(
                'http_status' => 400,
                'reason' => 'rejected',
            ));
            return $this->response->setStatusCode(400)->setBody('Rejected');
        }
    }

    protected function facebookPost(string $raw, $json)
    {
        $secret = (new \App\Services\Crm\Social\SocialConnectionService())->metaAppSecret();
        if ($secret === '' || !$this->hmacValid($raw, $this->signatureHeader(), $secret)) {
            return $this->response->setStatusCode(403)->setBody('Invalid signature');
        }
        return $this->store('facebook', $raw, is_array($json) ? $json : null);
    }

    protected function hubChallenge(array $providerKeys)
    {
        $mode = $this->hubValue('hub_mode', 'hub.mode');
        $token = $this->hubValue('hub_verify_token', 'hub.verify_token');
        $challenge = $this->hubValue('hub_challenge', 'hub.challenge');
        if ($mode !== 'subscribe' || $token === '' || $challenge === '') {
            return null;
        }
        $ig = new InstagramWebhookService();
        $instagramOk = $ig->verifyChallenge($mode, $token, $challenge);
        if ($instagramOk !== null) {
            return $this->response->setBody($instagramOk);
        }
        $model = new SalesBaseModel();
        (new \App\Services\Crm\Social\SocialConnectionService());
        if (!$model->tableExists('crm_social_connections')) {
            return $this->response->setStatusCode(403)->setBody('Verification failed');
        }
        $row = $model->db()->table('crm_social_connections')
            ->whereIn('provider_key', $providerKeys)
            ->where('webhook_verify_token', $token)
            ->get()->getRowArray();
        if (!$row) {
            return $this->response->setStatusCode(403)->setBody('Verification failed');
        }
        return $this->response->setBody($challenge);
    }

    protected function store(string $provider, string $raw, $json)
    {
        $provider = strtolower(preg_replace('/[^a-z0-9_]/', '', $provider));
        if ($provider === '') {
            return $this->response->setStatusCode(404)->setBody('Unknown provider');
        }
        $eventId = '';
        $companyId = 0;
        $brandId = 0;
        $conn = null;
        $matchStatus = 'unmatched';
        $providerKey = $provider;
        if (is_array($json)) {
            $entry = isset($json['entry'][0]) && is_array($json['entry'][0]) ? $json['entry'][0] : array();
            $mid = (string) ($entry['messaging'][0]['message']['mid'] ?? '');
            $cid = (string) ($entry['changes'][0]['value']['id'] ?? '');
            if ($mid !== '') {
                $eventId = 'fb_' . $mid;
            } elseif ($cid !== '') {
                $eventId = 'fb_' . $cid;
            } else {
                $eventId = 'fb_' . substr(hash('sha256', $provider . '|' . json_encode($entry)), 0, 40);
            }
            $router = new \App\Services\Crm\Social\SocialWebhookRouter();
            $object = strtolower((string) ($json['object'] ?? ''));
            $providerKey = $object === 'whatsapp_business_account' ? 'whatsapp' : 'facebook';
            $match = $router->match($providerKey, $router->accountIds($json));
            $matchStatus = (string) ($match['status'] ?? 'unmatched');
            if ($matchStatus === 'matched' && !empty($match['connection'])) {
                $conn = $match['connection'];
                $companyId = (int) $conn['company_id'];
                $brandId = (int) $conn['brand_id'];
                $provider = $providerKey;
            }
            $messages = $router->messages($json, $providerKey);
            if ($eventId === '' && !empty($messages[0]['id'])) {
                $eventId = ($providerKey === 'whatsapp' ? 'wa_' : 'fb_') . $messages[0]['id'];
            }
        }
        if ($eventId === '') {
            $eventId = hash('sha256', $provider . '|' . $raw);
        }
        try {
            $model = new SalesBaseModel();
            (new \App\Services\Crm\Social\SocialConnectionService());
            $exists = $model->db()->table('crm_social_webhook_events')
                ->where('provider_key', $provider)
                ->where('external_event_id', mb_substr($eventId, 0, 120))
                ->countAllResults();
            if ($exists === 0) {
                $model->db()->table('crm_social_webhook_events')->insert(array(
                    'company_id' => $companyId,
                    'brand_id' => $brandId,
                    'provider_key' => $provider,
                    'external_event_id' => mb_substr($eventId, 0, 120),
                    'event_type' => is_array($json) ? (string) ($json['object'] ?? 'event') : 'event',
                    'payload_json' => mb_substr($raw, 0, 20000),
                    'processing_status' => $matchStatus === 'matched' ? 'routed' : $matchStatus,
                    'processed_at' => date('Y-m-d H:i:s'),
                    'created_at' => date('Y-m-d H:i:s'),
                ));
            }
            if ($matchStatus === 'matched' && is_array($conn) && isset($messages) && is_array($messages)) {
                (new \App\Services\Crm\Social\SocialAccountService())->recordInbound($conn, $providerKey === 'whatsapp' ? 'whatsapp' : 'facebook', $messages);
            }
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setBody('Could not log event');
        }
        return $this->response->setJSON(array('ok' => true));
    }

    protected function hubValue(string $underscore, string $dotted): string
    {
        $value = $this->request->getGet($underscore);
        if ($value === null || $value === '') {
            $value = $this->request->getGet($dotted);
        }
        return trim((string) $value);
    }

    protected function signatureHeader(): string
    {
        $header = $this->request->getHeaderLine('X-Hub-Signature-256');
        if ($header === '') {
            $header = (string) $this->request->getServer('HTTP_X_HUB_SIGNATURE_256');
        }
        return trim($header);
    }

    protected function hmacValid(string $raw, string $header, string $secret): bool
    {
        if ($header === '' || stripos($header, 'sha256=') !== 0 || $secret === '') {
            return false;
        }
        $expected = 'sha256=' . hash_hmac('sha256', $raw, $secret);
        return hash_equals($expected, $header);
    }
}
