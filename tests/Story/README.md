# リンクのストーリー

1 本の URI（`#link=type:rel?query` 付き）で、クライアントがリンクを辿る流れを書く。行は `Stories.php` に 1 度だけ書き、次のテストが同じ行を流す。

| テスト | 流し方 | 行 |
|---|---|---|
| `ResourceStoryTest` | in-process、Fake。行の `'notes'` の `'role'` の顧客としてログインして辿る（「行の足し方」の 1）。`forGuests()`・`forAdmins()`・`forAdminOrders()`・`forMembers()`・`forBuyers()` の行は、セマンティックログのツリーを `golden/<ストーリー名>.stree.txt` と照合する | `forGuests()`・`forAdmins()`・`forAdminOrders()`・`forMembers()`・`forBuyers()`・`unfollowable()`・`uploads()` |
| `HttpStoryTest` | HTTP、Fake の HAL（`tests/Http/story-json-index.php`、管理者がログイン済み）。`ResourceStoryTest` を継承して HTTP トランスポートと `ParameterException`→400 の差分だけを差し替える。in-process と同じ FakeQuery の fixture を読み、行の `'role'` の顧客をヘッダ `X-BeMart-Test-Customer-Id` で送る（なければゲスト）。リンクは HAL の `_links` から読む | `forGuests()`・`forAdmins()`・`forAdminOrders()`・`forMembers()`・`forBuyers()`・`unfollowable()`・`uploads()` |
| `HtmlStoryTest` | HTTP、Fake の HTML（`tests/Http/index.php`）。リンクはページの `<a>`・`<form>` から読む | `forGuests()` だけ（このアプリでは管理者がログインしておらず、管理者のフォームは PUT・DELETE を `_method` 付きの POST で送り、クライアントはそれを辿らない） |
| `PersistedStoryTest` | in-process、SQL（tests/Hypermedia と同じ MySQL が要る）。各テストはトランザクションの中で流し、終わると rollback する | `persisted()` |

golden では、リクエストの順、method、params、becoming、応答の code が、そのまま読める。ツリーの根は `link_request` で、最初の URI と辿るリンク（`type:rel`。リンクの query は、それを辿ったリクエストの params に出る）を示す。辿ったリクエストはその下に並び、閉じの `link_response` は返った code を示す。

遷移を「辿った」と数えるのは、golden に記録されたステップだけ（`composer story:flows`・`composer story:uncovered`）。400 などで連鎖が止まった行は、止まった所までを数え、その先の rel は辿っていない。行が宣言する `flow-*` と辿る遷移の照合も同じ rel を使うので、止まった先の rel だけが持つフローは宣言できない。201・303 の Location の GET はリンクを消費しない。`persisted()`・`uploads()`・`unfollowable()` の行と、まだ golden を記録していない行は、URI の rel を数える。

## URI の書き方

行は値だけの配列で書く（`bear/devtools` の `template/tests/Story/Stories.php` と同じ形）。URI は、辿るリンクを順に並べた文字列をそのまま書く。リンクの query は `LinkType::listFromUri()` が読む、パーセントエンコードした形で書く。日本語、`@`、空白（`%20`）もエンコードする。CSRF トークンは Fake のコンテキストでは確かめないので書かない。SQL のコンテキストは本物の確認を通すので、`persisted()` の行だけが、セッションのトークン `csrfToken=fake-csrf-token-bemart-2026`（`FakeCsrfToken::DEFAULT_TOKEN`）を送る。

```php
'uri' => 'page://self/admin/layout/layout-list#link=self:goLayout?layoutId=lo-pc-default,self:doUpdateLayout?layoutId=lo-pc-default&name=Story%20Layout',
```

list の値は `productCodes%5B0%5D=admin-active-001&productCodes%5B1%5D=admin-withdrawn-001` のように添字を付ける。`productCodes=a&productCodes=b` と同じキーを並べると、PHP は最後の 1 つしか読まない。

Fake の fixture にある値:

| 値 | 何か |
|---|---|
| `addressId=addr00000000000000000000000000a1` | `StoryModule::MEMBER_ID` の住所 |
| `orderNo=past0000000000000000000000000001` | `StoryModule::BUYER_ID` の注文 |
| `preOrderId=aceface0000000000000000000000000000a11ce` | `StoryModule::MEMBER_ID` の購入手続き中の注文 |
| `payment=9` | Fake が確かめると失敗する支払方法 |

リソースクライアントは既定ですべてのリンクを GET で辿る。in-process のストーリーは、`LinkerInterface` に BEAR.DevTools の `DeclaredMethodLinker` を束縛している（`StoryModule`、SQL では `WorkflowDbSession`）。このリンカーは、リンクを `#[Link]` に宣言した method で辿り、303・201 の Location を GET で辿る。

## 行の足し方

1. `Stories::forGuests()`（ゲストが辿る）か `forAdmins()`（管理者が辿る）に行を足す。会員として辿る行は `forMembers()`・`forBuyers()` に、注文を読み書きする管理者の行は `forAdminOrders()` に足す。キーは、使う人がすることと起きることを書いた日本語の文にする（例: `'受注を一覧から編集画面で開いて更新する'`）。キーはほかの行と重ねない。値は名前付き配列で `'uri'`・`'code'`・`'path'`・`'body'`（部分一致、キーの `.` で入れ子の配列を指す）・**`'flow'`（そのストーリーが辿る `flow-*` タグ）**を書く。タグは `alps.json` の遷移に付いたもので、2 つのフローを辿るなら配列で書く。辿る遷移のどれにも `flow-*` タグがない行（例: `'どのヘルプページからもトップに戻る'`）は `'flow'` を省く。`'notes'` の `'role'` には辿る人を書く（`forGuests()` はログインしていない客、`forAdmins()`・`forAdminOrders()` は管理者、`forMembers()` はログインした会員、`forBuyers()` は注文したことのある会員）。テストは、`StoryModule::CUSTOMER_OF_ROLE` がその role に対応させた顧客としてログインして辿る（管理者はどの行でもログインしている）。対応表にない role の行は失敗し、role のない行はゲストとして辿る。`story-docs` が role を行のページに載せる。`'alps'`（遷移図 URL）は `composer story:flows` が最後の要素として付ける。テストは `'flow'`・`'alps'` と、`'role'` 以外の `'notes'` を確かめず、`...$meta` で受けて捨てる。
2. `vendor/bin/phpunit tests/Story/ResourceStoryTest.php --filter '受注を一覧から編集画面で開いて更新する'` を実行すると、未記録または差分のツリーが `var/tmp/story-received/` に保存されて失敗する。中身を読み、意図どおりなら `composer story:accept` で `tests/Story/golden/` に昇格して再実行する（部分一致フィルタも渡せる）。golden のファイル名はキーから作る: どの文字種でも文字とその結合記号と数字は残し、ほかの並びを `-` にして、NFC にそろえる（`StoryCoverage::goldenFile()`）。
3. 昇格した golden の diff を確かめ、再実行で通ってから commit する。`forGuests()`・`forAdmins()`・`forAdminOrders()`・`forMembers()`・`forBuyers()` の行は、golden がないと失敗する。行のない golden、ファイル名が NFC でない golden、2 つの行が同じ golden に書く名前（大文字と小文字や記号だけが違う名前）は、`composer cs:story` が失敗にする。
4. `composer story:flows` で `docs/story-flows.md`、`docs/stories`、各行の `'alps'` URL を作り直す。行は `'<ストーリー名>' => [` で始め、複数行に書く（そうでない行には `'alps'` を付けられず、`composer cs:story` が失敗する）。

`forAdminOrders()` は、注文を読み書きする管理者の行。注文は Fake の fixture にある。

ログインした会員は `StoryModule::MEMBER_ID`（プロフィール・住所・カート・購入前の注文がある会員）、注文したことのある会員は `StoryModule::BUYER_ID`（注文履歴だけがある会員。プロフィールがないので `/mypage` には入れず、履歴のページから始める）としてログインして辿る。

辿れないことを示すストーリーは `unfollowable()`（URI、例外、あれば `flow-*`）に、最初のリクエストでファイルを送るストーリーは `uploads()`（URI、query、プロジェクトの根からのファイルのパス、code、path、`flow-*`）に書く。作ったものを読み戻すストーリー（201 の Location など）は Fake では保存されないので `persisted()` に書く（DB が付ける ID が毎回変わるので、ツリーは照合しない）。

## ALPS との突き合わせ

行の `'flow'` は、その行が辿るユーザーストーリーの `flow-*` タグ（`alps.json` の遷移の `tag` にある）。行はストーリーの全部でも一部でもよい。ストーリーの定義（誰が・何のために・始まりと終わりの状態）は [`tags.html`](../../tags.html) にある。`alps.json` と `tags.html` はテストを知らず、行が `flow-*` でストーリーを指す。

`composer cs:story` と `StoryCoverageTest` はすべての行について次を確かめる。

- 宣言したタグが `alps.json` にある
- 行が辿る rel（golden のある行は golden が記録したもの、ない行は URI の `#link=`）のうち `flow-*` タグを持つものはすべて、宣言したタグのどれかを持つ（複数宣言したときは、宣言したタグのどれもが、どれかの rel に付いている）
- `flow-*` タグを持たない遷移（`goHelp*` など）はどのストーリーにも属さないので、照合では中立に扱う
- 辿る遷移に `flow-*` タグがあれば、行はストーリーを宣言する。ストーリーを宣言しない（図のリンクも付かない）のは、辿る遷移のどれにも `flow-*` タグがない行だけ

食い違えば、行か `alps.json` のタグの正しい方を直す。

```bash
composer story:uncovered   # ストーリーごとに、始まりから終わりまで通す行と、宣言した行が辿らない遷移を列挙し、食い違えば失敗する
composer story:flows       # docs/story-flows.md、docs/stories（golden を記録する行ごとのページ）、各行の 'alps' の図の URL を作り直す
```

[`docs/stories`](../../docs/stories/index.md) は、golden を記録する行ごとのページ（`bear/devtools` の `story-docs` が golden と `Stories.php` から作る。commit するページには HTTP・HTML のログも画面も入れない）。GitHub Pages には、`.github/workflows/pages.yml` が 1.x への push ごとに `HttpStoryTest` と `HtmlStoryTest` を走らせ、`vendor/bin/story-screens` で HTML のログの画面を撮り、`php bin/story-coverage.php --pages` でそのログと画面を入れて作り直したページを出す（commit しない）。画面の説明には `alps.json` の状態と遷移の title を使う。[`docs/story-flows.md`](../../docs/story-flows.md) は、ユーザーストーリーの索引で、行の名前からそのページへリンクする。お客さまと管理者のストーリーの一覧（✓ は始まりから終わりまで通す行があるもの）に続き、ストーリーごとに `tags.html` の概要・終わりの状態・確かめ方、ALPS の図、代表の行（通す行、なければいちばん長い行）が辿る遷移を載せる。遷移は golden の記録から、送った値と、状態を変える遷移か 200 でなかったリクエストの method と code を添えて、終わりの状態に着くところまで番号を振り、その先は 1 文で書く。続けて、代表の行の rel・Be の記録・URI と、ほかの行（テストコードと golden へのリンク）を折りたたんで載せる。最後に、ストーリーを宣言した行が辿らない遷移（網羅）と機能領域。`flow-*` を宣言した行には、その行のストーリーで絞った公開の図への URL（`'alps' => 'https://be-framework.github.io/BeMart/alps.json.html?tag=…'`）が付く。`composer cs`（`cs:story`）は、この索引、`docs/stories`、`'alps'` URL が古いか、無いと失敗する（`StoryCoverageTest` が見るのは索引と `'alps'` URL）。

## 網羅の物差し

主な物差しは、ストーリーごとに、始まりから終わりまで通す行があるか。行が通すのは、そのストーリーを宣言し、辿った rel（golden のある行は、4xx・5xx で終わらなかったものだけ）が次を満たすとき。

- 始まりのページ（`tags.html` の `data-start-uri`）を開く: 行の最初のページか、辿った rel が GET で着いたページ（201・303 の Location の GET を含む。golden のない行は最初のページだけ）
- 入った後に、ストーリーの状態を変える遷移（そのストーリーの `unsafe`・`idempotent` の遷移）を 1 つ辿る。ストーリーにそれがなければ要らない
- 終わりの状態（`data-goal`）に着く rel を辿る

状態は `alps.json` の遷移の `rt` で読む。ストーリーのタグを付けた遷移のうち、どれだけを行が辿ったかの割合は補助に残す。

通す行がないストーリーは `composer cs`（`cs:story`）と `StoryCoverageTest` が失敗にする。通す行を書けないものだけ、`tags.html` の `<dd>` に `<p data-role="pending">理由</p>` を置いて保留にできる。理由は事実（欠けているリンクや画面、扱えない Fake）で書き、`docs/story-flows.md` のそのストーリーの節に出る。保留のストーリーを通す行が書けるようになったら、印を消すまで失敗する。

## 書けないとき

| 起きたこと | 意味 | 対応 |
|---|---|---|
| `LinkRelException` | 今いるリソースのメソッドに、その rel の `#[Link]` がない | リソースの宣言の問題。行で回避せず、止めて報告する |
| `ParameterException` | 必要な値（実行中にできる ID など）が URI に書けない | 同上 |
| `LinkException` | 辿った先の 201・303 の Location が、さらに転送する（リンクが辿る Location は 1 つ） | 実装の欠けなら報告する。決まった扱いなら `unfollowable()` に行を足し、キーに理由を書く |
| golden が毎回変わる | 実行ごとに変わる値（時刻、採番）がツリーに出ている | 報告する。直し方は、値を作る側を注入にして `StoryModule` で固定の実装を束縛すること（`ClockInterface`、`OrderNoIssuerInterface`、`InquiryTicketIssuerInterface` と同じ形）で、正規表現で消すことではない |

`src/` の `#[Link]` の追加と、`ResourceStoryTest`・`StoryModule` の変更は設計の判断になる。行と golden を足す作業の中ではしない。
