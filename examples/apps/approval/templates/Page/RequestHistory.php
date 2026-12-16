<?php
/**
 * @var string $requestId
 * @var list<array{decision: string, approverName: string, comment: string|null, decidedAt: string}> $decisions
 * @var string|null $message
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}判断の履歴 - 承認ワークフロー{{ endBlock() }}
<?php if (isset($message)): ?>
  {{= render('partial/Message') }}
<?php elseif (isset($requestId, $decisions)): ?>
<section class="History">
  <h1>判断の履歴</h1>
  <?php if ($decisions === []): ?>
    <p class="empty">判断はまだありません</p>
  <?php else: ?>
    <ul>
      <?php foreach ($decisions as $decision): ?>
        <li>
          <span class="decision">{{h decisionWord($decision['decision']) }}</span>
          <span class="approverName">{{h $decision['approverName'] }}</span>
          <time class="decidedAt" datetime="{{h $decision['decidedAt'] }}">{{h japanTime($decision['decidedAt']) }}</time>
          <?php if ($decision['comment'] !== null): ?>
            <p class="comment">{{h $decision['comment'] }}</p>
          <?php endif ?>
        </li>
      <?php endforeach ?>
    </ul>
  <?php endif ?>
  <nav>
    <a href="/request?requestId={{h $requestId }}" class="goRequest" title="Open my request">稟議へ</a>
    <a href="/review?requestId={{h $requestId }}" class="goReview" title="Review a request">審査へ</a>
  </nav>
</section>
<?php endif ?>
