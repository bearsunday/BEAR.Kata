<?php
/**
 * @var string $importId
 * @var string $fileName
 * @var string $uploadedAt
 * @var string $importStatus
 * @var int|null $importedCount
 * @var int|null $duplicateCount
 * @var int|null $failedCount
 * @var list<array{rowNumber: int, rowText: string, failReason: string}> $failedRows
 * @var string|null $message
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}取り込みの結果 - 店の売上の取り込み{{ endBlock() }}
<?php if (isset($message)): ?>
  {{= render('partial/Message', ['message' => 'その取り込みは見つかりません。']) }}
<?php elseif (isset($importId, $fileName, $uploadedAt, $importStatus, $failedRows)): ?>
<section class="Import">
  <span class="importId" hidden>{{h $importId }}</span>
  <h1 class="fileName">{{h $fileName }}</h1>
  <?php if ($importStatus === 'waiting'): ?>
  <p class="importStatus">受け付けました。取り込みは 5 分おきに、上げた順に行います。</p>
  <?php elseif ($importStatus === 'running'): ?>
  <p class="importStatus">取り込み中です。終わると、メールでお知らせします。</p>
  <?php elseif ($importedCount === 0 && $failedCount === 0 && $duplicateCount > 0): ?>
  <p class="duplicateCount">このファイルの行は、すべて取り込み済みでした。</p>
  <?php endif ?>
  <dl>
    <dt>上げた日時</dt>
    <dd><time class="uploadedAt" datetime="{{h $uploadedAt }}">{{h japanTime($uploadedAt) }}</time></dd>
    <dt>状態</dt>
    <dd class="importStatus">{{h statusWord($importStatus) }}</dd>
    <?php if ($importStatus === 'finished'): ?>
    <dt>取り込んだ行</dt>
    <dd class="importedCount">{{h $importedCount }}</dd>
    <dt>取り込み済みだった行</dt>
    <dd class="duplicateCount">{{h $duplicateCount }}</dd>
    <dt>取り込めなかった行</dt>
    <dd class="failedCount">{{h $failedCount }}</dd>
    <?php endif ?>
  </dl>
  <?php if ($importStatus === 'finished'): ?>

  <h2>取り込めなかった行</h2>
  <?php if ($failedRows === []): ?>
  <p class="empty">取り込めなかった行はありません。</p>
  <?php else: ?>
  <table>
    <thead>
      <tr><th>何行目</th><th>その行の中身</th><th>理由</th></tr>
    </thead>
    <tbody>
      <?php foreach ($failedRows as $row): ?>
      <tr>
        <td class="rowNumber">{{h $row['rowNumber'] }}</td>
        <td><code class="rowText">{{h $row['rowText'] }}</code></td>
        <td class="failReason">{{h $row['failReason'] }}</td>
      </tr>
      <?php endforeach ?>
    </tbody>
  </table>
  <?php endif ?>

  <form method="post" action="/import-cancel" class="doCancelImport">
    {{= csrfField() }}
    <input type="hidden" name="importId" value="{{h $importId }}" class="importId">
    <p>取り消すと、この取り込みで入った売上が、月の売上から消えます。元に戻せません。</p>
    <button type="submit" title="終わった取り込みだけ。その取り込みで入った売上を月の売上から消し、取り込みも消す。元に戻せない。">取り込みを取り消す</button>
  </form>
  <?php endif ?>
</section>
<?php endif ?>
