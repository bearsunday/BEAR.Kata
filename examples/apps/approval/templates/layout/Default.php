<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ setBlock('title') ~}}承認ワークフロー{{= getBlock() ~}}</title>
  <link rel="stylesheet" href="/css/level2.css">
</head>
<body>
  <header>
    <a href="/requests">承認ワークフロー</a>
    <nav>
      <?php if ($this->signedInName() !== null): ?>
        <a href="/requests" class="goMyRequestList" title="List my requests">自分の稟議</a>
        <?php if ($this->isApprover()): ?>
          <a href="/inbox" class="goApprovalInbox" title="Open my approval inbox">承認待ち</a>
        <?php endif ?>
        <form method="post" action="/logout">
          {{= csrfField() }}
          <span class="userName">{{h $this->signedInName() }}</span>
          <button type="submit" title="Sign out">サインアウト</button>
        </form>
      <?php else: ?>
        <a href="/login" title="Sign in">サインイン</a>
      <?php endif ?>
    </nav>
  </header>
  <main>
    {{= getContent() }}
  </main>
  <footer>承認ワークフロー</footer>
</body>
</html>
