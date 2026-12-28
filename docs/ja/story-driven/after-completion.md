<a id="demo"></a>
# 完成後: 試してもらい、終わり方を選んでもらう

[手順書](../story-driven.md)の手順 10 が終わり、最終報告をしたあとに読む。

最終報告のあと、できたアプリを利用者に触ってもらう。原則 4 の 5 回の確認には数えない。

1. 利用者の端末から開発機に届くなら（VPN など）、開発機で動かしたアプリを開いてもらう（[開発機のアプリを、利用者の端末から開いてもらう](#remote)）。届かなければ、この 1 は飛ばす。
2. 次のどちらにするかを、利用者に選んでもらう。ボタンを出せるクライアントでは、ボタンにする。
   - **終了**: 開発機のサーバーを止める。
   - **ブラウザで動く形にして公開する**: 下のデモを作り、[公開するサイトの形](#site)で公開する。

ブラウザで動く形は、アプリを 1 つの phar にまとめ、PHP WebAssembly で利用者のブラウザの中で動かす。手順 1〜10 には入らない。データはそのブラウザに残り、`play/?reset` を開くと初めのデータに戻る。作り方と確かめ方は [`wasm-demo`](../../../kata/wasm-demo.md) にある。

- 使えるのは SQLite と一部の拡張だけである。外のサービスと、ブラウザの中に無いもの（cron、メール）は、デモで何に代えるかを既定で決め、最終報告に書く。
- 報告には、デモとリセットの 2 つの URL を並べて書く。
- 公開する（GitHub Pages などに置く）のは、利用者が選んだときだけにする。

<a id="site"></a>
## 公開するサイトの形

GitHub Pages などに公開するときは、次の 4 つの場所を持つサイトにする。どれも 1 つの workflow で作り、生成物はコミットしない。

| パス | 中身 | 作り方 |
|---|---|---|
| `/` | 何のアプリかの 1 段落と、ほかの 3 つ・ALPS の図・リポジトリへのリンク | `docs/index.md`（手書き、英語）を Jekyll で `index.html` にする |
| `/play/` | ブラウザで動くデモ。隣に `/play/?reset` のリンクを置く | [`wasm-demo`](../../../kata/wasm-demo.md) の `wasm/dist/` を写す |
| `/apidoc/` | リソース・引数・応答の文書と OpenAPI | BEAR.ApiDoc。`bear/api-doc` を require-dev に、`ray/aop` の `^2.21.1` を require に入れ（`src/` の `#[Alps]` は `bear/api-doc` の属性で、dev の依存を外した phar では、この版の Ray.Aop が読み飛ばす）、BEAR.Skeleton と同じ形の `apidoc.xml`（`format` は `html,openapi,llms,bindings`、`alps` は `alps.json`）を置く。`./vendor/bin/apidoc`（`composer doc`）のあと、Redocly で `openapi.html` を作り、ALPS の図を `alps.html` として隣に写す（API の文書が `alps.html#…` を指す） |
| `/storydoc/` | Story Docs。row ごとの 2 つのログ、画面のスクリーンショット、フローの図 | `story-screens` で撮り、`story-docs --alps=docs --out=docs/storydoc` で作る。フローの図は `flow-` のタグごとに `asd -f svg --label title --tag <フロー> -o docs/alps.<フロー>.svg alps.json` で作る |

ALPS の図（`alps.html`）、`alps.json`、`tags.html` はサイトの直下に置く。Story Docs のページは、図を `../alps.html` で指す。

- BEAR.ApiDoc の再利用 workflow は、自分で Pages に deploy する。ほかの場所と同じサイトにするので、その workflow は使わず、同じ手順を自分の workflow の中で流す。
- スクリーンショットの日本語のために、CI でフォント（`fonts-noto-cjk`）を入れる。
- README の `Links` に、サイトのトップと 4 つの場所を並べる（[`app-readme`](../../../kata/app-readme.md)）。
- 場所を移したときは、前のパス（`/stories/` など）に、移った先へ送るページ（`<meta http-equiv="refresh">`）を置く。

実例は [MyVendor.StreetNotices](https://github.com/bearsunday/MyVendor.StreetNotices) の [`pages.yml`](https://github.com/bearsunday/MyVendor.StreetNotices/blob/1.x/.github/workflows/pages.yml) と、公開した[サイト](https://bearsunday.github.io/MyVendor.StreetNotices/)である。このリポジトリの例（todo・approval）は、1 つのサイトに複数のアプリを並べているので、この形ではない。

<a id="remote"></a>
## 開発機のアプリを、利用者の端末から開いてもらう

利用者の端末から開発機に VPN（Tailscale など）で届くときは、phar にせず、開発機で動かしたアプリを開いてもらってもよい。VPN の中の端末なら誰でも開けるので、VPN に利用者のほかの人がいるときは、VPN の設定で届く端末を限るか、この方法を使わない。

- `composer.json` の `serve` のコマンドを、待つアドレスだけ VPN のアドレスに替えて流す（`php -S 127.0.0.1:8080 -t public` なら `php -S <VPN のアドレス>:<ポート> -t public`）。router の引数（`public/page.php` など）があれば、そのまま残す。`0.0.0.0` で待たない。通信は暗号化されない HTTP である。
- ページの POST を同じ origin に限っているアプリ（[`csrf-same-origin-protection`](../../../kata/csrf-same-origin-protection.md)）では、許す origin の環境変数を、渡す URL の origin（`http://<VPN のアドレス>:<ポート>`）にする。同じ機械でも、IP と名前は別の origin である。渡したのと違う形の URL で開くと、画面は出るが、書き込みは 403 で断られる。渡す URL は 1 つにする。
- 開いてもらう前に、開発用の DB の写しを `var/tmp/` に取る（`sqlite3 <DB> ".backup <写し>"`）。初めのデータに戻してほしいと言われたら、サーバーを止めてから `sqlite3 <DB> ".restore <写し>"` で戻す。写しをファイルの `cp` で上書きしない。DB の隣に `-wal` のファイルが残っていると、写しを取ったあとの書き込みが、戻した DB に入り直す。
- 終わったらサーバーを止める。
