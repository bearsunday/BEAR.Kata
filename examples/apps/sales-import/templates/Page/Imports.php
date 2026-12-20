<?php
/**
 * @var int $page
 * @var int $lastPage
 * @var list<array{importId: string, fileName: string, uploadedAt: string, importStatus: string, importedCount: int|null, duplicateCount: int|null, failedCount: int|null}> $imports
 * @var string|null $reason
 */
$refusals = [
    'noFile' => 'ファイルが選ばれていません。',
    'notCsv' => 'CSV のファイルではありません。',
    'empty' => 'ファイルが空です。',
    'badHeader' => '1 行目の見出しが違います。売上日,レシート番号,明細番号,商品名,数量,金額 の順にしてください。',
    'tooLarge' => '1 万行か 2MB を超えています。分けて上げてください。',
];
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}取り込みの一覧 - 店の売上の取り込み{{ endBlock() }}
{{ setBlock('nav') ~}}<a href="/imports" class="goImportList" title="アプリを開いて最初に出る。">取り込みの一覧</a>
      <a href="/months" class="goMonthList" title="月ごとの合計を見て、開く月を選ぶ。">月の一覧</a>{{ endBlock() }}
<?php if (isset($reason)): ?>
  {{= render('partial/Message', ['message' => $refusals[$reason] ?? $refusals['notCsv']]) }}
<?php elseif (isset($imports, $page, $lastPage)): ?>
<section class="ImportList">
  <h1>取り込みの一覧</h1>

  {{= render('partial/Upload') }}

  <?php if ($imports === []): ?>
  <p class="empty">まだ取り込みはありません。レジから出した売上の CSV を上げてください。</p>
  <?php else: ?>
  <table>
    <thead>
      <tr><th>ファイル名</th><th>上げた日時</th><th>状態</th><th>取り込んだ行</th><th>取り込み済みだった行</th><th>取り込めなかった行</th></tr>
    </thead>
    <tbody>
      <?php foreach ($imports as $import): ?>
      <tr>
        <td><span class="importId" hidden>{{h $import['importId'] }}</span><a href="/import?importId={{h $import['importId'] }}" class="goImport" title="取り込みの結果を見る"><span class="fileName">{{h $import['fileName'] }}</span></a></td>
        <td><time class="uploadedAt" datetime="{{h $import['uploadedAt'] }}">{{h japanTime($import['uploadedAt']) }}</time></td>
        <td><span class="importStatus">{{h statusWord($import['importStatus']) }}</span></td>
        <?php if ($import['importStatus'] === 'finished'): ?>
        <td><span class="importedCount">{{h $import['importedCount'] }}</span></td>
        <td><span class="duplicateCount">{{h $import['duplicateCount'] }}</span></td>
        <td><span class="failedCount">{{h $import['failedCount'] }}</span></td>
        <?php else: ?>
        <td></td><td></td><td></td>
        <?php endif ?>
      </tr>
      <?php endforeach ?>
    </tbody>
  </table>

  <nav>
    <?php if ($page > 1): ?>
    <a href="/imports?page={{h $page - 1 }}" class="goImportList" title="アプリを開いて最初に出る。">前のページ</a>
    <?php endif ?>
    <span class="page">{{h $page }}</span> / <span class="lastPage">{{h $lastPage }}</span>
    <?php if ($page < $lastPage): ?>
    <a href="/imports?page={{h $page + 1 }}" class="goImportList" title="アプリを開いて最初に出る。">次のページ</a>
    <?php endif ?>
  </nav>
  <?php endif ?>
</section>
<?php endif ?>
