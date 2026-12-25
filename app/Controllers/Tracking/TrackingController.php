<?php

declare(strict_types=1);

namespace App\Controllers\Tracking;

class TrackingController extends TrackingBaseController
{
    public function demo()
    {
        return view('tracking/demo-tracker');
    }

    public function liveMap()
    {
        return view('tracking/live-map');
    }

    public function session($sessionId = 0)
    {
        return view('tracking/session-history', array(
            'sessionId' => (int) $sessionId,
        ));
    }
}
