<?php

namespace Api\V1\customerSupport;

/**
 * Session or portal action controller.
 * URLs and permissions stay on the existing Customer Support routes.
 * PHP 7.4.33 compatible.
 */
class EmailTemplatesApiController extends EmailTemplateController
{
    /**
     * Mailbox choices for the template editor. Credentials are not included.
     *
     * @return array
     */
    public static function mailboxChoices()
    {
        $mailboxes = array();
        foreach ((new \App\Services\CustomerSupport\EmailChannelService())->getMailboxes() as $mailbox) {
            $mailboxes[] = array(
                'id' => (int) $mailbox['id'],
                'email_address' => isset($mailbox['email_address']) ? (string) $mailbox['email_address'] : '',
                'display_name' => isset($mailbox['display_name']) ? (string) $mailbox['display_name'] : '',
                'is_default' => !empty($mailbox['is_default']) ? 1 : 0
            );
        }

        return $mailboxes;
    }

    public function save()
    {
        if (!$this->canManage()) {
            return redirect()->to(site_url('customer-support/email/templates'))
                ->with('customer_support_error', 'Access denied.');
        }
        $this->requireCustomerSupportBrandId();
        try {
            $id = $this->service()->save($this->request->getPost() ?: array(), $this->actorId());
            return redirect()->to(site_url('customer-support/email/templates/' . $id . '/edit'))
                ->with('customer_support_success', 'Template saved. It is not sent automatically.');
        } catch (\Throwable $e) {
            $back = (int) $this->request->getPost('id');
            $url = $back > 0
                ? site_url('customer-support/email/templates/' . $back . '/edit')
                : site_url('customer-support/email/templates/new');
            return redirect()->to($url)->with('customer_support_error', $e->getMessage());
        }
    }

    public function duplicate($id)
    {
        if (!$this->canManage()) {
            return $this->deny();
        }
        $this->requireCustomerSupportBrandId();
        try {
            $copy = $this->service()->duplicate((int) $id, $this->actorId());
            return redirect()->to(site_url('customer-support/email/templates/' . $copy . '/edit'))
                ->with('customer_support_success', 'A draft copy was created. It is not the default.');
        } catch (\Throwable $e) {
            return redirect()->to(site_url('customer-support/email/templates'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function setDefault($id)
    {
        if (!$this->canManage()) {
            return $this->deny();
        }
        $this->requireCustomerSupportBrandId();
        try {
            $this->service()->setDefault((int) $id);
            return redirect()->to(site_url('customer-support/email/templates'))
                ->with('customer_support_success', 'Published default updated. No email was sent.');
        } catch (\Throwable $e) {
            return redirect()->to(site_url('customer-support/email/templates'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function status($id)
    {
        if (!$this->canManage()) {
            return $this->deny();
        }
        $this->requireCustomerSupportBrandId();
        try {
            $this->service()->setStatus((int) $id, (string) $this->request->getPost('status'));
            return redirect()->to(site_url('customer-support/email/templates'))
                ->with('customer_support_success', 'Template status updated. No email was sent.');
        } catch (\Throwable $e) {
            return redirect()->to(site_url('customer-support/email/templates'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function delete($id)
    {
        if (!$this->canManage()) {
            return $this->deny();
        }
        $this->requireCustomerSupportBrandId();
        try {
            $wasDefault = $this->service()->delete((int) $id);
            $message = $wasDefault
                ? 'Default template removed. Acknowledgements use the existing mailbox wording again.'
                : 'Template deleted.';
            return redirect()->to(site_url('customer-support/email/templates'))
                ->with('customer_support_success', $message);
        } catch (\Throwable $e) {
            return redirect()->to(site_url('customer-support/email/templates'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function sendTest($id)
    {
        if (!$this->canManage() || !$this->canCustomerSupport('email.process')) {
            return $this->deny();
        }
        $this->requireCustomerSupportBrandId();
        $input = $this->request->getPost() ?: array();
        $template = (int) $id > 0 ? $this->service()->find((int) $id) : null;
        if (!$template) {
            $template = array(
                'id' => 0,
                'event_key' => isset($input['event_key']) ? (string) $input['event_key'] : 'ticket.created'
            );
        }
        $event = EmailTemplateCatalog::find(isset($input['event_key']) ? (string) $input['event_key'] : (isset($template['event_key']) ? $template['event_key'] : ''));
        if (trim(isset($input['subject']) ? (string) $input['subject'] : '') !== '' || trim(isset($input['body_html']) ? (string) $input['body_html'] : '') !== '') {
            $template = array_merge($template, array(
                'subject' => (string) $input['subject'],
                'body_html' => (string) $input['body_html'],
                'event_key' => $event ? $event['key'] : $template['event_key'],
                'use_company_branding' => !empty($input['use_company_branding']) ? 1 : 0,
                'logo_mode' => isset($input['logo_mode']) ? (string) $input['logo_mode'] : 'brand',
                'logo_asset_id' => isset($input['logo_asset_id']) ? (int) $input['logo_asset_id'] : 0,
                'display_name_mode' => isset($input['display_name_mode']) ? (string) $input['display_name_mode'] : 'brand',
                'custom_display_name' => isset($input['custom_display_name']) ? (string) $input['custom_display_name'] : '',
                'header_title' => isset($input['header_title']) ? (string) $input['header_title'] : '',
                'accent_color' => isset($input['accent_color']) ? (string) $input['accent_color'] : '',
                'button_color' => isset($input['button_color']) ? (string) $input['button_color'] : '',
                'footer_text' => isset($input['footer_text']) ? (string) $input['footer_text'] : '',
                'show_header' => !empty($input['show_header']) ? 1 : 0,
                'show_footer' => !empty($input['show_footer']) ? 1 : 0,
                'logo_width' => isset($input['logo_width']) ? (int) $input['logo_width'] : 28,
                'logo_height' => isset($input['logo_height']) ? (int) $input['logo_height'] : 28,
                'outer_background_color' => isset($input['outer_background_color']) ? (string) $input['outer_background_color'] : '',
                'email_background_color' => isset($input['email_background_color']) ? (string) $input['email_background_color'] : '',
                'header_image_asset_id' => isset($input['header_image_asset_id']) ? (int) $input['header_image_asset_id'] : 0,
                'footer_image_asset_id' => isset($input['footer_image_asset_id']) ? (int) $input['footer_image_asset_id'] : 0,
                'content_blocks' => isset($input['content_blocks']) ? (string) $input['content_blocks'] : '',
                'preview_asset_ids' => $this->postedAssetIds($input),
                'pdf_include' => isset($input['pdf_include']) && is_array($input['pdf_include']) ? $input['pdf_include'] : array()
            ));
        }
        try {
            $rendered = $this->service()->compose(
                $template,
                $this->service()->sampleContext($event ? $event['audience'] : 'customer'),
                true
            );
            (new \App\Services\CustomerSupport\EmailChannelService())->deliverRenderedMessage(
                (string) $this->request->getPost('to_email'),
                '[Template test] ' . $rendered['subject'],
                $rendered['html'],
                $rendered['text'],
                (int) $this->request->getPost('mailbox_id')
            );
            return redirect()->to($this->editorUrl((int) $id))
                ->with('customer_support_success', 'The mailbox accepted the test message. That does not confirm it reached the inbox, and no ticket was created.');
        } catch (\Throwable $e) {
            return redirect()->to($this->editorUrl((int) $id))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function preview()
    {
        if (!$this->canCustomerSupport('email.view')) {
            return $this->response->setStatusCode(403)->setJSON(array('error' => 'Access denied.'));
        }
        $this->requireCustomerSupportBrandId();
        try {
            $input = $this->request->getPost() ?: array();
            $event = EmailTemplateCatalog::find(isset($input['event_key']) ? (string) $input['event_key'] : '');
            $template = array(
                'id' => isset($input['id']) ? (int) $input['id'] : 0,
                'event_key' => $event ? $event['key'] : 'ticket.created',
                'subject' => isset($input['subject']) ? (string) $input['subject'] : '',
                'body_html' => isset($input['body_html']) ? (string) $input['body_html'] : '',
                'use_company_branding' => !empty($input['use_company_branding']) ? 1 : 0,
                'logo_mode' => isset($input['logo_mode']) ? (string) $input['logo_mode'] : 'brand',
                'logo_asset_id' => isset($input['logo_asset_id']) ? (int) $input['logo_asset_id'] : 0,
                'display_name_mode' => isset($input['display_name_mode']) ? (string) $input['display_name_mode'] : 'brand',
                'custom_display_name' => isset($input['custom_display_name']) ? (string) $input['custom_display_name'] : '',
                'header_title' => isset($input['header_title']) ? (string) $input['header_title'] : '',
                'accent_color' => isset($input['accent_color']) ? (string) $input['accent_color'] : '',
                'button_color' => isset($input['button_color']) ? (string) $input['button_color'] : '',
                'footer_text' => isset($input['footer_text']) ? (string) $input['footer_text'] : '',
                'show_header' => !empty($input['show_header']) ? 1 : 0,
                'show_footer' => !empty($input['show_footer']) ? 1 : 0,
                'logo_width' => isset($input['logo_width']) ? (int) $input['logo_width'] : 28,
                'logo_height' => isset($input['logo_height']) ? (int) $input['logo_height'] : 28,
                'outer_background_color' => isset($input['outer_background_color']) ? (string) $input['outer_background_color'] : '',
                'email_background_color' => isset($input['email_background_color']) ? (string) $input['email_background_color'] : '',
                'header_image_asset_id' => isset($input['header_image_asset_id']) ? (int) $input['header_image_asset_id'] : 0,
                'footer_image_asset_id' => isset($input['footer_image_asset_id']) ? (int) $input['footer_image_asset_id'] : 0,
                'content_blocks' => isset($input['content_blocks']) ? (string) $input['content_blocks'] : '',
                'preview_asset_ids' => $this->postedAssetIds($input),
                'pdf_include' => isset($input['pdf_include']) && is_array($input['pdf_include']) ? $input['pdf_include'] : array()
            );
            $audience = $event ? $event['audience'] : 'customer';
            $rendered = $this->service()->compose($template, $this->service()->sampleContext($audience), true);
            if (!empty($rendered['preview_html'])) {
                $rendered['html'] = $rendered['preview_html'];
            }
            unset($rendered['preview_html']);
            return $this->response->setJSON($rendered);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(422)->setJSON(array('error' => $e->getMessage()));
        }
    }

    public function upload()
    {
        if (!$this->canManage()) {
            return $this->response->setStatusCode(403)->setJSON(array('error' => 'Access denied.'));
        }
        $this->requireCustomerSupportBrandId();
        try {
            $file = $this->request->getFile('file');
            if (!$file) {
                throw new \RuntimeException('Choose a file.');
            }
            $id = $this->service()->storeUpload(
                (int) $this->request->getPost('template_id'),
                (string) $this->request->getPost('kind'),
                array(
                    'tmp_name' => $file->getTempName(),
                    'name' => $file->getClientName(),
                    'size' => $file->getSize(),
                    'error' => $file->getError()
                ),
                $this->actorId()
            );
            $asset = $this->service()->authorizedFile($id);
            return $this->response->setJSON(array(
                'id' => $id,
                'name' => $asset ? $asset['original_name'] : '',
                'kind' => $asset ? $asset['kind'] : '',
                'size' => $asset ? (int) $asset['byte_size'] : 0,
                'width' => $asset && isset($asset['width']) ? (int) $asset['width'] : 0,
                'height' => $asset && isset($asset['height']) ? (int) $asset['height'] : 0,
                'url' => site_url('customer-support/email/templates/assets/' . $id)
            ));
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(422)->setJSON(array('error' => $e->getMessage()));
        }
    }

    public function asset($id)
    {
        if (!$this->canCustomerSupport('email.view')) {
            return $this->response->setStatusCode(403)->setBody('Access denied.');
        }
        $this->requireCustomerSupportBrandId();
        $asset = $this->service()->authorizedFile((int) $id);
        if (!$asset) {
            return $this->response->setStatusCode(404)->setBody('Not found.');
        }
        return $this->response
            ->setHeader('Content-Type', $asset['mime_type'])
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Content-Disposition', ($asset['kind'] === 'pdf' ? 'attachment' : 'inline') . '; filename="' . str_replace('"', '', $asset['original_name']) . '"')
            ->setBody(file_get_contents($asset['absolute_path']));
    }

    public function removeAsset($id)
    {
        if (!$this->canManage()) {
            return $this->deny();
        }
        $this->requireCustomerSupportBrandId();
        $templateId = (int) $this->request->getPost('template_id');
        try {
            $this->service()->removeAsset((int) $id);
        } catch (\Throwable $e) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(422)->setJSON(array('error' => $e->getMessage()));
            }
            return redirect()->to($this->editorUrl($templateId))->with('customer_support_error', $e->getMessage());
        }
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(array('ok' => true));
        }
        return redirect()->to($this->editorUrl($templateId))->with('customer_support_success', 'Attachment removed.');
    }
}
