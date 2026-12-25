<?php

namespace App\Services\APIGuide;

use App\Models\APIGuide\APIGuideAuditModel;

/**
 * Audit/history service.
 *
 * Never store bearer tokens, API keys, passwords, client secrets,
 * raw Authorization headers or sensitive request bodies.
 */
class APIGuideAuditService
{
    protected $audit;

    public function __construct()
    {
        $this->audit = new APIGuideAuditModel();
    }

    public function record(array $context, $action, array $details)
    {
        try {
            $request = \Config\Services::request();

            $before = array_key_exists('before', $details)
                ? $details['before']
                : null;
            $after = array_key_exists('after', $details)
                ? $details['after']
                : null;
            $metadata = array_key_exists('metadata', $details)
                ? $details['metadata']
                : null;

            $row = array(
                'actor_main_user_id' =>
                    (int) ($context['main_user_id'] ?? 0) ?: null,
                'actor_erp_user_id' =>
                    (int) ($context['erp_user_id'] ?? 0) ?: null,
                'actor_name' =>
                    (string) ($context['display_name'] ?? ''),
                'actor_email' =>
                    (string) ($context['email'] ?? ''),
                'brand_id' =>
                    (int) ($context['brand_id'] ?? 0) ?: null,
                'branch_id' =>
                    (int) ($context['branch_id'] ?? 0) ?: null,
                'action' => (string) $action,
                'resource_type' =>
                    isset($details['resource_type'])
                        ? (string) $details['resource_type']
                        : null,
                'resource_id' =>
                    isset($details['resource_id'])
                        ? (string) $details['resource_id']
                        : null,
                'module_slug' =>
                    isset($details['module_slug'])
                        ? (string) $details['module_slug']
                        : null,
                'endpoint_slug' =>
                    isset($details['endpoint_slug'])
                        ? (string) $details['endpoint_slug']
                        : null,
                'request_method' =>
                    method_exists($request, 'getMethod')
                        ? strtoupper((string) $request->getMethod())
                        : null,
                'request_uri' =>
                    isset($_SERVER['REQUEST_URI'])
                        ? substr((string) $_SERVER['REQUEST_URI'], 0, 1000)
                        : null,
                'ip_address' =>
                    method_exists($request, 'getIPAddress')
                        ? (string) $request->getIPAddress()
                        : null,
                'user_agent' =>
                    isset($_SERVER['HTTP_USER_AGENT'])
                        ? substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 500)
                        : null,
                'status' =>
                    isset($details['status'])
                        ? (string) $details['status']
                        : 'success',
                'before_json' =>
                    $before !== null
                        ? json_encode(
                            $before,
                            JSON_UNESCAPED_SLASHES |
                            JSON_UNESCAPED_UNICODE
                        )
                        : null,
                'after_json' =>
                    $after !== null
                        ? json_encode(
                            $after,
                            JSON_UNESCAPED_SLASHES |
                            JSON_UNESCAPED_UNICODE
                        )
                        : null,
                'metadata_json' =>
                    $metadata !== null
                        ? json_encode(
                            $metadata,
                            JSON_UNESCAPED_SLASHES |
                            JSON_UNESCAPED_UNICODE
                        )
                        : null,
                'created_at' => date('Y-m-d H:i:s'),
            );

            return $this->audit->insertEvent($row);
        } catch (\Throwable $e) {
            log_message(
                'error',
                'API Guide audit write failed: ' . $e->getMessage()
            );
            return false;
        }
    }

    public function latestForBrand($brandId, $limit)
    {
        try {
            return $this->audit->latestForBrand(
                (int) $brandId,
                (int) $limit
            );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'API Guide history load failed: ' . $e->getMessage()
            );
            return array();
        }
    }
}
