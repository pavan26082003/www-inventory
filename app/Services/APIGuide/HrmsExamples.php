<?php

namespace App\Services\APIGuide;

/**
 * HRMS API Guide examples.
 * Batch 1 employee endpoints: 291-299.
 * Batch 2 attendance endpoints: 300-309.
 * Batch 3 organization endpoints: 310-320.
 * Batch 4 payroll pages and run actions: 321-332.
 * Batch 5 payslips, payroll review, and finance callback: 333-343.
 * Batch 6 requests and settings: 344-355.
 * Batch 7 performance rules and roles: 356-364.
 * Batch 8 messages: 365-376.
 * Batch 9 announcements, profile, and dashboard: 377-386.
 * Batch 10 talent, hiring, and jobs: 387-405.
 * Batch 11 candidates, interviews, and offers: 406-418.
 * Batch 12 onboarding: 419-433.
 * Batch 13 public forms and exits: 434-449.
 * Batch 14 appraisals and Work Hive: 450-458.
 *
 * Verified responses stay in ag_responses. Simulator samples are static
 * dummies for responses whose shape is not a closed contract.
 *
 * PHP 7.4 compatible.
 */
class HrmsExamples
{
    /**
     * Map a live catalogue endpoint id (or METHOD+path) onto the stable
     * HrmsExamples canonical ids 291–458. ZIP re-import changes auto-increment
     * ids; path matching keeps curated examples attached.
     *
     * @param int    $endpointId
     * @param string $httpMethod
     * @param string $path
     * @return int
     */
    public static function resolveCanonicalId($endpointId, $httpMethod = '', $path = '')
    {
        $endpointId = (int) $endpointId;
        if ($endpointId >= 291 && $endpointId <= 458) {
            return $endpointId;
        }

        $method = strtoupper(trim((string) $httpMethod));
        $path = trim((string) $path);
        if ($method === '' || $path === '') {
            return $endpointId;
        }

        if (!class_exists(__NAMESPACE__ . '\\HrmsExampleRouteMap', false)) {
            $mapFile = __DIR__ . DIRECTORY_SEPARATOR . 'HrmsExampleRouteMap.php';
            if (is_file($mapFile)) {
                require_once $mapFile;
            }
        }
        if (!class_exists(__NAMESPACE__ . '\\HrmsExampleRouteMap')) {
            return $endpointId;
        }

        $map = HrmsExampleRouteMap::map();
        $exact = $method . ' ' . $path;
        if (isset($map[$exact])) {
            return (int) $map[$exact];
        }

        static $normMap = null;
        if ($normMap === null) {
            $normMap = array();
            foreach ($map as $key => $canonicalId) {
                $parts = explode(' ', (string) $key, 2);
                if (count($parts) !== 2) {
                    continue;
                }
                $normMap[$parts[0] . ' ' . self::normalizePath($parts[1])] = (int) $canonicalId;
            }
        }

        $normKey = $method . ' ' . self::normalizePath($path);
        if (isset($normMap[$normKey])) {
            return (int) $normMap[$normKey];
        }

        return $endpointId;
    }

    /**
     * @param string $path
     * @return string
     */
    public static function normalizePath($path)
    {
        $path = strtolower(trim((string) $path));
        $path = preg_replace('#\{[^/]+\}#', '{}', $path);
        $path = preg_replace('#/:([a-zA-Z_][a-zA-Z0-9_]*)#', '/{}', $path);

        return $path;
    }

    /**
     * Remove ZIP-generator “Example” / documentation-preview wording from a
     * stored catalogue example so clients never see placeholder labels.
     *
     * @param string $json
     * @return string
     */
    public static function sanitizeCatalogueExampleJson($json)
    {
        $json = trim((string) $json);
        if ($json === '') {
            return '';
        }

        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return $json;
        }

        $decoded = self::scrubPlaceholderNode($decoded);
        $encoded = json_encode(
            $decoded,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );

        return $encoded !== false ? $encoded : $json;
    }

    /**
     * Prefer curated example JSON for a live endpoint; otherwise sanitize the
     * catalogue body.
     *
     * @param int    $endpointId
     * @param string $httpMethod
     * @param string $path
     * @param string $fallbackJson
     * @return string
     */
    public static function displayExampleJson($endpointId, $httpMethod, $path, $fallbackJson = '')
    {
        $canonicalId = self::resolveCanonicalId($endpointId, $httpMethod, $path);
        if (self::isGuidePage($canonicalId)) {
            if (self::isHtml($canonicalId)) {
                return self::htmlNotice();
            }
            if (self::isDownload($canonicalId)) {
                return self::downloadNotice();
            }
            if (self::isCsv($canonicalId)) {
                return self::csvPreview();
            }

            $curated = self::exampleJson($canonicalId);
            if ($curated !== '') {
                return $curated;
            }

            $documented = self::documentedBody($canonicalId);
            if (is_array($documented)) {
                $encoded = json_encode(
                    $documented,
                    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
                );
                if ($encoded !== false) {
                    return $encoded;
                }
            }
        }

        return self::sanitizeCatalogueExampleJson($fallbackJson);
    }

    /**
     * @param mixed $node
     * @return mixed
     */
    private static function scrubPlaceholderNode($node)
    {
        if (!is_array($node)) {
            return $node;
        }

        $isList = array_keys($node) === range(0, count($node) - 1);
        if ($isList) {
            $out = array();
            foreach ($node as $item) {
                $out[] = self::scrubPlaceholderNode($item);
            }

            return $out;
        }

        if (isset($node['description']) && is_string($node['description'])) {
            $description = $node['description'];
            if (
                stripos($description, 'documentation') !== false
                || stripos($description, 'illustrative') !== false
                || stripos($description, 'preview') !== false
                || stripos($description, 'for demonstration') !== false
            ) {
                unset($node['description']);
            }
        }

        if (isset($node['name']) && is_string($node['name'])) {
            $name = trim($node['name']);
            $name = preg_replace('/\s+Example$/i', '', $name);
            $name = preg_replace('/\s+Primary$/i', '', $name);
            $name = preg_replace('/\bExample\s+\d+\b/i', 'Record', $name);
            $node['name'] = trim((string) $name);
        }

        if (isset($node['message']) && is_string($node['message'])) {
            $message = $node['message'];
            $message = preg_replace('/\bExample\b/i', 'record', $message);
            $message = preg_replace('/\bIllustrative\b/i', '', $message);
            $node['message'] = trim(preg_replace('/\s{2,}/', ' ', (string) $message));
        }

        if (isset($node['body_html']) && is_string($node['body_html'])) {
            $node['body_html'] = str_ireplace(
                'Example editor content',
                'Sample letter content',
                $node['body_html']
            );
        }

        foreach ($node as $key => $value) {
            if (is_array($value)) {
                $node[$key] = self::scrubPlaceholderNode($value);
            } elseif (is_string($value) && $key !== 'email' && stripos($value, '@') === false) {
                if (preg_match('/\bExample editor content\b/i', $value)) {
                    $node[$key] = preg_replace(
                        '/\bExample editor content\b/i',
                        'Sample letter content',
                        $value
                    );
                }
            }
        }

        return $node;
    }

    public static function isGuidePage($endpointId, $httpMethod = '', $path = '')
    {
        $endpointId = self::resolveCanonicalId($endpointId, $httpMethod, $path);

        return in_array($endpointId, self::batchOneIds(), true)
            || in_array($endpointId, self::batchTwoIds(), true)
            || in_array($endpointId, self::batchThreeIds(), true)
            || in_array($endpointId, self::batchFourIds(), true)
            || in_array($endpointId, self::batchFiveIds(), true)
            || in_array($endpointId, self::batchSixIds(), true)
            || in_array($endpointId, self::batchSevenIds(), true)
            || in_array($endpointId, self::batchEightIds(), true)
            || in_array($endpointId, self::batchNineIds(), true)
            || in_array($endpointId, self::batchTenIds(), true)
            || in_array($endpointId, self::batchElevenIds(), true)
            || in_array($endpointId, self::batchTwelveIds(), true)
            || in_array($endpointId, self::batchThirteenIds(), true)
            || in_array($endpointId, self::batchFourteenIds(), true);
    }

    public static function isDocumented($endpointId, $httpMethod = '', $path = '')
    {
        $endpointId = self::resolveCanonicalId($endpointId, $httpMethod, $path);

        return in_array($endpointId, array(293, 296, 326, 328, 329, 330, 331, 332, 338, 339, 343, 347, 348, 349, 356, 357, 375, 379, 382, 430, 432, 433, 438, 446, 447, 453, 454, 455, 456, 457, 458), true);
    }

    public static function usesSimulator($endpointId, $httpMethod = '', $path = '')
    {
        $endpointId = self::resolveCanonicalId($endpointId, $httpMethod, $path);

        return self::isGuidePage($endpointId)
            && !self::isDocumented($endpointId)
            && !self::isHtml($endpointId)
            && !self::isDownload($endpointId)
            && !self::isCsv($endpointId);
    }

    public static function isHtml($endpointId, $httpMethod = '', $path = '')
    {
        $endpointId = self::resolveCanonicalId($endpointId, $httpMethod, $path);

        return in_array($endpointId, array(321, 322, 323, 324, 325), true);
    }

    public static function htmlNotice()
    {
        return 'This route renders an HRMS payroll HTML partial. No JSON success contract is established.';
    }

    public static function isDownload($endpointId, $httpMethod = '', $path = '')
    {
        return self::resolveCanonicalId($endpointId, $httpMethod, $path) === 376;
    }

    public static function downloadNotice()
    {
        return 'This route downloads the attachment file. The success content type follows the stored file. Failures return HTML.';
    }

    public static function isCsv($endpointId, $httpMethod = '', $path = '')
    {
        return self::resolveCanonicalId($endpointId, $httpMethod, $path) === 439;
    }

    public static function csvPreview()
    {
        return "ID,Candidate Name,Email,Mobile,Job,Status,Submitted At,Reviewed At,Review Note\n"
            . "15,Aarav Mehta,aarav.mehta@example.com,9000000041,Senior Sales Executive,submitted,2026-09-28 10:15:00,,\n";
    }

    public static function isNotVerified($endpointId, $httpMethod = '', $path = '')
    {
        return in_array(
            self::resolveCanonicalId($endpointId, $httpMethod, $path),
            array(308, 309),
            true
        );
    }

    public static function responseStatus($endpointId, $httpMethod = '', $path = '')
    {
        return self::isNotVerified($endpointId, $httpMethod, $path) ? 500 : 200;
    }

    public static function isMultiple($endpointId, $httpMethod = '', $path = '')
    {
        return in_array(
            self::resolveCanonicalId($endpointId, $httpMethod, $path),
            array(313, 314, 315, 316, 317, 318, 319, 320, 351, 352, 435, 436, 437),
            true
        );
    }

    public static function requestJson($endpointId, $httpMethod = '', $path = '')
    {
        $body = self::requestBody(self::resolveCanonicalId($endpointId, $httpMethod, $path));
        if ($body === null) {
            return '';
        }

        if (is_array($body) && count($body) === 0) {
            return '{}';
        }

        $encoded = json_encode(
            $body,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );

        return $encoded !== false ? $encoded : '';
    }

    public static function exampleJson($endpointId, $httpMethod = '', $path = '')
    {
        $body = self::example(self::resolveCanonicalId($endpointId, $httpMethod, $path));
        if ($body === null) {
            return '';
        }

        $encoded = json_encode(
            $body,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );

        return $encoded !== false ? $encoded : '';
    }

    public static function example($endpointId, $httpMethod = '', $path = '')
    {
        $endpointId = self::resolveCanonicalId($endpointId, $httpMethod, $path);
        $samples = self::samples();
        if (!isset($samples[$endpointId])) {
            return null;
        }

        return $samples[$endpointId];
    }

    public static function documentedBody($endpointId, $httpMethod = '', $path = '')
    {
        $endpointId = self::resolveCanonicalId($endpointId, $httpMethod, $path);
        if (!self::isDocumented($endpointId)) {
            return null;
        }

        $bodies = self::documentedBodies();
        if (!isset($bodies[$endpointId])) {
            return null;
        }

        return $bodies[$endpointId];
    }

    private static function batchOneIds()
    {
        return array(291, 292, 293, 294, 295, 296, 297, 298, 299);
    }

    private static function batchTwoIds()
    {
        return array(300, 301, 302, 303, 304, 305, 306, 307, 308, 309);
    }

    private static function batchThreeIds()
    {
        return array(310, 311, 312, 313, 314, 315, 316, 317, 318, 319, 320);
    }

    private static function batchFourIds()
    {
        return array(321, 322, 323, 324, 325, 326, 327, 328, 329, 330, 331, 332);
    }

    private static function batchFiveIds()
    {
        return array(333, 334, 335, 336, 337, 338, 339, 340, 341, 342, 343);
    }

    private static function batchSixIds()
    {
        return array(344, 345, 346, 347, 348, 349, 350, 351, 352, 353, 354, 355);
    }

    private static function batchSevenIds()
    {
        return array(356, 357, 358, 359, 360, 361, 362, 363, 364);
    }

    private static function batchEightIds()
    {
        return array(365, 366, 367, 368, 369, 370, 371, 372, 373, 374, 375, 376);
    }

    private static function batchNineIds()
    {
        return array(377, 378, 379, 380, 381, 382, 383, 384, 385, 386);
    }

    private static function batchTenIds()
    {
        return array(387, 388, 389, 390, 391, 392, 393, 394, 395, 396, 397, 398, 399, 400, 401, 402, 403, 404, 405);
    }

    private static function batchElevenIds()
    {
        return array(406, 407, 408, 409, 410, 411, 412, 413, 414, 415, 416, 417, 418);
    }

    private static function batchTwelveIds()
    {
        return array(419, 420, 421, 422, 423, 424, 425, 426, 427, 428, 429, 430, 431, 432, 433);
    }

    private static function batchThirteenIds()
    {
        return array(434, 435, 436, 437, 438, 439, 440, 441, 442, 443, 444, 445, 446, 447, 448, 449);
    }

    private static function batchFourteenIds()
    {
        return array(450, 451, 452, 453, 454, 455, 456, 457, 458);
    }

    private static function requestBody($endpointId)
    {
        if ($endpointId === 293) {
            return array(
                'factor_user_id' => 2001,
                'employee_id' => 42,
            );
        }

        if ($endpointId === 307) {
            return array(
                'token' => 'example_face_sync_token',
                'employee_id' => 'EMP-2026-0042',
                'sync_mode' => 'manual',
                'update_employee_master' => 1,
            );
        }

        if ($endpointId === 309) {
            return array(
                'date' => '2026-09-30',
                'date_from' => '2026-09-30',
                'date_to' => '2026-09-30',
                'factor_user_id' => 2001,
                'sync_mode' => 'manual',
                'limit' => 2000,
            );
        }

        $organizationBody = self::organizationRequestBody($endpointId);
        if ($organizationBody !== null) {
            return $organizationBody;
        }

        $payrollBody = self::payrollRequestBody($endpointId);
        if ($payrollBody !== null) {
            return $payrollBody;
        }

        $requestBody = self::requestSettingsBody($endpointId);
        if ($requestBody !== null) {
            return $requestBody;
        }

        $rolesBody = self::rolesPerformanceBody($endpointId);
        if ($rolesBody !== null) {
            return $rolesBody;
        }

        $messageBody = self::messageRequestBody($endpointId);
        if ($messageBody !== null) {
            return $messageBody;
        }

        $announcementBody = self::announcementRequestBody($endpointId);
        if ($announcementBody !== null) {
            return $announcementBody;
        }

        $talentBody = self::talentRequestBody($endpointId);
        if ($talentBody !== null) {
            return $talentBody;
        }

        $recruitmentBody = self::recruitmentRequestBody($endpointId);
        if ($recruitmentBody !== null) {
            return $recruitmentBody;
        }

        $onboardingBody = self::onboardingRequestBody($endpointId);
        if ($onboardingBody !== null) {
            return $onboardingBody;
        }

        $exitBody = self::exitFormRequestBody($endpointId);
        if ($exitBody !== null) {
            return $exitBody;
        }

        $workHiveBody = self::workHiveRequestBody($endpointId);
        if ($workHiveBody !== null) {
            return $workHiveBody;
        }

        if ($endpointId === 296) {
            return array(
                'document_type_code' => 'pan',
                'document_number' => 'ABCDE1234F',
                'issue_country' => 'IN',
                'issue_state' => 'Maharashtra',
                'document_fields' => array(
                    'name_on_pan' => 'Ananya Rao',
                ),
            );
        }

        return null;
    }

    private static function documentedBodies()
    {
        return array(
            293 => array(
                'success' => true,
                'message' => 'eFactor user verified.',
                'data' => array(
                    'found' => true,
                    'usable' => true,
                    'duplicate' => false,
                    'duplicate_employee' => array(),
                    'user' => array(
                        'id' => 2001,
                        'first_name' => 'Ananya',
                        'last_name' => 'Rao',
                        'display_name' => 'Ananya Rao',
                        'email' => 'ananya.rao@example.com',
                        'phone' => '919812340042',
                        'status' => 'active',
                        'disable_login' => 0,
                        'deleted' => 0,
                    ),
                    'message' => 'eFactor user verified.',
                ),
            ),
            296 => array(
                'success' => true,
                'message' => 'Personal document saved.',
                'data' => array(
                    'success' => true,
                    'factor_user_id' => 2001,
                    'document_id' => 18,
                    'document_uuid' => '6f1c2a40-9b7e-4d11-8a55-2c0e7b91d4aa',
                    'files' => array(
                        array(
                            'success' => true,
                            'file_id' => 31,
                            'file_uuid' => 'b3e91c22-4a10-4f6d-9c77-1d8a0e55c612',
                            'file_path' => 'files/users/2001/hrms/personal_docs/6f1c2a40-9b7e-4d11-8a55-2c0e7b91d4aa/single_20260930_101500_b3e91c224a.pdf',
                            'file_label' => 'single',
                        ),
                    ),
                ),
            ),
            326 => array(
                'success' => true,
                'message' => 'Salary structure saved.',
                'data' => array('id' => 12),
            ),
            328 => array(
                'success' => true,
                'message' => 'Payroll submitted for approval.',
                'data' => array(
                    'run_id' => 17,
                    'action' => 'submit',
                ),
            ),
            329 => array(
                'success' => true,
                'message' => 'Payroll approved.',
                'data' => array(
                    'run_id' => 17,
                    'action' => 'approve',
                ),
            ),
            330 => array(
                'success' => true,
                'message' => 'Payroll locked.',
                'data' => array(
                    'run_id' => 17,
                    'action' => 'lock',
                ),
            ),
            331 => array(
                'success' => true,
                'message' => 'Payroll sent to Mock ERP.',
                'data' => array('export_id' => 8),
            ),
            332 => array(
                'success' => true,
                'message' => 'Failed ERP items retried.',
                'data' => array('export_id' => 8),
            ),
            338 => array(
                'success' => true,
                'message' => 'Payroll review locked.',
                'data' => array('run_id' => 17),
            ),
            339 => array(
                'success' => true,
                'message' => 'Payroll payable input sent to ERP.',
                'data' => array(
                    'run_id' => 17,
                    'export_id' => 8,
                ),
            ),
            343 => array(
                'success' => true,
                'message' => 'Demo payment completed inside HRMS.',
                'data' => array(
                    'run_id' => 17,
                    'mode' => 'success',
                ),
            ),
            347 => array(
                'success' => true,
                'message' => 'Request approved successfully.',
                'data' => array(
                    'id' => 27,
                    'status' => 'approved',
                ),
            ),
            348 => array(
                'success' => true,
                'message' => 'Request rejected successfully.',
                'data' => array(
                    'id' => 27,
                    'status' => 'rejected',
                ),
            ),
            349 => array(
                'success' => true,
                'message' => 'Request cancelled successfully.',
                'data' => array(
                    'id' => 27,
                    'status' => 'cancelled',
                ),
            ),
            356 => array(
                'success' => true,
                'message' => 'Performance rules loaded.',
                'data' => array(
                    'rules' => self::performanceRules(),
                    'defaults' => self::performanceRules(),
                    'tables_ready' => true,
                    'period_type_options' => self::periodTypeOptions(),
                ),
            ),
            357 => array(
                'success' => true,
                'message' => 'Performance rules saved.',
                'data' => array(
                    'rules' => self::performanceRules(),
                ),
            ),
            375 => array(
                'success' => true,
                'message' => 'Conversation marked as read.',
                'data' => array(
                    'counts' => array(
                        'total' => 1,
                        'unread' => 0,
                        'pending_invites' => 0,
                    ),
                ),
            ),
            379 => array(
                'success' => true,
                'message' => 'Counts loaded.',
                'data' => array(
                    'counts' => array(
                        'unread' => 1,
                        'total' => 1,
                    ),
                ),
            ),
            382 => array(
                'success' => true,
                'message' => 'Marked as read.',
                'data' => array(
                    'counts' => array(
                        'unread' => 0,
                        'total' => 1,
                    ),
                ),
            ),
            430 => array(
                'success' => true,
                'message' => 'Onboarding document requirement saved.',
                'data' => array('id' => 9),
            ),
            432 => array(
                'success' => true,
                'message' => 'Onboarding task requirement saved.',
                'data' => array('id' => 12),
            ),
            433 => array(
                'success' => true,
                'message' => 'Onboarding task requirement deleted.',
                'data' => array('deleted' => true),
            ),
            438 => array(
                'success' => true,
                'message' => 'Employee created from submitted form.',
                'data' => array(
                    'employee_id' => 59,
                    'erp_user_id' => 2041,
                    'factor_user_id' => 2041,
                    'submission_id' => 15,
                ),
            ),
            446 => array(
                'success' => true,
                'message' => 'Exit checklist requirement saved.',
                'data' => array('id' => 14),
            ),
            447 => array(
                'success' => true,
                'message' => 'Exit checklist requirement deleted.',
                'data' => array('deleted' => true),
            ),
            453 => array(
                'success' => true,
                'message' => 'Work Hive data synced and transition queue updated.',
                'data' => array(
                    'brand_id' => 4,
                    'period' => '2026-09',
                    'employees_fetched' => 1,
                    'snapshots_saved' => 1,
                    'queue_created' => 1,
                    'queue_updated' => 0,
                ),
            ),
            454 => array(
                'success' => true,
                'message' => 'Manual transition request created. Review and apply it from the queue.',
                'data' => array(
                    'queue_id' => 33,
                    'user_id' => 59,
                    'transition_type' => 'probation_confirm',
                    'source_type' => 'manual_hr',
                    'status' => 'pending',
                ),
            ),
            455 => array(
                'success' => true,
                'message' => 'Transition applied successfully.',
                'data' => array(
                    'queue_id' => 33,
                    'user_id' => 59,
                    'transition_type' => 'probation_confirm',
                    'status' => 'applied',
                ),
            ),
            456 => array(
                'success' => true,
                'message' => 'Transition applied successfully.',
                'data' => array(
                    'queue_id' => 33,
                    'user_id' => 59,
                    'transition_type' => 'probation_confirm',
                    'status' => 'applied',
                ),
            ),
            457 => array(
                'success' => true,
                'message' => 'Transition rejected.',
                'data' => array(
                    'queue_id' => 33,
                    'status' => 'rejected',
                ),
            ),
            458 => array(
                'success' => true,
                'message' => 'Transition rejected.',
                'data' => array(
                    'queue_id' => 33,
                    'status' => 'rejected',
                ),
            ),
        );
    }

    private static function organizationRequestBody($endpointId)
    {
        if (in_array($endpointId, array(314, 316, 318, 320), true)) {
            return array('status' => 'active');
        }

        if ($endpointId === 313) {
            return array(
                'rule_set_name' => 'Hyderabad Sales Rules',
                'rule_set_code' => 'HYD-SALES',
                'scope_type' => 'department',
                'branch_id' => 5,
                'department_id' => 8,
                'priority' => 50,
                'effective_from' => '2026-09-01',
                'effective_to' => '2026-12-31',
                'status' => 'active',
                'notes' => 'Department rules for Hyderabad Main Sales.',
            );
        }

        if ($endpointId === 315) {
            return array(
                'rule_set_id' => 21,
                'rule_type' => 'weekly_off_policy',
                'rule_code' => 'WEEKLY-OFF-SUN',
                'rule_name' => 'Sunday Off',
                'config' => array(
                    'weekly_offs' => array(
                        array(
                            'day' => 'sunday',
                            'week' => 'all',
                        ),
                    ),
                ),
                'status' => 'active',
                'notes' => 'Sunday is off for Hyderabad Main Sales.',
            );
        }

        if ($endpointId === 317) {
            return array(
                'event_name' => 'Founders Day',
                'event_code' => 'FOUNDERS-DAY',
                'event_type' => 'holiday',
                'event_date' => '2026-09-30',
                'branch_id' => 5,
                'department_id' => 8,
                'recurring_type' => 'yearly',
                'is_paid' => 1,
                'visibility' => 'company',
                'color_label' => 'gold',
                'status' => 'active',
                'notes' => 'Paid holiday for Hyderabad Main.',
            );
        }

        if ($endpointId === 319) {
            return array(
                'user_id' => 58,
                'profile_code' => 'SALES-EXEC',
                'profile_name' => 'Sales Executive Attendance',
                'profile_type' => 'regular',
                'calculation_mode' => 'standard_shift',
                'config' => array(
                    'late_penalty_applicable' => true,
                    'overtime_applicable' => false,
                    'minimum_span_minutes_for_half_day' => 270,
                    'minimum_span_minutes_for_present' => 480,
                ),
                'effective_from' => '2026-09-01',
                'status' => 'active',
                'notes' => 'Attendance profile for a Hyderabad Main sales executive.',
            );
        }

        return null;
    }

    private static function payrollRequestBody($endpointId)
    {
        if ($endpointId === 326) {
            return array(
                'user_id' => 58,
                'structure_name' => 'Sales Executive Salary',
                'monthly_gross' => 45000,
                'basic_amount' => 22500,
                'hra_amount' => 9000,
                'effective_from' => '2026-09-01',
                'payroll_payment_mode' => 'bank_transfer',
            );
        }

        if ($endpointId === 327) {
            return array('month' => '2026-09-01');
        }

        if (in_array($endpointId, array(328, 329, 330), true)) {
            return array('run_id' => 17);
        }

        if ($endpointId === 331) {
            return array(
                'run_id' => 17,
                'simulation_mode' => 'success',
            );
        }

        if ($endpointId === 332) {
            return array('export_id' => 8);
        }

        if ($endpointId === 333 || $endpointId === 334) {
            return array('run_id' => 17);
        }

        if (in_array($endpointId, array(338, 339, 340), true)) {
            return array();
        }

        if ($endpointId === 342) {
            return array(
                'callback_reference' => 'ERP-REQ-HRMS-PAY-202609-B1-R17',
                'status' => 'paid',
                'payment_status' => 'paid',
                'finance_request_id' => 44,
                'bank_reference_no' => 'MOCK-BANK-20260930',
                'paid_at' => '2026-09-30 18:00:00',
                'message' => 'Payroll payment confirmed.',
            );
        }

        if ($endpointId === 343) {
            return array(
                'run_id' => 17,
                'demo_mode' => 'success',
            );
        }

        return null;
    }

    private static function payrollSamples()
    {
        $reviewFilters = array(
            'run_id' => 17,
            'payroll_month' => '2026-09-01',
            'run_status' => 'locked',
            'branch_id' => 5,
            'department_id' => 8,
            'payment_status' => 'pending',
            'erp_status' => 'not_sent',
            'search' => 'Rohan',
        );

        return array(
            327 => array(
                'success' => true,
                'message' => 'Payroll draft generated.',
                'data' => array(
                    'run_id' => 17,
                    'page' => array(
                        'selectedMonth' => '2026-09-01',
                        'selectedMonthLabel' => 'Sep 2026',
                        'run' => array(
                            'id' => 17,
                            'payroll_month' => '2026-09-01',
                            'status' => 'calculated',
                        ),
                        'items' => array(),
                        'exports' => array(),
                        'finance_export' => array(),
                        'finance_enabled' => false,
                    ),
                ),
            ),
            333 => array(
                'success' => true,
                'message' => '1 payslips generated.',
                'data' => array('count' => 1),
            ),
            334 => array(
                'success' => true,
                'message' => '1 payslips released.',
                'data' => array('count' => 1),
            ),
            335 => array(
                'success' => true,
                'message' => 'Payroll run loaded.',
                'data' => array(
                    'run' => array(
                        'id' => 17,
                        'payroll_month' => '2026-09-01',
                        'status' => 'locked',
                    ),
                    'items' => array(),
                    'payslips' => array(),
                    'exports' => array(),
                    'finance_export' => array(),
                ),
            ),
            336 => array(
                'success' => true,
                'message' => 'Payslip loaded.',
                'data' => array(
                    'payslip' => array(
                        'id' => 61,
                        'payroll_run_id' => 17,
                        'user_id' => 58,
                        'employee_code' => 'EMP-2026-0058',
                        'display_name_snapshot' => 'Rohan Mehta',
                        'payslip_number' => 'PS-202609-00058',
                        'payslip_month' => '2026-09-01',
                        'status' => 'generated',
                        'net_payable' => 45000,
                    ),
                    'run' => array(
                        'id' => 17,
                        'payroll_month' => '2026-09-01',
                    ),
                    'item' => array(),
                    'components' => array(),
                    'html_snapshot' => '',
                ),
            ),
            337 => array(
                'success' => true,
                'message' => 'Payroll review data loaded.',
                'data' => array(
                    'filters' => $reviewFilters,
                    'runs' => array(),
                    'active_run' => array(
                        'id' => 17,
                        'payroll_month' => '2026-09-01',
                        'status' => 'locked',
                    ),
                    'items' => array(),
                    'finance_export' => array(),
                    'finance_enabled' => false,
                ),
            ),
            340 => array(
                'success' => true,
                'message' => 'Payroll sent to Finance for payment processing.',
                'data' => array(
                    'run_id' => 17,
                    'request_no' => 'ERP-REQ-HRMS-PAY-202609-B1-R17',
                    'finance_request_id' => 44,
                    'finance_status' => 'received',
                    'duplicate' => false,
                    'export' => array(),
                    'response' => array(),
                ),
            ),
            341 => array(
                'success' => true,
                'message' => 'Finance payroll status refreshed.',
                'data' => array(
                    'run_id' => 17,
                    'finance_status' => 'paid',
                    'payment_status' => 'paid',
                    'export' => array(),
                    'remote' => array(
                        'callback_reference' => 'ERP-REQ-HRMS-PAY-202609-B1-R17',
                        'status' => 'paid',
                        'payment_status' => 'paid',
                    ),
                ),
            ),
            342 => array(
                'success' => true,
                'message' => 'Finance callback applied.',
                'data' => array(
                    'run_id' => 17,
                    'finance_status' => 'paid',
                    'payment_status' => 'paid',
                    'export' => array(),
                    'remote' => array(
                        'callback_reference' => 'ERP-REQ-HRMS-PAY-202609-B1-R17',
                        'status' => 'paid',
                        'payment_status' => 'paid',
                        'bank_reference_no' => 'MOCK-BANK-20260930',
                    ),
                ),
            ),
        );
    }

    private static function samples()
    {
        return self::employeeSamples() + self::attendanceSamples() + self::organizationSamples() + self::payrollSamples() + self::requestSettingsSamples() + self::rolesPerformanceSamples() + self::messageSamples() + self::announcementProfileSamples() + self::talentSamples() + self::recruitmentSamples() + self::onboardingSamples() + self::exitFormSamples() + self::workHiveSamples();
    }

    private static function employeeSamples()
    {
        return array(
            291 => self::employeeListResponse(),
            292 => self::employeeListResponse(),
            294 => array(
                'success' => true,
                'message' => 'Document types loaded.',
                'data' => array(
                    'document_types' => array(
                        array(
                            'id' => 2,
                            'document_type_code' => 'pan',
                            'document_type_name' => 'PAN Card',
                            'document_category' => 'identity',
                            'description' => 'Permanent account number card',
                            'requires_number' => 1,
                            'requires_issue_date' => 0,
                            'requires_expiry_date' => 0,
                            'requires_front_file' => 1,
                            'requires_back_file' => 0,
                            'requires_single_file' => 1,
                            'is_system' => 1,
                            'status' => 'active',
                            'sort_order' => 20,
                        ),
                    ),
                ),
            ),
            295 => array(
                'success' => true,
                'message' => 'Personal documents loaded.',
                'data' => array(
                    'factor_user_id' => 2001,
                    'documents' => array(
                        array(
                            'id' => 18,
                            'document_uuid' => '6f1c2a40-9b7e-4d11-8a55-2c0e7b91d4aa',
                            'user_id' => 2001,
                            'document_type_id' => 2,
                            'document_type_code' => 'pan',
                            'document_type_name' => 'PAN Card',
                            'document_category' => 'identity',
                            'document_number_last4' => '234F',
                            'issue_date' => null,
                            'expiry_date' => null,
                            'issue_country' => 'IN',
                            'issue_state' => 'Maharashtra',
                            'verification_status' => 'pending',
                            'verified_at' => null,
                            'rejection_reason' => null,
                            'source_module' => 'hrms',
                            'source_reference_type' => 'manual_employee_form',
                            'source_reference_id' => '42',
                            'is_primary' => 1,
                            'status' => 'active',
                            'created_at' => '2026-09-30 10:15:00',
                            'updated_at' => '2026-09-30 10:15:00',
                            'text_details' => array(
                                'name_on_pan' => 'Ananya Rao',
                                'pan_number' => 'ABCDE1234F',
                            ),
                            'files' => array(
                                array(
                                    'id' => 31,
                                    'document_id' => 18,
                                    'file_uuid' => 'b3e91c22-4a10-4f6d-9c77-1d8a0e55c612',
                                    'file_label' => 'single',
                                    'original_name' => 'pan-ananya-rao.pdf',
                                    'stored_name' => 'single_20260930_101500_b3e91c224a.pdf',
                                    'file_path' => 'files/users/2001/hrms/personal_docs/6f1c2a40-9b7e-4d11-8a55-2c0e7b91d4aa/single_20260930_101500_b3e91c224a.pdf',
                                    'file_url' => 'files/users/2001/hrms/personal_docs/6f1c2a40-9b7e-4d11-8a55-2c0e7b91d4aa/single_20260930_101500_b3e91c224a.pdf',
                                    'mime_type' => 'application/pdf',
                                    'extension' => 'pdf',
                                    'size_bytes' => 184320,
                                    'file_hash' => '9c1e4b7a0d2f48e6a1b3c5d7e9f0123456789abcdeffedcba9876543210abcd',
                                    'storage_driver' => 'local',
                                    'version_no' => 1,
                                    'is_current' => 1,
                                    'uploaded_by_user_id' => 42,
                                    'uploaded_at' => '2026-09-30 10:15:00',
                                    'status' => 'active',
                                ),
                            ),
                        ),
                    ),
                ),
            ),
            297 => array(
                'success' => true,
                'message' => 'Departments loaded.',
                'data' => array(
                    'departments' => array(self::departmentCard()),
                    'totalDepartments' => 1,
                    'totalEmployees' => 1,
                    'activeShifts' => 0,
                    'avgHeadcount' => 1,
                    'departmentMeta' => array(
                        'source' => 'database',
                        'brand_id' => 1,
                    ),
                    'branchesRaw' => array(self::branchRow()),
                    'managerUsersRaw' => array(
                        array(
                            'id' => 15,
                            'display_name' => 'Meera Iyer',
                            'employee_code' => 'EMP-2026-0015',
                            'work_email' => 'meera.iyer@example.com',
                            'user_type' => 'manager',
                        ),
                    ),
                    'departmentCreateUrl' => '/hrms/admin/departments/store',
                    'departmentUpdateUrl' => '/hrms/admin/departments/update/{id}',
                    'departmentDeleteUrl' => '/hrms/admin/departments/delete/{id}',
                ),
            ),
            298 => array(
                'success' => true,
                'message' => 'Designations loaded.',
                'data' => array(
                    'designations' => array(self::designationCard()),
                    'totalDesignations' => 1,
                    'designationMeta' => array(
                        'source' => 'database',
                        'brand_id' => 1,
                    ),
                    'departmentsRaw' => array(self::departmentRaw()),
                    'designationsRaw' => array(self::designationRaw()),
                    'designationCreateUrl' => '/hrms/admin/designations/store',
                    'designationUpdateUrl' => '/hrms/admin/designations/update/{id}',
                    'designationDeleteUrl' => '/hrms/admin/designations/delete/{id}',
                ),
            ),
            299 => array(
                'success' => true,
                'message' => 'Branches loaded.',
                'data' => array(
                    'branches' => array(self::branchRow()),
                    'totalBranches' => 1,
                ),
            ),
        );
    }

    private static function attendanceSamples()
    {
        $faceSync = array(
            'success' => true,
            'message' => 'Face attendance sync completed. Imported 1, updated 0, skipped 0, unmatched 0, failed 0.',
            'data' => array(
                'source_code' => 'face_recognition_api',
                'sync_mode' => 'manual',
                'brand_id' => 1,
                'companies' => array(
                    array(
                        'external_company_id' => 'COMP-1001',
                        'status' => 'completed',
                        'rows_received' => 1,
                        'imported_count' => 1,
                        'updated_count' => 0,
                        'skipped_count' => 0,
                        'unmatched_count' => 0,
                        'failed_count' => 0,
                        'errors' => array(),
                    ),
                ),
                'imported_count' => 1,
                'updated_count' => 0,
                'skipped_count' => 0,
                'unmatched_count' => 0,
                'failed_count' => 0,
                'rows_received' => 1,
                'message' => 'Face attendance sync completed. Imported 1, updated 0, skipped 0, unmatched 0, failed 0.',
            ),
        );
        $deviceSync = array(
            'success' => false,
            'message' => 'Attendance device DB sync failed.',
            'data' => array(),
        );

        return array(
            300 => array(
                'success' => true,
                'message' => 'Attendance filters loaded.',
                'data' => array(
                    'branches' => array(array(
                        'id' => 3,
                        'branch_name' => 'Mumbai HQ',
                        'branch_code' => 'MUM-HQ',
                    )),
                    'departments' => array(array(
                        'id' => 7,
                        'branch_id' => 3,
                        'department_name' => 'Engineering',
                        'department_code' => 'ENG',
                    )),
                    'designations' => array(array(
                        'id' => 12,
                        'department_id' => 7,
                        'branch_id' => 3,
                        'designation_name' => 'Software Engineer',
                        'designation_code' => 'SWE',
                        'pay_grade' => 'L2',
                        'level_name' => 'Individual Contributor',
                    )),
                    'shifts' => array(array(
                        'id' => 4,
                        'branch_id' => 3,
                        'shift_name' => 'General Shift',
                        'shift_code' => 'GEN',
                        'start_time' => '09:00:00',
                        'end_time' => '18:00:00',
                        'grace_minutes' => 10,
                        'is_overnight' => 0,
                    )),
                    'locations' => array(array(
                        'id' => 8,
                        'branch_id' => 3,
                        'location_name' => 'Mumbai HQ Floor 2',
                        'location_code' => 'MUM-F2',
                    )),
                ),
            ),
            301 => array(
                'success' => true,
                'message' => 'Daily attendance loaded.',
                'data' => array(
                    'date' => '2026-09-30',
                    'stats' => array(
                        'total_employees' => 1,
                        'present_count' => 1,
                        'late_count' => 0,
                        'absent_count' => 0,
                        'leave_count' => 0,
                        'on_leave_count' => 0,
                        'week_off_count' => 0,
                        'holiday_count' => 0,
                        'half_day_count' => 0,
                        'missed_punch_count' => 0,
                        'work_from_home_count' => 0,
                        'pending_count' => 0,
                        'present_percent' => 100,
                        'late_percent' => 0,
                        'absent_percent' => 0,
                        'leave_percent' => 0,
                        'week_off_percent' => 0,
                        'pending_percent' => 0,
                    ),
                    'rows' => array(self::dailyRow()),
                    'total' => 1,
                    'total_employees' => 1,
                    'filtered_employee_count' => 1,
                    'filters' => array(
                        'date' => '2026-09-30',
                        'attendance_date' => '2026-09-30',
                        'branch_id' => 3,
                        'department_id' => 7,
                        'designation_id' => 12,
                        'shift_id' => 4,
                        'limit' => 100,
                        'offset' => 0,
                    ),
                ),
            ),
            302 => array(
                'success' => true,
                'message' => 'Monthly attendance loaded.',
                'data' => array(
                    'month' => '2026-09-01',
                    'month_end' => '2026-09-30',
                    'overview' => array(
                        'total_staff' => 1,
                        'present_days' => 20,
                        'late_days' => 1,
                        'absent_days' => 0,
                        'leave_days' => 1,
                        'week_off_days' => 4,
                        'holiday_days' => 0,
                        'half_days' => 0,
                        'total_work_minutes' => 9600,
                        'total_late_minutes' => 15,
                        'total_overtime_minutes' => 0,
                        'attendance_percentage' => 95.24,
                    ),
                    'heatmap' => array(
                        array(
                            'date' => '2026-09-30',
                            'day' => 30,
                            'percentage' => 100,
                            'total' => 1,
                            'attended' => 1,
                            'absent' => 0,
                            'leave' => 0,
                            'week_off' => 0,
                            'weekday' => 'Wed',
                            'tone' => 'excellent',
                        ),
                    ),
                    'rows' => array(array(
                        'user_id' => 42,
                        'employee_code' => 'EMP-2026-0042',
                        'display_name' => 'Ananya Rao',
                        'branch_id' => 3,
                        'branch_name' => 'Mumbai HQ',
                        'department_id' => 7,
                        'department_name' => 'Engineering',
                        'designation_id' => 12,
                        'designation_name' => 'Software Engineer',
                        'attendance_month' => '2026-09-01',
                        'calendar_days' => 30,
                        'working_days' => 22,
                        'present_days' => 20,
                        'late_days' => 1,
                        'absent_days' => 0,
                        'leave_days' => 1,
                        'week_off_days' => 4,
                        'holiday_days' => 0,
                        'half_days' => 0,
                        'payable_days' => 21,
                        'total_work_minutes' => 9600,
                        'total_late_minutes' => 15,
                        'total_overtime_minutes' => 0,
                        'attendance_percentage' => 95.45,
                        'status' => 'not_calculated',
                    )),
                    'filters' => array(
                        'month' => '2026-09-01',
                        'attendance_month' => '2026-09-01',
                        'branch_id' => 3,
                        'department_id' => 7,
                        'designation_id' => 12,
                        'limit' => 100,
                        'offset' => 0,
                    ),
                ),
            ),
            303 => array(
                'success' => true,
                'message' => 'Manual attendance data loaded.',
                'data' => array(
                    'date' => '2026-09-30',
                    'employees' => array(array(
                        'user_id' => 42,
                        'employee_code' => 'EMP-2026-0042',
                        'display_name' => 'Ananya Rao',
                        'branch_id' => 3,
                        'branch_name' => 'Mumbai HQ',
                        'department_id' => 7,
                        'department_name' => 'Engineering',
                        'designation_id' => 12,
                        'designation_name' => 'Software Engineer',
                        'shift_id' => 4,
                        'shift_name' => 'General Shift',
                        'current_status' => 'present',
                        'check_in_at' => '2026-09-30 09:05:00',
                        'check_out_at' => '2026-09-30 18:02:00',
                        'daily_attendance_id' => 880,
                    )),
                    'recent_entries' => array(),
                    'filters' => array(
                        'date' => '2026-09-30',
                        'attendance_date' => '2026-09-30',
                        'branch_id' => 3,
                        'limit' => 100,
                        'offset' => 0,
                        'recent_limit' => 10,
                    ),
                ),
            ),
            304 => array(
                'success' => true,
                'message' => 'Attendance corrections loaded.',
                'data' => array(
                    'rows' => array(array(
                        'employee_code' => 'EMP-2026-0042',
                        'display_name' => 'Ananya Rao',
                        'branch_id' => 3,
                        'department_id' => 7,
                        'designation_id' => 12,
                        'attendance_date' => '2026-09-30',
                        'status' => 'pending',
                        'reason' => 'Missed checkout at Mumbai HQ',
                    )),
                    'total' => 1,
                    'stats' => array(
                        'total' => 1,
                        'pending' => 1,
                        'approved' => 0,
                        'rejected' => 0,
                        'cancelled' => 0,
                    ),
                    'filters' => array(
                        'limit' => 50,
                        'offset' => 0,
                        'status' => 'pending',
                        'branch_id' => 3,
                        'date_from' => '2026-09-01',
                        'date_to' => '2026-09-30',
                    ),
                ),
            ),
            305 => array(
                'success' => true,
                'message' => 'Face attendance import logs loaded.',
                'data' => array(
                    'rows' => array(array(
                        'id' => 61,
                        'brand_id' => 1,
                        'employee_code' => 'EMP-2026-0042',
                        'external_employee_id' => 'EMP-2026-0042',
                        'external_employee_name' => 'Ananya Rao',
                        'attendance_date' => '2026-09-30',
                        'check_in_time' => '2026-09-30 09:05:00',
                        'import_status' => 'processed',
                    )),
                    'stats' => array(
                        'total' => 1,
                        'processed' => 1,
                        'unmatched' => 0,
                        'failed' => 0,
                        'skipped' => 0,
                    ),
                    'filters' => array(
                        'brand_id' => 1,
                        'status' => 'processed',
                        'date' => '2026-09-30',
                        'search' => 'Ananya',
                        'limit' => 50,
                    ),
                ),
            ),
            306 => $faceSync,
            307 => $faceSync,
            308 => $deviceSync,
            309 => $deviceSync,
        );
    }

    private static function dailyRow()
    {
        return array(
            'user_id' => 42,
            'employee_code' => 'EMP-2026-0042',
            'display_name' => 'Ananya Rao',
            'mobile' => '919812340042',
            'work_email' => 'ananya.rao@example.com',
            'user_branch_id' => 3,
            'branch_name' => 'Mumbai HQ',
            'department_id' => 7,
            'department_name' => 'Engineering',
            'designation_id' => 12,
            'designation_name' => 'Software Engineer',
            'daily_attendance_id' => 880,
            'shift_id' => 4,
            'shift_name' => 'General Shift',
            'shift_code' => 'GEN',
            'attendance_location_id' => 8,
            'location_name' => 'Mumbai HQ Floor 2',
            'attendance_date' => '2026-09-30',
            'scheduled_start_time' => '09:00:00',
            'scheduled_end_time' => '18:00:00',
            'check_in_at' => '2026-09-30 09:05:00',
            'check_out_at' => '2026-09-30 18:02:00',
            'check_in_display' => '09:05 AM',
            'check_out_display' => '06:02 PM',
            'work_minutes' => 537,
            'late_minutes' => 0,
            'early_leave_minutes' => 0,
            'overtime_minutes' => 0,
            'status' => 'present',
            'approval_status' => 'approved',
            'source' => 'device',
            'is_manual' => 0,
            'manual_reason' => null,
            'notes' => null,
        );
    }

    private static function organizationSamples()
    {
        $saved = function ($message, $id) {
            return array(
                'success' => true,
                'message' => $message,
                'data' => array('id' => $id),
            );
        };
        $statusSaved = function ($message) {
            return array(
                'success' => true,
                'message' => $message,
                'data' => array(),
            );
        };

        return array(
            310 => self::organizationPage('Company rules loaded.', 'company_policy', 'COMPANY-POLICY', 'Hyderabad Company Policy', 'Company policy for Hyderabad Main.', array(
                'default_check_in' => '09:30:00',
                'default_check_out' => '18:30:00',
                'grace_minutes' => 10,
                'default_break_minutes' => 60,
                'full_day_minimum_minutes' => 480,
                'half_day_minimum_minutes' => 270,
                'auto_mark_absent' => true,
            )),
            311 => self::organizationPage('Attendance rules loaded.', 'attendance_policy', 'SALES-ATTENDANCE', 'Sales Attendance Policy', 'Attendance policy for Hyderabad Main Sales.', array(
                'grace_minutes' => 10,
                'minimum_full_day_minutes' => 480,
                'minimum_half_day_minutes' => 270,
                'auto_mark_absent' => true,
            )),
            312 => self::organizationPage('Calendar and off-day rules loaded.', 'weekly_off_policy', 'WEEKLY-OFF-SUN', 'Sunday Off', 'Sunday is off for Hyderabad Main Sales.', array(
                'weekly_offs' => array(
                    array('day' => 'sunday', 'week' => 'all'),
                ),
            )),
            313 => $saved('Rule set saved successfully.', 21),
            314 => $statusSaved('Rule set status updated.'),
            315 => $saved('Rule saved successfully.', 44),
            316 => $statusSaved('Rule status updated.'),
            317 => $saved('Calendar event saved successfully.', 18),
            318 => $statusSaved('Calendar event status updated.'),
            319 => $saved('Employee attendance profile saved successfully.', 9),
            320 => $statusSaved('Profile status updated.'),
        );
    }

    private static function organizationPage($message, $ruleType, $ruleCode, $ruleName, $notes, array $config)
    {
        return array(
            'success' => true,
            'message' => $message,
            'data' => array(
                'rule_sets' => array(array(
                    'id' => 21,
                    'branch_id' => 5,
                    'department_id' => 8,
                    'designation_id' => null,
                    'user_id' => null,
                    'rule_set_code' => 'HYD-SALES',
                    'rule_set_name' => 'Hyderabad Sales Rules',
                    'scope_type' => 'department',
                    'priority' => 50,
                    'effective_from' => '2026-09-01',
                    'effective_to' => '2026-12-31',
                    'status' => 'active',
                    'notes' => 'Department rules for Hyderabad Main Sales.',
                    'branch_name' => 'Hyderabad Main',
                    'department_name' => 'Sales',
                    'designation_name' => null,
                    'employee_name' => null,
                )),
                'rules' => array(self::organizationRule($ruleType, $ruleCode, $ruleName, $notes, $config)),
                'rules_by_type' => array(
                    $ruleType => array(self::organizationRule($ruleType, $ruleCode, $ruleName, $notes, $config)),
                ),
                'calendar_events' => array(array(
                    'id' => 18,
                    'branch_id' => 5,
                    'department_id' => 8,
                    'event_code' => 'FOUNDERS-DAY',
                    'event_name' => 'Founders Day',
                    'event_type' => 'holiday',
                    'event_date' => '2026-09-30',
                    'recurring_type' => 'yearly',
                    'is_paid' => 1,
                    'visibility' => 'company',
                    'color_label' => 'gold',
                    'notes' => 'Paid holiday for Hyderabad Main.',
                    'status' => 'active',
                    'branch_name' => 'Hyderabad Main',
                    'department_name' => 'Sales',
                )),
                'profiles' => array(array(
                    'id' => 9,
                    'user_id' => 58,
                    'profile_code' => 'SALES-EXEC',
                    'profile_name' => 'Sales Executive Attendance',
                    'profile_type' => 'regular',
                    'calculation_mode' => 'standard_shift',
                    'config' => array(
                        'late_penalty_applicable' => true,
                        'overtime_applicable' => false,
                        'minimum_span_minutes_for_half_day' => 270,
                        'minimum_span_minutes_for_present' => 480,
                    ),
                    'effective_from' => '2026-09-01',
                    'effective_to' => null,
                    'status' => 'active',
                    'notes' => 'Attendance profile for a Hyderabad Main sales executive.',
                    'employee_code' => 'EMP-2026-0058',
                    'display_name' => 'Rohan Mehta',
                    'branch_id' => 5,
                    'department_id' => 8,
                    'designation_id' => 16,
                )),
                'audit_logs' => array(array(
                    'id' => 3,
                    'brand_id' => 1,
                    'rule_set_id' => 21,
                    'rule_id' => null,
                    'calendar_event_id' => null,
                    'employee_profile_id' => null,
                    'action_type' => 'create',
                    'old_data_json' => null,
                    'new_data_json' => '{"rule_set_id":21}',
                    'reason' => null,
                    'changed_by_user_id' => 12,
                    'changed_at' => '2026-09-30 10:15:00',
                    'changed_by_name' => 'Priya Nair',
                )),
                'lookups' => array(
                    'branches' => array(array(
                        'id' => 5,
                        'branch_name' => 'Hyderabad Main',
                        'branch_code' => 'HYD-MAIN',
                        'status' => 'active',
                    )),
                    'departments' => array(array(
                        'id' => 8,
                        'branch_id' => 5,
                        'department_name' => 'Sales',
                        'department_code' => 'SALES',
                        'status' => 'active',
                    )),
                    'designations' => array(array(
                        'id' => 16,
                        'department_id' => 8,
                        'designation_name' => 'Sales Executive',
                        'designation_code' => 'SE',
                        'status' => 'active',
                    )),
                    'employees' => array(array(
                        'id' => 58,
                        'employee_code' => 'EMP-2026-0058',
                        'display_name' => 'Rohan Mehta',
                        'branch_id' => 5,
                        'department_id' => 8,
                        'designation_id' => 16,
                        'status' => 'active',
                    )),
                ),
                'stats' => array(
                    'rule_sets_total' => 1,
                    'rule_sets_active' => 1,
                    'rules_total' => 1,
                    'rules_active' => 1,
                    'events_total' => 1,
                    'events_active' => 1,
                    'profiles_total' => 1,
                    'profiles_active' => 1,
                ),
            ),
        );
    }

    private static function organizationRule($ruleType, $ruleCode, $ruleName, $notes, array $config)
    {
        return array(
            'id' => 44,
            'rule_set_id' => 21,
            'rule_type' => $ruleType,
            'rule_code' => $ruleCode,
            'rule_name' => $ruleName,
            'config_json' => json_encode($config),
            'config' => $config,
            'status' => 'active',
            'notes' => $notes,
            'rule_set_name' => 'Hyderabad Sales Rules',
            'rule_set_code' => 'HYD-SALES',
            'scope_type' => 'department',
            'priority' => 50,
            'effective_from' => '2026-09-01',
            'effective_to' => '2026-12-31',
        );
    }

    private static function employeeListResponse()
    {
        return array(
            'success' => true,
            'message' => 'Employee list loaded.',
            'data' => array(
                'todayLabel' => 'Sep 30, 2026',
                'branches' => array('All Branches', 'Mumbai HQ'),
                'departments' => array('All Departments', 'Engineering'),
                'designations' => array('All Designations', 'Software Engineer'),
                'roles' => array('All Roles', 'Employee'),
                'branchesRaw' => array(self::branchRow()),
                'departmentsRaw' => array(self::departmentRaw()),
                'designationsRaw' => array(self::designationRaw()),
                'rolesRaw' => array(
                    array(
                        'id' => 4,
                        'role_key' => 'employee',
                        'role_name' => 'Employee',
                    ),
                ),
                'employmentStatuses' => array(
                    'All Employment Statuses',
                    'Active',
                    'Inactive',
                    'Blocked',
                    'Resigned',
                ),
                'attendanceStatuses' => array(
                    'All Today Statuses',
                    'Present',
                    'Late',
                    'Absent',
                    'On Leave',
                ),
                'employees' => array(self::employeeCard()),
                'totalEmployees' => 1,
                'summary' => array(
                    'active' => 1,
                    'probation' => 0,
                    'inactive' => 0,
                    'missing_device' => 1,
                    'login_enabled' => 1,
                    'pending_docs' => 0,
                ),
                'employeeCreateUrl' => '/hrms/admin/employees/store',
                'employeeUpdateUrl' => '/hrms/admin/employees/update/{id}',
                'employeeDeactivateUrl' => '/hrms/admin/employees/deactivate/{id}',
                'employeeDeleteUrl' => '/hrms/admin/employees/delete/{id}',
            ),
        );
    }

    private static function employeeCard()
    {
        return array(
            'id' => 'EMP-2026-0042',
            'db_id' => 42,
            'employee_id' => 42,
            'branch_id' => 3,
            'department_id' => 7,
            'designation_id' => 12,
            'name' => 'Ananya Rao',
            'first_name' => 'Ananya',
            'last_name' => 'Rao',
            'employee_code' => 'EMP-2026-0042',
            'erp_user_id' => 2001,
            'factor_user_id' => 2001,
            'factor_verified_at' => '2026-04-01 09:30:00',
            'external_email' => 'ananya.rao@example.com',
            'erp_display_name' => 'Ananya Rao',
            'erp_email' => 'ananya.rao@example.com',
            'department' => 'Engineering',
            'designation' => 'Software Engineer',
            'shift' => 'General Shift',
            'shift_time' => '09:00 AM – 06:00 PM',
            'today_status' => 'Present',
            'employment_status' => 'Active',
            'raw_status' => 'active',
            'profile_completion' => 83,
            'documents_completed' => 0,
            'documents_total' => 6,
            'phone' => '919812340042',
            'mobile' => '919812340042',
            'joining' => '01 Apr 2024',
            'joining_date' => '2024-04-01',
            'branch' => 'Mumbai HQ',
            'avatar' => 'AR',
            'profile_photo_path' => '',
            'profile_photo_url' => '',
            'roles' => 'Employee',
            'can_login' => 1,
            'work_email' => 'ananya.rao@example.com',
            'personal_email' => 'ananya.rao.personal@example.com',
            'employment_type' => 'full_time',
        );
    }

    private static function branchRow()
    {
        return array(
            'id' => 3,
            'branch_name' => 'Mumbai HQ',
            'branch_code' => 'MUM-HQ',
            'common_source' => 'hrms',
        );
    }

    private static function departmentRaw()
    {
        return array(
            'id' => 7,
            'branch_id' => 3,
            'department_name' => 'Engineering',
            'department_code' => 'ENG',
            'common_source' => 'hrms',
        );
    }

    private static function designationRaw()
    {
        return array(
            'id' => 12,
            'department_id' => 7,
            'designation_name' => 'Software Engineer',
            'designation_code' => 'SWE',
            'pay_grade' => 'L2',
            'level_name' => 'Individual Contributor',
        );
    }

    private static function departmentCard()
    {
        return array(
            'id' => 7,
            'name' => 'Engineering',
            'manager' => 'Meera Iyer',
            'manager_role' => 'Manager',
            'avatar' => 'MI',
            'headcount' => 1,
            'active_shifts' => 0,
            'status' => 'Active',
            'title' => 'Engineering',
            'code' => 'ENG',
            'branch' => 'Mumbai HQ',
            'branch_name' => 'Mumbai HQ',
            'branch_id' => 3,
            'activeShifts' => 0,
            'description' => 'Product engineering',
            'department_name' => 'Engineering',
            'department_code' => 'ENG',
            'manager_user_id' => 15,
            'common_source' => 'hrms',
        );
    }

    private static function designationCard()
    {
        return array(
            'id' => 12,
            'title' => 'Software Engineer',
            'department' => 'Engineering',
            'grade' => 'L2',
            'reports_to' => 'Top Level',
            'employees' => 1,
            'name' => 'Software Engineer',
            'code' => 'SWE',
            'pay_grade' => 'L2',
            'payGrade' => 'L2',
            'level' => 'Individual Contributor',
            'level_name' => 'Individual Contributor',
            'reportsTo' => 'Top Level',
            'headcount' => 1,
            'status' => 'Active',
            'description' => 'Builds HRMS product features',
            'designation_name' => 'Software Engineer',
            'designation_code' => 'SWE',
            'department_id' => 7,
            'common_source' => 'hrms',
        );
    }

    private static function requestSettingsBody($endpointId)
    {
        if ($endpointId === 346) {
            return array(
                'request_type' => 'leave',
                'title' => 'Leave request',
                'description' => 'Annual leave for Hyderabad Sales.',
                'from_date' => '2026-09-30',
                'to_date' => '2026-10-02',
                'leave_type' => 'annual',
            );
        }

        if ($endpointId === 347) {
            return array('admin_note' => 'Approved for Rohan Mehta.');
        }

        if ($endpointId === 348) {
            return array('admin_note' => 'Dates overlap an existing leave.');
        }

        if ($endpointId === 349) {
            return array('note' => 'Withdrawn by the requester.');
        }

        if ($endpointId === 351) {
            return array(
                'name' => 'Hyderabad Main',
                'legal_name' => 'Hyderabad Main Private Limited',
                'email' => 'hyderabad@example.com',
                'phone' => '914012340005',
                'website' => 'https://example.com',
                'industry' => 'Software',
                'size' => '51-200',
                'address' => 'Hyderabad, Telangana',
            );
        }

        if ($endpointId === 352) {
            return array(
                'first_name' => 'Priya',
                'last_name' => 'Nair',
                'display_name' => 'Priya Nair',
                'work_email' => 'priya.nair@example.com',
                'mobile' => '919812340015',
            );
        }

        if ($endpointId === 353) {
            return array(
                'theme' => 'light',
                'language_code' => 'en-IN',
                'timezone' => 'Asia/Kolkata',
                'date_format' => 'YYYY-MM-DD',
                'notifications' => 1,
                'email_notifications' => 1,
                'system_notifications' => 1,
                'weekly_reports' => 0,
                'sound_alerts' => 0,
                'sound_theme' => 'default',
            );
        }

        if (in_array($endpointId, array(354, 355), true)) {
            return array();
        }

        return null;
    }

    private static function requestSettingsSamples()
    {
        $settings = array(
            'company' => array(
                'name' => 'Hyderabad Main',
                'legal_name' => 'Hyderabad Main Private Limited',
                'email' => 'hyderabad@example.com',
                'phone' => '914012340005',
                'website' => 'https://example.com',
                'industry' => 'Software',
                'size' => '51-200',
                'address' => 'Hyderabad, Telangana',
            ),
            'admin' => array(
                'first_name' => 'Priya',
                'last_name' => 'Nair',
                'display_name' => 'Priya Nair',
                'work_email' => 'priya.nair@example.com',
                'mobile' => '919812340015',
            ),
            'settings' => array(
                'theme_mode' => 'light',
                'language_code' => 'en-IN',
                'timezone' => 'Asia/Kolkata',
                'date_format' => 'YYYY-MM-DD',
                'notifications_enabled' => 1,
                'sound_theme' => 'default',
            ),
        );

        return array(
            344 => array(
                'success' => true,
                'message' => 'Requests loaded.',
                'data' => array(
                    'stats' => array(
                        'total' => 1,
                        'pending' => 1,
                        'approved' => 0,
                        'rejected' => 0,
                        'cancelled' => 0,
                        'mine' => 1,
                        'assigned' => 0,
                        'talent' => 0,
                    ),
                    'rows' => array(
                        array(
                            'id' => 27,
                            'request_code' => 'REQ-20260930-101500-427',
                            'request_type' => 'leave',
                            'title' => 'Leave request',
                            'description' => 'Annual leave for Hyderabad Sales.',
                            'from_date' => '2026-09-30',
                            'to_date' => '2026-10-02',
                            'status' => 'pending',
                            'display_name' => 'Rohan Mehta',
                            'employee_code' => 'EMP-2026-0058',
                            'branch_name' => 'Hyderabad Main',
                            'department_name' => 'Sales',
                        ),
                    ),
                    'filters' => array('status' => 'pending'),
                    'request_types' => array('leave' => 'Leave Request'),
                    'statuses' => array('pending', 'approved', 'rejected', 'cancelled'),
                ),
            ),
            345 => array(
                'success' => true,
                'message' => 'Request lookups loaded.',
                'data' => array(
                    'branches' => array(
                        array('id' => 5, 'name' => 'Hyderabad Main', 'branch_code' => 'HYD-MAIN'),
                    ),
                    'departments' => array(
                        array('id' => 8, 'name' => 'Sales', 'department_code' => 'SALES'),
                    ),
                    'designations' => array(
                        array('id' => 16, 'name' => 'Sales Executive', 'designation_code' => 'SE'),
                    ),
                    'employees' => array(
                        array('id' => 58, 'name' => 'Rohan Mehta', 'employee_code' => 'EMP-2026-0058'),
                    ),
                    'reviewers' => array(
                        array('id' => 15, 'name' => 'Priya Nair', 'employee_code' => 'EMP-2026-0015'),
                    ),
                ),
            ),
            346 => array(
                'success' => true,
                'message' => 'Request submitted successfully.',
                'data' => array(
                    'id' => 27,
                    'request_code' => 'REQ-20260930-101500-427',
                    'request_type' => 'leave',
                    'status' => 'pending',
                    'linked' => array(),
                ),
            ),
            350 => array(
                'success' => true,
                'message' => 'Settings loaded successfully.',
                'data' => $settings,
            ),
            351 => array(
                'success' => true,
                'message' => 'Company details saved successfully.',
                'data' => $settings,
            ),
            352 => array(
                'success' => true,
                'message' => 'Admin profile saved successfully.',
                'data' => $settings,
            ),
            353 => array(
                'success' => true,
                'message' => 'General settings saved successfully.',
                'data' => $settings,
            ),
            354 => array(
                'success' => true,
                'message' => 'Company logo uploaded successfully.',
                'data' => $settings,
            ),
            355 => array(
                'success' => true,
                'message' => 'Admin profile photo uploaded successfully.',
                'data' => $settings,
            ),
        );
    }

    private static function performanceRules()
    {
        return array(
            'work_weight' => 0.6,
            'attendance_weight' => 0.4,
            'intern_conversion_min_combined' => 70,
            'probation_confirm_min_combined' => 65,
            'probation_extend_below' => 55,
            'promotion_min_combined' => 80,
            'probation_due_days' => 14,
            'intern_min_months' => 3,
            'default_appraisal_period_type' => 'monthly',
        );
    }

    private static function periodTypeOptions()
    {
        return array(
            'weekly' => 'Weekly',
            'monthly' => 'Monthly',
            'quarterly' => 'Quarterly',
            'half_yearly' => 'Half-Yearly',
            'yearly' => 'Yearly',
        );
    }

    private static function rolesPerformanceBody($endpointId)
    {
        if ($endpointId === 357) {
            return self::performanceRules();
        }

        if ($endpointId === 359) {
            return array(
                'role_name' => 'Sales Lead',
                'description' => 'Hyderabad Sales team lead.',
                'status' => 'inactive',
            );
        }

        if ($endpointId === 360) {
            return array('role_id' => 6);
        }

        if ($endpointId === 361) {
            return array(
                'role_id' => 6,
                'permissions' => array(
                    'roles_permissions.view',
                    'roles_permissions.assign_users',
                ),
            );
        }

        if ($endpointId === 362) {
            return array(
                'user_id' => 58,
                'role_id' => 6,
            );
        }

        if ($endpointId === 363) {
            return array(
                'user_id' => 58,
                'overrides' => array(
                    'roles_permissions.view' => 'allow',
                    'roles_permissions.assign_users' => 'deny',
                ),
            );
        }

        return null;
    }

    private static function rolesPageSample($message)
    {
        return array(
            'success' => true,
            'message' => $message,
            'data' => array(
                'summary' => array(
                    'roles' => 2,
                    'permissions' => 2,
                    'users' => 1,
                    'audits' => 1,
                ),
                'roles' => array(
                    array(
                        'id' => 6,
                        'role_key' => 'custom_sales_lead',
                        'role_name' => 'Sales Lead',
                        'description' => 'Hyderabad Sales team lead.',
                        'is_system' => 0,
                        'status' => 'inactive',
                        'user_count' => 1,
                        'permission_count' => 2,
                    ),
                ),
                'users' => array(
                    array(
                        'id' => 58,
                        'employee_code' => 'EMP-2026-0058',
                        'display_name' => 'Rohan Mehta',
                        'branch_name' => 'Hyderabad Main',
                        'department_name' => 'Sales',
                        'role_id' => 6,
                        'role_name' => 'Sales Lead',
                    ),
                ),
                'role_permissions' => array(
                    '6' => array('roles_permissions.view', 'roles_permissions.assign_users'),
                ),
                'user_overrides' => array(
                    '58' => array(
                        'roles_permissions.view' => 'allow',
                    ),
                ),
                'access' => array(
                    'can_manage_roles' => true,
                    'can_assign_roles' => true,
                    'can_assign_permissions' => true,
                    'can_manage_user_overrides' => true,
                    'can_view_permission_audit' => true,
                    'can_view_user_access' => true,
                ),
            ),
        );
    }

    private static function rolesPerformanceSamples()
    {
        return array(
            358 => self::rolesPageSample('Roles and permissions loaded.'),
            359 => self::rolesPageSample('Role created successfully.'),
            360 => self::rolesPageSample('Role disabled successfully.'),
            361 => self::rolesPageSample('Role permissions saved successfully.'),
            362 => self::rolesPageSample('User role assigned successfully.'),
            363 => self::rolesPageSample('User permission overrides saved successfully.'),
            364 => array(
                'success' => true,
                'message' => 'Audit logs loaded.',
                'data' => array(
                    'audit_logs' => array(
                        array(
                            'id' => 14,
                            'actor_user_id' => 15,
                            'actor_name' => 'Priya Nair',
                            'target_user_id' => 58,
                            'target_user_name' => 'Rohan Mehta',
                            'target_role_id' => 6,
                            'target_role_name' => 'Sales Lead',
                            'action_key' => 'user.role.assign',
                            'entity_type' => 'user_role',
                            'note' => 'User role assigned.',
                            'created_at' => '2026-09-30 10:15:00',
                        ),
                    ),
                ),
            ),
        );
    }

    private static function messageCounts()
    {
        return array(
            'total' => 1,
            'unread' => 1,
            'pending_invites' => 0,
        );
    }

    private static function messageThread()
    {
        return array(
            'id' => 21,
            'thread_type' => 'group',
            'title' => 'Payroll clarification',
            'last_message_preview' => 'Please review the September attendance adjustment.',
            'last_message_at' => '2026-09-30 10:15:00',
            'unread_count' => 1,
            'member_count' => 3,
            'my_member_status' => 'active',
            'requires_acceptance' => false,
            'can_send' => true,
            'is_group' => true,
        );
    }

    private static function messageRow()
    {
        return array(
            'id' => 44,
            'thread_id' => 21,
            'sender_id' => 58,
            'sender_name' => 'Rohan Mehta',
            'message_type' => 'text',
            'body' => 'Please review the September attendance adjustment.',
            'has_attachments' => 1,
            'attachments' => array(
                array(
                    'id' => 9,
                    'original_name' => 'attendance-proof.pdf',
                    'mime_type' => 'application/pdf',
                    'extension' => 'pdf',
                    'size_bytes' => 24576,
                ),
            ),
            'created_at' => '2026-09-30 10:15:00',
            'is_mine' => false,
        );
    }

    private static function messageRequestBody($endpointId)
    {
        if ($endpointId === 369) {
            return array('target_user_id' => 58);
        }

        if ($endpointId === 370) {
            return array(
                'title' => 'Payroll clarification',
                'member_ids' => array(58, 15),
            );
        }

        if (in_array($endpointId, array(371, 372), true)) {
            return array();
        }

        if ($endpointId === 374) {
            return array(
                'thread_id' => 21,
                'body' => 'Please review the September attendance adjustment.',
            );
        }

        if ($endpointId === 375) {
            return array(
                'thread_id' => 21,
                'last_message_id' => 44,
            );
        }

        return null;
    }

    private static function messageSamples()
    {
        $thread = self::messageThread();
        $message = self::messageRow();
        $counts = self::messageCounts();

        return array(
            365 => array(
                'success' => true,
                'message' => 'Messages loaded.',
                'data' => array(
                    'threads' => array($thread),
                    'active_thread_id' => 21,
                    'messages' => array($message),
                    'contacts' => array(
                        array(
                            'id' => 58,
                            'display_name' => 'Rohan Mehta',
                            'employee_code' => 'EMP-2026-0058',
                            'work_email' => 'rohan.mehta@example.com',
                        ),
                    ),
                    'counts' => $counts,
                ),
            ),
            366 => array(
                'success' => true,
                'message' => 'Users loaded.',
                'data' => array(
                    'users' => array(
                        array(
                            'id' => 58,
                            'display_name' => 'Rohan Mehta',
                            'employee_code' => 'EMP-2026-0058',
                            'work_email' => 'rohan.mehta@example.com',
                        ),
                    ),
                ),
            ),
            367 => array(
                'success' => true,
                'message' => 'Conversations loaded.',
                'data' => array(
                    'threads' => array($thread),
                    'counts' => $counts,
                ),
            ),
            368 => array(
                'success' => true,
                'message' => 'Conversation loaded.',
                'data' => array(
                    'thread' => $thread,
                    'messages' => array($message),
                    'counts' => $counts,
                ),
            ),
            369 => array(
                'success' => true,
                'message' => 'Conversation ready.',
                'data' => array(
                    'thread_id' => 21,
                    'thread' => $thread,
                    'messages' => array($message),
                    'threads' => array($thread),
                    'counts' => $counts,
                    'notice_message' => 'Conversation request sent.',
                ),
            ),
            370 => array(
                'success' => true,
                'message' => 'Group chat ready.',
                'data' => array(
                    'thread_id' => 21,
                    'thread' => $thread,
                    'members' => array(
                        array('id' => 58, 'display_name' => 'Rohan Mehta'),
                        array('id' => 15, 'display_name' => 'Priya Nair'),
                    ),
                    'messages' => array(),
                    'threads' => array($thread),
                    'counts' => $counts,
                    'notice_message' => 'Group invitation sent.',
                ),
            ),
            371 => array(
                'success' => true,
                'message' => 'Conversation accepted.',
                'data' => array(
                    'thread_id' => 21,
                    'thread' => $thread,
                    'messages' => array($message),
                    'threads' => array($thread),
                    'counts' => $counts,
                ),
            ),
            372 => array(
                'success' => true,
                'message' => 'Conversation declined.',
                'data' => array(
                    'thread_id' => 21,
                    'threads' => array($thread),
                    'counts' => $counts,
                ),
            ),
            373 => array(
                'success' => true,
                'message' => 'Group members loaded.',
                'data' => array(
                    'members' => array(
                        array(
                            'id' => 58,
                            'display_name' => 'Rohan Mehta',
                            'employee_code' => 'EMP-2026-0058',
                        ),
                        array(
                            'id' => 15,
                            'display_name' => 'Priya Nair',
                            'employee_code' => 'EMP-2026-0015',
                        ),
                    ),
                ),
            ),
            374 => array(
                'success' => true,
                'message' => 'Message sent.',
                'data' => array(
                    'message_id' => 44,
                    'thread' => $thread,
                    'messages' => array($message),
                    'threads' => array($thread),
                    'counts' => $counts,
                ),
            ),
        );
    }

    private static function announcementCard()
    {
        return array(
            'id' => 12,
            'title' => 'September Payroll Processing',
            'body' => 'Payroll processing for September is scheduled for 30 September.',
            'scope_type' => 'department',
            'scope_ids' => array(8),
            'scope_label' => 'By department',
            'created_by_user_id' => 15,
            'creator_name' => 'Priya Nair',
            'is_pinned' => 1,
            'expires_at' => '2026-10-31 18:00:00',
            'total_recipients' => 4,
            'read_count' => 1,
            'read_percent' => 25,
            'created_at' => '2026-09-30 09:00:00',
            'is_read' => false,
        );
    }

    private static function announcementCounts()
    {
        return array(
            'unread' => 1,
            'total' => 1,
        );
    }

    private static function announcementRequestBody($endpointId)
    {
        if ($endpointId === 381) {
            return array(
                'title' => 'September Payroll Processing',
                'body' => 'Payroll processing for September is scheduled for 30 September.',
                'scope_type' => 'department',
                'scope_ids' => array(8),
                'is_pinned' => 1,
                'expires_at' => '2026-10-31 18:00:00',
            );
        }

        if ($endpointId === 382) {
            return array('announcement_id' => 12);
        }

        return null;
    }

    private static function announcementProfileSamples()
    {
        $card = self::announcementCard();
        $counts = self::announcementCounts();
        $profile = array(
            'id' => 58,
            'employee_code' => 'EMP-2026-0058',
            'display_name' => 'Rohan Mehta',
            'work_email' => 'rohan.mehta@example.com',
            'mobile' => '919812340058',
            'branch_name' => 'Hyderabad Main',
            'department_name' => 'Sales',
            'designation_name' => 'Sales Executive',
        );

        return array(
            377 => array(
                'success' => true,
                'message' => 'Announcements loaded.',
                'data' => array(
                    'announcements' => array($card),
                    'counts' => $counts,
                    'scope_data' => array(
                        'departments' => array(array('id' => 8, 'name' => 'Sales')),
                        'designations' => array(array('id' => 16, 'name' => 'Sales Executive')),
                        'branches' => array(array('id' => 5, 'name' => 'Hyderabad Main')),
                    ),
                ),
            ),
            378 => array(
                'success' => true,
                'message' => 'Announcements loaded.',
                'data' => array(
                    'announcements' => array($card),
                    'counts' => $counts,
                ),
            ),
            380 => array(
                'success' => true,
                'message' => 'Scope data loaded.',
                'data' => array(
                    'departments' => array(array('id' => 8, 'name' => 'Sales')),
                    'designations' => array(array('id' => 16, 'name' => 'Sales Executive')),
                    'branches' => array(array('id' => 5, 'name' => 'Hyderabad Main')),
                ),
            ),
            381 => array(
                'success' => true,
                'message' => 'Announcement sent.',
                'data' => array(
                    'announcement_id' => 12,
                    'announcements' => array($card),
                    'counts' => $counts,
                ),
            ),
            383 => array(
                'success' => true,
                'message' => 'User profile loaded.',
                'data' => array(
                    'profile' => $profile,
                    'profile_mode' => 'employee',
                    'sections' => array(
                        'attendance' => true,
                        'corrections' => false,
                        'payroll' => false,
                        'recent_activities' => false,
                    ),
                    'visibility' => array(
                        'payroll' => false,
                        'self_profile' => false,
                        'admin_profile' => false,
                    ),
                ),
            ),
            384 => array(
                'success' => true,
                'message' => 'User profile loaded.',
                'data' => array(
                    'profile' => $profile,
                    'profile_mode' => 'employee',
                    'sections' => array(
                        'attendance' => true,
                        'corrections' => false,
                        'payroll' => false,
                        'recent_activities' => false,
                    ),
                    'visibility' => array(
                        'payroll' => true,
                        'self_profile' => true,
                        'admin_profile' => false,
                    ),
                ),
            ),
            385 => array(
                'success' => true,
                'message' => 'Dashboard data loaded.',
                'data' => array(
                    'audience' => 'hr',
                    'range_label' => 'Sep 01 — Sep 30, 2026',
                    'today' => '2026-09-30',
                    'month_label' => 'September 2026',
                    'counts' => array(
                        'total_employees' => 12,
                        'active_employees' => 11,
                        'present_today' => 9,
                        'late_today' => 1,
                        'pending_requests' => 2,
                        'pending_corrections' => 1,
                    ),
                    'kpis' => array(
                        array('label' => 'Active Employees', 'value' => '11', 'note' => '12 total'),
                        array('label' => 'Pending Requests', 'value' => '2', 'note' => 'HR queue'),
                    ),
                    'notifications' => array(
                        'messages_unread' => 1,
                        'announcements_unread' => 1,
                        'requests_pending' => 2,
                        'total_unread' => 4,
                    ),
                ),
            ),
            386 => array(
                'success' => true,
                'message' => 'Dashboard summary loaded.',
                'data' => array(
                    'audience' => 'hr',
                    'range_label' => 'Sep 01 — Sep 30, 2026',
                    'counts' => array(
                        'total_employees' => 12,
                        'active_employees' => 11,
                        'present_today' => 9,
                        'late_today' => 1,
                        'pending_requests' => 2,
                        'pending_corrections' => 1,
                    ),
                    'kpis' => array(
                        array('label' => 'Active Employees', 'value' => '11', 'note' => '12 total'),
                    ),
                ),
            ),
        );
    }

    private static function talentRequestBody($endpointId)
    {
        if ($endpointId === 398) {
            return array(
                'request_title' => 'Senior Sales Executive',
                'department_id' => 8,
                'designation_id' => 16,
                'branch_id' => 5,
                'vacancies' => 1,
                'hiring_type' => 'new_position',
                'employment_type' => 'full_time',
                'reason' => 'Hyderabad Sales needs another executive.',
            );
        }

        if (in_array($endpointId, array(399, 400, 401), true)) {
            $note = 'Approved for Hyderabad Sales.';
            if ($endpointId === 400) {
                $note = 'Headcount is not available.';
            }
            if ($endpointId === 401) {
                $note = 'Reopened for review.';
            }

            return array(
                'id' => 31,
                'review_note' => $note,
            );
        }

        if ($endpointId === 402) {
            return array(
                'id' => 31,
                'job_title' => 'Senior Sales Executive',
                'openings' => 1,
                'department_id' => 8,
                'branch_id' => 5,
            );
        }

        if ($endpointId === 403) {
            return array(
                'job_title' => 'Senior Sales Executive',
                'department_id' => 8,
                'designation_id' => 16,
                'branch_id' => 5,
                'openings' => 1,
                'employment_type' => 'full_time',
                'status' => 'open',
                'job_description' => 'Hyderabad Sales role.',
            );
        }

        if ($endpointId === 404) {
            return array(
                'id' => 22,
                'job_title' => 'Senior Sales Executive',
                'department_id' => 8,
                'openings' => 1,
                'status' => 'open',
            );
        }

        if ($endpointId === 405) {
            return array(
                'id' => 22,
                'status' => 'paused',
            );
        }

        return null;
    }

    private static function talentHiringRow()
    {
        return array(
            'id' => 31,
            'request_title' => 'Senior Sales Executive',
            'department_name' => 'Sales',
            'designation_name' => 'Sales Executive',
            'branch_name' => 'Hyderabad Main',
            'vacancies' => 1,
            'hiring_type' => 'new_position',
            'employment_type' => 'full_time',
            'status' => 'submitted',
        );
    }

    private static function talentJobRow()
    {
        return array(
            'id' => 22,
            'job_title' => 'Senior Sales Executive',
            'job_code' => 'JOB00022',
            'department_name' => 'Sales',
            'branch_name' => 'Hyderabad Main',
            'openings' => 1,
            'employment_type' => 'full_time',
            'status' => 'open',
        );
    }

    private static function talentCandidateRow()
    {
        return array(
            'id' => 41,
            'display_name' => 'Aarav Mehta',
            'email' => 'aarav.mehta@example.com',
            'candidate_status' => 'screening',
            'job_id' => 22,
            'job_title' => 'Senior Sales Executive',
        );
    }

    private static function talentSamples()
    {
        $hiring = self::talentHiringRow();
        $job = self::talentJobRow();
        $candidate = self::talentCandidateRow();
        $rows = function ($message, $row) {
            return array(
                'success' => true,
                'message' => $message,
                'data' => array('rows' => array($row)),
            );
        };

        return array(
            387 => array(
                'success' => true,
                'message' => 'Talent overview loaded.',
                'data' => array(
                    'cards' => array(
                        'hiring_pending' => 1,
                        'open_jobs' => 1,
                        'active_candidates' => 1,
                        'onboarding_pending' => 0,
                        'employee_sync_pending' => 0,
                        'exit_in_process' => 0,
                        'rehire_candidates' => 0,
                    ),
                ),
            ),
            388 => $rows('Hiring requests loaded.', $hiring),
            389 => $rows('Job openings loaded.', $job),
            390 => $rows('Candidates loaded.', $candidate),
            391 => array(
                'success' => true,
                'message' => 'Interviews loaded.',
                'data' => array(
                    'rows' => array(
                        array(
                            'id' => 7,
                            'candidate_name' => 'Aarav Mehta',
                            'candidate_email' => 'aarav.mehta@example.com',
                            'job_title' => 'Senior Sales Executive',
                            'interview_at' => '2026-10-02 11:00:00',
                        ),
                    ),
                    'awaiting_schedule' => array(),
                ),
            ),
            392 => array(
                'success' => true,
                'message' => 'Offers loaded.',
                'data' => array(
                    'rows' => array(
                        array(
                            'id' => 4,
                            'candidate_name' => 'Aarav Mehta',
                            'candidate_email' => 'aarav.mehta@example.com',
                            'job_title' => 'Senior Sales Executive',
                        ),
                    ),
                ),
            ),
            393 => $rows('Onboarding loaded.', array(
                'id' => 3,
                'candidate_name' => 'Aarav Mehta',
                'candidate_email' => 'aarav.mehta@example.com',
                'job_title' => 'Senior Sales Executive',
                'department_name' => 'Sales',
            )),
            394 => $rows('Employee sync data loaded.', array(
                'id' => 58,
                'employee_code' => 'EMP-2026-0058',
                'display_name' => 'Rohan Mehta',
                'department_name' => 'Sales',
                'main_user_sync_status' => 'pending',
            )),
            395 => array(
                'success' => true,
                'message' => 'Public forms loaded.',
                'data' => array(
                    'rows' => array(
                        array(
                            'id' => 6,
                            'job_title' => 'Senior Sales Executive',
                            'public_url' => '/hrms/public/talent/form/demo-form-token',
                        ),
                    ),
                ),
            ),
            396 => $rows('Exit records loaded.', array(
                'id' => 2,
                'employee_name' => 'Rohan Mehta',
                'employee_code' => 'EMP-2026-0058',
                'department_name' => 'Sales',
                'exit_type' => 'resignation',
                'status' => 'submitted',
            )),
            397 => array(
                'success' => true,
                'message' => 'Talent lookups loaded.',
                'data' => array(
                    'departments' => array(array('id' => 8, 'name' => 'Sales')),
                    'branches' => array(array('id' => 5, 'name' => 'Hyderabad Main')),
                    'jobs' => array(array('id' => 22, 'name' => 'Senior Sales Executive', 'status' => 'open')),
                ),
            ),
            398 => array(
                'success' => true,
                'message' => 'Hiring request created.',
                'data' => array('row' => $hiring),
            ),
            399 => array(
                'success' => true,
                'message' => 'Hiring request approved.',
                'data' => array('row' => array_merge($hiring, array('status' => 'approved'))),
            ),
            400 => array(
                'success' => true,
                'message' => 'Hiring request rejected.',
                'data' => array('row' => array_merge($hiring, array('status' => 'rejected'))),
            ),
            401 => array(
                'success' => true,
                'message' => 'Hiring request reopened.',
                'data' => array('row' => $hiring),
            ),
            402 => array(
                'success' => true,
                'message' => 'Hiring request converted to job opening.',
                'data' => array(
                    'job_id' => 22,
                    'already_converted' => false,
                    'request' => array_merge($hiring, array('status' => 'converted_to_job')),
                ),
            ),
            403 => array(
                'success' => true,
                'message' => 'Job opening created.',
                'data' => array('row' => $job),
            ),
            404 => array(
                'success' => true,
                'message' => 'Job opening updated.',
                'data' => array('row' => $job),
            ),
            405 => array(
                'success' => true,
                'message' => 'Job status updated.',
                'data' => array('row' => array_merge($job, array('status' => 'paused'))),
            ),
        );
    }

    private static function recruitmentRequestBody($endpointId)
    {
        if ($endpointId === 406) {
            return array(
                'first_name' => 'Aarav',
                'last_name' => 'Mehta',
                'display_name' => 'Aarav Mehta',
                'email' => 'aarav.mehta@example.com',
                'mobile' => '9000000041',
                'job_id' => 22,
                'source' => 'manual',
                'notes' => 'Hyderabad Sales candidate.',
            );
        }

        if ($endpointId === 407) {
            return array(
                'id' => 41,
                'status' => 'shortlisted',
                'job_id' => 22,
            );
        }

        if ($endpointId === 408) {
            return array(
                'id' => 41,
                'reason' => 'Role fit is not right for Hyderabad Sales.',
            );
        }

        if ($endpointId === 409) {
            return array(
                'candidate_id' => 41,
                'job_id' => 22,
                'round_name' => 'Managerial',
                'interview_at' => '2026-10-02 11:00:00',
                'interviewer_user_id' => 15,
                'mode' => 'online',
                'meeting_link' => 'https://meet.example.com/aarav-mehta',
                'location' => 'Hyderabad Main',
            );
        }

        if ($endpointId === 410) {
            return array(
                'interview_id' => 7,
                'candidate_id' => 41,
                'job_id' => 22,
                'round_name' => 'Managerial',
                'interview_at' => '2026-10-03 11:00:00',
                'interviewer_user_id' => 15,
                'mode' => 'online',
                'meeting_link' => 'https://meet.example.com/aarav-mehta',
                'location' => 'Hyderabad Main',
            );
        }

        if ($endpointId === 411) {
            return array(
                'interview_id' => 7,
                'result' => 'selected',
                'rating' => '4',
                'feedback' => 'Strong Hyderabad Sales discussion.',
            );
        }

        if ($endpointId === 412) {
            return array('interview_id' => 7);
        }

        if ($endpointId === 413) {
            return array(
                'candidate_id' => 41,
                'job_id' => 22,
                'offered_branch_id' => 5,
                'offered_department_id' => 8,
                'offered_designation_id' => 16,
                'offered_ctc' => '550000',
                'joining_date' => '2026-11-02',
                'employment_type' => 'full_time',
                'initial_employment_stage' => 'probation',
                'probation_months' => 6,
            );
        }

        if ($endpointId === 414) {
            return array(
                'offer_id' => 4,
                'candidate_id' => 41,
                'job_id' => 22,
                'offered_ctc' => '550000',
                'joining_date' => '2026-11-02',
                'employment_type' => 'full_time',
            );
        }

        if ($endpointId === 415) {
            return array(
                'offer_id' => 4,
                'status' => 'sent',
            );
        }

        if ($endpointId === 416 || $endpointId === 417) {
            return array('offer_id' => 4);
        }

        if ($endpointId === 418) {
            return array(
                'template_name' => 'Senior Sales Offer',
                'template_type' => 'general',
                'template_html' => '<p>Offer for Aarav Mehta, Senior Sales Executive, Hyderabad.</p>',
            );
        }

        return null;
    }

    private static function recruitmentCandidateRow()
    {
        return array(
            'id' => 41,
            'display_name' => 'Aarav Mehta',
            'email' => 'aarav.mehta@example.com',
            'candidate_status' => 'new',
            'job_id' => 22,
            'job_title' => 'Senior Sales Executive',
        );
    }

    private static function recruitmentInterviewRow()
    {
        return array(
            'id' => 7,
            'candidate_id' => 41,
            'candidate_name' => 'Aarav Mehta',
            'candidate_email' => 'aarav.mehta@example.com',
            'job_id' => 22,
            'job_title' => 'Senior Sales Executive',
            'round_name' => 'Managerial',
            'interview_at' => '2026-10-02 11:00:00',
            'mode' => 'online',
            'status' => 'scheduled',
        );
    }

    private static function recruitmentOfferRow()
    {
        return array(
            'id' => 4,
            'candidate_id' => 41,
            'candidate_name' => 'Aarav Mehta',
            'candidate_email' => 'aarav.mehta@example.com',
            'job_id' => 22,
            'job_title' => 'Senior Sales Executive',
            'offered_ctc' => '550000',
            'joining_date' => '2026-11-02',
            'employment_type' => 'full_time',
            'offer_status' => 'draft',
        );
    }

    private static function recruitmentSamples()
    {
        $candidate = self::recruitmentCandidateRow();
        $interview = self::recruitmentInterviewRow();
        $offer = self::recruitmentOfferRow();
        $row = function ($message, $record) {
            return array(
                'success' => true,
                'message' => $message,
                'data' => array('row' => $record),
            );
        };

        return array(
            406 => $row('Candidate created.', $candidate),
            407 => $row('Candidate stage updated.', array_merge($candidate, array('candidate_status' => 'shortlisted'))),
            408 => $row('Candidate rejected.', array_merge($candidate, array('candidate_status' => 'rejected'))),
            409 => $row('Interview scheduled.', $interview),
            410 => $row('Interview updated.', array_merge($interview, array(
                'interview_at' => '2026-10-03 11:00:00',
                'status' => 'rescheduled',
            ))),
            411 => $row('Interview feedback saved.', array_merge($interview, array(
                'status' => 'completed',
                'result' => 'selected',
                'rating' => '4',
            ))),
            412 => $row('Interview cancelled.', array_merge($interview, array('status' => 'cancelled'))),
            413 => $row('Offer created.', $offer),
            414 => $row('Offer updated.', $offer),
            415 => $row('Offer status updated.', array_merge($offer, array('offer_status' => 'sent'))),
            416 => $row('Offer letter generated.', $offer),
            417 => array(
                'success' => true,
                'message' => 'Onboarding started.',
                'data' => array(
                    'id' => 3,
                    'candidate_id' => 41,
                    'candidate_name' => 'Aarav Mehta',
                    'candidate_email' => 'aarav.mehta@example.com',
                    'offer_id' => 4,
                    'job_title' => 'Senior Sales Executive',
                    'department_name' => 'Sales',
                    'onboarding_status' => 'in_progress',
                ),
            ),
            418 => $row('Offer template saved.', array(
                'id' => 2,
                'template_name' => 'Senior Sales Offer',
                'template_type' => 'general',
                'template_html' => '<p>Offer for Aarav Mehta, Senior Sales Executive, Hyderabad.</p>',
            )),
        );
    }

    private static function onboardingRequestBody($endpointId)
    {
        if ($endpointId === 420) {
            return array(
                'task_id' => 18,
                'status' => 'completed',
                'notes' => 'Joining documents collected for Aarav Mehta.',
            );
        }

        if (in_array($endpointId, array(421, 422, 423, 424), true)) {
            return array('onboarding_id' => 3);
        }

        if ($endpointId === 428) {
            return array(
                'onboarding_id' => 3,
                'document_type_code' => 'pan',
                'document_number' => 'ABCDE1234F',
                'issue_country' => 'IN',
                'issue_state' => 'Telangana',
                'document_fields' => array(
                    'name_on_pan' => 'Aarav Mehta',
                ),
            );
        }

        if ($endpointId === 430) {
            return array(
                'document_type_id' => 11,
                'department_id' => 8,
                'is_required' => 1,
                'sort_order' => 10,
            );
        }

        if ($endpointId === 432) {
            return array(
                'task_title' => 'Collect joining documents',
                'task_type' => 'document',
                'department_id' => 8,
                'default_due_days' => 3,
                'is_required' => 1,
            );
        }

        if ($endpointId === 433) {
            return array('id' => 12);
        }

        return null;
    }

    private static function onboardingRecord()
    {
        return array(
            'id' => 3,
            'candidate_id' => 41,
            'candidate_name' => 'Aarav Mehta',
            'candidate_email' => 'aarav.mehta@example.com',
            'offer_id' => 4,
            'job_title' => 'Senior Sales Executive',
            'department_name' => 'Sales',
            'branch_name' => 'Hyderabad Main',
            'onboarding_status' => 'in_progress',
        );
    }

    private static function onboardingSamples()
    {
        $record = self::onboardingRecord();
        $wrapped = function ($message, $row) {
            return array(
                'success' => true,
                'message' => $message,
                'data' => array('row' => $row),
            );
        };

        return array(
            419 => array(
                'success' => true,
                'message' => 'Onboarding tasks loaded.',
                'data' => array(
                    'rows' => array(
                        array(
                            'id' => 18,
                            'onboarding_id' => 3,
                            'task_title' => 'Collect joining documents',
                            'task_type' => 'document',
                            'status' => 'pending',
                        ),
                    ),
                ),
            ),
            420 => $wrapped('Onboarding task updated.', array(
                'id' => 18,
                'onboarding_id' => 3,
                'task_title' => 'Collect joining documents',
                'task_type' => 'document',
                'status' => 'completed',
                'notes' => 'Joining documents collected for Aarav Mehta.',
            )),
            421 => $wrapped('Onboarding marked ready.', array_merge($record, array('onboarding_status' => 'ready_to_join'))),
            422 => $wrapped('Onboarding cancelled.', array_merge($record, array('onboarding_status' => 'cancelled'))),
            423 => $wrapped('eFactor registration verified.', array_merge($record, array(
                'onboarding_status' => 'verification_pending',
                'main_user_id' => 2041,
            ))),
            424 => array(
                'success' => true,
                'message' => 'Employee created from onboarding.',
                'data' => array(
                    'onboarding' => array_merge($record, array('onboarding_status' => 'completed', 'user_id' => 59)),
                    'employee_id' => 59,
                    'factor_user_id' => 2041,
                    'erp_user_id' => 2041,
                ),
            ),
            425 => array(
                'success' => true,
                'message' => 'Onboarding documents loaded.',
                'data' => array(
                    'rows' => array(
                        array(
                            'onboarding_id' => 3,
                            'document_name' => 'PAN Card',
                            'candidate_name' => 'Aarav Mehta',
                        ),
                    ),
                    'onboarding_id' => 3,
                    'vault_available' => false,
                ),
            ),
            426 => array(
                'success' => true,
                'message' => 'eFactor personal document types loaded.',
                'data' => array(
                    'document_types' => array(
                        array(
                            'document_type_code' => 'pan',
                            'document_type_name' => 'PAN Card',
                            'document_category' => 'identity',
                        ),
                    ),
                ),
            ),
            427 => array(
                'success' => true,
                'message' => 'eFactor personal documents loaded.',
                'data' => array(
                    'factor_user_id' => 2041,
                    'documents' => array(
                        array(
                            'id' => 6,
                            'document_type_code' => 'pan',
                            'document_type_name' => 'PAN Card',
                            'user_id' => 2041,
                        ),
                    ),
                ),
            ),
            428 => array(
                'success' => true,
                'message' => 'eFactor personal document saved.',
                'data' => array(
                    'success' => true,
                    'factor_user_id' => 2041,
                    'document_id' => 6,
                    'document_uuid' => '11111111-2222-4333-8444-555555555555',
                    'files' => array(
                        array(
                            'file_id' => 8,
                            'file_label' => 'single',
                        ),
                    ),
                ),
            ),
            429 => array(
                'success' => true,
                'message' => 'Onboarding document requirements loaded.',
                'data' => array(
                    'rows' => array(
                        array(
                            'id' => 9,
                            'document_type_id' => 11,
                            'document_name' => 'PAN Card',
                            'department_id' => 8,
                        ),
                    ),
                ),
            ),
            431 => array(
                'success' => true,
                'message' => 'Onboarding task requirements loaded.',
                'data' => array(
                    'rows' => array(
                        array(
                            'id' => 12,
                            'task_title' => 'Collect joining documents',
                            'task_type' => 'document',
                            'department_id' => 8,
                        ),
                    ),
                ),
            ),
        );
    }

    private static function exitFormRequestBody($endpointId)
    {
        if ($endpointId === 434) {
            return array(
                'form_type' => 'candidate_application',
                'relation_mode' => 'single_job',
                'reference_id' => 22,
                'job_ids' => array(22),
                'form_title' => 'Senior Sales Executive',
                'expires_at' => '2026-10-31 18:00:00',
            );
        }

        if ($endpointId === 435) {
            return array('id' => 6);
        }

        if ($endpointId === 436) {
            return array(
                'submission_id' => 15,
                'status' => 'under_review',
                'review_note' => 'Hyderabad Sales application is under review.',
            );
        }

        if ($endpointId === 437) {
            return array('submission_id' => 15);
        }

        if ($endpointId === 438) {
            return array(
                'submission_id' => 15,
                'first_name' => 'Aarav',
                'last_name' => 'Mehta',
                'work_email' => 'aarav.mehta@example.com',
                'branch_id' => 5,
                'department_id' => 8,
                'designation_id' => 16,
                'joining_date' => '2026-11-02',
                'factor_user_id' => 2041,
            );
        }

        if ($endpointId === 440) {
            return array(
                'user_id' => 59,
                'exit_type' => 'resignation',
                'requested_last_working_date' => '2026-10-31',
                'reason' => 'Voluntary resignation from Hyderabad Sales.',
                'rehire_eligibility' => 'review_required',
            );
        }

        if ($endpointId === 441) {
            return array(
                'exit_id' => 2,
                'approved_last_working_date' => '2026-10-31',
                'notice_start_date' => '2026-10-01',
            );
        }

        if ($endpointId === 442) {
            return array(
                'exit_id' => 2,
                'reason' => 'Notice period cannot be accepted.',
            );
        }

        if (in_array($endpointId, array(443, 448), true)) {
            return array('exit_id' => 2);
        }

        if ($endpointId === 444) {
            return array(
                'item_id' => 21,
                'status' => 'completed',
                'notes' => 'Laptop returned at Hyderabad Main.',
            );
        }

        if ($endpointId === 446) {
            return array(
                'item_title' => 'Return laptop',
                'item_type' => 'asset_return',
                'department_id' => 8,
                'is_required' => 1,
            );
        }

        if ($endpointId === 447) {
            return array('id' => 14);
        }

        if ($endpointId === 449) {
            return array(
                'exit_id' => 2,
                'approved_last_working_date' => '2026-10-31',
                'rehire_eligibility' => 'review_required',
            );
        }

        return null;
    }

    private static function exitRecordRow()
    {
        return array(
            'id' => 2,
            'user_id' => 59,
            'employee_name' => 'Aarav Mehta',
            'employee_code' => 'EMP-0001',
            'department_name' => 'Sales',
            'exit_type' => 'resignation',
            'requested_last_working_date' => '2026-10-31',
            'status' => 'submitted',
        );
    }

    private static function exitFormSamples()
    {
        $exit = self::exitRecordRow();
        $row = function ($message, $record) {
            return array(
                'success' => true,
                'message' => $message,
                'data' => array('row' => $record),
            );
        };

        return array(
            434 => array(
                'success' => true,
                'message' => 'Public form link generated.',
                'data' => array(
                    'id' => 6,
                    'token' => 'demo-form-token',
                    'form_type' => 'candidate_application',
                    'reference_type' => 'job',
                    'reference_id' => 22,
                    'job_ids' => array(22),
                    'public_url' => '/hrms/public/talent/form/demo-form-token',
                ),
            ),
            435 => $row('Public form link cancelled.', array(
                'id' => 6,
                'form_type' => 'candidate_application',
                'job_title' => 'Senior Sales Executive',
                'status' => 'cancelled',
            )),
            436 => $row('Public form submission reviewed.', array(
                'id' => 15,
                'submitted_name' => 'Aarav Mehta',
                'submitted_email' => 'aarav.mehta@example.com',
                'job_title' => 'Senior Sales Executive',
                'status' => 'under_review',
            )),
            437 => array(
                'success' => true,
                'message' => 'Candidate created from submitted form.',
                'data' => array(
                    'submission_id' => 15,
                    'candidate_id' => 41,
                    'job_id' => 22,
                    'already_existing_candidate' => false,
                    'candidate' => array(
                        'id' => 41,
                        'display_name' => 'Aarav Mehta',
                        'email' => 'aarav.mehta@example.com',
                        'job_title' => 'Senior Sales Executive',
                    ),
                ),
            ),
            440 => $row('Exit record created.', $exit),
            441 => $row('Exit approved.', array_merge($exit, array(
                'status' => 'notice_period',
                'approved_last_working_date' => '2026-10-31',
            ))),
            442 => $row('Exit rejected.', array_merge($exit, array('status' => 'rejected'))),
            443 => $row('Exit clearance started.', array_merge($exit, array('status' => 'clearance_pending'))),
            444 => $row('Checklist item updated.', array_merge($exit, array('status' => 'clearance_pending'))),
            448 => $row('Exit moved to final settlement.', array_merge($exit, array('status' => 'final_settlement_pending'))),
            449 => $row('Exit completed.', array_merge($exit, array(
                'status' => 'completed',
                'approved_last_working_date' => '2026-10-31',
            ))),
            445 => array(
                'success' => true,
                'message' => 'Exit checklist requirements loaded.',
                'data' => array(
                    'rows' => array(
                        array(
                            'id' => 14,
                            'item_title' => 'Return laptop',
                            'item_type' => 'asset_return',
                            'department_id' => 8,
                        ),
                    ),
                ),
            ),
        );
    }

    private static function workHiveRequestBody($endpointId)
    {
        $endpointId = (int) $endpointId;

        if ($endpointId === 453) {
            return array('period' => '2026-09');
        }

        if ($endpointId === 454) {
            return array(
                'user_id' => 59,
                'transition_type' => 'probation_confirm',
                'reason' => 'Probation review completed.',
                'notes' => 'Confirm Aarav Mehta.',
                'effective_date' => '2026-10-01',
            );
        }

        if ($endpointId === 455 || $endpointId === 456) {
            return array(
                'queue_id' => 33,
                'effective_date' => '2026-10-01',
                'notes' => 'Apply the queued probation confirmation.',
            );
        }

        if ($endpointId === 457 || $endpointId === 458) {
            return array(
                'queue_id' => 33,
                'review_notes' => 'Hold this transition for another review.',
            );
        }

        return null;
    }

    private static function workHiveSamples()
    {
        $row = function ($message, $data) {
            return array(
                'success' => true,
                'message' => $message,
                'data' => $data,
            );
        };

        return array(
            450 => $row('Appraisals leaderboard loaded.', array(
                'period' => array(
                    'period_type' => 'monthly',
                    'period_month' => '2026-09',
                    'period_start' => '2026-09-01',
                    'period_end' => '2026-09-30',
                ),
                'leaderboardRows' => array(
                    array(
                        'user_id' => 59,
                        'display_name' => 'Aarav Mehta',
                        'employee_code' => 'EMP-0001',
                        'performance_score' => 86.5,
                    ),
                ),
                'current_user_id' => 59,
            )),
            451 => $row('Work Hive queue loaded.', array(
                'period' => '2026-09',
                'rows' => array(
                    array(
                        'id' => 33,
                        'user_id' => 59,
                        'display_name' => 'Aarav Mehta',
                        'employee_code' => 'EMP-0001',
                        'transition_type' => 'probation_confirm',
                        'status' => 'pending',
                    ),
                ),
            )),
            452 => $row('Queue detail loaded.', array(
                'queue' => array(
                    'id' => 33,
                    'user_id' => 59,
                    'transition_type' => 'probation_confirm',
                    'status' => 'pending',
                ),
                'employee' => array(
                    'user_id' => 59,
                    'display_name' => 'Aarav Mehta',
                    'employee_code' => 'EMP-0001',
                ),
                'scores' => array(
                    'work_score' => 82,
                    'attendance_score' => 91,
                    'combined_score' => 85.6,
                ),
            )),
        );
    }
}
