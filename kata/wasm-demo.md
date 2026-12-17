# `wasm-demo`

**ブラウザだけで動くデモにする** · [← 索引に戻る](../index.md)

- **Category:** Runtime / delivery
- **Status:** `canonical`
- **Aliases:** wasm, WebAssembly, PHP WebAssembly, php-cgi-wasm, phar, app.phar, `Compiler::phar()`, service worker, GitHub Pages, play, `?reset`, リセット, デモ, ブラウザで試す
- **Use when:** サーバを用意せずに、利用者が自分のブラウザでアプリを触れるようにしたい。

## 着手前チェック（Before）

- [ ] アプリが SQLite だけで動くか — ブラウザの PHP は 8.5 で、使える拡張は phar・sqlite・mbstring（`wasm/sw.js` の `sharedLibs`）。MySQL・Redis・外のサービスにはつながらない。
- [ ] 無い拡張を呼ぶ依存がないか — fileinfo は無い。`mime_content_type()` を呼ぶ依存があれば、`bin/wasm.php` で同じ名前の関数を定義する（approval）。
- [ ] 残すものの置き場所を決めたか — ブラウザが残すのは `/persist`（IndexedDB）だけ。PHP はエラーで終わったときと service worker が止まったときに作り直され、`/tmp` を含むほかのファイルは消える。DB は `/persist/<アプリ名>.sqlite3`、セッションは `/persist/sessions` に置く。`/persist` は同じ origin のデモで共有なので、ファイル名にアプリの名前を入れる。
- [ ] ログインや外のサービスを、デモで何に代えるか決めたか — compile のときの環境変数で決める（approval の `APPROVAL_DEV_SIGN_IN=1`）。

## 例

### 入口 `bin/wasm.php`

```php
use MyVendor\Todo\Bootstrap;

require dirname(__DIR__) . '/vendor/autoload.php';

$database = '/persist/todo.sqlite3';
$seed = dirname(__DIR__) . '/var/db/wasm.sqlite3';

// Before Bootstrap, so a reset also recovers a broken database.
if (($_SERVER['REQUEST_URI'] ?? '') === '/?reset') {
    copy($seed, $database);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "The demo data has been reset.\n";
    exit(0);
}

if (! is_file($database)) {
    copy($seed, $database);
}

exit((new Bootstrap())('prod-html-app', $GLOBALS, $_SERVER));
```

[`examples/apps/todo/bin/wasm.php`](../examples/apps/todo/bin/wasm.php)

`/?reset` は Bootstrap より前に受けるので、アプリが起きられない DB からも戻れる。セッションを使うアプリは、リセットでセッションのファイルも消す（[`examples/apps/approval/bin/wasm.php`](../examples/apps/approval/bin/wasm.php)）。

### compile して phar にする `bin/compile.php`

```php
// AppModule reads the DSN while compiling, so the compiled app opens the database bin/wasm.php keeps.
putenv('TODO_DB_DSN=sqlite:/persist/todo.sqlite3');

$compiler = new Compiler('MyVendor\Todo', 'prod-html-app', dirname(__DIR__));
$code = $compiler();
exit($code === 0 ? $compiler->phar('bin/wasm.php') : $code);
```

[`examples/apps/todo/bin/compile.php`](../examples/apps/todo/bin/compile.php)

`Compiler::phar()` は compile した木を `app.phar` にまとめる。引数は phar の入口。初めのデータ `var/db/wasm.sqlite3` も phar に入る。

### composer のスクリプト

```json
"sqlite:wasm": [
    "rm -f var/db/wasm.sqlite3",
    "TODO_DB_DSN=sqlite:var/db/wasm.sqlite3 ./vendor/bin/doctrine-migrations migrate --no-interaction",
    "TODO_DB_DSN=sqlite:var/db/wasm.sqlite3 php bin/seed.php"
],
"compile": "php bin/compile.php"
```

[`examples/apps/todo/composer.json`](../examples/apps/todo/composer.json)

### `wasm/`

| ファイル | 役割 | アプリごとに変えるところ |
|---|---|---|
| `package.json` | php-cgi-wasm と拡張（phar・sqlite・mbstring）、esbuild | `name`、`description` |
| `sw.js` | service worker。PHP を起こし、`app.phar` を `/index.php` に書いて要求を渡す。置いたパス（`/play` など）を要求から外し、リンクと `Location` に付け直す | 入口の扱い（下） |
| `index.html` | service worker を登録し、ページを制御し始めたら最初の画面へ移る | `title`、移る先 |
| `build.mjs` | `dist/` を作る。`sw.js` の bundle、`app.phar`、wasm、拡張、`public/css` | `public/` から写すもの |
| `smoke.mjs` | Node で `app.phar` を動かし、書き込み、エラーのあと、リセットを確かめる | 開く画面と送る項目 |

`/` が最初の画面へ 303 を返すアプリ（[手順書](../docs/ja/story-driven.md#step-10)の既定）は、approval の形にする。`sw.js` は `/` も PHP に渡し、`index.html` は `./` へ移る。todo は `/` を静的な `index.html` に任せ、`./lists` へ移る。

### 作る順

```bash
composer sqlite:wasm
composer install --no-dev
composer compile
cd wasm
npm ci
npm run smoke
npm run build
```

Node.js 24.5 以上。`wasm/dist/` がサイトで、どのパスに置いてもよい。このリポジトリは [`.github/workflows/pages.yml`](../.github/workflows/pages.yml) で `_site/apps/<アプリ>/play` に写し、GitHub Pages に出す。

### README

```markdown
[Try it](https://bearsunday.github.io/BEAR.Kata/apps/todo/play/): PHP compiled to WebAssembly runs the app in a service worker, and the browser keeps the data. [Reset](https://bearsunday.github.io/BEAR.Kata/apps/todo/play/?reset) puts the sample data back.
```

[`examples/apps/todo/README.md`](../examples/apps/todo/README.md)

デモへのリンクの隣に、リセットのリンクを置く。

## Source

- [`examples/apps/todo/bin/wasm.php`](../examples/apps/todo/bin/wasm.php)
- [`examples/apps/todo/bin/compile.php`](../examples/apps/todo/bin/compile.php)
- [`examples/apps/todo/wasm/`](../examples/apps/todo/wasm/)
- [`examples/apps/approval/bin/wasm.php`](../examples/apps/approval/bin/wasm.php) — セッション、fileinfo の代わり
- [`examples/apps/approval/wasm/sw.js`](../examples/apps/approval/wasm/sw.js) — `/` を PHP に渡す形
- [`.github/workflows/pages.yml`](../.github/workflows/pages.yml)

## Tests

- [`examples/apps/todo/wasm/smoke.mjs`](../examples/apps/todo/wasm/smoke.mjs)（`npm run smoke`）
- [`examples/apps/approval/wasm/smoke.mjs`](../examples/apps/approval/wasm/smoke.mjs) — ページの POST を Same-Origin で守るアプリは、要求に `origin` と `sec-fetch-site` を付ける

## Key points

ブラウザで動くのは、Fake ではなく、実の SQLite に書く prod-html-app の compile 結果である。サーバで動かすときと違うのは、DB の場所が `/persist` に決まることと、入口が `bin/wasm.php` になることの 2 つだけ。ブラウザに残るのは `/persist` だけなので、リセットは同梱の初めのデータを写し直せば済む。Bootstrap の前に置けば、壊れた DB からも戻れる。

## Do not

- `/persist` を丸ごと消さない — 同じ origin のほかのデモのデータも消える。
- リセットを Bootstrap のあとに置かない。リセットの画面やボタンをアプリの中に作らない — `/?reset` を開けば済む。
- 残すデータを `/persist` の外に置かない — PHP が作り直されると消える。
- 開発の依存を phar に入れない — `composer install --no-dev` のあとに compile する。
- `app.phar`、`autoload.php`、`preload.php`、`wasm/node_modules/`、`wasm/dist/`、`wasm/persist/` をコミットしない — `.gitignore` に入れる。

## マスター確認（After）

- [ ] `npm run smoke` が `smoke test passed` で終わる。smoke は、書き込み、エラーの画面のあともデータが残ること、`/?reset` で初めのデータに戻ること、空の DB ファイルから `/?reset` で戻ることを確かめている。
- [ ] `bin/wasm.php` で `/?reset` を受ける行が `Bootstrap` より前にある。
- [ ] `dist/` をパスの下に置いてブラウザで開き、最初の画面が出る、書き込める、再読み込みしてもデータが残る、`?reset` で戻る、を確かめた。

  ```bash
  rm -rf var/tmp/site && mkdir -p var/tmp/site && cp -R wasm/dist var/tmp/site/play
  php -S 127.0.0.1:8731 -t var/tmp/site   # http://127.0.0.1:8731/play/ と /play/?reset
  ```

- [ ] `/persist` のファイル名にアプリの名前が入っている。
- [ ] README のデモへのリンクの隣に、リセットのリンクがある。

## See also

- [ストーリーから BEAR.Sunday アプリを作る（完成後: ブラウザで試せるようにする）](../docs/ja/story-driven.md#demo)
- [`app-readme`](./app-readme.md) — アプリの README
- [`csrf-same-origin-protection`](./csrf-same-origin-protection.md) — ページの POST を守る
