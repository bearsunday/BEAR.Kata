# `event-extraction`

**Semantic Logger観察ログからimmutable Eventを抽出する** · [← 索引に戻る](../index.md)

- **Category:** Event Sourcing
- **Status:** `showcase`
- **Aliases:** event sourcing, SemanticLogExtractor, Event, RecordedMethods, semantic logger, event extraction, observation, イベントソーシング, イベント抽出, 観察ログ
- **Manual:** https://bearsunday.github.io/manuals/1.0/en/event-sourcing.html （パッケージ: https://github.com/bearsunday/BEAR.EventSourcing ）
- **Use when:** アプリケーションの状態変化をイベントとして記録し、replay可能なsource of truthにしたい。

## 例

### Event

resource操作（method on uri）の不変事実のみを持つ:

```php
final readonly class Event
{
    public string $method;

    public string $id;

    public function __construct(
        public string $uri,
        string $method,
        public DateTimeImmutable $timestamp,
        public array $params = [],
        public mixed $result = null,
        string|null $id = null,
        public bool $replayable = true,
    ) {
        $this->method = strtoupper($method);
        $this->id = $id ?? self::deriveId($this->uri, $this->method, $timestamp, $params);
    }
}
```

### RecordedMethods

記録対象methodの制御。`new RecordedMethods()` のデフォルトは `STATE_CHANGING`（write系のみ、GETは除外）:

```php
public const STATE_CHANGING = ['POST', 'PUT', 'PATCH', 'DELETE'];

public const WITH_READS = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'];
```

### SemanticLogExtractor

ルートの `resource_request` ごとに、open contextの `uri`/`method`/`params`/`timestamp` とclose contextの `body` からEventを組む。中で呼ばれたrequestは抽出しない（ルートをreplayすれば再び呼ばれるため）。記録対象外のmethodと、オフセット付きISO-8601の `timestamp` が無い記録はスキップ:

```php
private function appendEvent(array $entry, array &$events): void
{
    if (($entry['type'] ?? null) !== self::RESOURCE_REQUEST_TYPE) {
        return;
    }

    $request = self::context($entry);
    $response = self::closeContext($entry);
    if ($request === null || $response === null || ! self::isSuccessful($response)) {
        return;
    }

    $method = $this->recordedMethod($request);
    $uri = self::stringValue($request, 'uri');
    $timestamp = self::timestamp($request);
    if ($method === null || $uri === null || $timestamp === null) {
        return;
    }

    $events[] = new Event(
        uri: $uri,
        method: $method,
        timestamp: $timestamp,
        params: self::params($request),
        result: $response['body'] ?? null,
        replayable: ! array_key_exists('replayable', $request) || $request['replayable'] === true,
    );
}
```

失敗した操作（code >= 400、またはcodeが無く `exception` がある記録）もスキップする:

```php
private static function isSuccessful(array $context): bool
{
    $code = $context['code'] ?? null;

    if ($code === null) {
        return ! array_key_exists('exception', $context);
    }

    if (is_int($code)) {
        return $code < 400;
    }

    // ...
    return false;
}
```

### 観察→抽出

Semantic Loggerのopen/closeを観察context（request側: `uri`/`method`/`query`/`timestamp`、response側: `code`/`body`）で積み、`flush()` した `LogJson` から抽出する:

```php
$logger = new SemanticLogger();

$post = $logger->open(new FakeResourceRequestContext(
    uri: 'app://self/articles',
    method: 'POST',
    query: ['title' => 'Hello'],
    timestamp: '2026-06-10T12:34:56.123456+00:00',
));
$logger->close(new FakeResourceResponseContext(201, ['id' => 1]), $post);

$events = (new SemanticLogExtractor())->extract($logger->flush());
```

GETも記録するなら `WITH_READS` を渡す:

```php
$events = (new SemanticLogExtractor(
    new RecordedMethods(RecordedMethods::WITH_READS),
))->extract($logger->flush());
```

### Module

DIで使う場合は `EventSourcingModule` が extractor をbindする（記録範囲は任意で渡せる。storeは別のmoduleでbindする → [`event-store-persistence`](./event-store-persistence.md)）:

```php
protected function configure(): void
{
    $this->bind(RecordedMethods::class)->annotatedWith(Extracted::class)
        ->toInstance($this->methods ?? new RecordedMethods());
    $this->bind(SemanticLogExtractorInterface::class)->to(SemanticLogExtractor::class);
}
```

## Naming

Event Sourcing まわりの命名（BEAR.EventSourcing パッケージ準拠）:

| 種別 | 形 | 例 |
|---|---|---|
| Event | 事実のみを持つ `final readonly class` | `Event`（`uri`, `method`, `params`, `timestamp`, `result`, `id`, `replayable`） |
| 記録範囲 | `RecordedMethods` + 定数 | `STATE_CHANGING` / `WITH_READS` |
| 抽出器 | `<Source>Extractor` + interface | `SemanticLogExtractor` / `SemanticLogExtractorInterface` |
| 観察context | `<層><方向>Context`、`TYPE` 定数はsnake_case | `resource_request` / `resource_response` |
| テスト代替 | `Fake<Name>`（`tests/Fake/`） | `FakeResourceRequestContext` |

> 命名規則の全容は [conventions.md](../docs/conventions.md#3-naming) を参照。

## 着手前チェック（Before）

- Semantic Loggerの観察ログ（ルートのrequest）からEventを抽出し、ドメインにevent-dispatchコードを追加しない。
- `RecordedMethods` で記録対象method（デフォルト: POST/PUT/PATCH/DELETE、GETは除外）を制御する。
- Eventは `uri`, `method`, `params`, `timestamp`, `result` の事実と、そこから決まる `id`（`result` は含めない）、paramsが再実行に足りるかを示す `replayable` を持つ。

## Source

- [`vendor/bear/event-sourcing/src/SemanticLogExtractor.php`](../vendor/bear/event-sourcing/src/SemanticLogExtractor.php) *(external package)*
- [`vendor/bear/event-sourcing/src/Event.php`](../vendor/bear/event-sourcing/src/Event.php) *(external package)*
- [`vendor/bear/event-sourcing/src/RecordedMethods.php`](../vendor/bear/event-sourcing/src/RecordedMethods.php) *(external package)*
- [`vendor/bear/event-sourcing/src/Module/EventSourcingModule.php`](../vendor/bear/event-sourcing/src/Module/EventSourcingModule.php) *(external package)*
- [`tests/Fake/FakeResourceRequestContext.php`](../tests/Fake/FakeResourceRequestContext.php)
- [`tests/Fake/FakeResourceResponseContext.php`](../tests/Fake/FakeResourceResponseContext.php)

## Tests

- [`tests/Smoke/EventExtractionTest.php`](../tests/Smoke/EventExtractionTest.php)

## Key points

Semantic Loggerが観察源。Eventはresource操作（method on uri）の不変事実。`RecordedMethods` で記録範囲を制御。code >= 400 はスキップ。抽出するのはルートのrequestだけで、オフセット付きの `timestamp` が無い記録は抽出されない。Eventの `result` はclose contextの `body` フィールドから取る — [`resource-observation-bridge`](./resource-observation-bridge.md) の実contextは `body_ref` を出すため、bridge由来logから抽出したEventの `result` は null になる点に注意。

## Do not

- ドメインコードにevent-dispatchを追加しない — 他フレームワークのevent sourcingではドメイン側でイベントを発行するのが常道だが、この型ではSemantic Loggerの観察ツリーが唯一のイベント源。発行コードを書いた時点で観察と発行の二重管理になる。

## マスター確認（After）

- [ ] write操作（POST/PUT/PATCH/DELETE）のみがデフォルトで抽出される。
- [ ] `RecordedMethods::WITH_READS` でGETも含まれる。
- [ ] code >= 400 の操作はスキップされることを `EventExtractionTest.php` 相当で green。

## See also

- [`resource-observation-bridge`](./resource-observation-bridge.md) — 実Resource実行から観察ログ（この型の入力）を生成する
- [`event-filter-replay`](./event-filter-replay.md) — 抽出したEventsをフィルタしてreplayする
- [`event-store-persistence`](./event-store-persistence.md) — 抽出したEventをEventStoreで永続化する
