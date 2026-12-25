<?php
namespace App\Services\Messaging;
use App\Models\Messaging\MessageModel;
class MessageService
{
    private $model;
    public function __construct(?MessageModel $model = null) { $this->model = $model ?: new MessageModel(); }
    public function model(): MessageModel { return $this->model; }
}
