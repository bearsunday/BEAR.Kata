# `admin-prg-form`

**管理画面の一覧・作成・編集・削除を、PRGのformで作る** · [← 索引に戻る](../index.md)

- **Category:** HTML / Page
- **Status:** `showcase`
- **Aliases:** admin form, admin CRUD, 管理画面, 一覧・作成・編集・削除, 409 Conflict, PRG, Post Redirect Get, form validation, author scoped admin, write UI, フォーム, 303 See Other, バリデーション再描画, 422
- **Manual:** https://bearsunday.github.io/manuals/1.0/en/form.html
- **Use when:** HTML formからApp Resourceのwrite APIを呼び、成功時にredirectしたい。1つのentityの管理画面をひとそろい作りたい。

## 例

手本はカテゴリーの管理画面。項目が多く、作成と更新で受ける値が違うformは、記事の画面（[`Page/Admin/Article`](../src/Resource/Page/Admin/Article.php)）を見る。

### 画面のひとそろい

| 画面 | class / URL | verb | 成功したら |
|---|---|---|---|
| 一覧 | `Admin\Categories` `/admin/categories` | GET | — |
| 作成と編集 | `Admin\Category` `/admin/category`（編集は `?id=`） | GET, POST | 303 → `/admin/category?id=…&saved=created`（更新は `updated`） |
| 削除の確認と実行 | `Admin\CategoryDelete` `/admin/category-delete?id=` | GET, POST | 303 → `/admin/categories?deleted=1` |

作るのは `alps.json` に遷移がある画面だけ。タグには `doUpdateTag` が無いので、編集の画面も無い。

### Form POST受け口

HTML formはGET/POSTのみなのでeditも `onPost` で受け、`id` の有無でcreate/updateを分岐する。入力の誤りは422、DBが断った書き込み（重複など）は409で、同じformを `errors` 付きで再描画する:

```php
#[SameOrigin]
#[CsrfToken]
public function onPost(
    int|null $id = null,
    string $slug = '',
    string $name = '',
    string $description = '',
    string $parentId = '',
): static {
    $this->admin->user();
    $category = $id === null ? null : $this->category->item($id);
    if ($id !== null && $category === null) {
        return $this->notFound();
    }

    $values = [/* ...trimし、空の任意項目はnullにする */];

    try {
        $id = $this->save($category, $values);
        if ($id === null) {
            return $this->notFound();
        }
    } catch (ValidationException $e) {
        $this->code = 422;

        return $this->form($category, $values, $e->errors);
    } catch (PDOException $e) {
        $status = $this->errorMapper->status($e);
        if ($status === null) {
            throw $e;
        }

        $this->code = $status;

        return $this->form($category, $values, ['_global' => [$this->errorMapper->message($e, $status)]]);
    }

    $this->code = StatusCode::SEE_OTHER;
    $this->headers[ResponseHeader::LOCATION] = '/admin/category?id=' . $id . '&saved=' . ($category === null ? 'created' : 'updated');
    $this->body = [];

    return $this;
}
```

包むApp Resourceの書き込みが `#[Transactional]` なら、DBの例外は `RollbackException` に包まれて届く。記事の画面はそちらをcatchしている。

### 書き込みはApp Resource

```php
private function save(CategoryEntity|null $category, array $values): int|null
{
    if ($category === null) {
        $created = $this->resource->post('app://self/category', $values);

        return (int) $created->body['id'];
    }

    unset($values['slug']);
    $updated = $this->resource->put('app://self/category', ['id' => $category->id] + $values);

    return $updated->code === StatusCode::NOT_FOUND ? null : $category->id;
}
```

読んでから書くまでの間に、ほかの人が消すことがある。App Resourceの404を見ずに303を返すと、消えた行を「更新した」と伝えてしまう。

### Delete

GETで確認の画面を出し、POSTで消す。まだ使われていてDBが断ったときは、409で確認の画面を出し直す:

```php
try {
    $deleted = $this->resource->delete('app://self/category', ['id' => $id]);
} catch (PDOException $e) {
    // A category that still has articles is a foreign key violation (409).
    $status = $this->errorMapper->status($e);
    if ($status === null) {
        throw $e;
    }

    $this->code = $status;
    $this->body = ['category' => $category, 'errors' => ['_global' => [$this->errorMapper->message($e, $status)]]];

    return $this;
}

if ($deleted->code === StatusCode::NOT_FOUND) {
    return $this->notFound();
}
```

### 持ち主がいるもの

記事のように持ち主がいるものは、GETとPOSTの両方で確かめ、他人のものなら403にする:

```php
if (! $this->owns($article, $admin)) {
    return $this->forbidden();
}
```

### Template

先頭で `$values` があるかを確かめ、無ければentityの例外を投げる。これが無いと、404でもふつうのformが描かれる（[Page template not-found pattern](../docs/conventions.md#page-template-not-found-pattern)）。`errors` の一覧は `partial/ErrorList` に任せ、入力値は `values` で復元する。CSRF tokenと編集時の `id` はhidden field:

```php
<?php
if (! isset($values)) {
    throw new \BEAR\Kata\Exception\CategoryNotFoundException();
}
?>
{{= render('partial/ErrorList', ['heading' => 'Could not save category', 'errors' => $errors]) }}

<form class="CategoryForm" method="post" action="{{h $formAction }}">
  {{= csrfField() }}
  <?php if ($category !== null): ?>
    <input type="hidden" name="id" value="{{a $category->id }}">
  <?php endif ?>
  <label for="name">Name</label>
  <input id="name" name="name" type="text" value="{{a $values['name'] }}" required>
  <button type="submit">{{h $category === null ? 'Create category' : 'Update category' }}</button>
</form>
```

## Naming

Template内のnavリンクのclass名はALPS Choreographyの遷移動詞で付ける（HAL relと同じ語彙）:

| 種別 | 形 | 例 |
|---|---|---|
| 画面遷移 | `go<Target>` | `goAdminIndex`, `goAdminCategoryList` |
| 作用を伴う遷移 | `do<Action>` | `doDeleteCategory`, `doPublishArticle` |

管理画面どうしの遷移 `goAdmin*` は ALPS に載せていない。

Resourceの依存property — readはqueryable noun、書き込みの入口は `$resource`（App Resourceを包むため `<Entity>CommandInterface` は持たない）:

| 依存 | Property | 例 |
|---|---|---|
| Read | `$<entity>` | `private CategoryQueryInterface $category` |
| Write（App経由） | `$resource` | `private ResourceInterface $resource` |

URLは2語のclassをハイフンで区切る（`CategoryDelete` → `/admin/category-delete`）。区切らない `/admin/categorydelete` は別のclass名 `Categorydelete` に解決される。Ray.Diの警告が出て、それを画面に出す設定ではsessionが始まらず、ログイン済みでも401になる。

> 命名規則の全容は [conventions.md](../docs/conventions.md#3-naming) を参照。

## 着手前チェック（Before）

- Page Admin が write rules を再実装せず、App Resource の write API を**包む**だけにする。
- 成功時は303 redirect（Post/Redirect/Get）、失敗時はredirectせず、同じformを `errors` 付きで再描画する（入力の誤りは422、重複や使用中は409）。
- 認可境界とCSRF保護が前提である。
- [ ] それは誰のものか。持ち主がいれば本人だけが変えられ、他人には403。共有のもの（カテゴリー・タグ）は、ログインした人なら誰でも変えられる。
- [ ] 変えると、ほかの人としてログインできてしまう項目は無いか。著者のメールアドレスは初回ログインの照合に使うので、作成のときだけ決め、本人のプロフィールの画面でも変えられない。
- [ ] 使われているものを消そうとしたら、断るか、一緒に消すか、参照を外すか。DBの外部キーと、確認の画面の文を合わせる。

## Source

- [`src/Resource/Page/Admin/Categories.php`](../src/Resource/Page/Admin/Categories.php)
- [`src/Resource/Page/Admin/Category.php`](../src/Resource/Page/Admin/Category.php)
- [`src/Resource/Page/Admin/CategoryDelete.php`](../src/Resource/Page/Admin/CategoryDelete.php)
- [`templates/Page/Admin/Categories.php`](../templates/Page/Admin/Categories.php)
- [`templates/Page/Admin/Category.php`](../templates/Page/Admin/Category.php)
- [`templates/Page/Admin/CategoryDelete.php`](../templates/Page/Admin/CategoryDelete.php)
- [`templates/partial/ErrorList.php`](../templates/partial/ErrorList.php)
- 持ち主がいるもの: [`src/Resource/Page/Admin/Article.php`](../src/Resource/Page/Admin/Article.php), [`src/Resource/Page/Admin/Author.php`](../src/Resource/Page/Admin/Author.php)

## Tests

- [`tests/Resource/Page/Admin/CategoryTest.php`](../tests/Resource/Page/Admin/CategoryTest.php)
- [`tests/Resource/Page/Admin/ArticleTest.php`](../tests/Resource/Page/Admin/ArticleTest.php) / [`AuthorTest.php`](../tests/Resource/Page/Admin/AuthorTest.php)（他人のものは403）
- [`tests/Resource/Page/Admin/AuthBoundaryTest.php`](../tests/Resource/Page/Admin/AuthBoundaryTest.php)（未ログインは401）
- [`tests/Resource/Page/Admin/DeletedMeanwhileTest.php`](../tests/Resource/Page/Admin/DeletedMeanwhileTest.php)（読んだあとに消された行は404）
- [`tests/Smoke/WriteConsistencySqliteTest.php`](../tests/Smoke/WriteConsistencySqliteTest.php)（重複と使用中は409。Fakeは制約を持たないので、SQLiteで確かめる）

## Key points

Page Adminは `$this->resource->post/put/delete('app://self/category', ...)` でApp Resourceを包み、成功時は303 redirect。HTML formはGET/POSTのみなのでeditも `onPost` で受け、`id` の有無でcreate（post）/update（put）を分岐する。失敗はPage側で `ValidationException`（422）とDBの例外（409）をcatchし、同じformを再描画する（PRGは成功時のみ）。公式manualのform.html（Ray.WebFormModule方式）は別アプローチ — [`form-validation-webform`](./form-validation-webform.md) 参照。

## Do not

- validation失敗時までredirectしない — errorsをsession flashに載せてredirectで戻す他フレームワークの型ではなく、同じrequest内で422 + `errors` 付き再描画する。303はwrite成功時のみ。
- `$this->errorMapper->status($e)` が `null` の例外を握りつぶさない — 想定外の失敗なので、そのまま投げて500にする。

## マスター確認（After）

- [ ] Page Admin が `app://self/...` の write を呼び、独自のSQL/write logicを持たない。
- [ ] 成功時に303 redirect、入力の誤りで422、重複と使用中で409になり、打った値が残っている。
- [ ] 未ログインは、どの画面もGET・POSTとも401になる。
- [ ] 無いIDは、どの画面も404になり、エラーの画面が描かれる（`testNotFoundRendersErrorTemplate`）。
- [ ] 持ち主がいるものは、他人のGETとPOSTが403になり、行が変わらない。
- [ ] 画面のリンクとformのactionが、ハイフン区切りのURLになっている。

## See also

- [`form-validation-webform`](./form-validation-webform.md) — 公式manual方式（Ray.WebFormModule）のform validation
- [`csrf-same-origin-protection`](./csrf-same-origin-protection.md) — `#[SameOrigin]` / `#[CsrfToken]` によるform保護
- [`admin-auth-boundary`](./admin-auth-boundary.md) — 未ログイン401を返す型付き認可境界
- [`admin-session-login`](./admin-session-login.md) — session-backedなAdminログインflow
- [`admin-confirm-page`](./admin-confirm-page.md) — 実行前に確認ページを挟むAdmin form
- [`api-post-input-dto`](./api-post-input-dto.md) — 包まれる側のApp write API（create）
- [`api-put-tristate-input`](./api-put-tristate-input.md) — 包まれる側のApp write API（update）
