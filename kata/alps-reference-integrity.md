# `alps-reference-integrity`

**`#[Alps]` の参照が profile からずれていないか検査する** · [← 索引に戻る](../index.md)

- **Category:** Semantic / generated artifacts
- **Status:** `support`
- **Aliases:** ALPS, reference integrity, drift, SSOT, allowlist, 参照整合, ドリフト
- **Manual:** https://bearsunday.github.io/manuals/1.0/en/apidoc.html
- **Use when:** `#[Alps]` の参照が profile からずれたまま残るのを防ぎたい時。ALPS の遷移と状態が、どのリソースのどのメソッドで実装されているかを、漏れも重なりもなく引けるようにしたい時。

## 例

### 位置づけ — `#[Alps]` は何を宣言するか

`#[Alps('id')]` は、リソースやメソッドが ALPS のどの状態・遷移を実装しているかを宣言する。実行時の振る舞いは何も変えない。エージェントやツールが ALPS の語からコードを引くための索引で、ApiDoc は operationId にこの id を使う。索引なので、合っていることと、漏れがないことの両方をテストで保つ（下の差集合と完全性の検査）。

### 付け方 — クラスに状態、メソッドに遷移

App のリソースのクラスに状態の id を、メソッドに遷移の id を付ける。メソッドでは `#[Alps]` を最初の属性にする:

```php
#[Alps('ImportList')]
class Imports extends ResourceObject
{
    #[Alps('goImportList')]
    #[Link(rel: 'goImport', href: 'app://self/import{?importId}')]
    #[JsonSchema('importList.json')]
    public function onGet(int $page = 1): static

    #[Alps('doUploadSales')]
    #[Transactional]
    #[JsonSchema(schema: 'importRef.json')]
    public function onPost(/* ... */): static
}
```

クラス名は URL に従い、ALPS の id に合わせない（`Imports` は `/imports`、状態は `ImportList`）。URL はエンジニアリングの外で決まることが多く、宣伝用の URL が要るときはルーターで写す。ALPS の id とクラス名を結ぶのは `#[Alps]` の役目で、名前を揃えることではない。遷移だけを受け持つリソース（`ImportCancel` の `onDelete`）は、GET が無いのでクラスには付けない。

### 走査 — `src/` の `#[Alps('id')]` を reflection で集める

**ファイルをテキストやトークンとして読まない。** 正規表現はコメントアウトした `#[Alps]` や文字列中の `Alps('...')` を参照と数え、tokenizer は `#[Alps(self::ID)]` のような定数や定数式を解決できない。`src/` の各ファイルを PSR-4 でクラス名に直し、reflection で属性を実体化すれば、PHP 自身が引数を評価する。idと一緒に宣言しているファイルのパスも残す:

```php
$attributes = $class->getAttributes(Alps::class);
foreach ($class->getMethods() as $method) {
    // 継承したメソッドは宣言したファイルの側で数える
    if ($method->getDeclaringClass()->getName() !== $class->getName() || $method->getFileName() !== $class->getFileName()) {
        continue;
    }

    $attributes = [...$attributes, ...$method->getAttributes(Alps::class)];
}

return array_map(static fn (ReflectionAttribute $attribute): string => $attribute->newInstance()->id, $attributes);
```

autoload できないファイルがあると、その中の参照が見えないまま green になる。クラスとして読めないファイルは、その場で失敗させる。

### 差集合 — profileに実在しないidを見つける

`alps.json` の `descriptor[].id` と比較する。allowlistで説明できるのは「そのidの宣言箇所が**すべて** cache showcase配下」のときだけ:

```php
foreach ($this->referencedIdsByFile() as $id => $files) {
    if (isset($profileIds[$id])) {
        continue;
    }

    if (in_array($id, self::CACHE_SHOWCASE_GAP, true) && $this->allInCacheShowcase($files)) {
        continue;
    }

    $unexplained[$id] = $files;
}

$this->assertSame([], $unexplained, '...');
```

### allowlist — idだけでは判定しない

allowlistは「黙らせる」ためではなく「意図的にprofile外」と言えるものだけを列挙する。`Cache\*` 名前空間はcache属性の見せ方に特化したshowcaseで、そこで宣言されるidのうちshowcase専用の状態・遷移は、`alps.json` 自身の `doc` が "Covers articles, categories, tags, authors and media" と明言する本流のCMS意味論に含まれない。allowlistに入れるのはそのidだけで、`Cache\Author` / `Cache\Tag` のクラスに付いた `Author` / `Tag` のようにprofileで解決するidは入れない:

```php
private const CACHE_SHOWCASE_GAP = [
    'ArticleTags',
    'AuthorProfile',
    // ...
];
```

**idだけを条件にすると穴になる。** 本流のResourceが `#[Alps('ArticleTags')]` と書いた場合、idはallowlistにあるので見逃され、逆テストもcache側の宣言が残っている限りgreenになる。宣言箇所まで条件に入れる:

```php
private function allInCacheShowcase(array $files): bool
{
    foreach ($files as $file) {
        if (! str_starts_with($file, self::CACHE_SHOWCASE_DIR)) {
            return false;
        }
    }

    return $files !== [];
}
```

### 逆テスト — allowlistの陳腐化を検出する

allowlistの各行について、(1) 参照がまだ存在する、(2) profileにまだ無い、(3) 宣言箇所がすべてcache showcase配下、を確かめる。直したのに行を消し忘れる事故と、本流への参照の混入を同時に防ぐ:

```php
foreach (self::CACHE_SHOWCASE_GAP as $id) {
    $this->assertArrayHasKey($id, $referenced);
    $this->assertArrayNotHasKey($id, $profileIds);
    $this->assertTrue($this->allInCacheShowcase($referenced[$id]));
}
```

### 完全性 — 遷移と状態がそれぞれ 1 か所にある

差集合は「付いている id が profile にある」ことしか見ない。索引として引けるには、逆向きも要る。[店の売上の取り込み](../examples/apps/sales-import/README.md)のテストは、`alps.json` から遷移（`type` のある descriptor）と状態（遷移の `rt`）を集め、次の 3 つを確かめる:

- 遷移はどれも、App のリソースのちょうど 1 つのメソッドに付いている（0 なら漏れ、2 以上なら重なり）。
- `onGet` を持つ App のリソースのクラスは、状態の id をちょうど 1 つ持つ。
- 状態はどれも、ちょうど 1 つのクラスに付いている。

```php
public function testEveryTransitionIsOnExactlyOneAppMethod(): void
{
    $counts = array_count_values($this->alpsIdsOfAppMethods());
    $wrong = [];
    foreach ($this->transitions() as $transition) {
        $count = $counts[$transition] ?? 0;
        if ($count === 1) {
            continue;
        }

        $wrong[] = sprintf('%s on %d methods', $transition, $count);
    }

    $this->assertSame([], $wrong);
}
```

id が 1 か所にあっても、別のメソッドに付いていれば索引は誤る。同じテストは、置き場所も確かめる:

- 遷移の `type` とメソッドが合う（`safe` は `onGet`、`unsafe` は `onPost`、`idempotent` は `onPut` か `onDelete`）。
- `onGet` に付いた遷移の `rt` が、そのクラスの状態である。
- `#[Link]` の `href` と `method` が、rel の id を付けたメソッドを指す。

同じテストは、`#[Link]` の rel とテンプレートの `class` も profile の id と照らす。`src/Resource/Command` のように、利用者がリンクでたどらないリソースには `#[Alps]` を付けない。

### 空虚防止 — profileやsrc走査が壊れていないか

profileのJSONパースが壊れた、または `src/` の走査先が空になったら、上の2つのassertは両方 `[] === []` になり常にgreenになる。最低件数のlower boundで空虚化を検出する:

```php
public function testProfileAndReferencesArePopulated(): void
{
    $this->assertGreaterThan(40, count($this->profileIds()));
    $this->assertGreaterThan(40, count($this->referencedIdsByFile()));
}
```

## Naming

| 対象 | 形 | 例 |
|---|---|---|
| allowlist定数 | `<スコープ>_GAP` | `CACHE_SHOWCASE_GAP` |
| 本体test | `testEvery<検査対象><保証>` | `testEveryAlpsReferenceExistsInTheProfile` |
| 逆test | `test<AllowlistName>HasNoStaleEntry` | `testCacheShowcaseGapHasNoStaleEntry` |
| 空虚防止test | `test<走査対象>IsPopulated` | `testProfileAndReferencesArePopulated` |

allowlistはprefixパターンマッチではなく列挙にする — 新しいidがスコープ外の場所で発生してもprefixチェックだと静かに通ってしまうため、ここで一件ずつ検査が効くようにする。

> 命名規則の全容は [conventions.md](../docs/conventions.md#3-naming) を参照。

## 着手前チェック（Before）

- [ ] `npm run alps:validate`（`asd --validate alps.json`）はprofile単体の構文しか見ない — コード側の参照はチェックしないと理解したか。リポジトリ直下の `vendor/bin/asd` は位置引数しか受けない別実装で、`--validate` を渡しても検証せず図を生成するだけ。
- [ ] `vendor/bin/apidoc audit`（BEAR.ApiDoc）に頼れないと理解したか — 見るのは `#[Alps]` が付いているかだけで、idがprofileにあるかは見ない。指摘があっても終了コードは0なので、CIを止めるゲートにもならない。だからこの検査はテストに置く。
- [ ] allowlistに入れてよいのは「理由を1文で説明できるもの」だけと決めたか（「いま落ちているのを黙らせるため」は不可）。
- [ ] `#[Alps]` は実行時の振る舞いを変えず、ALPS からコードを引く索引だと理解したか。状態はクラス、遷移はメソッドの最初の属性に付け、クラス名は URL に従うと決めたか。
- [ ] 新しい `tests/<Dir>/` を作ったら `phpunit.xml.dist` の `<testsuites>` にその directory を追加したか。登録を忘れると `vendor/bin/phpunit`（デフォルト実行）がそのディレクトリを一切走らせず、このテストは書いた瞬間から誰にも実行されない「存在しない検査」になる。

## Source

- [`alps.json`](../alps.json)
- [`tests/Alps/AlpsReferenceIntegrityTest.php`](../tests/Alps/AlpsReferenceIntegrityTest.php)
- [`phpunit.xml.dist`](../phpunit.xml.dist) — `tests/Alps` を `<testsuites>` に登録する側
- [`examples/apps/sales-import/alps.json`](../examples/apps/sales-import/alps.json) — アプリの profile
- [`examples/apps/sales-import/src/Resource/App/Imports.php`](../examples/apps/sales-import/src/Resource/App/Imports.php) — クラスに状態、メソッドに遷移
- [`examples/apps/sales-import/tests/Alps/AlpsReferenceTest.php`](../examples/apps/sales-import/tests/Alps/AlpsReferenceTest.php) — 完全性の検査

## Tests

- [`tests/Alps/AlpsReferenceIntegrityTest.php`](../tests/Alps/AlpsReferenceIntegrityTest.php)
- [`examples/apps/sales-import/tests/Alps/AlpsReferenceTest.php`](../examples/apps/sales-import/tests/Alps/AlpsReferenceTest.php)

## Key points

`#[Alps('id')]` はResourceが「このprofile descriptorを実装している」と主張するものだが、`asd --validate` はprofile自体の構文しか見ず、コードからの参照が実在するかは検査しない。この型はsrcを走査して集めたid集合とprofileのdescriptor id集合の差集合を取り、残りをallowlistと突き合わせる。走査はreflectionで属性を実体化し（コメントや文字列を参照と数えず、定数も解決する）、allowlistには逆方向のテストを付け（直ったのに残っていたら落ちる）、idだけでなく宣言箇所も条件に入れ（本流のResourceが同じidを名乗ったら落ちる）、profileやsrc走査が壊れて両assertが空虚化しないよう最低件数のlower boundで守る。4段構えのどれか1つを削ると保証が崩れる。

## Do not

- allowlistを「いま落ちているものを黙らせるため」に使わない — 1件ごとに理由（なぜprofile外で正しいか）が言えるものだけを入れる。理由が言えない参照は `#[Alps]` 側を直すか、profileにdescriptorを足す。
- allowlistをidの集合としてだけ扱わない — 同じidがcache showcaseの外で使われたら素通りする。宣言箇所が `src/Resource/App/Cache/` 配下であることまで条件にする。
- `src/` の走査をテキストやトークンで書かない — 定数で書いたidを解決できず、正しい参照を未解決として報告するか、見逃す。
- `bear/api-doc` を `require-dev` に置かない — `#[Alps]` はこのパッケージの属性で、dev の依存を外すと、属性を読む要求が失敗する。
- profileを触らずテストを緩める方向に倒さない — 参照がprofileに実在しないなら、まず「属性側の綴りが間違っているか」「profile側に真の欠落があるか」を疑い、allowlistは最後の選択肢にする。

## マスター確認（After）

- [ ] `src/` の `#[Alps]` 参照がすべてprofileに存在するか、allowlistで1件ずつ説明できる。
- [ ] `tests/Alps/AlpsReferenceIntegrityTest.php` 相当が green。
- [ ] 遷移はどれもちょうど 1 つのメソッドに、状態はどれもちょうど 1 つのクラスにあり、`onGet` を持つ App のリソースはどれも状態の id を 1 つ持つ（`AlpsReferenceTest.php` 相当が green）。
- [ ] 遷移は `type` に合うメソッドにあり、`#[Link]` の `href` と `method` は rel の id を付けたメソッドを指す。

## See also

- [`alps-profile-ssot`](./alps-profile-ssot.md) — このテストが検査対象とするSSOT本体
- [`hal-link`](./hal-link.md) — Choreography idが実際に `_links` relへ接続する側
- [`hypermedia-workflow-test`](./hypermedia-workflow-test.md) — allowlist + 逆テストと同じ構造を遷移の疎通検証に使う別の型
- [`json-schema-generated`](./json-schema-generated.md) — 同じprofileから生成される別の派生物の整合性
