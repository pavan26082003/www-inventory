<?php
namespace APIs\V1\dms;

class DmsHealthApiController extends DmsBaseApiController
{
    public function index()
    {
        if ($denied = $this->requireDmsLogin()) { return $denied; }
        $dbOk = false;
        try {
            $dbOk = class_exists('\\Config\\DmsDatabase')
                ? \Config\DmsDatabase::isConnected() || (bool) \Config\DmsDatabase::ci()
                : false;
        } catch (\Throwable $e) { $dbOk = false; }
        return $this->ok(array(
            'module' => 'DMS',
            'status' => 'ok',
            'database' => $dbOk ? 'connected' : 'not_verified',
            'time' => date('c'),
        ));
    }
}
