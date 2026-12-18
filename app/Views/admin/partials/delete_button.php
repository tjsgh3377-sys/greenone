<?php
/**
 * 삭제 버튼 (POST + CSRF, 확인창). 삭제는 소프트 딜리트(deleted_at)로 처리된다.
 * @var string $url @var string $label
 */
?><form class="inline" action="<?= esc($url) ?>" method="post" data-confirm="'<?= esc($label) ?>' 항목을 삭제할까요?"><?= csrf_field() ?><button class="btn sm danger" type="submit">삭제</button></form>
