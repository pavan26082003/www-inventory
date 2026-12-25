<?php

namespace App\Controllers\Home;

class HomeController extends HomeBaseController
{
    public function index()
    {
        return $this->renderHomeShell(
            $this->getSalesBaseViewData(array(
                'page_title' => 'Home',
                'active_module' => 'home',
                'default_hash' => '#home',
            ))
        );
    }

    public function context()
    {
        $ctx = $this->getSalesContext();
        $ctx['module'] = 'home';
        return $this->homeJsonSuccess($ctx, 'Home context loaded.');
    }
}
