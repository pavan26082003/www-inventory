<?php

namespace Api\V1\HRMS\RecruitmentV2;

use CodeIgniter\Controller;

/** Explicitly retires legacy writes without deleting historical V2 data. */
class RecruitmentLegacyRetirementController extends Controller
{
    public function retiredApi()
    {
        return $this->response->setStatusCode(410)->setJSON(array(
            'success' => false,
            'message' => 'The legacy Recruitment V2 write workflow is retired. Use the current Recruitment module.',
        ));
    }

    public function retiredPublicApply()
    {
        // Do not accept candidate PII on expired V2 application links.
        $html = '<!doctype html><html lang="en"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>Application link expired</title></head>'
            . '<body style="font:16px system-ui,sans-serif;max-width:38rem;margin:12vh auto;padding:1.5rem;line-height:1.6">'
            . '<h1>This application link is no longer active</h1>'
            . '<p>Please request the current careers or application link from the hiring team. '
            . 'No application has been submitted from this page.</p></body></html>';
        return $this->response->setStatusCode(410)->setContentType('text/html', 'UTF-8')->setBody($html);
    }
}
