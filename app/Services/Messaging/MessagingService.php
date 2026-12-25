<?php

namespace App\Services\Messaging;

use App\Models\Messaging\MessageModel;

/**
 * Application service boundary for host modules and API controllers.
 * Build 01 delegates to the parity-preserving central MessageModel.
 *
 * PHP 7.4 compatible.
 */
class MessagingService
{
    /** @var MessageModel */
    private $model;

    public function __construct(?MessageModel $model = null)
    {
        $this->model = $model ?: new MessageModel();
    }

    public function model(): MessageModel
    {
        return $this->model;
    }
}
