<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ setBlock('title') ~}}Approval{{= getBlock() ~}}</title>
  <link rel="stylesheet" href="/css/level3.css">
</head>
<body>
  <header>
    <a href="/">Approval</a>
    <nav>
      <?php if ($this->signedInName() !== null): ?>
        <a href="/requests" class="goRequestList" title="See my requests">See my requests</a>
        <?php if ($this->isApprover()): ?>
          <a href="/approvals" class="goApprovalQueue" title="See requests waiting for me">See requests waiting for me</a>
        <?php endif ?>
        <form method="post" action="/logout" class="doSignOut">
          {{= csrfField() }}
          <span class="userName">{{h $this->signedInName() }}</span>
          <button type="submit" title="Sign out">Sign out</button>
        </form>
      <?php else: ?>
        <a href="/login" class="goSignIn" title="Sign in">Sign in</a>
      <?php endif ?>
    </nav>
  </header>
  <main>
    {{= getContent() }}
  </main>
</body>
</html>
