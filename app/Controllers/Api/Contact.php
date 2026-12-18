<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\InquiryModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * 문의 접수 API — POST /api/contact (JSON, CSRF 필터 적용)
 * 응답 형식: { status: bool, message: string, data: mixed }
 */
class Contact extends BaseController
{
    public function submit(): ResponseInterface
    {
        $in = $this->request->getJSON(true) ?? $this->request->getPost();
        $in = is_array($in) ? $in : [];

        // 스팸 방지: 사람에게 보이지 않는 칸(website)이 채워져 있으면 접수한 것처럼 응답만 한다.
        if (trim((string) ($in['website'] ?? '')) !== '') {
            return $this->ok(null);
        }

        // 같은 IP 에서 1분에 3건까지
        $throttler = service('throttler');
        if ($throttler->check('contact-' . md5((string) $this->request->getIPAddress()), 3, MINUTE) === false) {
            return $this->fail('잠시 후 다시 시도해 주세요.', 429);
        }

        $data = [
            'lang'         => ($in['lang'] ?? '') === 'en' ? 'en' : 'ko',
            'inquiry_type' => mb_substr(trim((string) ($in['inquiry_type'] ?? '')), 0, 50),
            'name'         => trim((string) ($in['name'] ?? '')),
            'company'      => trim((string) ($in['company'] ?? '')),
            'phone'        => trim((string) ($in['phone'] ?? '')),
            'email'        => trim((string) ($in['email'] ?? '')),
            'product'      => trim((string) ($in['product'] ?? '')),
            'message'      => trim((string) ($in['message'] ?? '')),
            'agree'        => (string) ($in['agree'] ?? ''),
        ];
        $rules = [
            'name'    => 'required|max_length[50]',
            'company' => 'permit_empty|max_length[100]',
            'phone'   => 'permit_empty|max_length[50]',
            'email'   => 'permit_empty|valid_email|max_length[100]',
            'product' => 'permit_empty|max_length[200]',
            'message' => 'required|max_length[5000]',
            'agree'   => 'required|in_list[1,true,on]',
        ];
        $messages = [
            'name'    => ['required' => '이름을 입력해 주세요.'],
            'email'   => ['valid_email' => '이메일 형식이 올바르지 않습니다.'],
            'message' => ['required' => '문의 내용을 입력해 주세요.'],
            'agree'   => ['required' => '개인정보 수집·이용에 동의해 주세요.', 'in_list' => '개인정보 수집·이용에 동의해 주세요.'],
        ];
        if (! $this->validateData($data, $rules, $messages)) {
            return $this->fail(implode(' ', $this->validator->getErrors()), 400, $this->validator->getErrors());
        }
        if ($data['phone'] === '' && $data['email'] === '') {
            return $this->fail('연락받으실 연락처 또는 이메일을 입력해 주세요.', 400);
        }
        unset($data['agree']);
        $data['status']     = 'new';
        $data['ip_address'] = (string) $this->request->getIPAddress();
        $data['user_agent'] = mb_substr((string) $this->request->getUserAgent(), 0, 255);

        $id = (new InquiryModel())->insert($data);
        if (! $id) {
            return $this->fail('문의를 저장하지 못했습니다.', 500);
        }

        return $this->ok(['id' => $id], '문의가 접수되었습니다.');
    }

    private function ok(mixed $data, string $message = '처리되었습니다.'): ResponseInterface
    {
        return $this->response->setJSON(['status' => true, 'message' => $message, 'data' => $data]);
    }

    private function fail(string $message, int $code = 400, mixed $data = null): ResponseInterface
    {
        return $this->response->setStatusCode($code)->setJSON(['status' => false, 'message' => $message, 'data' => $data]);
    }
}
