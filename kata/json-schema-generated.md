# `json-schema-generated`

**fake dataとinput schemaからJSON Schemaを生成する** · [← 索引に戻る](../index.md)

- **Category:** Semantic / generated artifacts
- **Status:** `support`
- **Aliases:** generated schema, JSON Schema, semantic-ex constraints, response schema, validation schema, スキーマ生成, 制約導出, 観測
- **Manual:** https://bearsunday.github.io/manuals/1.0/en/validation.html
- **Use when:** 応答のschemaを、入力の制限と食い違わない形で生成したい。

## 例

### 導出規則（gen-schemas.php）

項目と型は `var/fake/*.jsonl` に合わせ、文字列の長さは手書きのinput validation schema（`var/json_validate/`）から取る。書き込みで受け付けた値は、必ず読み戻せる:

```php
$articleInputs = inputProperties($validate, 'article_create', 'article_update');

'title' => strFieldSchema($articleInputs, 'title', 'Article headline'),
```

入力が複数あるときは最も緩い制限を使い、どれかの入力に制限がなければ出力にも付けない（`lengthLimits()`）。

再生成は `composer schema`（`php bin/semantic-ex/gen-schemas.php`）。決定的なので diff で変化を追える。

### 生成されるresponse schema

`var/json_schema/article.json` — 長さは `article_create.json`・`article_update.json` と同じになる:

```json
"slug": {
    "type": "string",
    "description": "URL-safe unique slug",
    "minLength": 3,
    "maxLength": 100,
    "pattern": "^[a-z0-9][a-z0-9-]*$"
},
"title": {
    "type": "string",
    "description": "Article headline",
    "minLength": 1,
    "maxLength": 255
}
```

### 手書きのinput validation schema

`var/json_validate/article_create.json` は生成対象ではない — ajv-errors 形式の `errorMessage` 付きで手書き維持する:

```json
"slug": {
  "type": "string", "minLength": 3, "maxLength": 100, "pattern": "^[a-z0-9][a-z0-9-]*$",
  "errorMessage": {
    "pattern": "Slug must contain only lowercase letters, digits and hyphens.",
    "minLength": "Slug must be at least 3 characters.",
    "maxLength": "Slug must be at most 100 characters."
  }
}
```

### Resourceへの接続

`#[JsonSchema]` の `schema:` に生成response schema、`params:` に手書きinput validation schemaを指定する:

```php
#[JsonSchema('article.json')]
public function onGet(int $id): static

#[JsonSchema(schema: 'write_response.json', params: 'article_create.json')]
public function onPost(/* ... */): static
```

## Naming

Schemaファイルは2系統あり、置き場所と命名で区別する:

| 種別 | 置き場所 | 命名 | 例 |
|---|---|---|---|
| response schema（生成） | `var/json_schema/` | `<entity>.json` / `<entity>List.json` | `article.json`, `articleList.json` |
| input validation schema（手書き） | `var/json_validate/` | `<entity>_<action>.json` | `article_create.json`, `article_update.json` |

> 命名規則の全容は [conventions.md](../docs/conventions.md#3-naming) を参照。

## 着手前チェック（Before）

- [ ] 出力の長さは入力の制限に合わせ、fake dataの観測値で狭めないと理解したか。狭めると、書き込めた値が読めなくなる。
- [ ] 生成対象はentity/list **response schema**（`var/json_schema/` の9件）であり、`var/json_validate/*.json`（input validation schema）と `write_response.json` 等は手書き維持と理解したか。

## Source

- [`bin/semantic-ex/gen-schemas.php`](../bin/semantic-ex/gen-schemas.php)
- [`var/json_schema/article.json`](../var/json_schema/article.json)
- [`var/json_schema/articleList.json`](../var/json_schema/articleList.json)
- [`var/json_validate/article_create.json`](../var/json_validate/article_create.json)
- [`var/json_validate/article_update.json`](../var/json_validate/article_update.json)

## Tests

- [`tests/Smoke/ResourceSmokeTest.php`](../tests/Smoke/ResourceSmokeTest.php)
- [`tests/Validation/InputLengthRoundTripTest.php`](../tests/Validation/InputLengthRoundTripTest.php)
- [`tests/Resource/App/ArticleTest.php`](../tests/Resource/App/ArticleTest.php)
- [`tests/Provide/Error/JsonSchemaRequestExceptionHandlerTest.php`](../tests/Provide/Error/JsonSchemaRequestExceptionHandlerTest.php)

## Key points

生成response schemaとinput validation schema（手書き）をResourceの `#[JsonSchema]` に接続する。文字列の長さは入力のうち最も緩い制限で、`InputLengthRoundTripTest` が最短・最長の値を書き込んで読み戻す。`ResourceSmokeTest` が全GET resourceを宣言schemaに対して検証する。

## Do not

- 生成対象の `var/json_schema/*.json` を手で編集しない — `composer schema` で上書きされる。長さを変えたいなら `var/json_validate/` を、それ以外は `gen-schemas.php` を変えて再生成する。

## マスター確認（After）

- [ ] `composer schema` で生成対象のresponse schemaが再生成され、Resourceの `#[JsonSchema]` 参照と一致。
- [ ] body変更時にschema更新を伴い `ArticleTest.php` 相当が green。

## See also

- [`semantic-fake-data`](./semantic-fake-data.md) — 観測元となるfake dataを決定的に生成する
- [`json-schema-validation`](./json-schema-validation.md) — `#[JsonSchema]` によるvalidationとエラーハンドリング
- [`alps-profile-ssot`](./alps-profile-ssot.md) — 意味定義のSSOTとなるALPS profile
- [`apidoc-llms-generated`](./apidoc-llms-generated.md) — 同じくsemantic層から生成するAPIドキュメント
- [`api-post-input-dto`](./api-post-input-dto.md) — `article_create.json` が検証するPOST入力
- [`api-put-tristate-input`](./api-put-tristate-input.md) — `article_update.json` が検証するPUT入力
