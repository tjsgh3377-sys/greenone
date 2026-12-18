<?php

namespace App\Controllers\Admin;

use App\Models\AdminUserModel;

/**
 * 관리자 계정 관리 (여러 담당자)
 */
class AdminUser extends AdminController
{
    /** 비밀번호 규칙 검사. 문제없으면 null */
    public static function passwordError(string $pw, string $confirm): ?string
    {
        if (mb_strlen($pw) < 10) {
            return '비밀번호는 10자 이상이어야 합니다.';
        }
        if (! preg_match('/[A-Za-z]/', $pw) || ! preg_match('/\d/', $pw)) {
            return '비밀번호에 영문과 숫자를 함께 넣어 주세요.';
        }
        if ($pw !== $confirm) {
            return '비밀번호 확인이 일치하지 않습니다.';
        }

        return null;
    }

    public function index()
    {
        return $this->render('admin_user_list', [
            'title' => '관리자 계정', 'active' => 'admin-users',
            'users' => (new AdminUserModel())->orderBy('id', 'ASC')->findAll(),
            'me'    => (int) session()->get('admin_id'),
        ]);
    }

    public function create()
    {
        return $this->render('admin_user_form', ['title' => '관리자 추가', 'active' => 'admin-users', 'user' => null]);
    }

    public function store()
    {
        $username = $this->str('username', 50);
        $model    = new AdminUserModel();
        if (! preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
            return $this->failBack('아이디는 영문 소문자·숫자·. _ - 로 3~50자입니다.');
        }
        if ($model->withDeleted()->where('username', $username)->countAllResults() > 0) {
            return $this->failBack('이미 사용 중인 아이디입니다.');
        }
        $pw = (string) $this->request->getPost('password');
        if ($error = self::passwordError($pw, (string) $this->request->getPost('password_confirm'))) {
            return $this->failBack($error);
        }
        $model->insert(['username' => $username, 'name' => $this->str('name', 50), 'password_hash' => password_hash($pw, PASSWORD_DEFAULT)]);

        return $this->done('admin-users', '관리자를 추가했습니다.');
    }

    public function edit(int $id)
    {
        $user = (new AdminUserModel())->find($id) ?? $this->notFound();

        return $this->render('admin_user_form', ['title' => '관리자 수정', 'active' => 'admin-users', 'user' => $user]);
    }

    public function update(int $id)
    {
        $model = new AdminUserModel();
        $model->find($id) ?? $this->notFound();
        $row = ['name' => $this->str('name', 50)];
        $pw  = (string) $this->request->getPost('password');
        if ($pw !== '') {
            if ($error = self::passwordError($pw, (string) $this->request->getPost('password_confirm'))) {
                return $this->failBack($error);
            }
            $row['password_hash'] = password_hash($pw, PASSWORD_DEFAULT);
        }
        $model->update($id, $row);

        return $this->done('admin-users', '관리자 정보를 수정했습니다.');
    }

    public function delete(int $id)
    {
        $model = new AdminUserModel();
        if ($id === (int) session()->get('admin_id')) {
            return $this->failBack('로그인한 본인 계정은 삭제할 수 없습니다.');
        }
        if ($model->countAllResults() <= 1) {
            return $this->failBack('마지막 관리자 계정은 삭제할 수 없습니다.');
        }
        $model->delete($id);

        return $this->done('admin-users', '관리자 계정을 삭제했습니다.');
    }
}
