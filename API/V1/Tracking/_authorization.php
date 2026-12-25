<?php

declare(strict_types=1);

/**
 * Module-neutral Tracking authorization.
 * Applications issue a short-lived grant after their own business checks.
 * Tracking verifies the grant. It does not read HRMS, Inventory, or Sales tables.
 * PHP 7.4 compatible.
 */

/** Verify the existing schema without creating or altering tables. */
function tracking_authorization_ensure_table(): void
{
    static $ready = false;
    if ($ready) return;
    try {
        $result = tracking_db()->query('SELECT id, token_hash, source_module, purpose, reference_type, reference_id, holder_factor_user_id, holder_hrms_user_id, grid_id, brand_id, branch_id, operations, scope, subject_ids, expires_at, consumed_at, consumed_session_id, created_at FROM tracking_authorizations LIMIT 0');
        if ($result instanceof mysqli_result) { $result->free(); $ready = true; return; }
    } catch (Throwable $e) {
        error_log('[Tracking] authorization schema check failed (code ' . (int) $e->getCode() . ').');
    }
    tracking_json_response(false, 'Tracking authorization schema is not ready. Verify tracking_db and the authorization migration.', array('reason'=>'schema_not_ready'), 503);
}

function tracking_authorization_token(array $payload): string
{
    $token = trim((string) ($_SERVER['HTTP_X_TRACKING_AUTHORIZATION'] ?? ''));
    if ($token === '') $token = tracking_string($payload, array('authorization_token', 'tracking_authorization'));
    if ($token === '' && isset($payload['authorization']) && is_array($payload['authorization'])) {
        $token = trim((string) ($payload['authorization']['token'] ?? ''));
    }
    return $token;
}

function tracking_authorization_row(string $token): array
{
    tracking_authorization_ensure_table();
    if ($token === '' || strlen($token) < 32 || strlen($token) > 128) {
        return array();
    }
    return tracking_fetch_one(
        'SELECT * FROM tracking_authorizations WHERE token_hash = ? LIMIT 1',
        array(hash('sha256', $token))
    );
}

function tracking_actor_id_set(array $actor): array
{
    $ids = array();
    foreach (array('factor_user_id', 'main_user_id', 'erp_user_id', 'hrms_user_id') as $key) {
        $id = (int) ($actor[$key] ?? 0);
        if ($id > 0) {
            $ids[$id] = true;
        }
    }
    return $ids;
}

function tracking_grant_held_by_actor(array $actor, array $grant): bool
{
    $id = (int) ($actor['factor_user_id'] ?? 0);
    return $id > 0 && $id === (int) ($grant['holder_factor_user_id'] ?? 0);
}

function tracking_grant_operation_allowed(array $grant, string $operation): bool
{
    $ops = array_filter(array_map('trim', explode(',', strtolower((string) ($grant['operations'] ?? '')))));
    return in_array(strtolower($operation), $ops, true);
}

function tracking_grant_is_current(array $grant, bool $allowConsumed): bool
{
    if (empty($grant['id'])) {
        return false;
    }
    try {
        $expires = new DateTimeImmutable((string) ($grant['expires_at'] ?? ''), new DateTimeZone('Asia/Kolkata'));
        if (trim((string) ($grant['expires_at'] ?? '')) === '') return false;
    } catch (Throwable $e) { return false; }
    if ($expires->getTimestamp() <= time()) {
        return false;
    }
    if (!$allowConsumed && !empty($grant['consumed_at'])) {
        return false;
    }
    return true;
}

/**
 * Brand must always match the signed-in actor.
 *
 * Branch handling depends on who decided it:
 *  - Delegated read/live grants are compared with the actor's current branch.
 *  - A start grant is issued by the owning application for one named record after
 *    it verified the employee against Factor for the record's own branch. The
 *    grant, not the mutable branch selection in the CI session, carries that
 *    branch. Empty is never treated as a wildcard: the session is created with the
 *    grant's branch exactly.
 */
function tracking_grant_brand_fits_actor(array $actor, array $grant, bool $compareBranch = true): bool
{
    if (!tracking_same_org($actor['brand_id'] ?? '', $grant['brand_id'] ?? '')) return false;
    if (!$compareBranch) return true;
    return tracking_branch_equal($actor['branch_id'] ?? '', $grant['branch_id'] ?? '');
}

function tracking_branch_equal($left, $right): bool
{
    return strcasecmp(tracking_org_id($left), tracking_org_id($right)) === 0;
}

/**
 * Factor ids and HRMS employee ids stay in separate lists.
 * A legacy flat list is treated as Factor ids only.
 *
 * @return array{factor:array<int,int>,hrms:array<int,int>}
 */
function tracking_grant_subject_ids(array $grant): array
{
    $empty = array('factor' => array(), 'hrms' => array());
    $decoded = json_decode((string) ($grant['subject_ids'] ?? ''), true);
    if (!is_array($decoded)) {
        return $empty;
    }
    $factor = array();
    $hrms = array();
    if (array_key_exists('factor', $decoded) || array_key_exists('hrms', $decoded)) {
        foreach ((array) ($decoded['factor'] ?? array()) as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $factor[$id] = $id;
            }
        }
        foreach ((array) ($decoded['hrms'] ?? array()) as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $hrms[$id] = $id;
            }
        }
    } else {
        foreach ($decoded as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $factor[$id] = $id;
            }
        }
    }
    return array(
        'factor' => array_values($factor),
        'hrms' => array_values($hrms),
    );
}

function tracking_grant_subject_sql(array $grant, array &$params): string
{
    $ids = tracking_grant_subject_ids($grant)['factor'];
    if (($grant['scope'] ?? '') === 'owner') $ids = array((int) ($grant['holder_factor_user_id'] ?? 0));
    $ids = array_values(array_filter($ids));
    if (!$ids) return '';
    foreach ($ids as $id) $params[] = $id;
    return 'factor_user_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
}

function tracking_grant_failure(string $set = ''): string
{
    static $reason = '';
    if ($set !== '') $reason = $set;
    return $reason;
}

/**
 * Safe per-request diagnostic facts for the authorization chain. Never holds a
 * token, key, cookie or password; only booleans, numeric ids and org/branch codes.
 *
 * @param mixed $value
 * @return array<string,mixed>
 */
function tracking_grant_trace(string $key = '', $value = null): array
{
    static $trace = array();
    if ($key === '*reset') {
        $trace = array();
    } elseif ($key !== '') {
        $trace[$key] = $value;
    }
    return $trace;
}

/** Correlation id shared with the owning application. Falls back to a generated id. */
function tracking_diagnostic_id(): string
{
    static $id = '';
    if ($id !== '') return $id;
    $given = trim((string) ($_SERVER['HTTP_X_TRACKING_CORRELATION_ID'] ?? ''));
    if ($given === '' && isset($_REQUEST['correlation_id'])) $given = trim((string) $_REQUEST['correlation_id']);
    if ($given !== '' && preg_match('/^[A-Za-z0-9._-]{8,48}$/', $given)) {
        $id = $given;
    } else {
        try { $id = 'TRK-' . strtoupper(bin2hex(random_bytes(5))); }
        catch (Throwable $e) { $id = 'TRK-' . strtoupper(dechex(mt_rand(0x100000, 0xffffff))) . dechex(time() & 0xffff); }
    }
    return $id;
}

/** One structured, secret-free line per authorization decision. */
function tracking_log_authorization(string $event, array $extra = array()): void
{
    $line = array_merge(array(
        'event' => $event,
        'diagnostic_id' => tracking_diagnostic_id(),
        'reason' => tracking_grant_failure(),
    ), tracking_grant_trace(), $extra);
    foreach (array('token', 'authorization_token', 'token_hash', 'cookie', 'password', 'api_key') as $secret) {
        unset($line[$secret]);
    }
    error_log('[Tracking][auth] ' . json_encode($line, JSON_UNESCAPED_SLASHES));
}

function tracking_load_grant(array $actor, array $payload, string $operation, bool $allowConsumed): array
{
    tracking_grant_failure('authorization_required');
    tracking_grant_trace('*reset');
    tracking_grant_trace('operation', $operation);
    tracking_grant_trace('actor_factor_user_id', (int) ($actor['factor_user_id'] ?? 0));
    tracking_grant_trace('actor_hrms_user_id', (int) ($actor['hrms_user_id'] ?? 0));
    tracking_grant_trace('actor_brand_id', tracking_org_id($actor['brand_id'] ?? ''));
    tracking_grant_trace('actor_branch_id', tracking_org_id($actor['branch_id'] ?? ''));
    $token = tracking_authorization_token($payload);
    tracking_grant_trace('token_received', $token !== '');
    if ($token === '') {
        tracking_grant_failure('grant_missing');
        return array();
    }
    $grant = tracking_authorization_row($token);
    tracking_grant_trace('grant_found', !empty($grant));
    if (empty($grant)) {
        tracking_grant_failure('grant_invalid');
        return array();
    }
    tracking_grant_trace('grant_id', (int) ($grant['id'] ?? 0));
    tracking_grant_trace('grant_holder_factor_user_id', (int) ($grant['holder_factor_user_id'] ?? 0));
    tracking_grant_trace('grant_brand_id', tracking_org_id($grant['brand_id'] ?? ''));
    tracking_grant_trace('grant_branch_id', tracking_org_id($grant['branch_id'] ?? ''));
    tracking_grant_trace('grant_reference', (string) ($grant['reference_type'] ?? '') . ':' . (string) ($grant['reference_id'] ?? ''));
    $held = tracking_grant_held_by_actor($actor, $grant);
    tracking_grant_trace('holder_match', $held);
    if (!$held) {
        tracking_grant_failure('grant_holder_mismatch');
        return array();
    }
    // Start grants carry the branch the owning application verified for the record.
    $compareBranch = $operation !== 'start';
    $brandOk = tracking_same_org($actor['brand_id'] ?? '', $grant['brand_id'] ?? '');
    tracking_grant_trace('brand_match', $brandOk);
    tracking_grant_trace('branch_match', tracking_branch_equal($actor['branch_id'] ?? '', $grant['branch_id'] ?? ''));
    tracking_grant_trace('branch_enforced', $compareBranch);
    if (!tracking_grant_brand_fits_actor($actor, $grant, $compareBranch)) {
        tracking_grant_failure($brandOk ? 'grant_branch_mismatch' : 'grant_brand_mismatch');
        return array();
    }
    $current = tracking_grant_is_current($grant, $allowConsumed);
    tracking_grant_trace('grant_current', $current);
    tracking_grant_trace('grant_consumed', !empty($grant['consumed_at']));
    if (!$current) {
        tracking_grant_failure('grant_expired_or_consumed');
        return array();
    }
    $opOk = tracking_grant_operation_allowed($grant, $operation);
    tracking_grant_trace('operation_allowed', $opOk);
    if (!$opOk) {
        tracking_grant_failure('grant_operation_denied');
        return array();
    }
    tracking_grant_failure('ok');
    return $grant;
}

function tracking_require_start_grant(array $actor, array &$payload): array
{
    $grant = tracking_load_grant($actor, $payload, 'start', true);
    if (empty($grant) || ($grant['scope'] ?? '') !== 'owner' || trim((string)($grant['purpose'] ?? '')) === '' || trim((string)($grant['reference_type'] ?? '')) === '' || trim((string)($grant['reference_id'] ?? '')) === '') {
        $reason = tracking_grant_failure() === 'ok' ? 'grant_reference_invalid' : tracking_grant_failure();
        tracking_grant_failure($reason);
        tracking_log_authorization('start_grant_refused');
        tracking_json_response(false, 'A current Tracking authorization from the owning application is required.', array(
            'reason' => $reason,
            'diagnostic_id' => tracking_diagnostic_id(),
        ), 403);
    }

    $payload['source_module'] = tracking_module_key((string) ($grant['source_module'] ?? ''));
    $payload['purpose'] = (string) ($grant['purpose'] ?? '');
    $payload['reference_type'] = (string) ($grant['reference_type'] ?? '');
    $payload['reference_id'] = (string) ($grant['reference_id'] ?? '');
    $payload['brand_id'] = tracking_org_id($grant['brand_id'] ?? '');
    if (tracking_org_id($actor['brand_id'] ?? '') === '') {
        $actor['brand_id'] = $payload['brand_id'];
    }
    $branch = tracking_org_id($grant['branch_id'] ?? '');
    $payload['branch_id'] = $branch;
    return $grant;
}

function tracking_consume_grant(int $grantId): bool
{
    if ($grantId <= 0) {
        return false;
    }
    $now = tracking_now();
    $db = tracking_db();
    $stmt = $db->prepare('UPDATE tracking_authorizations SET consumed_at = ? WHERE id = ? AND consumed_at IS NULL');
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('si', $now, $grantId);
    $ok = $stmt->execute();
    $changed = $ok ? $stmt->affected_rows : 0;
    $stmt->close();
    return $changed === 1;
}

function tracking_session_matches_grant(array $session, array $grant): bool
{
    $sessionModule = tracking_module_key($session['source_module'] ?? '');
    $grantModule = tracking_module_key($grant['source_module'] ?? '');
    if ($sessionModule === '' || $sessionModule !== $grantModule) {
        return false;
    }
    $sessionBrand = tracking_org_id($session['brand_id'] ?? '');
    $grantBrand = tracking_org_id($grant['brand_id'] ?? '');
    if ($sessionBrand === '' || $grantBrand === '' || !tracking_same_org($sessionBrand, $grantBrand)) {
        return false;
    }
    $grantBranch = tracking_org_id($grant['branch_id'] ?? '');
    $sessionBranch = tracking_org_id($session['branch_id'] ?? '');
    if (!tracking_branch_equal($grantBranch, $sessionBranch)) {
        return false;
    }
    $refType = trim((string) ($grant['reference_type'] ?? ''));
    if ($refType !== '' && strtolower((string) ($session['reference_type'] ?? '')) !== strtolower($refType)) {
        return false;
    }
    $refId = trim((string) ($grant['reference_id'] ?? ''));
    if ($refId !== '' && (string) ($session['reference_id'] ?? '') !== $refId) {
        return false;
    }
    $scope = (string) ($grant['scope'] ?? 'owner');
    if ($scope === 'brand') return true;
    $factor = (int) ($session['factor_user_id'] ?? 0);
    if ($factor <= 0) return false;
    if ($scope === 'owner') return $factor === (int) ($grant['holder_factor_user_id'] ?? 0);
    return in_array($factor, tracking_grant_subject_ids($grant)['factor'], true);
}
