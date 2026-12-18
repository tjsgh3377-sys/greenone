<?php

namespace App\Commands;

use App\Models\AdminUserModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * 첫 관리자 계정 만들기
 *
 *   php spark admin:create 아이디 "이름"
 *
 * 임시 비밀번호를 만들어 한 번만 보여 준다. 로그인 후 [비밀번호 변경]에서 바로 바꾼다.
 */
class AdminCreate extends BaseCommand
{
    protected $group       = 'GreenOne';
    protected $name        = 'admin:create';
    protected $description = '관리자 계정을 만들고 임시 비밀번호를 표시합니다.';
    protected $usage       = 'admin:create <username> [name]';
    protected $arguments   = ['username' => '로그인 아이디 (영문 소문자·숫자·. _ -)', 'name' => '표시 이름 (선택)'];

    public function run(array $params)
    {
        $username = strtolower(trim((string) ($params[0] ?? CLI::prompt('아이디'))));
        if (! preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
            CLI::error('아이디는 영문 소문자·숫자·. _ - 로 3~50자입니다.');

            return EXIT_ERROR;
        }
        $model = new AdminUserModel();
        if ($model->withDeleted()->where('username', $username)->countAllResults() > 0) {
            CLI::error('이미 있는 아이디입니다: ' . $username);

            return EXIT_ERROR;
        }
        $password = $this->tempPassword();
        $model->insert(['username' => $username, 'name' => (string) ($params[1] ?? $username), 'password_hash' => password_hash($password, PASSWORD_DEFAULT)]);

        CLI::write('관리자 계정을 만들었습니다.', 'green');
        CLI::write('  아이디       : ' . $username);
        CLI::write('  임시 비밀번호: ' . $password, 'yellow');
        CLI::write('  /admin/login 에서 로그인한 뒤 [비밀번호 변경]에서 바로 바꿔 주세요. 이 비밀번호는 다시 표시되지 않습니다.');

        return EXIT_SUCCESS;
    }

    private function tempPassword(): string
    {
        $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $pw = '';
            for ($i = 0; $i < 14; $i++) {
                $pw .= $chars[random_int(0, strlen($chars) - 1)];
            }
        } while (! preg_match('/[A-Za-z]/', $pw) || ! preg_match('/\d/', $pw));

        return $pw;
    }
}
