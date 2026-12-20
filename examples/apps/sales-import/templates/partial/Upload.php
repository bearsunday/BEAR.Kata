<form method="post" action="/imports" enctype="multipart/form-data" class="doUploadSales">
  {{= csrfField() }}
  <label>売上の CSV <input type="file" name="salesFile" accept=".csv" class="salesFile" required></label>
  <button type="submit" title="受け付けて、待っている状態の取り込みを作る。取り込みはあとで行う。">売上の CSV を上げる</button>
</form>
