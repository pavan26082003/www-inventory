<?php

namespace Api\V1\HRMS\Recruitment;

use App\Controllers\HRMS\HRMSBaseController;
use App\Models\HRMS\Recruitment\RecruitmentSetupModel;
use App\Services\HRMS\Recruitment\RecruitmentApplicationFormService;
use App\Services\HRMS\Recruitment\RecruitmentPermissionResolver;

/** Recruitment Setup canonical API controller. PHP 7.4 compatible. */
class RecruitmentSetupApiController extends HRMSBaseController
{
    /** @var RecruitmentSetupModel */
    protected $setupModel;
    /** @var RecruitmentApplicationFormService */
    protected $formService;

    public function __construct()
    {
        parent::__construct();
        // Optional Recruitment Setup dependencies are loaded lazily.
        // A missing optional migration/model must not make the entire Setup page return HTTP 500.
        $this->setupModel = null;
        $this->formService = null;
    }

    public function overview()
    {
        if ($guard = $this->guardIntent('setup.view')) { return $guard; }

        return $this->safeJson(function () {
            $brandId = $this->getHrmsBrandId();
            $warnings = array();
            $data = $this->fallbackOverview();

            try {
                $loaded = $this->getSetupModel()->overview($brandId);
                if (is_array($loaded)) {
                    $data = array_replace_recursive($data, $loaded);
                }
                if (is_array($loaded['_warnings'] ?? null)) {
                    $warnings = array_merge($warnings, $loaded['_warnings']);
                }
            } catch (\Throwable $exception) {
                $this->logOverviewFailure('core setup data', $exception);
                $warnings[] = array(
                    'section' => 'core setup data',
                    'message' => 'Core Recruitment Setup data could not be loaded. The page is running in safe fallback mode.',
                );
            }

            try {
                $data['application_forms'] = $this->getFormService()->overview($brandId);
            } catch (\Throwable $exception) {
                $this->logOverviewFailure('application forms', $exception);
                $warnings[] = array(
                    'section' => 'application forms',
                    'message' => 'Application forms are temporarily unavailable. Review the HRMS log or pending migration.',
                );
            }

            $careers = is_array($data['careers'] ?? null) ? $data['careers'] : array();
            $token = trim((string) ($careers['public_token'] ?? ''));
            $careers['public_url'] = $token !== ''
                ? site_url('hrms/public/recruitment/careers/' . rawurlencode($token))
                : '';
            $data['careers'] = $careers;
            $data['_warnings'] = $warnings;
            $data['_safe_mode'] = !empty($warnings);
            $data['_api_version'] = 'recruitment-setup-overview-v6';

            return $data;
        }, 'Recruitment Setup loaded.');
    }

    public function saveCareers()
    {
        if ($guard = $this->guardIntent('careers.manage')) { return $guard; }
        return $this->safeJson(function () {
            $row = $this->getSetupModel()->saveCareersSettings($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->inputData());
            $row['public_url'] = site_url('hrms/public/recruitment/careers/' . rawurlencode((string) $row['public_token']));
            return array('careers' => $row);
        }, 'Careers page settings saved.');
    }

    public function saveWorkflow()
    {
        if ($guard = $this->guardIntent('workflows.manage')) { return $guard; }
        return $this->saveItem('workflow', function ($payload) {
            return $this->getSetupModel()->saveWorkflowTemplate($this->getHrmsBrandId(), $this->getHrmsUserId(), $payload);
        }, 'Workflow template saved.');
    }

    public function saveInterviewKit()
    {
        if ($guard = $this->guardIntent('interview_kits.manage')) { return $guard; }
        return $this->saveItem('interview_kit', function ($payload) {
            return $this->getSetupModel()->saveInterviewKit($this->getHrmsBrandId(), $this->getHrmsUserId(), $payload);
        }, 'Interview kit saved.');
    }

    public function saveOfferTemplate()
    {
        if ($guard = $this->guardIntent('offer_templates.manage')) { return $guard; }
        return $this->saveItem('offer_template', function ($payload) {
            return $this->getSetupModel()->saveOfferTemplate($this->getHrmsBrandId(), $this->getHrmsUserId(), $payload);
        }, 'Offer template saved.');
    }

    public function saveCommunication()
    {
        if ($guard = $this->guardIntent('communications.manage')) { return $guard; }
        return $this->saveItem('communication', function ($payload) {
            return $this->getSetupModel()->saveCommunicationTemplate($this->getHrmsBrandId(), $this->getHrmsUserId(), $payload);
        }, 'Communication template saved.');
    }

    public function saveOnboardingAcknowledgementTemplate()
    {
        if ($guard = $this->guardIntent('offer_templates.manage')) { return $guard; }
        return $this->saveItem('onboarding_ack_template', function ($payload) {
            return $this->getSetupModel()->saveOnboardingAcknowledgementTemplate(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $payload
            );
        }, 'Onboarding letter template saved.');
    }


    public function saveReferralPolicy()
    {
        if ($guard = $this->guardIntent('referrals.manage')) { return $guard; }
        return $this->safeJson(function () {
            return array('referral_policy' => $this->getSetupModel()->saveReferralPolicy($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->inputData()));
        }, 'Referral policy saved.');
    }

    public function saveSource()
    {
        if ($guard = $this->guardIntent('sources.manage')) { return $guard; }
        return $this->saveItem('source', function ($payload) {
            return $this->getSetupModel()->saveSource($this->getHrmsBrandId(), $this->getHrmsUserId(), $payload);
        }, 'Recruitment source saved.');
    }

    public function saveSla()
    {
        if ($guard = $this->guardIntent('sla.manage')) { return $guard; }
        return $this->saveItem('sla', function ($payload) {
            return $this->getSetupModel()->saveSlaRule($this->getHrmsBrandId(), $this->getHrmsUserId(), $payload);
        }, 'Recruitment SLA rule saved.');
    }

    public function updateStatus()
    {
        $payload = $this->inputData();
        $type = trim((string) ($payload['type'] ?? ''));
        $intentMap = array(
            'workflow' => 'workflows.manage',
            'interview_kit' => 'interview_kits.manage',
            'offer_template' => 'offer_templates.manage',
            'communication' => 'communications.manage',
            'onboarding_ack_template' => 'offer_templates.manage',
            'source' => 'sources.manage',
            'sla' => 'sla.manage',
        );
        $intent = isset($intentMap[$type]) ? $intentMap[$type] : 'setup.manage';
        if ($guard = $this->guardIntent($intent)) { return $guard; }

        return $this->safeJson(function () use ($payload, $type) {
            return array('row' => $this->getSetupModel()->setRowStatus(
                $this->getHrmsBrandId(),
                $type,
                $this->payloadId($payload, array('id')),
                trim((string) ($payload['status'] ?? '')),
                $this->getHrmsUserId()
            ));
        }, 'Setup item status updated.');
    }

    public function applicationForms()
    {
        if ($guard = $this->guardIntent('forms.view')) { return $guard; }
        return $this->safeJson(function () {
            return $this->getFormService()->overview($this->getHrmsBrandId());
        }, 'Application forms loaded.');
    }

    public function saveApplicationFormTemplate()
    {
        if ($guard = $this->guardIntent('forms.manage')) { return $guard; }
        return $this->safeJson(function () {
            return array('template' => $this->getFormService()->saveTemplate($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->inputData()));
        }, 'Candidate application form saved.');
    }

    public function createApplicationFormLink()
    {
        if ($guard = $this->guardIntent('forms.manage')) { return $guard; }
        return $this->safeJson(function () {
            return array('row' => $this->getFormService()->createLink($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->inputData()));
        }, 'Candidate application link created.');
    }

    public function sendApplicationFormInvite()
    {
        if ($guard = $this->guardIntent('forms.manage')) { return $guard; }
        return $this->safeJson(function () {
            return array('row' => $this->getFormService()->sendInvite($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->inputData()));
        }, 'Candidate application invite processed.');
    }

    public function resendApplicationFormInvite()
    {
        if ($guard = $this->guardIntent('forms.manage')) { return $guard; }
        return $this->safeJson(function () {
            $payload=$this->inputData();
            return array('row'=>$this->getFormService()->resendInvite($this->getHrmsBrandId(),$this->payloadId($payload,array('invite_id','id')),$this->getHrmsUserId()));
        }, 'Candidate application invite resent.');
    }

    public function cancelApplicationFormInvite()
    {
        if ($guard = $this->guardIntent('forms.manage')) { return $guard; }
        return $this->safeJson(function () {
            $payload=$this->inputData();
            return array('row'=>$this->getFormService()->cancelInvite($this->getHrmsBrandId(),$this->payloadId($payload,array('invite_id','id')),$this->getHrmsUserId()));
        }, 'Candidate application invite cancelled.');
    }

    public function deleteApplicationFormInvite()
    {
        if ($guard = $this->guardIntent('forms.manage')) { return $guard; }
        return $this->safeJson(function () {
            $payload=$this->inputData();
            return $this->getFormService()->deleteInvite($this->getHrmsBrandId(),$this->payloadId($payload,array('invite_id','id')),$this->getHrmsUserId());
        }, 'Candidate application invite deleted.');
    }

    public function cancelApplicationFormLink()
    {
        if ($guard = $this->guardIntent('forms.manage')) { return $guard; }
        return $this->safeJson(function () {
            $payload=$this->inputData();
            return array('row'=>$this->getFormService()->cancelLink($this->getHrmsBrandId(),$this->payloadId($payload,array('form_link_id','id')),$this->getHrmsUserId()));
        }, 'Candidate application link cancelled.');
    }

    /**
     * Recruitment Setup deliberately does not inherit RecruitmentBaseApiController.
     * That base eagerly loads HiringRequestModel, which is unrelated to Setup and can
     * make this endpoint fail before overview() starts.
     */
    protected function guardIntent(string $intent)
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        if (!RecruitmentPermissionResolver::can($this->getHrmsPermissions(), $intent)) {
            return $this->hrmsJsonError('You do not have permission to access this Recruitment action.', 403);
        }

        return null;
    }

    protected function safeJson(callable $callback, string $message)
    {
        try {
            $data = $callback();
            return $this->hrmsJsonSuccess(is_array($data) ? $data : array(), $message);
        } catch (\InvalidArgumentException $exception) {
            return $this->hrmsJsonError($exception->getMessage(), 422);
        } catch (\Throwable $exception) {
            if (function_exists('log_message')) {
                try {
                    log_message('error', 'Recruitment Setup API failed: ' . $exception->getMessage());
                } catch (\Throwable $ignored) {
                    // Never mask the original response with a logging failure.
                }
            }
            return $this->hrmsJsonError('Unable to complete Recruitment Setup action.', 500);
        }
    }

    protected function payloadId(array $payload, array $keys): int
    {
        foreach ($keys as $key) {
            if (!array_key_exists($key, $payload)) {
                continue;
            }
            $value = $payload[$key];
            if (is_int($value)) {
                return max(0, $value);
            }
            $value = trim((string) $value);
            if ($value !== '' && is_numeric($value)) {
                return max(0, (int) $value);
            }
        }
        return 0;
    }

    protected function inputData(): array
    {
        $json = $this->request->getJSON(true);
        if (is_array($json)) {
            return $json;
        }
        $post = $this->request->getPost();
        return is_array($post) ? $post : array();
    }

    private function getSetupModel(): RecruitmentSetupModel
    {
        if ($this->setupModel instanceof RecruitmentSetupModel) {
            return $this->setupModel;
        }
        if (!class_exists(RecruitmentSetupModel::class)) {
            throw new \RuntimeException('Recruitment Setup model is unavailable.');
        }
        $this->setupModel = new RecruitmentSetupModel();
        return $this->setupModel;
    }

    private function getFormService(): RecruitmentApplicationFormService
    {
        if ($this->formService instanceof RecruitmentApplicationFormService) {
            return $this->formService;
        }
        if (!class_exists(RecruitmentApplicationFormService::class)) {
            throw new \RuntimeException('Recruitment Application Form service is unavailable.');
        }
        $this->formService = new RecruitmentApplicationFormService();
        return $this->formService;
    }

    private function logOverviewFailure(string $section, \Throwable $exception): void
    {
        if (!function_exists('log_message')) {
            return;
        }
        try {
            log_message(
                'error',
                'Recruitment Setup overview failed for ' . $section . '. ' . get_class($exception) . ': ' . $exception->getMessage()
            );
        } catch (\Throwable $ignored) {
            // Logging must never turn a recoverable optional-section failure into HTTP 500.
        }
    }

    private function fallbackOverview(): array
    {
        return array(
            'careers' => array(
                'enabled' => false,
                'public_token' => '',
                'public_url' => '',
                'headline' => 'Build your career with us',
                'intro' => '',
                'company_name' => '',
                'contact_email' => '',
                'show_department' => true,
                'show_location' => true,
                'show_salary' => false,
            ),
            'application_forms' => array(
                'links' => array(),
                'invites' => array(),
                'template' => array('template' => array(), 'fields' => array()),
                'summary' => array(
                    'active_links' => 0,
                    'invites' => 0,
                    'failed_invites' => 0,
                    'submissions' => 0,
                    'pending_inbox' => 0,
                ),
            ),
            'workflows' => array(),
            'interview_kits' => array(),
            'offer_templates' => array(),
            'supported_offer_fields' => array(),
            'communication_events' => array(),
            'supported_communication_fields' => array(),
            'communications' => array(),
            'onboarding_ack_templates' => array(),
            'supported_onboarding_ack_fields' => array(),
            'referral_policy' => array(
                'enabled' => false,
                'eligibility' => 'all_active_employees',
                'eligible_department_ids' => array(),
                'allow_self_referral' => false,
                'duplicate_window_days' => 180,
                'reward_enabled' => false,
                'reward_note' => '',
                'terms' => '',
            ),
            'departments' => array(),
            'branches' => array(),
            'sources' => array(),
            'sla_rules' => array(),
            '_warnings' => array(),
        );
    }

    private function saveItem(string $type, callable $callback, string $message)
    {
        return $this->safeJson(function () use ($type, $callback) {
            return array('type'=>$type,'row'=>$callback($this->inputData()));
        }, $message);
    }
}
