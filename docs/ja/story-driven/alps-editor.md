# 利用者に ALPS エディタを渡す

[手順書](../story-driven.md)の手順 3 で、ALPS が分かる利用者に `alps.json` を直してもらうときに読む。

ALPS が分かる利用者には（[見せ方](../story-driven.md#audience)）、自分で直せるように、`asd --edit` で ALPS エディタを開き、その URL も渡す。エディタで保存すると `alps.json` に書き戻され、`-o` に渡した `alps.html` も作り直される。開く前に `alps.json` の写しを取る。`asd --edit` は止めるまで終わらないので、バックグラウンドで動かし、出力をファイルに残す。
```bash
mkdir -p var/tmp && cp alps.json var/tmp/alps.before-edit.json
asd --edit alps.json -o alps.html --label title > var/tmp/asd-edit.log 2>&1 &
echo $! > var/tmp/asd-edit.pid
sleep 2 && cat var/tmp/asd-edit.log
```
```
Editing alps.json at http://127.0.0.1:<ポート>/?token=<token>
```
- 渡すのは、表示された URL の末尾に `&label=title` を足した URL（図と表に `title` を出す）。`token` の無い URL は 403（`Open the editor from the URL that asd --edit printed.`）になる。一度開いたブラウザは、cookie で通る。
- 渡す前に、渡す URL を自分で開いて確かめる。`curl -s -o /dev/null -w '%{http_code}\n' '<渡す URL>'` が `200` なら開ける。`token` が無いと `403`、エディタが止まっていると `000` になる。`--listen` を付けたときは、利用者に渡す VPN のアドレスの URL で確かめる。
- 既定では、同じ機械からしか開けない。利用者がほかの端末から開くときは、`--listen <VPN のアドレス>:<ポート>` を付ける。条件は[開発機のアプリを、利用者の端末から開いてもらう](after-completion.md#remote)と同じで、`0.0.0.0` で待たない。
- 利用者には「Preview で開きます。変えたいところがあれば、F8 で編集に切り替えて直し、Save を押してください。変えたいことを言ってもらえれば、こちらで直すこともできます」と伝える。
- 保存されると、`var/tmp/asd-edit.log` に `Saved alps.json` が出る。`diff var/tmp/alps.before-edit.json alps.json` で変わった行を読む。遷移や状態が増えたり消えたりしたら、`kata.md` の遷移の表と「BDR の対応表」の行も同じように足し、消してから、[手順 3](../story-driven.md#step-3) の完了条件の検査を流す。決まりが変わる直しなら → 手順 1。
- 利用者の返事（承認か直し）が来るまで止めない。止めると URL は開けなくなる。返事が来たら `kill "$(cat var/tmp/asd-edit.pid)"` で止める。保存で置き換えた版は、ログの `Backups:` のディレクトリに残る。
- 開けないと言われたら、確かめた URL と同じかを聞き、それでも開けなければ、`kill "$(cat var/tmp/asd-edit.pid)"` でエディタを止めてから、下の Share URL の形に切り替える。止める前に保存された直しは、`alps.json` に残っている。

開発機に届かない利用者には、`alps.json` を圧縮して入れたエディタの URL を渡し、直したら **Share URL** で URL を返してもらう。渡す版の写しを `var/tmp/alps.shared.json` に取り、URL はその写しから作る。返ってきた URL は、`#profile=` のあとを戻して、写しとの差を見る。変わった行を `alps.json` に写し、上と同じく `kata.md` も直す。
```bash
mkdir -p var/tmp && cp alps.json var/tmp/alps.shared.json &&
php -r 'echo "https://editor.app-state-diagram.com/?view=preview&label=title#profile=", rtrim(strtr(base64_encode(gzdeflate(file_get_contents("var/tmp/alps.shared.json"), 9)), "+/", "-_"), "="), "\n";'
php -r 'echo gzinflate(base64_decode(strtr($argv[1], "-_", "+/")));' '<#profile= のあと>' | diff var/tmp/alps.shared.json -
```
