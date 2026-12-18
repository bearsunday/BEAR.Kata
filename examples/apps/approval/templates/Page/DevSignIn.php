<?php
/**
 * @var string $state
 * @var list<\MyVendor\Approval\Service\Auth\Member> $staff
 */
?>
{{ setLayout('layout/Default') }}
<?php if (isset($staff, $state)): ?>
<h1>試用のサインイン</h1>
<p>試すための画面です。誰として入るかを選んでください。</p>
<ul>
<?php foreach ($staff as $member): ?>
  <li><a href="/login-callback?code=<?= (int) $member->userId ?>&amp;state=<?= rawurlencode($state) ?>" class="doSignInAs">{{h $member->name }}{{h $member->isApprover ? '（承認者）' : '' }}</a></li>
<?php endforeach ?>
</ul>
<?php endif ?>
