# リンクのストーリー

使い方は[マニュアル](https://bearsunday.github.io/manuals/1.0/ja/test.html#story-test)。ここには BeMart で行を足すときに要ることだけを書く。

## 行の足し方

- 辿る人で `Stories.php` の provider を選ぶ: `forGuests()`（ログインしていない客。`HtmlStoryTest` でも流れる）、`forAdmins()`、`forAdminOrders()`（注文を読み書きする管理者）、`forMembers()`、`forBuyers()`。
- `MEMBER_ID` はプロフィール・住所・カート・購入前の注文がある会員。`BUYER_ID` は注文履歴だけがある会員で、`/mypage` に入れない。
- 辿れないことは `unfollowable()`、ファイルを送るのは `uploads()`。作ったものを読み戻すストーリーは `persisted()`（DB が採番する ID が毎回変わるので golden と照合しない。MySQL が要る）。
- `phpunit --filter '<キー>'` で `var/tmp/story-received/` に出たツリーを読み、`composer story:accept` で golden にし、`composer story:flows` で文書を作り直す。

## URI に書く値

- list は `productCodes%5B0%5D=a&productCodes%5B1%5D=b` と添字を付ける。同じキーを並べると PHP は最後の 1 つしか読まない。
- Fake のコンテキストは CSRF を確かめない。`persisted()` の行だけ、SQL のコンテキストが確かめるので `csrfToken=fake-csrf-token-bemart-2026`（`FakeCsrfToken::DEFAULT_TOKEN`）を書く。
- Fake の fixture: `addressId=addr00000000000000000000000000a1`（`MEMBER_ID` の住所）、`orderNo=past0000000000000000000000000001`（`BUYER_ID` の注文）、`preOrderId=aceface0000000000000000000000000000a11ce`（`MEMBER_ID` の購入手続き中の注文）、`payment=9`（確かめると失敗する支払方法）。

## 書けないとき

`LinkRelException`・`ParameterException` は `src/` の `#[Link]` か宣言の問題。行で回避せず、止めて報告する。golden が毎回変わるときは、値を作る側を注入にして `StoryModule` で固定の実装を束縛する（正規表現で消さない）。

## ALPS との突き合わせ

`'flow'` は行が辿る `flow-*` タグ。`composer cs:story`（`StoryCoverage`）が、宣言したタグと辿った rel の一致、ストーリーごとに始まり（`data-start-uri`）から終わり（`data-goal`）まで通す行があるかを確かめる。通す行を書けないものだけ、`tags.html` の `<dd>` に `<p data-role="pending">理由</p>` を置く。
