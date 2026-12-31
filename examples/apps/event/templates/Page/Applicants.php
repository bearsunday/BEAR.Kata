<?php
/**
 * @var string $eventId
 * @var string $title
 * @var list<array{attendeeName: string, email: string, appliedAt: string}> $applicants
 * @var string|null $message
 */
?>
{{ setLayout('layout/Organizer') }}
<?php if (isset($message)): ?>
  {{= render('partial/Message', ['messages' => [$message], 'forOrganizers' => true]) }}
<?php else: ?>
{{ setBlock('title') ~}}申し込んだ人: {{h $title }} - イベントの管理{{ endBlock() }}
<section class="ApplicantList">
  <span class="eventId" hidden>{{h $eventId }}</span>
  <h1>申し込んだ人</h1>
  <?php if ($applicants === []): ?>
    <p><span class="title">{{h $title }}</span></p>
    <p class="empty">申し込んだ人はまだいません。</p>
  <?php else: ?>
    <p><span class="title">{{h $title }}</span>：{{h count($applicants) }} 人</p>
    <p><a href="/applicants-csv?eventId={{h $eventId }}" class="goApplicantCsv">表計算ソフト用のファイル（CSV）で受け取る</a></p>
    <table>
      <thead><tr><th>名前</th><th>メールアドレス</th><th>申し込んだ日時</th></tr></thead>
      <tbody>
        <?php foreach ($applicants as $applicant): ?>
          <tr>
            <td class="attendeeName">{{h $applicant['attendeeName'] }}</td>
            <td class="email">{{h $applicant['email'] }}</td>
            <td><time class="appliedAt" datetime="{{h $applicant['appliedAt'] }}">{{h japanTime($applicant['appliedAt']) }}</time></td>
          </tr>
        <?php endforeach ?>
      </tbody>
    </table>
  <?php endif ?>
  <p><a href="/organizer-event?eventId={{h $eventId }}" class="goOrganizerEvent">イベントに戻る</a></p>
</section>
<?php endif ?>
