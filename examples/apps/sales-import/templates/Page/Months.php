<?php
/**
 * @var int $page
 * @var int $lastPage
 * @var list<array{month: string, monthTotal: int}> $months
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}月の一覧 - 店の売上の取り込み{{ endBlock() }}
{{ setBlock('nav') ~}}<a href="/imports" class="goImportList" title="アプリを開いて最初に出る。">取り込みの一覧</a>
      <a href="/months" class="goMonthList" title="月ごとの合計を見て、開く月を選ぶ。">月の一覧</a>{{ endBlock() }}
<?php if (isset($months, $page, $lastPage)): ?>
<section class="MonthList">
  <h1>月の一覧</h1>
  <?php if ($months === []): ?>
  <p class="empty">まだ売上はありません。取り込みが終わると、ここに月ごとの売上が出ます。</p>
  <?php else: ?>
  <table>
    <thead>
      <tr><th>月</th><th>月の合計</th></tr>
    </thead>
    <tbody>
      <?php foreach ($months as $month): ?>
      <tr><td><a href="/month?month={{h $month['month'] }}" class="goMonth" title="売上の無い月は見つからない。"><span class="month">{{h $month['month'] }}</span></a></td><td><span class="monthTotal">{{h yen($month['monthTotal']) }}</span></td></tr>
      <?php endforeach ?>
    </tbody>
  </table>
  <nav>
    <?php if ($page > 1): ?>
    <a href="/months?page={{h $page - 1 }}" class="goMonthList" title="月ごとの合計を見て、開く月を選ぶ。">前のページ</a>
    <?php endif ?>
    <span class="page">{{h $page }}</span> / <span class="lastPage">{{h $lastPage }}</span>
    <?php if ($page < $lastPage): ?>
    <a href="/months?page={{h $page + 1 }}" class="goMonthList" title="月ごとの合計を見て、開く月を選ぶ。">次のページ</a>
    <?php endif ?>
  </nav>
  <?php endif ?>
</section>
<?php endif ?>
