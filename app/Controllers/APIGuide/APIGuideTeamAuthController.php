<?php

namespace App\Controllers\APIGuide;

/**
 * Password setup and sign-in for API Guide-only customer team users.
 *
 * This controller does not use the E-Factor ERP session and does not
 * create or read ERP user passwords.
 *
 * PHP 7.4.33 compatible.
 */
class APIGuideTeamAuthController extends \CodeIgniter\Controller
{
    protected $helpers = array('url');

    public function login()
    {
        return $this->render(
            'Sign in',
            $this->loginForm('')
        );
    }

    public function authenticate()
    {
        $service = new \App\Services\APIGuide\APIGuideCustomerTeamService();
        $result = $service->authenticate(
            (string) $this->request->getPost('email'),
            (string) $this->request->getPost('password')
        );

        if (empty($result['ok'])) {
            return $this->render(
                'Sign in',
                $this->loginForm((string) ($result['message'] ?? 'Email or password is incorrect.'))
            );
        }

        $session = \Config\Services::session();
        $session->regenerate(true);
        $session->set('ag_team_user_id', (int) ($result['child_id'] ?? 0));

        return redirect()->to(site_url('api-guide'));
    }

    public function accept($token = '')
    {
        return $this->render('E-Factor invitation', $this->efactorInviteNotice());
    }

    public function acceptAdmin($token = '')
    {
        return $this->render('E-Factor invitation', $this->efactorInviteNotice());
    }

    public function savePassword($token = '')
    {
        return $this->render('E-Factor invitation', $this->efactorInviteNotice());
    }

    public function saveAdminPassword($token = '')
    {
        return $this->render('E-Factor invitation', $this->efactorInviteNotice());
    }

    public function logout()
    {
        $session = \Config\Services::session();
        $session->remove('ag_team_user_id');

        return redirect()->to(site_url('api-guide/team/login'));
    }

    protected function loginForm($error)
    {
        $errorHtml = $error !== ''
            ? '<p class="ag-team-error">' . esc($error) . '</p>'
            : '';

        return $errorHtml
            . '<form method="post" action="' . esc(site_url('api-guide/team/login'), 'attr') . '" autocomplete="off">'
            . csrf_field()
            . '<label>Email<input type="email" name="email" required autocomplete="username"></label>'
            . '<label>Password<input type="password" name="password" required autocomplete="current-password"></label>'
            . '<button type="submit">Sign in</button>'
            . '</form>';
    }

    protected function acceptForm($token, $error, $pathPrefix = 'api-guide/team/accept/')
    {
        return $this->efactorInviteNotice($error);
    }

    protected function efactorInviteNotice($error = '')
    {
        $apk = 'https://efactor.tech/scanme/IoEautoApp.apk';
        try {
            $apk = (new \App\Services\APIGuide\APIGuideEfactorIdentityApiService())->apkUrl();
        } catch (\Throwable $e) {
        }
        $errorHtml = trim((string) $error) !== ''
            ? '<p class="ag-team-error">' . esc($error) . '</p>'
            : '';

        return $errorHtml
            . '<p>API Guide invitations no longer use a local password page.</p>'
            . '<p>Download the E-Factor app and sign in or create your account with the email address that received the invitation.</p>'
            . '<p style="margin-top:18px;"><a href="' . esc($apk, 'attr') . '" style="display:inline-block;background:#1d4ed8;color:#fff;text-decoration:none;padding:10px 16px;border-radius:8px;font-weight:700;">Download E-Factor App</a></p>';
    }

    protected function render($title, $body)
    {
        $html = '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>' . esc($title) . '</title>'
            . '<style>body{margin:0;font-family:Segoe UI,sans-serif;background:#f6f4f8;color:#241b31}'
            . '.card{max-width:420px;margin:48px auto;padding:24px;background:#fff;border:1px solid #e6e1ea;border-radius:16px}'
            . 'h1{margin:0 0 16px;font-size:22px}label{display:block;margin:0 0 12px;font-size:12px;font-weight:700}'
            . 'input{display:block;width:100%;margin-top:6px;box-sizing:border-box;height:38px;padding:0 10px;border:1px solid #ddd;border-radius:8px}'
            . 'button{height:38px;padding:0 14px;border:0;border-radius:8px;background:#706fd3;color:#fff;font-weight:700;cursor:pointer}'
            . '.ag-team-error{color:#c83945;font-size:13px;font-weight:700}</style></head><body>'
            . '<main class="card"><h1>' . esc($title) . '</h1>' . $body . '</main></body></html>';

        return $this->response->setBody($html);
    }
}
