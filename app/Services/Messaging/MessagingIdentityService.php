<?php

namespace App\Services\Messaging;

use Config\Messaging\Security;
use Config\Services;

/**
 * Resolves the canonical Messaging actor.
 *
 * IMPORTANT:
 * - factor_user_id is the only Messaging user identity.
 * - Never fall back to HRMS/PMS/CRM local primary keys.
 * - Never trust a sender_factor_user_id supplied by browser POST data.
 *
 * Host modules bind an already-authorized server-side context into the shared
 * CodeIgniter session. The Messaging API then reads that trusted session context.
 * This keeps the Messaging backend independent from hrms_db/pms_db/crm_db.
 *
 * PHP 7.4 compatible.
 */
class MessagingIdentityService
{
    /**
     * Bind a trusted host-module identity into the current server session.
     * Call this only from server-side module code after that module has resolved
     * and authorized its own user/brand context.
     */
    public static function bindTrustedContext(array $context): array
    {
        $factorUserId = (int) ($context['factor_user_id'] ?? 0);
        $brandId = (int) ($context['brand_id'] ?? 0);

        if ($factorUserId <= 0) {
            throw new \InvalidArgumentException('Messaging requires a positive factor_user_id.');
        }
        if ($brandId <= 0) {
            throw new \InvalidArgumentException('Messaging requires a positive brand_id.');
        }

        $actor = array(
            'factor_user_id' => $factorUserId,
            'brand_id' => $brandId,
            'source_module' => self::cleanModule((string) ($context['source_module'] ?? 'platform')),
            'display_name' => trim((string) ($context['display_name'] ?? '')),
            'email' => trim((string) ($context['email'] ?? '')),
            'profile_photo_path' => trim((string) ($context['profile_photo_path'] ?? '')),
            'capabilities' => array(
                'view' => !array_key_exists('can_view', $context) || !empty($context['can_view']),
                'send' => !empty($context['can_send']),
            ),
            'bound_at' => time(),
        );

        Services::session()->set(Security::SESSION_ACTOR_KEY, $actor);

        try {
            (new MessagingDirectoryService())->upsertProfile(array(
                'brand_id' => $brandId,
                'factor_user_id' => $factorUserId,
                'display_name' => $actor['display_name'] !== '' ? $actor['display_name'] : ('User ' . $factorUserId),
                'work_email' => $actor['email'],
                'profile_photo_path' => $actor['profile_photo_path'],
                'profile_source' => $actor['source_module'],
                'status' => 'active',
                'can_message' => 1,
            ));
        } catch (\Throwable $e) {
            // Identity binding remains valid even if directory cosmetics cannot sync.
            log_message('warning', 'Messaging directory self-sync failed: ' . $e->getMessage());
        }

        return $actor;
    }

    /**
     * @return array{factor_user_id:int,brand_id:int,source_module:string,display_name:string,email:string,profile_photo_path:string,bound_at:int}|null
     */
    public function resolve()
    {
        $session = Services::session();
        $actor = $session->get(Security::SESSION_ACTOR_KEY);

        if (!is_array($actor)) {
            return null;
        }

        $factorUserId = (int) ($actor['factor_user_id'] ?? 0);
        $brandId = (int) ($actor['brand_id'] ?? 0);
        $boundAt = (int) ($actor['bound_at'] ?? 0);

        if ($factorUserId <= 0 || $brandId <= 0) {
            return null;
        }

        if ($boundAt <= 0 || (time() - $boundAt) > Security::SESSION_MAX_AGE_SECONDS) {
            return null;
        }

        return array(
            'factor_user_id' => $factorUserId,
            'brand_id' => $brandId,
            'source_module' => self::cleanModule((string) ($actor['source_module'] ?? 'platform')),
            'display_name' => trim((string) ($actor['display_name'] ?? '')),
            'email' => trim((string) ($actor['email'] ?? '')),
            'profile_photo_path' => trim((string) ($actor['profile_photo_path'] ?? '')),
            'capabilities' => array(
                'view' => !empty($actor['capabilities']['view']),
                'send' => !empty($actor['capabilities']['send']),
            ),
            'bound_at' => $boundAt,
        );
    }

    public static function clear(): void
    {
        Services::session()->remove(Security::SESSION_ACTOR_KEY);
    }

    private static function cleanModule(string $module): string
    {
        $module = strtolower(trim($module));
        $module = preg_replace('/[^a-z0-9_-]+/', '', $module);
        return $module !== '' ? $module : 'platform';
    }
}
