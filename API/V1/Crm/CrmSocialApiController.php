<?php

namespace Api\V1\Crm;

use App\Controllers\Crm\CrmBaseController;

use App\Services\Crm\Social\InstagramDiagnostics;
use App\Services\Crm\Social\SocialAccountService;
use App\Services\Crm\Social\InstagramAutoReplyService;
use App\Services\Crm\Social\InstagramEngagementService;
use App\Services\Crm\Social\SocialCampaignService;
use App\Services\Crm\Social\SocialConnectionService;
use App\Services\Crm\Social\SocialProviderRegistry;
use App\Services\Sales\SalesAccessService;

class CrmSocialApiController extends CrmBaseController
{
    public function instagramDiagnostics()
    {
        try {
            $context = $this->getSalesContext();
            $scope = (string) $this->request->getGet('scope');
            return $this->crmJsonSuccess((new InstagramDiagnostics())->report($context, $scope));
        } catch (\RuntimeException $e) {
            if ((int) $e->getCode() === 429) {
                return $this->crmJsonError($e->getMessage(), 429);
            }
            return $this->handleCrmException($e);
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function providers()
    {
        try {
            return $this->crmJsonSuccess((new SocialConnectionService())->catalog($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function guide($provider = '')
    {
        try {
            return $this->crmJsonSuccess((new SocialProviderRegistry())->guide((string) $provider));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function connect($provider = '')
    {
        try {
            $payload = $this->crmPayload();
            $svc = new SocialConnectionService();
            if (!empty($payload['advanced'])) {
                return $this->crmJsonSuccess($svc->saveAdvanced($this->getSalesContext(), (string) $provider, $payload), 'Connection saved.');
            }
            return $this->crmJsonSuccess($svc->beginOAuth($this->getSalesContext(), (string) $provider));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function test($provider = '')
    {
        try {
            return $this->crmJsonSuccess((new SocialConnectionService())->test($this->getSalesContext(), (string) $provider));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function instagramPosts()
    {
        try {
            return $this->crmJsonSuccess((new SocialConnectionService())->instagramPosts($this->getSalesContext(), array(
                'limit' => (int) $this->request->getGet('limit'),
                'after' => (string) $this->request->getGet('after'),
            )));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function instagramLinkPost($mediaId = '')
    {
        try {
            $payload = $this->crmPayload();
            return $this->crmJsonSuccess((new SocialConnectionService())->linkInstagramPost(
                $this->getSalesContext(),
                (string) $mediaId,
                $payload['campaign_id'] ?? ''
            ), 'Instagram post link saved.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function instagramCommentInbox()
    {
        try {
            return $this->crmJsonSuccess((new SocialConnectionService())->instagramCommentInbox($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function instagramMedia()
    {
        try {
            return $this->crmJsonSuccess((new SocialConnectionService())->instagramWorkspace($this->getSalesContext(), 'media', $this->crmPayload()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function instagramComments($mediaId = '')
    {
        try {
            $result = (new SocialConnectionService())->instagramWorkspace($this->getSalesContext(), 'comments', array(
                'media_id' => (string) $mediaId,
            ));
            $outcome = (string) ($result['outcome'] ?? '');
            if (in_array($outcome, array('permission_denied', 'invalid_media', 'provider_error', 'parse_error', 'expired_token'), true)) {
                $status = ($outcome === 'permission_denied' || $outcome === 'expired_token') ? 403 : 422;
                return $this->crmJsonError((string) ($result['error'] ?? 'Instagram comments could not be loaded.'), $status, $result);
            }
            return $this->crmJsonSuccess($result);
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function instagramReply($mediaId = '')
    {
        try {
            $payload = $this->crmPayload();
            $payload['media_id'] = (string) $mediaId;
            $payload['comment_id'] = (string) ($payload['comment_id'] ?? '');
            return $this->crmJsonSuccess((new SocialConnectionService())->instagramWorkspace($this->getSalesContext(), 'reply', $payload), 'Reply sent.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function instagramHideComment($commentId = '')
    {
        try {
            return $this->crmJsonSuccess((new SocialConnectionService())->instagramWorkspace($this->getSalesContext(), 'hide', array(
                'comment_id' => (string) $commentId,
            )), 'Comment hidden.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function instagramEngagementComments()
    {
        try {
            $q = $this->request->getGet() ?: array();
            return $this->crmJsonSuccess((new InstagramEngagementService())->listComments($this->getSalesContext(), is_array($q) ? $q : array()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function instagramEngagementSync()
    {
        try {
            $after = trim((string) ($this->request->getGet('after') ?? ''));
            return $this->crmJsonSuccess((new InstagramEngagementService())->sync($this->getSalesContext(), $after));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function instagramEngagementConvert($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new InstagramEngagementService())->convertComment($this->getSalesContext(), (int) $id, $this->crmPayload()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function instagramEngagementAssign($id = 0)
    {
        try {
            $userId = (int) ($this->crmPayload()['assign_user_id'] ?? 0);
            return $this->crmJsonSuccess((new InstagramEngagementService())->assignComment($this->getSalesContext(), (int) $id, $userId));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function instagramEngagementRules()
    {
        try {
            return $this->crmJsonSuccess(array('items' => (new InstagramEngagementService())->listRules($this->getSalesContext())));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function instagramEngagementSaveRule()
    {
        try {
            $this->assertAutomationOwner();
            return $this->crmJsonSuccess((new InstagramEngagementService())->saveRule($this->getSalesContext(), $this->crmPayload()), 'Comment rule saved. It stays off until you enable it.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function instagramEngagementRuleActive($id = 0)
    {
        try {
            $this->assertAutomationOwner();
            $on = !empty($this->crmPayload()['is_active']);
            return $this->crmJsonSuccess((new InstagramEngagementService())->setRuleActive($this->getSalesContext(), (int) $id, $on));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function instagramEngagementDuplicateRule($id = 0)
    {
        try {
            $this->assertAutomationOwner();
            return $this->crmJsonSuccess((new InstagramEngagementService())->duplicateRule($this->getSalesContext(), (int) $id));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function instagramEngagementDeleteRule($id = 0)
    {
        try {
            $this->assertAutomationOwner();
            return $this->crmJsonSuccess((new InstagramEngagementService())->deleteRule($this->getSalesContext(), (int) $id));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    protected function assertAutomationOwner(): void
    {
        $context = $this->getSalesContext();
        $access = new SalesAccessService();
        if (!empty($context['is_admin']) || $access->can($context, 'sales.*') || $access->can($context, 'settings.manage')) {
            return;
        }
        throw new \RuntimeException('Only an owner or manager can change comment automations.', 403);
    }

    public function socialAccounts()
    {
        try {
            return $this->crmJsonSuccess((new SocialAccountService())->overview($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function socialDisconnect($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new SocialAccountService())->disconnect($this->getSalesContext(), (int) $id));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function facebookPages()
    {
        try {
            return $this->crmJsonSuccess((new SocialAccountService())->facebookPages($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function facebookSelectPage()
    {
        try {
            $pageId = (string) ($this->crmPayload()['page_id'] ?? '');
            return $this->crmJsonSuccess((new SocialAccountService())->selectFacebookPage($this->getSalesContext(), $pageId));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function whatsappStart()
    {
        try {
            return $this->crmJsonSuccess((new SocialAccountService())->beginWhatsApp($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function whatsappComplete()
    {
        try {
            return $this->crmJsonSuccess((new SocialAccountService())->completeWhatsApp($this->getSalesContext(), $this->crmPayload()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function protectSocialTokens()
    {
        try {
            return $this->crmJsonSuccess((new SocialAccountService())->protectTokens($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function instagramAutoReplies()
    {
        try {
            return $this->crmJsonSuccess((new InstagramAutoReplyService())->screen($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function instagramSaveDmAutoReply()
    {
        try {
            return $this->crmJsonSuccess((new InstagramAutoReplyService())->saveDm($this->getSalesContext(), $this->crmPayload()), 'Automatic DM reply saved.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function instagramAutoReplyPreview()
    {
        try {
            $payload = $this->crmPayload();
            return $this->crmJsonSuccess((new InstagramAutoReplyService())->preview(
                $this->getSalesContext(),
                (string) ($payload['channel'] ?? 'dm'),
                (string) ($payload['sample'] ?? '')
            ));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function instagramReplySavedComments()
    {
        try {
            $payload = $this->crmPayload();
            return $this->crmJsonSuccess((new InstagramEngagementService())->queueSavedComments($this->getSalesContext(), !empty($payload['confirm'])));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function instagramMessage()
    {
        try {
            return $this->crmJsonSuccess((new SocialConnectionService())->instagramWorkspace($this->getSalesContext(), 'message', $this->crmPayload()), 'Message sent.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function disconnect($provider = '')
    {
        try {
            return $this->crmJsonSuccess((new SocialConnectionService())->disconnect($this->getSalesContext(), (string) $provider), 'Disconnected.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function snapshot($id = '')
    {
        try {
            return $this->crmJsonSuccess((new SocialCampaignService())->snapshot($this->getSalesContext(), $id));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function prepare($id = '')
    {
        try {
            $result = (new SocialCampaignService())->prepare($this->getSalesContext(), $id, $this->crmPayload(), false);
            return $this->crmJsonSuccess($result, 'Tracking links are ready. Nothing was marked published.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function publish($id = '')
    {
        try {
            $result = (new SocialCampaignService())->prepare($this->getSalesContext(), $id, $this->crmPayload(), true);
            return $this->crmJsonSuccess($result, 'Publish finished. Check each channel status.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }
}
