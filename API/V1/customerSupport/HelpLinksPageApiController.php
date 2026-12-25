<?php

namespace Api\V1\customerSupport;

/**
 * Session or portal action controller.
 * URLs and permissions stay on the existing Customer Support routes.
 * PHP 7.4.33 compatible.
 */
class HelpLinksPageApiController extends CustomerHelpController
{

    public function question()
    {
        return $this->submit('Question');
    }

    public function complaint()
    {
        return $this->submit('Complaint');
    }

    public function feedback()
    {
        return $this->submit('Feedback');
    }
}
