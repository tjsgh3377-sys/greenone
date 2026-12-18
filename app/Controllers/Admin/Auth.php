<?php

namespace App\Controllers\Admin;

use App\Models\AdminUserModel;

/**
 * 관리자 로그인 · 로그아웃
 */
class Auth extends AdminController
{
    public function login()
    {
        if (session()->get('admin_id')) {
            return redirect()->to(site_url('admin/dashboard'));
        }

        return $this->render('login', ['title' => '로그인', 'bare' => true]);
    }

    public function doLogin()
    {
        // 무차별 대입 방지: 같은 IP 에서 5분에 10회까지
        if (service('throttler')->check('admin-login-' . md5((string) $this->request->getIPAddress()), 10, MINUTE * 5) === false) {
            return $this->failBack('로그인 시도가 너무 많습니다. 5분 후 다시 시도해 주세요.');
        }
        $username = $this->str('username', 50);
        $password = (string) $this->request->getPost('password');
        $model    = new AdminUserModel();
        $user     = $username !== '' ? $model->where('username', $username)->first() : null;

        if (! $user || ! password_verify($password, $user['password_hash'])) {
            return $this->failBack('아이디 또는 비밀번호가 올바르지 않습니다.');
        }
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $model->update($user['id'], ['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
        }
        session()->regenerate(true);
        session()->set(['admin_id' => (int) $user['id'], 'admin_name' => $user['name'] ?: $user['username']]);
        $model->update($user['id'], ['last_login_at' => date('Y-m-d H:i:s')]);

        return redirect()->to(site_url('admin/dashboard'));
    }

    public function logout()
    {
        session()->destroy();

        return redirect()->to(site_url('admin/login'));
    }
}
