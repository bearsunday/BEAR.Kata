# `src-layout`

**`src/` の直下に置くものを閉じた一覧で決める** · [← 索引に戻る](../index.md)

- **Category:** Application structure
- **Status:** `canonical`
- **Aliases:** directory layout, src layout, folder structure, Provide, Service, Domain, NoNewService, ディレクトリ構成, フォルダ構成, 置き場所
- **Use when:** 新しいクラスをどのディレクトリに置くか決める時。`src/` の直下にディレクトリを足したくなった時。

## 着手前チェック（Before）

- [ ] `src/` の直下は閉じた一覧で、足すものではないと理解したか。一覧に無いディレクトリを作りたくなったら、下の表の問いでどこに入るかを決める。
- [ ] BEAR の拡張点の実装は `Provide/` の下に、BEAR.Package と BEAR.Sunday が自分の `Provide/` で使う役割の名前で置くと決めたか。
- [ ] `phpcs.xml` が `BearSunday.Di.NoNewService` を使っているか確かめたか。`Service/` に置いたクラスが値オブジェクトを `new` するなら、その名前を `allowedClasses` に書く。
- [ ] アプリの直下と `var/` の境（手順 1〜4 の成果物は直下、手順 5 からの材料は `var/`）は [conventions.md §1](../docs/ja/conventions.md#1-コード構造) にあると確かめたか。この Kata は `src/` の中だけを扱う。

## 例

### 一覧 — 問いで置き場所が決まる

`src/` の直下に置けるのは `Bootstrap.php`、`Injector.php`、`Types.php`（Psalm の型の別名 `@psalm-type` を集める。使う側は `@psalm-import-type` で取り込む）と次のディレクトリだけである。

| ディレクトリ | 置くもの | 決める問い |
|---|---|---|
| `Resource` | App・Page・Command のリソース | 外からの要求を受ける入口か |
| `Entity` | Query が返す行。public なプロパティだけ | DB の 1 行か |
| `Result` | Query が返すものを包む型 | Query の戻り値を型にしたものか |
| `Input` | `#[Input]` で受ける要求の値 | 要求の値をまとめたものか |
| `Query` | SQL の interface（読みと書き） | SQL を 1 つ呼ぶか |
| `Module`・`Provider`・`Factory` | 束縛、Ray.Di の Provider、Ray.MediaQuery の factory | オブジェクトを組み立てるか |
| `Attribute`・`Interceptor` | アプリの属性と AOP の interceptor | 属性で横から差し込むか |
| `Provide` | BEAR の拡張点の実装。`Provide/<役割>` | BEAR のインターフェイスを差し替えるか |
| `Exception` | アプリの言葉で名付けた例外 | 投げるものか |
| `Service` | 上のどれにも当たらない、振る舞いを持つもの全部。規則、値オブジェクト、外との通信。機能ごとの下位ディレクトリは自由（`Service/Import`、`Service/Auth`） | 振る舞いがあるか |

問いは上から順に当てる。DB の行なら `Entity`、要求の値なら `Input`、入口なら `Resource`。どれにも当たらず振る舞いを持つものは、最後の `Service` に入る。

[店の売上の取り込み](../examples/apps/sales-import/README.md)の `src/`:

```text
src/
├── Bootstrap.php
├── Injector.php
├── Entity/
├── Exception/
├── Factory/
├── Module/
├── Provide/
│   ├── Representation/   SalesHelpers（Qiq の helper）
│   └── Transfer/         CommandResponder（バッチの応答）
├── Provider/
├── Query/
├── Resource/
├── Result/
└── Service/
    ├── Import/
    └── Notice/
```

### `Provide` は BEAR の役割の名前を使う

BEAR.Package は自分の拡張点の実装を `src/Provide/Error`、`src/Provide/Representation`、`src/Provide/Router`、`src/Provide/Transfer` に置いている。アプリが同じインターフェイスを差し替えるときも同じ名前を使う:

| `Provide/` の下 | 差し替えるもの | 例 |
|---|---|---|
| `Error` | `ErrorInterface`、`ThrowableHandlerInterface`、エラーページ | CMS の `AppThrowableHandler`、`JsonSchemaRequestExceptionHandler` |
| `Representation` | `RenderInterface`、Qiq の helper | CMS の `CmsQiqRenderer`、`CmsHelpers` |
| `Router` | `RouterInterface` | — |
| `Transfer` | `TransferInterface` | sales-import の `CommandResponder` |
| `DataLoader` | BEAR.Resource の `DataLoaderInterface` | CMS の `ArticleTagsDataLoader` |

名前を自分で考えないので、`Renderer`・`Error`・`Transfer`・`Validation` のような直下のディレクトリが散らばらない。BEAR.Package のソースを読んだ人は、同じ名前の下に同じ種類のクラスがあると分かる。

### `NoNewService` と合わせる

`BearSunday.Di.NoNewService` は `/Resource/` と `/Service/` の下のファイルで `new` を禁じる（`/Module/`、`/Provider/`、`/Factory/` は除く）。一覧はこの規則とかみ合う:

- `Service` は依存を注入される場所である。サービスや外とつながるオブジェクトはコンストラクタで受ける。組み立てに手順が要るなら `Provider` に Ray.Di の Provider を置く。
- 値オブジェクトは `Service` の中で `new` してよい。その名前を `phpcs.xml` に書く。sniff は `new` の後に書いた名前と照らすので、短い名前を書く:

```xml
<rule ref="BearSunday.Di.NoNewService">
    <properties>
        <property name="allowedClasses" type="array">
            <element value="SaleRow"/>
            <element value="ImportNotice"/>
            <element value="Email"/>
        </property>
    </properties>
</rule>
```

`allowedClasses` の一覧が、`Service` の中の値オブジェクトの一覧になる。一覧に無いクラスを `new` すると cs が落ちるので、注入するか、値オブジェクトとして名前を足すかをその場で決めることになる。

### `Domain/` を作らない

振る舞いの置き場所は `Service` の 1 つだけにする。`Domain/` と `Service/` を両方置くと、新しいクラスを書くたびに「これはドメインか、サービスか」を決めることになり、人によって答えが変わる。下位ディレクトリは機能の名前で切る（`Service/Import`、`Service/Auth`）。

### 一覧をテストで保つ

一覧は 1 か所、テストの定数に書く。テストは CMS の `src/` と `examples/apps/*/src` をすべて読み、一覧に無い直下の項目と、役割の名前でない `Provide/` の下の項目を出す:

```php
#[DataProvider('srcDirectories')]
public function testEveryTopLevelEntryIsListed(string $src): void
{
    $this->assertSame([], array_values(array_diff($this->entries($src), self::TOP_LEVEL)));
}
```

Kata の外のアプリでは、同じ一覧をシェルで照らす（[手順 7](../docs/ja/story-driven.md#step-7) の完了条件）:

```bash
ls src | grep -vxE 'Bootstrap\.php|Injector\.php|Types\.php|Resource|Entity|Result|Input|Query|Service|Module|Provider|Factory|Attribute|Interceptor|Provide|Exception'
```

何も出なければ一覧の中にある。

## Source

- [`examples/apps/sales-import/src`](../examples/apps/sales-import/src)
- [`examples/apps/sales-import/phpcs.xml`](../examples/apps/sales-import/phpcs.xml) — `Service` の中の値オブジェクトの名前

## Tests

- [`tests/Architecture/SrcLayoutTest.php`](../tests/Architecture/SrcLayoutTest.php)

## Key points

`src/` の直下に何でも足せると、同じ種類のクラスがアプリごとに違う名前の下に並ぶ（`Auth`、`Renderer`、`Validation`、`Permission`）。一覧を閉じると、置き場所はクラスの名前ではなく問いで決まる。DB の行か、要求の値か、入口か、振る舞いか、組み立てか、横からの差し込みか、BEAR の拡張点か、投げるものか。BEAR の拡張点は BEAR 自身の役割の名前の下に置くので、BEAR.Package を読んだ人がそのまま読める。振る舞いは `Service` の 1 か所に集め、`NoNewService` が `Service` の中の `new` を見張る。値オブジェクトは `phpcs.xml` に名前で並べる。

## Do not

- `src/` の直下にディレクトリを足さない。機能の名前は `Service/` の下で使う。
- `Domain/` を作らない。`Service/` と二つあると、置き場所の判断が人ごとに分かれる。
- `Provide/` の下に自分で考えた名前を付けない。`Error`、`Representation`、`Router`、`Transfer`、`DataLoader` のどれかにする。
- `NoNewService` を `phpcs:ignore` で黙らせない。注入するか、値オブジェクトとして `allowedClasses` に名前を書く。
- 例外を機能のディレクトリ（`Service/Auth`）に置かない。`Exception/` に置く。

## マスター確認（After）

- [ ] `ls src | grep -vxE 'Bootstrap\.php|Injector\.php|Types\.php|Resource|Entity|Result|Input|Query|Service|Module|Provider|Factory|Attribute|Interceptor|Provide|Exception'` が何も出さない。
- [ ] `ls src/Provide` に `Error`、`Representation`、`Router`、`Transfer`、`DataLoader` 以外が無い。
- [ ] `composer cs` が green で、`phpcs:ignore` を使わずに `NoNewService` が通る。`allowedClasses` の名前はすべて値オブジェクトである。
- [ ] `tests/Architecture/SrcLayoutTest.php` 相当が green で、一覧に無いディレクトリを足すと落ちる。

## See also

- [conventions.md §1](../docs/ja/conventions.md#1-コード構造) — アプリの直下と `var/` の境、namespace
- [ストーリーから BEAR.Sunday アプリを作る（手順 7）](../docs/ja/story-driven.md#step-7) — 骨組みを作るときにこの一覧で照らす
- [`error-status-mapping`](./error-status-mapping.md) — `Provide/Error` の中身
- [`batch-command-resource`](./batch-command-resource.md) — `Provide/Transfer` の `CommandResponder`
- [`crawl-data-loader`](./crawl-data-loader.md) — `Provide/DataLoader` の `ArticleTagsDataLoader`
