<?php

namespace App\Controllers\Admin;

use App\Models\AdminUserModel;

/**
 * 로그인한 관리자 본인의 비밀번호 변경
 */
class Account extends AdminController
{
    public function index()
    {
        return $this->render('account', ['title' => '비밀번호 변경', 'active' => '']);
    }

    public function updatePassword()
    {
        $model = new AdminUserModel();
        $user  = $model->find((int) session()->get('admin_id'));
        if (! $user || ! password_verify((string) $this->request->getPost('current_password'), $user['password_hash'])) {
            return $this->failBack('현재 비밀번호가 올바르지 않습니다.');
        }
        $new = (string) $this->request->getPost('new_password');
        if ($error = AdminUser::passwordError($new, (string) $this->request->getPost('new_password_confirm'))) {
            return $this->failBack($error);
        }
        $model->update($user['id'], ['password_hash' => password_hash($new, PASSWORD_DEFAULT)]);

        return $this->done('account', '비밀번호를 변경했습니다.');
    }
}
