<?php
/**
 * @var string $month
 * @var int $monthTotal
 * @var list<array{productName: string, quantity: int, amount: int}> $products
 * @var string|null $message
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}月の売上 - 店の売上の取り込み{{ endBlock() }}
{{ setBlock('nav') ~}}<a href="/months" class="goMonthList" title="月ごとの合計を見て、開く月を選ぶ。">月の一覧</a>{{ endBlock() }}
<?php if (isset($message)): ?>
  {{= render('partial/Message', ['message' => 'その月の売上は見つかりません。']) }}
<?php elseif (isset($month, $monthTotal, $products)): ?>
<section class="Month">
  <h1><span class="month">{{h $month }}</span> の売上</h1>
  <p>月の合計 <span class="monthTotal">{{h yen($monthTotal) }}</span></p>
  <table>
    <thead>
      <tr><th>商品名</th><th>数量</th><th>金額</th></tr>
    </thead>
    <tbody>
      <?php foreach ($products as $product): ?>
      <tr><td class="productName">{{h $product['productName'] }}</td><td class="quantity">{{h $product['quantity'] }}</td><td class="amount">{{h yen($product['amount']) }}</td></tr>
      <?php endforeach ?>
    </tbody>
  </table>
</section>
<?php endif ?>
