---
layout: default
title: ユーザーストーリー
---

# ユーザーストーリー

`composer story:flows` が `tags.html`・`alps.json`・`tests/Story/LinkStories.php` から作る。手で編集しない。✓ は始まりから終わりまで通すテストの行があるストーリー。テストごとの記録は [stories/index.md](stories/index.md)。

## お客さま

- [商品を見つける](#flow-customer-find-product) ✓
- [会員が買い物を終える](#flow-customer-purchase) ✓
- [会員でない客が買い物を終える](#flow-customer-guest-purchase) 保留
- [会員になる](#flow-customer-register) ✓
- [ログインする](#flow-customer-sign-in) 保留
- [パスワードを再発行する](#flow-customer-reset-password) 保留
- [登録情報を変える](#flow-customer-change-profile) ✓
- [お届け先を管理する](#flow-customer-manage-address) ✓
- [気になる商品を取っておく](#flow-customer-favorite) ✓
- [前と同じものを買い直す](#flow-customer-reorder) 保留
- [退会する](#flow-customer-withdraw) ✓
- [問い合わせる](#flow-customer-inquiry) ✓

## 管理者

- [管理画面にログインする](#flow-admin-sign-in) ✓
- [商品を登録して売り場に出す](#flow-admin-publish-product) ✓
- [規格を作り商品に割り当てる](#flow-admin-define-variations) ✓
- [商品の分類を整える](#flow-admin-organize-catalog) ✓
- [データを CSV で出し入れする](#flow-admin-exchange-csv) ✓
- [受注を処理して出荷を知らせる](#flow-admin-fulfill-order) ✓
- [電話などの注文を代わりに登録する](#flow-admin-create-order) 保留
- [受注について客にメールを送る](#flow-admin-mail-customer) ✓
- [出荷結果を CSV で取り込む](#flow-admin-import-shipping) ✓
- [会員を登録・修正する](#flow-admin-manage-customer) ✓
- [お知らせを出す](#flow-admin-publish-news) ✓
- [ページを作って画面に配置する](#flow-admin-publish-page) ✓
- [サイトの部品を直す](#flow-admin-edit-site-parts) ✓
- [売れる状態に店を設定する](#flow-admin-open-shop) ✓
- [売り方の条件を変える](#flow-admin-change-shop-terms) ✓
- [管理者メンバーと権限を整える](#flow-admin-manage-staff) ✓
- [デザインテンプレートを入れ替える](#flow-admin-change-design) ✓
- [プラグインで機能を足す](#flow-admin-extend-with-plugin) ✓
- [管理画面の守りを固める](#flow-admin-secure-shop) ✓
- [店を一時停止して作業する](#flow-admin-maintain-site) ✓

## お客さまのストーリー

<a id="flow-customer-find-product"></a>

### 商品を見つける

客が欲しい商品を見つける。

- 終わりの状態: 商品の詳細を見ている。
- 確かめ方: 商品詳細ページが表示される。
- 遷移図: [トップページ → 商品一覧 → 商品](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-find-product&tagOnly=1&label=title "Top → ProductList → Product")

テスト「[客が一覧で商品を見つけてカートに入れる](stories/客が一覧で商品を見つけてカートに入れる.md)」（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L88)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/客が一覧で商品を見つけてカートに入れる.stree.txt)）は、トップページ（`/`）から次の順に進む。

1. 商品一覧を見る（`nameKeyword` = sample）
2. 商品詳細を見る（商品コード = sample-001）。ここで終わりの状態に着く ✓

このあとテストは[会員でない客が買い物を終える](#flow-customer-guest-purchase)に入り、カートに追加して（商品コード = sample-001、数量 = 1、`POST 201`）カートに移る。

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-customer-find-product`
- rel: `goProductList` → `goProduct` → `doAddCartItem`
- Be の記録: `GetProductInput` → `ProductFetched`、`AddCartItemInput` → `QuantityAdjusted` → `CartMerged` → `CartItemAdded`
- テストが辿る URI:

  ```text
  page://self/#link=self:goProductList?nameKeyword=sample,self:goProduct?productCode=sample-001,self:doAddCartItem?productCode=sample-001&quantity=1&csrfToken=fake-csrf-token-bemart-2026
  ```

</details>

<details markdown="1"><summary>ほかの行（3）</summary>

- [商品詳細から一覧に戻り、カートへ進む](stories/商品詳細から一覧に戻り-カートへ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L153)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/商品詳細から一覧に戻り-カートへ進む.stree.txt)）
- [マイページから商品一覧へ進む](stories/マイページから商品一覧へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1547)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/マイページから商品一覧へ進む.stree.txt)）
- [過去の注文からその商品へ進む](stories/過去の注文からその商品へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1500)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/過去の注文からその商品へ進む.stree.txt)）

</details>

<a id="flow-customer-purchase"></a>

### 会員が買い物を終える

ログインした会員がカートの商品を注文する。カートの中身とお届け先を直してから注文できる。

- 終わりの状態: 注文が確定している。
- 確かめ方: 購入完了ページに注文番号が出る。
- 遷移図: [マイページ（注文履歴一覧） → カート → 購入手続き入口 → 注文確認 → 注文完了](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title "Mypage → Cart → CheckoutEntry → ShoppingConfirm → ShoppingComplete")

テスト「[注文手続きで注文を確認して確定する](stories/注文手続きで注文を確認して確定する.md)」（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1710)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/注文手続きで注文を確認して確定する.stree.txt)）は、マイページ（注文履歴一覧、`/mypage`）から次の順に進む。

1. カートを見る
2. 購入手続き入口へ進む
3. 注文内容を確認する（仮注文ID = aceface00000…、`payment` = 2、`POST 200`）
4. 注文を確定する（仮注文ID = aceface00000…、`POST 201`）。ここで終わりの状態に着く ✓

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-customer-purchase`
- rel: `goCart` → `goCheckoutEntry` → `doConfirmOrder` → `doCheckout`
- Be の記録: `GetCartsInput` → `CartsFetched`、`GetShoppingInput` → `ShoppingFetched`、`ConfirmOrderInput` → `PreOrderResolved` → `PurchaseFlowApplied` → `PaymentVerified` → `OrderConfirming` → `OrderConfirmed`、`CheckoutInput` → `CheckoutPrepared` → `CheckoutSettled` → `CheckoutCompleted`
- テストが辿る URI:

  ```text
  page://self/mypage#link=self:goCart,self:goCheckoutEntry,self:doConfirmOrder?preOrderId=aceface0000000000000000000000000000a11ce&payment=2&csrfToken=fake-csrf-token-bemart-2026,self:doCheckout?preOrderId=aceface0000000000000000000000000000a11ce&csrfToken=fake-csrf-token-bemart-2026
  ```

</details>

<details markdown="1"><summary>ほかの行（11）</summary>

- [購入完了からマイページへ進む](stories/購入完了からマイページへ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1718)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/購入完了からマイページへ進む.stree.txt)）
- [お届け先の選択から複数お届け先へ進み、注文手続きに戻る](stories/お届け先の選択から複数お届け先へ進み-注文手続きに戻る.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1742)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/お届け先の選択から複数お届け先へ進み-注文手続きに戻る.stree.txt)）
- [注文手続きでお届け先を選ぶ](stories/注文手続きでお届け先を選ぶ.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1726)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/注文手続きでお届け先を選ぶ.stree.txt)）
- [注文手続きでお届け先を編集する](stories/注文手続きでお届け先を編集する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1734)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/注文手続きでお届け先を編集する.stree.txt)）
- [お届け先の画面どうしを行き来する](stories/お届け先の画面どうしを行き来する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L169)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/お届け先の画面どうしを行き来する.stree.txt)）
- [カートに商品を入れて外す](stories/カートに商品を入れて外す.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1702)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/カートに商品を入れて外す.stree.txt)）
- [複数お届け先から新しいお届け先を追加し、複数お届け先に戻る](stories/複数お届け先から新しいお届け先を追加し-複数お届け先に戻る.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L185)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/複数お届け先から新しいお届け先を追加し-複数お届け先に戻る.stree.txt)）
- [マイページからカートへ進み、商品を追加する](stories/マイページからカートへ進み-商品を追加する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1686)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/マイページからカートへ進み-商品を追加する.stree.txt)）
- [カートの数量を変える](stories/カートの数量を変える.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1694)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/カートの数量を変える.stree.txt)）
- [複数お届け先の編集から一覧に戻る](stories/複数お届け先の編集から一覧に戻る.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L177)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/複数お届け先の編集から一覧に戻る.stree.txt)）
- [お届け先の変更からお届け先の選択に戻る](stories/お届け先の変更からお届け先の選択に戻る.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L211)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/お届け先の変更からお届け先の選択に戻る.stree.txt)）

</details>

<a id="flow-customer-guest-purchase"></a>

### 会員でない客が買い物を終える

会員登録をしない客が、お届け先を入力して注文する。カートの中身を直してから注文できる。

- 終わりの状態: 注文が確定している。
- 確かめ方: 購入完了ページに注文番号が出る。
- 保留: doSubmitNonMember の Location（/shopping?preOrderId=…）が、非会員ではさらにログインへ 303 する。リンクは Location を 1 つしか辿らないので、確認と確定に進めない。
- 遷移図: [カート → 購入ログイン → 非会員購入情報入力](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-guest-purchase&tagOnly=1&label=title "Cart → ShoppingLogin → ShoppingNonMember")

テスト「[客がカートに商品を入れ、非会員として注文手続きへ進む](stories/客がカートに商品を入れ-非会員として注文手続きへ進む.md)」（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L80)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/客がカートに商品を入れ-非会員として注文手続きへ進む.stree.txt)）は、カート（`/cart`）から次の順に進む。

1. カートに追加する（商品コード = sample-001、数量 = 1、`POST 201`）
2. 購入手続き入口へ進む（`GET 303` で購入ログインに移る）
3. 非会員購入情報入力へ進む

この行は終わりの状態（注文完了）まで着かない。

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-customer-guest-purchase`
- rel: `doAddCartItem` → `goCheckoutEntry` → `goShoppingNonMember`
- Be の記録: `AddCartItemInput` → `QuantityAdjusted` → `CartMerged` → `CartItemAdded`、`GetShoppingInput` → `ShoppingFetched`
- テストが辿る URI:

  ```text
  page://self/cart#link=self:doAddCartItem?productCode=sample-001&quantity=1&csrfToken=fake-csrf-token-bemart-2026,self:goCheckoutEntry,self:goShoppingNonMember
  ```

</details>

<details markdown="1"><summary>ほかの行（1）</summary>

- [客が一覧で商品を見つけてカートに入れる](stories/客が一覧で商品を見つけてカートに入れる.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L88)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/客が一覧で商品を見つけてカートに入れる.stree.txt)）

</details>

<a id="flow-customer-register"></a>

### 会員になる

客が会員登録をし、メールのリンクで本登録する。

- 終わりの状態: 会員登録を受け付けている。
- 確かめ方: 会員登録完了ページが表示される。
- 遷移図: [トップページ → 会員登録 → 会員登録完了](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-register&tagOnly=1&label=title "Top → CustomerRegistration → CustomerRegistrationComplete")

テスト「[客がトップページから会員登録する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1904)」は、トップページ（`/`）から次の順に進む。

1. 会員登録フォームを見る
2. 会員登録する（メールアドレス = story@example.com、`email_confirm` = story@example.com、パスワード = Story-pass-2026、`password_confirm` = Story-pass-2026、姓 = 物語、名 = 太郎、セイ = モノガタリ、メイ = タロウ、電話番号 = 0312345678、郵便番号 = 1000001、都道府県 = 13、市区町村 = 千代田区、番地・建物名 = 千代田1-1）。ここで終わりの状態に着く ✓

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-customer-register`
- rel: `goCustomerRegistration` → `doRegisterCustomer`
- テストが辿る URI:

  ```text
  page://self/#link=self:goCustomerRegistration,self:doRegisterCustomer?email=story%40example.com&email_confirm=story%40example.com&password=Story-pass-2026&password_confirm=Story-pass-2026&name01=%E7%89%A9%E8%AA%9E&name02=%E5%A4%AA%E9%83%8E&kana01=%E3%83%A2%E3%83%8E%E3%82%AC%E3%82%BF%E3%83%AA&kana02=%E3%82%BF%E3%83%AD%E3%82%A6&phoneNumber=0312345678&postalCode=1000001&pref=13&addr01=%E5%8D%83%E4%BB%A3%E7%94%B0%E5%8C%BA&addr02=%E5%8D%83%E4%BB%A3%E7%94%B01-1&csrfToken=fake-csrf-token-bemart-2026
  ```

</details>

<details markdown="1"><summary>ほかの行（3）</summary>

- [会員登録確認からトップに戻り、ログインへ進む](stories/会員登録確認からトップに戻り-ログインへ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L118)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/会員登録確認からトップに戻り-ログインへ進む.stree.txt)）
- [ログイン画面から会員登録フォームへ進む](stories/ログイン画面から会員登録フォームへ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L126)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/ログイン画面から会員登録フォームへ進む.stree.txt)）
- [注文手続きのログインから会員登録フォームへ進む](stories/注文手続きのログインから会員登録フォームへ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L161)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/注文手続きのログインから会員登録フォームへ進む.stree.txt)）

</details>

<a id="flow-customer-sign-in"></a>

### ログインする

会員がログインし、終わればログアウトする。

- 終わりの状態: ログインしている。
- 確かめ方: マイページが表示される。
- 保留: ログインは成功して /mypage へ 303 するが、リンクを辿るテストにログインのセッションが残らず、Location の GET /mypage が UnauthenticatedException になる。
- 遷移図: [遷移図を開く](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-sign-in&tagOnly=1&label=title)

このストーリーを辿るテストの行はない。

<a id="flow-customer-reset-password"></a>

### パスワードを再発行する

会員が忘れたパスワードを新しくする。

- 終わりの状態: 新しいパスワードが登録されている。
- 確かめ方: パスワード再設定の完了が表示され、ログインへのリンクが出る。
- 保留: パスワード再発行の依頼（ForgotPassword の POST）が宣言するリンクは goLogin だけ。doResetPassword は ForgotComplete と Reset が宣言し、Reset はメールのリンクで開くので、ログインから続けて辿れない。
- 遷移図: [ログイン → パスワード再発行依頼 → ログイン](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-reset-password&tagOnly=1&label=title "Login → PasswordResetRequest → Login")

テスト「[ログイン画面からパスワードの再発行を依頼する](stories/ログイン画面からパスワードの再発行を依頼する.md)」（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L134)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/ログイン画面からパスワードの再発行を依頼する.stree.txt)）は、ログイン（`/login`）から次の順に進む。

1. パスワードリセットを依頼する（メールアドレス = alice@example.com、`POST 200`）
2. ログイン画面を見る

この行は終わりの状態（パスワードリセット）まで着かない。

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-customer-reset-password`
- rel: `doRequestPasswordReset` → `goLogin`
- Be の記録: `RequestPasswordResetInput` → `PasswordResetRequested`
- テストが辿る URI:

  ```text
  page://self/login#link=self:doRequestPasswordReset?email=alice%40example.com&csrfToken=fake-csrf-token-bemart-2026,self:goLogin
  ```

</details>

<a id="flow-customer-change-profile"></a>

### 登録情報を変える

会員が自分の登録情報を変える。

- 終わりの状態: 登録情報が更新されている。
- 確かめ方: 会員情報変更の完了ページが表示される。
- 遷移図: [マイページ（注文履歴一覧） → 会員情報変更 → 会員情報変更完了](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-change-profile&tagOnly=1&label=title "Mypage → MypageChange → MypageChangeComplete")

テスト「[会員情報を変更して完了画面に着き、マイページに戻る](stories/会員情報を変更して完了画面に着き-マイページに戻る.md)」（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1555)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/会員情報を変更して完了画面に着き-マイページに戻る.stree.txt)）は、マイページ（注文履歴一覧、`/mypage`）から次の順に進む。

1. 会員情報変更画面を見る
2. 会員情報を更新する（メールアドレス = alice@example.com、姓 = 山田、名 = アリス、セイ = ヤマダ、メイ = アリス、電話番号 = 0312345678、郵便番号 = 1500001、都道府県 = 13、市区町村 = 渋谷区、番地・建物名 = 神南1-1、`POST 200`）
3. 会員情報変更完了を見る。ここで終わりの状態に着く ✓

このあとテストは続けて、マイページを見てマイページ（注文履歴一覧）に移る。

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-customer-change-profile`
- rel: `goMypageChange` → `doUpdateCustomer` → `goMypageChangeComplete` → `goMypage`
- Be の記録: `GetMypageChangeInput` → `MypageChangeFormFetched`、`UpdateCustomerInput` → `CustomerUpdated`、`GetMypageInput` → `MypageFetched`
- テストが辿る URI:

  ```text
  page://self/mypage#link=self:goMypageChange,self:doUpdateCustomer?email=alice%40example.com&name01=%E5%B1%B1%E7%94%B0&name02=%E3%82%A2%E3%83%AA%E3%82%B9&kana01=%E3%83%A4%E3%83%9E%E3%83%80&kana02=%E3%82%A2%E3%83%AA%E3%82%B9&phoneNumber=0312345678&postalCode=1500001&pref=13&addr01=%E6%B8%8B%E8%B0%B7%E5%8C%BA&addr02=%E7%A5%9E%E5%8D%971-1&csrfToken=fake-csrf-token-bemart-2026,self:goMypageChangeComplete,self:goMypage
  ```

</details>

<a id="flow-customer-manage-address"></a>

### お届け先を管理する

会員がお届け先を追加・変更・削除する。

- 終わりの状態: お届け先の一覧が更新されている。
- 確かめ方: お届け先一覧に変更が出る。
- 遷移図: [マイページ（注文履歴一覧） → 配送先住所一覧](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-manage-address&tagOnly=1&label=title "Mypage → CustomerAddressList")

テスト「[会員トップからお届け先一覧へ進み、お届け先を追加する](stories/会員トップからお届け先一覧へ進み-お届け先を追加する.md)」（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1658)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/会員トップからお届け先一覧へ進み-お届け先を追加する.stree.txt)）は、マイページ（注文履歴一覧、`/mypage`）から次の順に進む。

1. 配送先一覧を見る
2. 配送先を追加する（姓 = 山田、名 = 花子、郵便番号 = 1500001、都道府県 = 13、市区町村 = 渋谷区、番地・建物名 = 神南1-1、電話番号 = 0312345678、`POST 201`）。ここで終わりの状態に着く ✓

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-customer-manage-address`
- rel: `goCustomerAddressList` → `doCreateCustomerAddress`
- Be の記録: `GetCustomerAddressListInput` → `CustomerAddressListFetched`、`CreateCustomerAddressInput` → `CustomerAddressCreated`
- テストが辿る URI:

  ```text
  page://self/mypage#link=self:goCustomerAddressList,self:doCreateCustomerAddress?name01=%E5%B1%B1%E7%94%B0&name02=%E8%8A%B1%E5%AD%90&postalCode=1500001&pref=13&addr01=%E6%B8%8B%E8%B0%B7%E5%8C%BA&addr02=%E7%A5%9E%E5%8D%971-1&phoneNumber=0312345678&csrfToken=fake-csrf-token-bemart-2026
  ```

</details>

<details markdown="1"><summary>ほかの行（3）</summary>

- [お届け先一覧でお届け先を更新して削除する](stories/お届け先一覧でお届け先を更新して削除する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1631)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/お届け先一覧でお届け先を更新して削除する.stree.txt)）
- [会員情報変更からお届け先一覧へ進み、お届け先を追加する](stories/会員情報変更からお届け先一覧へ進み-お届け先を追加する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1620)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/会員情報変更からお届け先一覧へ進み-お届け先を追加する.stree.txt)）
- [お届け先画面からお届け先一覧に戻る](stories/お届け先画面からお届け先一覧に戻る.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1642)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/お届け先画面からお届け先一覧に戻る.stree.txt)）

</details>

<a id="flow-customer-favorite"></a>

### 気になる商品を取っておく

会員が商品をお気に入りに入れ、一覧で見る。

- 終わりの状態: 商品がお気に入りに入っている。
- 確かめ方: お気に入り一覧に商品が出る。
- 遷移図: [商品 → お気に入り商品一覧](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-favorite&tagOnly=1&label=title "Product → CustomerFavoriteProductList")

テスト「[商品ページでお気に入りに追加する](stories/商品ページでお気に入りに追加する.md)」（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1599)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/商品ページでお気に入りに追加する.stree.txt)）は、商品（`/product`）から次の順に進む。

1. お気に入りに追加する（商品コード = sample-001、`POST 201`）。ここで終わりの状態に着く ✓

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-customer-favorite`
- rel: `doAddFavorite`
- Be の記録: `AddFavoriteInput` → `FavoriteAdded`
- テストが辿る URI:

  ```text
  page://self/product?productCode=sample-001#link=self:doAddFavorite?productCode=sample-001&csrfToken=fake-csrf-token-bemart-2026
  ```

</details>

<details markdown="1"><summary>ほかの行（2）</summary>

- [お気に入り一覧でお気に入りを追加して削除する](stories/お気に入り一覧でお気に入りを追加して削除する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1569)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/お気に入り一覧でお気に入りを追加して削除する.stree.txt)）
- [お届け先一覧からマイページを経てお気に入りへ進む](stories/お届け先一覧からマイページを経てお気に入りへ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1650)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/お届け先一覧からマイページを経てお気に入りへ進む.stree.txt)）

</details>

<a id="flow-customer-reorder"></a>

### 前と同じものを買い直す

会員が過去の注文の商品をカートに入れ直す。

- 終わりの状態: 過去の注文の商品がカートに入っている。
- 確かめ方: カートに商品が出る。
- 保留: 注文履歴を持つ会員にプロフィールがなく、始まりの /mypage が UnauthenticatedException になる。
- 遷移図: [注文履歴詳細 → カート](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-reorder&tagOnly=1&label=title "MypageHistory → Cart")

テスト「[過去の注文を買い直す](stories/過去の注文を買い直す.md)」（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1508)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/過去の注文を買い直す.stree.txt)）は、注文履歴詳細（`/mypage/history`）から次の順に進む。

1. 再注文する（注文番号 = past00000000…、`POST 201`）

この行は終わりの状態の画面（カート）まで進むが、始まりのマイページ（注文履歴一覧、`/mypage`）から入らないので、始まりから終わりまで通す行には数えない。

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-customer-reorder`
- rel: `doReorder`
- Be の記録: `ReorderInput` → `ReorderResolving` → `Reordered`
- テストが辿る URI:

  ```text
  page://self/mypage/history?orderNo=past0000000000000000000000000001#link=self:doReorder?orderNo=past0000000000000000000000000001&csrfToken=fake-csrf-token-bemart-2026
  ```

</details>

<details markdown="1"><summary>ほかの行（1）</summary>

- [注文履歴から過去の注文を開く](stories/注文履歴から過去の注文を開く.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1492)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/注文履歴から過去の注文を開く.stree.txt)）

</details>

<a id="flow-customer-withdraw"></a>

### 退会する

会員が退会する。

- 終わりの状態: 会員が退会している。
- 確かめ方: 退会完了ページが表示される。
- 遷移図: [マイページ（注文履歴一覧） → 退会 → 退会実行確認 → 退会完了](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-withdraw&tagOnly=1&label=title "Mypage → MypageWithdraw → MypageWithdrawConfirm → MypageWithdrawComplete")

テスト「[退会を確認して完了する](stories/退会を確認して完了する.md)」（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1577)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/退会を確認して完了する.stree.txt)）は、マイページ（注文履歴一覧、`/mypage`）から次の順に進む。

1. 退会画面を見る
2. 退会実行確認を見る
3. 退会する（`POST 303`）。ここで終わりの状態に着く ✓

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-customer-withdraw`
- rel: `goMypageWithdraw` → `goMypageWithdrawConfirm` → `doWithdrawCustomer`
- Be の記録: `WithdrawCustomerInput` → `CustomerWithdrawn`
- テストが辿る URI:

  ```text
  page://self/mypage#link=self:goMypageWithdraw,self:goMypageWithdrawConfirm,self:doWithdrawCustomer?csrfToken=fake-csrf-token-bemart-2026
  ```

</details>

<details markdown="1"><summary>ほかの行（1）</summary>

- [お気に入り一覧から退会へ進む](stories/お気に入り一覧から退会へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1591)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/お気に入り一覧から退会へ進む.stree.txt)）

</details>

<a id="flow-customer-inquiry"></a>

### 問い合わせる

客が店に問い合わせる。

- 終わりの状態: 問い合わせを受け付けている。
- 確かめ方: 問い合わせ完了ページに受付番号が出る。
- 遷移図: [トップページ → お問い合わせフォーム → お問い合わせ完了](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-inquiry&tagOnly=1&label=title "Top → ContactForm → ContactComplete")

テスト「[問い合わせに受付番号が返る](stories/問い合わせに受付番号が返る.md)」（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L64)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/問い合わせに受付番号が返る.stree.txt)）は、トップページ（`/`）から次の順に進む。

1. お問い合わせフォームを見る
2. お問い合わせを送信する（お問い合わせ姓 = 山田、お問い合わせ名 = 太郎、お問い合わせメール = yamada@example.com、お問い合わせ内容 = A story asks a question.、`POST 303`）。ここで終わりの状態に着く ✓

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-customer-inquiry`
- rel: `goContactForm` → `doSubmitContact`
- Be の記録: `SubmitContactInput` → `ContactSubmitted`
- テストが辿る URI:

  ```text
  page://self/#link=self:goContactForm,self:doSubmitContact?contactName01=%E5%B1%B1%E7%94%B0&contactName02=%E5%A4%AA%E9%83%8E&contactEmail=yamada%40example.com&contactContents=A%20story%20asks%20a%20question.&csrfToken=fake-csrf-token-bemart-2026
  ```

</details>

<details markdown="1"><summary>ほかの行（1）</summary>

- [断られた問い合わせで遷移が止まる](stories/断られた問い合わせで遷移が止まる.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L72)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/断られた問い合わせで遷移が止まる.stree.txt)）

</details>

## 管理者のストーリー

<a id="flow-admin-sign-in"></a>

### 管理画面にログインする

管理者が 2 段階認証を含めてログインし、作業が終わればログアウトする。

- 終わりの状態: 管理画面にログインしている。
- 確かめ方: 管理画面トップが表示される。
- 遷移図: [管理画面ログイン → 二要素認証 → 管理画面トップ](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-sign-in&tagOnly=1&label=title "AdminLogin → TwoFactorAuth → AdminTop")

テスト「[管理者がログインし、2 段階認証を確かめて管理画面トップに着く](stories/管理者がログインし-2-段階認証を確かめて管理画面トップに着く.md)」（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L785)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理者がログインし-2-段階認証を確かめて管理画面トップに着く.stree.txt)）は、管理画面ログイン（`/admin/login`）から次の順に進む。

1. 管理者ログインする（ログインID = test-admin、`POST 303` で二要素認証に移る）
2. 二要素認証を確認する（`POST 303`）。ここで終わりの状態に着く ✓

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-admin-sign-in`
- rel: `doAdminLogin` → `doVerifyTwoFactorAuth`
- Be の記録: `AdminLoginInput` → `AdminAuthenticated`、`VerifyTwoFactorAuthInput` → `TwoFactorAuthVerified`
- テストが辿る URI:

  ```text
  page://self/admin/login#link=self:doAdminLogin?loginId=test-admin&password=local-dev-admin-password&csrfToken=fake-csrf-token-bemart-2026,self:doVerifyTwoFactorAuth?deviceToken=123456&csrfToken=fake-csrf-token-bemart-2026
  ```

</details>

<details markdown="1"><summary>ほかの行（2）</summary>

- [管理者がログインし、2 段階認証を求められる](stories/管理者がログインし-2-段階認証を求められる.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L775)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理者がログインし-2-段階認証を求められる.stree.txt)）
- [管理者が管理画面トップからログアウトする](stories/管理者が管理画面トップからログアウトする.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L807)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理者が管理画面トップからログアウトする.stree.txt)）

</details>

<a id="flow-admin-publish-product"></a>

### 商品を登録して売り場に出す

管理者が商品を登録・編集・複製し、公開する。要らなくなった商品は削除する。

- 終わりの状態: 商品が登録されている。
- 確かめ方: 商品の編集ページに登録した商品が出る。
- 遷移図: [商品一覧 → 商品](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-product&tagOnly=1&label=title "ProductList → Product")

テスト「[商品一覧から商品を開いて更新する](stories/商品一覧から商品を開いて更新する.md)」（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L352)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/商品一覧から商品を開いて更新する.stree.txt)）は、商品一覧（`/admin/product-list`）から次の順に進む。

1. 商品詳細を見る（商品コード = admin-active-001）
2. 商品を更新する（商品コード = admin-active-001、商品名 = Story Product、販売価格 = 1500、`PUT 303`）。ここで終わりの状態に着く ✓

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-admin-publish-product`
- rel: `goProduct` → `doUpdateProduct`
- Be の記録: `GetAdminProductInput` → `AdminProductFetched`、`AdminUpdateProductInput` → `AdminProductUpdated`
- テストが辿る URI:

  ```text
  page://self/admin/product-list#link=self:goProduct?productCode=admin-active-001,self:doUpdateProduct?productCode=admin-active-001&productName=Story%20Product&price02=1500&csrfToken=fake-csrf-token-bemart-2026
  ```

</details>

<details markdown="1"><summary>ほかの行（9）</summary>

- [商品規格を登録し、一覧を表示する](stories/商品規格を登録し-一覧を表示する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1013)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/商品規格を登録し-一覧を表示する.stree.txt)）
- [商品規格の画面から商品と一覧へ進む](stories/商品規格の画面から商品と一覧へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1005)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/商品規格の画面から商品と一覧へ進む.stree.txt)）
- [作成した商品をコピーし、コピーがその URL で表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1963)
- [更新した商品が表示される](stories/更新した商品が表示される.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L239)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/更新した商品が表示される.stree.txt)）
- [削除した商品が一覧から消える](stories/削除した商品が一覧から消える.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L250)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/削除した商品が一覧から消える.stree.txt)）
- [ステータスの一括変更ですべての商品コードを送る](stories/ステータスの一括変更ですべての商品コードを送る.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L342)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/ステータスの一括変更ですべての商品コードを送る.stree.txt)）
- [管理画面トップから商品一覧へ進む](stories/管理画面トップから商品一覧へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1153)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理画面トップから商品一覧へ進む.stree.txt)）
- [カテゴリの編集から商品一覧へ進む](stories/カテゴリの編集から商品一覧へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1199)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/カテゴリの編集から商品一覧へ進む.stree.txt)）
- [作成した商品がその URL で表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1955)

</details>

<a id="flow-admin-define-variations"></a>

### 規格を作り商品に割り当てる

管理者が規格と規格分類を作り、商品の規格を登録する。

- 終わりの状態: 商品に規格が登録されている。
- 確かめ方: 商品規格ページに規格が出る。
- 遷移図: [規格名一覧 → 商品一覧 → 商品 → 商品規格](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-define-variations&tagOnly=1&label=title "ClassNameList → ProductList → Product → ProductClass")

テスト「[規格名を作り、商品の画面から規格設定へ進み、規格を登録する](stories/規格名を作り-商品の画面から規格設定へ進み-規格を登録する.md)」（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1021)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/規格名を作り-商品の画面から規格設定へ進み-規格を登録する.stree.txt)）は、規格名一覧（`/admin/class-name/class-name-list`）から次の順に進む。

1. 規格名を作成する（規格名 = Story Class、`POST 201`）
2. 商品一覧を見る
3. 商品詳細を見る（商品コード = admin-active-001）
4. 商品規格編集を見る（商品コード = admin-active-001）。ここで終わりの状態に着く ✓

このあとテストは続けて、商品規格を登録して（商品コード = admin-active-001、販売価格 = 1000、在庫数 = 5、`POST 201`）商品規格に移る。

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-admin-define-variations`
- rel: `doCreateClassName` → `goProductList` → `goProduct` → `goProductClass` → `doRegisterProductClass`
- Be の記録: `CreateClassNameInput` → `ClassNameCreated`、`GetProductListInput` → `ProductListFetched`、`GetAdminProductInput` → `AdminProductFetched`、`AdminRegisterProductClassInput` → `AdminProductClassRegistered`
- テストが辿る URI:

  ```text
  page://self/admin/class-name/class-name-list#link=self:doCreateClassName?classNameLabel=Story%20Class&csrfToken=fake-csrf-token-bemart-2026,self:goProductList,self:goProduct?productCode=admin-active-001,self:goProductClass?productCode=admin-active-001,self:doRegisterProductClass?productCode=admin-active-001&price02=1000&stock=5&csrfToken=fake-csrf-token-bemart-2026
  ```

</details>

<details markdown="1"><summary>ほかの行（8）</summary>

- [商品規格を登録し、一覧を表示する](stories/商品規格を登録し-一覧を表示する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1013)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/商品規格を登録し-一覧を表示する.stree.txt)）
- [商品の画面から規格設定へ進み、規格を登録する](stories/商品の画面から規格設定へ進み-規格を登録する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1032)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/商品の画面から規格設定へ進み-規格を登録する.stree.txt)）
- [規格分類一覧を開き、また規格一覧を表示する](stories/規格分類一覧を開き-また規格一覧を表示する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L596)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/規格分類一覧を開き-また規格一覧を表示する.stree.txt)）
- [規格に規格分類を追加する](stories/規格に規格分類を追加する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1314)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/規格に規格分類を追加する.stree.txt)）
- [リンクのクエリで href テンプレートが埋まる](stories/リンクのクエリで-href-テンプレートが埋まる.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L261)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/リンクのクエリで-href-テンプレートが埋まる.stree.txt)）
- [new リンクで規格一覧の横に規格分類一覧が並ぶ](stories/new-リンクで規格一覧の横に規格分類一覧が並ぶ.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L269)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/new-リンクで規格一覧の横に規格分類一覧が並ぶ.stree.txt)）
- [管理画面トップから規格分類一覧へ進む](stories/管理画面トップから規格分類一覧へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1067)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理画面トップから規格分類一覧へ進む.stree.txt)）
- [作成した規格がその URL で表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1982)

</details>

<a id="flow-admin-organize-catalog"></a>

### 商品の分類を整える

管理者がカテゴリ、タグ、規格、規格分類を作り、直し、並べ替え、削除する。マスタデータの名前も整える。

- 終わりの状態: カテゴリ、タグ、規格が更新されている。
- 確かめ方: カテゴリの編集ページに更新したカテゴリが出る。
- 遷移図: [カテゴリ一覧 → カテゴリ](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-organize-catalog&tagOnly=1&label=title "CategoryList → Category")

テスト「[一覧から開いたカテゴリを更新する](stories/一覧から開いたカテゴリを更新する.md)」（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L642)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/一覧から開いたカテゴリを更新する.stree.txt)）は、カテゴリ一覧（`/admin/category/category-list`）から次の順に進む。

1. カテゴリ詳細を見る（カテゴリID = cat-food）
2. カテゴリを更新する（カテゴリID = cat-food、カテゴリ名 = Story Food、`PUT 303`）。ここで終わりの状態に着く ✓

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-admin-organize-catalog`
- rel: `goCategory` → `doUpdateCategory`
- Be の記録: `GetAdminCategoryInput` → `AdminCategoryFetched`、`UpdateCategoryInput` → `CategoryUpdated`
- テストが辿る URI:

  ```text
  page://self/admin/category/category-list#link=self:goCategory?categoryId=cat-food,self:doUpdateCategory?categoryId=cat-food&categoryName=Story%20Food&csrfToken=fake-csrf-token-bemart-2026
  ```

</details>

<details markdown="1"><summary>ほかの行（18）</summary>

- [一覧から開いたカテゴリを削除する](stories/一覧から開いたカテゴリを削除する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L653)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/一覧から開いたカテゴリを削除する.stree.txt)）
- [マスタデータを選んで更新する](stories/マスタデータを選んで更新する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L962)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/マスタデータを選んで更新する.stree.txt)）
- [規格分類一覧を開き、また規格一覧を表示する](stories/規格分類一覧を開き-また規格一覧を表示する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L596)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/規格分類一覧を開き-また規格一覧を表示する.stree.txt)）
- [商品一覧からカテゴリ一覧とその CSV へ進む](stories/商品一覧からカテゴリ一覧とその-csv-へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1191)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/商品一覧からカテゴリ一覧とその-csv-へ進む.stree.txt)）
- [一覧から規格を更新する](stories/一覧から規格を更新する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L578)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/一覧から規格を更新する.stree.txt)）
- [削除した規格が一覧から消える](stories/削除した規格が一覧から消える.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L588)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/削除した規格が一覧から消える.stree.txt)）
- [一覧から規格分類を更新する](stories/一覧から規格分類を更新する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L604)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/一覧から規格分類を更新する.stree.txt)）
- [削除した規格分類が一覧から消える](stories/削除した規格分類が一覧から消える.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L615)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/削除した規格分類が一覧から消える.stree.txt)）
- [削除したタグが一覧から消える](stories/削除したタグが一覧から消える.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L669)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/削除したタグが一覧から消える.stree.txt)）
- [規格に規格分類を追加する](stories/規格に規格分類を追加する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1314)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/規格に規格分類を追加する.stree.txt)）
- [規格分類一覧から規格一覧に戻る](stories/規格分類一覧から規格一覧に戻る.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L626)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/規格分類一覧から規格一覧に戻る.stree.txt)）
- [一覧からカテゴリを開く](stories/一覧からカテゴリを開く.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L634)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/一覧からカテゴリを開く.stree.txt)）
- [管理画面トップから規格一覧へ進む](stories/管理画面トップから規格一覧へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1075)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理画面トップから規格一覧へ進む.stree.txt)）
- [管理画面トップからタグ一覧へ進む](stories/管理画面トップからタグ一覧へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1161)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理画面トップからタグ一覧へ進む.stree.txt)）
- [タグの並び順を変える](stories/タグの並び順を変える.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1298)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/タグの並び順を変える.stree.txt)）
- [作成したカテゴリがその URL で表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1974)
- [作成した規格がその URL で表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1982)
- [作成したタグがその URL で表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L2006)

</details>

<a id="flow-admin-exchange-csv"></a>

### データを CSV で出し入れする

管理者が商品、カテゴリ、規格、規格分類を CSV で取り出して取り込み、受注と会員を CSV で取り出す。

- 終わりの状態: 取り込んだ商品が登録されている。
- 確かめ方: 商品一覧に戻る。
- 遷移図: [商品一覧 → 商品CSV → 商品一覧](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-exchange-csv&tagOnly=1&label=title "ProductList → ProductCsv → ProductList")

テスト「[商品一覧から商品 CSV へ進み、商品をインポートする](stories/商品一覧から商品-csv-へ進み-商品をインポートする.md)」（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1330)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/商品一覧から商品-csv-へ進み-商品をインポートする.stree.txt)）は、商品一覧（`/admin/product-list`）から次の順に進む。

1. 商品CSVをエクスポートする
2. 商品CSVをインポートする（`csv` = productCode,…、`POST 303`）。ここで終わりの状態に着く ✓

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-admin-exchange-csv`
- rel: `goExportProduct` → `doImportProductCsv`
- Be の記録: `AdminExportProductInput` → `AdminProductCsvExported`、`AdminCreateProductInput` → `AdminProductCreating` → `AdminProductCreated`
- テストが辿る URI:

  ```text
  page://self/admin/product-list#link=self:goExportProduct,self:doImportProductCsv?csv=productCode%2CproductName%2Cprice02%0D%0Astory-csv-001%2CStory%20CSV%20Product%2C1200%0D%0A&csrfToken=fake-csrf-token-bemart-2026
  ```

</details>

<details markdown="1"><summary>ほかの行（12）</summary>

- [送り状番号を更新し、受注メールを作って確認し、送る](stories/送り状番号を更新し-受注メールを作って確認し-送る.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1424)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/送り状番号を更新し-受注メールを作って確認し-送る.stree.txt)）
- [商品一覧からカテゴリ一覧とその CSV へ進む](stories/商品一覧からカテゴリ一覧とその-csv-へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1191)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/商品一覧からカテゴリ一覧とその-csv-へ進む.stree.txt)）
- [エクスポートした CSV から規格をインポートする](stories/エクスポートした-csv-から規格をインポートする.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L973)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/エクスポートした-csv-から規格をインポートする.stree.txt)）
- [エクスポートした CSV から規格分類をインポートする](stories/エクスポートした-csv-から規格分類をインポートする.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L981)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/エクスポートした-csv-から規格分類をインポートする.stree.txt)）
- [CSV からカテゴリをインポートする](stories/csv-からカテゴリをインポートする.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1322)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/csv-からカテゴリをインポートする.stree.txt)）
- [カテゴリをエクスポートする](stories/カテゴリをエクスポートする.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L661)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/カテゴリをエクスポートする.stree.txt)）
- [会員 CSV から規格 CSV へ進む](stories/会員-csv-から規格-csv-へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L989)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/会員-csv-から規格-csv-へ進む.stree.txt)）
- [商品一覧から商品 CSV へ進む](stories/商品一覧から商品-csv-へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L997)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/商品一覧から商品-csv-へ進む.stree.txt)）
- [カテゴリ一覧から受注 CSV へ進む](stories/カテゴリ一覧から受注-csv-へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1207)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/カテゴリ一覧から受注-csv-へ進む.stree.txt)）
- [規格一覧から規格分類 CSV へ進む](stories/規格一覧から規格分類-csv-へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1215)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/規格一覧から規格分類-csv-へ進む.stree.txt)）
- [受注一覧から会員 CSV へ進む](stories/受注一覧から会員-csv-へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1223)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/受注一覧から会員-csv-へ進む.stree.txt)）
- [会員一覧から規格 CSV へ進む](stories/会員一覧から規格-csv-へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1231)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/会員一覧から規格-csv-へ進む.stree.txt)）

</details>

<a id="flow-admin-fulfill-order"></a>

### 受注を処理して出荷を知らせる

管理者が受注を編集し、状態と送り状番号を更新して、出荷を知らせる。帳票を出し、要らない受注は削除する。

- 終わりの状態: 受注が処理されている。
- 確かめ方: 受注ページに更新した状態が出る。
- 遷移図: [受注一覧 → 受注](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-fulfill-order&tagOnly=1&label=title "OrderList → Order")

テスト「[受注を一覧から選んで編集し、ステータスを変える](stories/受注を一覧から選んで編集し-ステータスを変える.md)」（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1389)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/受注を一覧から選んで編集し-ステータスを変える.stree.txt)）は、受注一覧（`/admin/order-list`）から次の順に進む。

1. 受注詳細を見る（注文番号 = past00000000…）
2. 受注を更新する（注文番号 = past00000000…、値引き額 = 100、`PUT 200`）。ここで終わりの状態に着く ✓

このあとテストは続けて、受注ステータスを変更して（注文番号 = past00000000…、受注ステータス = 5、`POST 200`）受注に移る。

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-admin-fulfill-order`
- rel: `goOrder` → `doUpdateOrder` → `doUpdateOrderStatus`
- Be の記録: `GetAdminOrderInput` → `AdminOrderFetched`、`AdminUpdateOrderInput` → `AdminOrderUpdated`、`AdminUpdateOrderStatusInput` → `AdminOrderStatusUpdated`
- テストが辿る URI:

  ```text
  page://self/admin/order-list#link=self:goOrder?orderNo=past0000000000000000000000000001,self:doUpdateOrder?orderNo=past0000000000000000000000000001&discount=100&csrfToken=fake-csrf-token-bemart-2026,self:doUpdateOrderStatus?orderNo=past0000000000000000000000000001&orderStatus=5&csrfToken=fake-csrf-token-bemart-2026
  ```

</details>

<details markdown="1"><summary>ほかの行（5）</summary>

- [送り状番号を更新し、受注メールを作って確認し、送る](stories/送り状番号を更新し-受注メールを作って確認し-送る.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1424)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/送り状番号を更新し-受注メールを作って確認し-送る.stree.txt)）
- [受注を一覧から編集画面で開いて更新する](stories/受注を一覧から編集画面で開いて更新する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1401)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/受注を一覧から編集画面で開いて更新する.stree.txt)）
- [受注のお届け先を更新する](stories/受注のお届け先を更新する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1455)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/受注のお届け先を更新する.stree.txt)）
- [受注ページから出荷通知を送る](stories/受注ページから出荷通知を送る.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1444)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/受注ページから出荷通知を送る.stree.txt)）
- [受注ページから帳票 PDF を要求すると、未実装（501）が返る](stories/受注ページから帳票-pdf-を要求すると-未実装-501-が返る.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1436)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/受注ページから帳票-pdf-を要求すると-未実装-501-が返る.stree.txt)）

</details>

<a id="flow-admin-create-order"></a>

### 電話などの注文を代わりに登録する

管理者が客に代わって受注を登録する。

- 終わりの状態: 受注が登録されている。
- 確かめ方: 受注ページに登録した受注が出る。
- 保留: Fake の受注は保存されず、作成の応答が指す受注の取得が OrderNotFoundException になる。MySQL では、テスト用データベースに会員と商品の行がなく、fk_order_customer（1452）で失敗する。
- 遷移図: [受注一覧 → 管理受注編集画面 → 受注](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-create-order&tagOnly=1&label=title "OrderList → AdminOrderEditPage → Order")

テスト「[受注を一覧から編集画面で開いて更新する](stories/受注を一覧から編集画面で開いて更新する.md)」（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1401)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/受注を一覧から編集画面で開いて更新する.stree.txt)）は、受注一覧（`/admin/order-list`）から次の順に進む。

1. 受注編集を見る（注文番号 = past00000000…）
2. 受注を更新する（注文番号 = past00000000…、値引き額 = 100、`PUT 200`）

この行は終わりの状態の画面（受注）まで進むが、始まりから入ったあと、終わりの画面に着くまでに状態を変える遷移を通らないので、始まりから終わりまで通す行には数えない。

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-admin-create-order`
- rel: `goOrderEdit` → `doUpdateOrder`
- Be の記録: `GetAdminOrderInput` → `AdminOrderFetched`、`AdminUpdateOrderInput` → `AdminOrderUpdated`
- テストが辿る URI:

  ```text
  page://self/admin/order-list#link=self:goOrderEdit?orderNo=past0000000000000000000000000001,self:doUpdateOrder?orderNo=past0000000000000000000000000001&discount=100&csrfToken=fake-csrf-token-bemart-2026
  ```

</details>

<details markdown="1"><summary>ほかの行（1）</summary>

- [空の編集画面からの受注作成は、明細が不完全なので断られる](stories/空の編集画面からの受注作成は-明細が不完全なので断られる.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1412)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/空の編集画面からの受注作成は-明細が不完全なので断られる.stree.txt)）

</details>

<a id="flow-admin-mail-customer"></a>

### 受注について客にメールを送る

管理者が受注のメールを作り、確認して送る。

- 終わりの状態: メールを送っている。
- 確かめ方: 送信の結果が表示される。
- 遷移図: [受注 → 受注メール作成 → 受注メール確認 → メール送信履歴](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-mail-customer&tagOnly=1&label=title "Order → OrderMail → OrderMailConfirm → MailHistory")

テスト「[送り状番号を更新し、受注メールを作って確認し、送る](stories/送り状番号を更新し-受注メールを作って確認し-送る.md)」（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1424)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/送り状番号を更新し-受注メールを作って確認し-送る.stree.txt)）は、受注（`/admin/order`）から次の順に進む。

1. 伝票番号を更新する（注文番号 = past00000000…、追跡番号 = TRK0001、`PUT 200`）
2. 受注メール作成を見る（注文番号 = past00000000…）
3. 受注メール確認を見る（注文番号 = past00000000…）
4. 受注メールを送信する（注文番号 = past00000000…、`POST 200`）。ここで終わりの状態に着く ✓

このあとテストは[データを CSV で出し入れする](#flow-admin-exchange-csv)に入り、受注CSVをエクスポートして受注CSVに移る。

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-admin-mail-customer`
- rel: `doUpdateTrackingNumber` → `goOrderMail` → `goOrderMailConfirm` → `doSendOrderMail` → `goExportOrder`
- Be の記録: `UpdateTrackingNumberInput` → `TrackingNumberUpdated`、`AdminSendOrderMailInput` → `AdminOrderMailSent`、`AdminExportOrderInput` → `AdminOrderCsvExported`
- テストが辿る URI:

  ```text
  page://self/admin/order?orderNo=past0000000000000000000000000001#link=self:doUpdateTrackingNumber?orderNo=past0000000000000000000000000001&trackingNumber=TRK0001&csrfToken=fake-csrf-token-bemart-2026,self:goOrderMail?orderNo=past0000000000000000000000000001,self:goOrderMailConfirm?orderNo=past0000000000000000000000000001,self:doSendOrderMail?orderNo=past0000000000000000000000000001&csrfToken=fake-csrf-token-bemart-2026,self:goExportOrder
  ```

</details>

<details markdown="1"><summary>ほかの行（3）</summary>

- [メールテンプレートの件名を更新する](stories/メールテンプレートの件名を更新する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L677)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/メールテンプレートの件名を更新する.stree.txt)）
- [削除したメールテンプレートが画面から消える](stories/削除したメールテンプレートが画面から消える.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L687)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/削除したメールテンプレートが画面から消える.stree.txt)）
- [管理画面トップからメールテンプレート一覧へ進む](stories/管理画面トップからメールテンプレート一覧へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1113)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理画面トップからメールテンプレート一覧へ進む.stree.txt)）

</details>

<a id="flow-admin-import-shipping"></a>

### 出荷結果を CSV で取り込む

管理者が出荷の結果を CSV で取り込む。

- 終わりの状態: 出荷の結果が取り込まれている。
- 確かめ方: 出荷 CSV の取り込み結果が表示される。
- 遷移図: [受注一覧 → 配送CSV → 出荷CSV取込](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-import-shipping&tagOnly=1&label=title "OrderList → ShippingCsv → ShippingCsvImport")

テスト「[受注一覧から出荷 CSV へ進み、出荷結果を取り込む](stories/受注一覧から出荷-csv-へ進み-出荷結果を取り込む.md)」（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1370)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/受注一覧から出荷-csv-へ進み-出荷結果を取り込む.stree.txt)）は、受注一覧（`/admin/order-list`）から次の順に進む。

1. 配送CSVをエクスポートする
2. 配送CSVをインポートする（`csv` = shippingId,t…、`POST 200`）。ここで終わりの状態に着く ✓

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-admin-import-shipping`
- rel: `goExportShipping` → `doImportShippingCsv`
- Be の記録: `AdminExportShippingInput` → `AdminShippingCsvExported`、`AdminImportShippingCsvInput` → `AdminShippingCsvImported`
- テストが辿る URI:

  ```text
  page://self/admin/order-list#link=self:goExportShipping,self:doImportShippingCsv?csv=shippingId%2CtrackingNumber%0D%0A&csrfToken=fake-csrf-token-bemart-2026
  ```

</details>

<details markdown="1"><summary>ほかの行（2）</summary>

- [受注 CSV から出荷 CSV へ進み、受注一覧に戻る](stories/受注-csv-から出荷-csv-へ進み-受注一覧に戻る.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L747)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/受注-csv-から出荷-csv-へ進み-受注一覧に戻る.stree.txt)）
- [出荷 CSV をインポートする](stories/出荷-csv-をインポートする.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1362)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/出荷-csv-をインポートする.stree.txt)）

</details>

<a id="flow-admin-manage-customer"></a>

### 会員を登録・修正する

管理者が会員を登録し、登録情報とお届け先を直す。要らなくなった会員は削除する。

- 終わりの状態: 会員が登録・更新されている。
- 確かめ方: 会員ページに登録情報が出る。
- 遷移図: [会員一覧 → 会員](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-manage-customer&tagOnly=1&label=title "CustomerList → Customer")

テスト「[作成した会員がその URL で表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L2014)」は、会員一覧（`/admin/customer-list`）から次の順に進む。

1. 会員を作成する（メールアドレス = story-custom…、パスワード = Story-pass-2026、姓 = 管理、名 = 顧客、セイ = カンリ、メイ = コキャク、電話番号 = 0312345678、郵便番号 = 1000001、都道府県 = 13、市区町村 = 千代田区、番地・建物名 = 管理1-1）。ここで終わりの状態に着く ✓

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-admin-manage-customer`
- rel: `doCreateCustomer`
- テストが辿る URI:

  ```text
  page://self/admin/customer-list#link=self:doCreateCustomer?email=story-customer%40example.com&password=Story-pass-2026&name01=%E7%AE%A1%E7%90%86&name02=%E9%A1%A7%E5%AE%A2&kana01=%E3%82%AB%E3%83%B3%E3%83%AA&kana02=%E3%82%B3%E3%82%AD%E3%83%A3%E3%82%AF&phoneNumber=0312345678&postalCode=1000001&pref=13&addr01=%E5%8D%83%E4%BB%A3%E7%94%B0%E5%8C%BA&addr02=%E7%AE%A1%E7%90%861-1&csrfToken=fake-csrf-token-bemart-2026
  ```

</details>

<details markdown="1"><summary>ほかの行（3）</summary>

- [会員を一覧から開き、また一覧を表示する](stories/会員を一覧から開き-また一覧を表示する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L703)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/会員を一覧から開き-また一覧を表示する.stree.txt)）
- [会員の登録情報を更新する](stories/会員の登録情報を更新する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L711)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/会員の登録情報を更新する.stree.txt)）
- [削除した会員が一覧から消える](stories/削除した会員が一覧から消える.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L722)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/削除した会員が一覧から消える.stree.txt)）

</details>

<a id="flow-admin-publish-news"></a>

### お知らせを出す

管理者が新着情報を作り、更新し、表示を切り替え、削除する。

- 終わりの状態: 新着情報が登録されている。
- 確かめ方: 新着情報ページに内容が出る。
- 遷移図: [ニュース一覧 → ニュース](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-news&tagOnly=1&label=title "NewsList → News")

テスト「[新着情報を一覧から開いて更新する](stories/新着情報を一覧から開いて更新する.md)」（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L377)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/新着情報を一覧から開いて更新する.stree.txt)）は、ニュース一覧（`/admin/news/news-list`）から次の順に進む。

1. ニュース詳細を見る（ニュースID = nw-welcome）
2. ニュースを更新する（ニュースID = nw-welcome、ニュースタイトル = Story News、公開日 = 2027-03-02 00:00:00、ニュース本文 = Updated by a story.、新規ウィンドウで開く = 0、`PUT 303`）。ここで終わりの状態に着く ✓

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-admin-publish-news`
- rel: `goNews` → `doUpdateNews`
- Be の記録: `GetAdminNewsInput` → `AdminNewsFetched`、`UpdateNewsInput` → `NewsUpdated`
- テストが辿る URI:

  ```text
  page://self/admin/news/news-list#link=self:goNews?newsId=nw-welcome,self:doUpdateNews?newsTitle=Story%20News&publishDate=2027-03-02%2000%3A00%3A00&newsDescription=Updated%20by%20a%20story.&linkMethod=0&csrfToken=fake-csrf-token-bemart-2026
  ```

</details>

<details markdown="1"><summary>ほかの行（5）</summary>

- [削除した新着情報が一覧から消える](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1896)
- [一覧から開いた新着情報を削除する](stories/一覧から開いた新着情報を削除する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L388)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/一覧から開いた新着情報を削除する.stree.txt)）
- [新着情報を一覧から開き、また一覧を表示する](stories/新着情報を一覧から開き-また一覧を表示する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L916)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/新着情報を一覧から開き-また一覧を表示する.stree.txt)）
- [新着情報の ID で次のリンクの href テンプレートが埋まる](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1888)
- [作成した新着情報がその URL で表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1880)

</details>

<a id="flow-admin-publish-page"></a>

### ページを作って画面に配置する

管理者がページを作り、レイアウトに配置する。

- 終わりの状態: レイアウトが更新されている。
- 確かめ方: レイアウト一覧に戻る。
- 遷移図: [ページ一覧 → ページ → ブロック一覧 → レイアウト一覧](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-page&tagOnly=1&label=title "PageList → Page → BlockList → LayoutList")

テスト「[ページを更新し、ブロックとレイアウトの一覧へ進む](stories/ページを更新し-ブロックとレイアウトの一覧へ進む.md)」（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L439)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/ページを更新し-ブロックとレイアウトの一覧へ進む.stree.txt)）は、ページ一覧（`/admin/page/page-list`）から次の順に進む。

1. ページを更新する（ページID = pg-company、ページ名 = Story Page、`PUT 303` でページに移る）
2. ブロック一覧を見る
3. レイアウト一覧を見る。ここで終わりの状態に着く ✓

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-admin-publish-page`
- rel: `doUpdatePage` → `goBlockList` → `goLayoutList`
- Be の記録: `UpdatePageInput` → `PageUpdated`、`GetAdminBlockListInput` → `AdminBlockListFetched`、`GetAdminLayoutListInput` → `AdminLayoutListFetched`
- テストが辿る URI:

  ```text
  page://self/admin/page/page-list#link=self:doUpdatePage?pageId=pg-company&pageName=Story%20Page&csrfToken=fake-csrf-token-bemart-2026,self:goBlockList,self:goLayoutList
  ```

</details>

<details markdown="1"><summary>ほかの行（8）</summary>

- [新着情報、ページ、ブロック、レイアウトの一覧を順にたどる](stories/新着情報-ページ-ブロック-レイアウトの一覧を順にたどる.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1247)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/新着情報-ページ-ブロック-レイアウトの一覧を順にたどる.stree.txt)）
- [レイアウト一覧からレイアウトを開いて更新する](stories/レイアウト一覧からレイアウトを開いて更新する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L312)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/レイアウト一覧からレイアウトを開いて更新する.stree.txt)）
- [GET の連鎖でレイアウト一覧を回って戻る](stories/get-の連鎖でレイアウト一覧を回って戻る.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L323)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/get-の連鎖でレイアウト一覧を回って戻る.stree.txt)）
- [一覧からページを更新する](stories/一覧からページを更新する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L304)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/一覧からページを更新する.stree.txt)）
- [削除したページが一覧から消える](stories/削除したページが一覧から消える.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L402)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/削除したページが一覧から消える.stree.txt)）
- [管理画面トップからブロック一覧へ進む](stories/管理画面トップからブロック一覧へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1059)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理画面トップからブロック一覧へ進む.stree.txt)）
- [管理画面トップからレイアウト一覧へ進む](stories/管理画面トップからレイアウト一覧へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1097)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理画面トップからレイアウト一覧へ進む.stree.txt)）
- [作成したページがその URL で表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1939)

</details>

<a id="flow-admin-edit-site-parts"></a>

### サイトの部品を直す

管理者がブロックを作り、ブロック、レイアウト、特定商取引法、CSS、JavaScript を直す。

- 終わりの状態: 作ったブロックが保存されている。
- 確かめ方: ブロックの編集ページに作ったブロックが出る。
- 遷移図: [ブロック一覧 → ブロック](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-edit-site-parts&tagOnly=1&label=title "BlockList → Block")

テスト「[作成したブロックがその URL で表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1947)」は、ブロック一覧（`/admin/block/block-list`）から次の順に進む。

1. ブロックを作成する（ブロック名 = Story Block、ブロックファイル名 = story_block_new）。ここで終わりの状態に着く ✓

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-admin-edit-site-parts`
- rel: `doCreateBlock`
- テストが辿る URI:

  ```text
  page://self/admin/block/block-list#link=self:doCreateBlock?blockName=Story%20Block&blockFileName=story_block_new&csrfToken=fake-csrf-token-bemart-2026
  ```

</details>

<details markdown="1"><summary>ほかの行（12）</summary>

- [新着情報、ページ、ブロック、レイアウトの一覧を順にたどる](stories/新着情報-ページ-ブロック-レイアウトの一覧を順にたどる.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1247)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/新着情報-ページ-ブロック-レイアウトの一覧を順にたどる.stree.txt)）
- [レイアウト一覧からレイアウトを開いて更新する](stories/レイアウト一覧からレイアウトを開いて更新する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L312)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/レイアウト一覧からレイアウトを開いて更新する.stree.txt)）
- [GET の連鎖でレイアウト一覧を回って戻る](stories/get-の連鎖でレイアウト一覧を回って戻る.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L323)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/get-の連鎖でレイアウト一覧を回って戻る.stree.txt)）
- [特定商取引法から CSS の画面と JS の画面へ進む](stories/特定商取引法から-css-の画面と-js-の画面へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1255)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/特定商取引法から-css-の画面と-js-の画面へ進む.stree.txt)）
- [ブロックを更新してブロック一覧に戻る](stories/ブロックを更新してブロック一覧に戻る.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L410)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/ブロックを更新してブロック一覧に戻る.stree.txt)）
- [削除したブロックが一覧から消える](stories/削除したブロックが一覧から消える.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L421)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/削除したブロックが一覧から消える.stree.txt)）
- [特定商取引法を更新する](stories/特定商取引法を更新する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L429)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/特定商取引法を更新する.stree.txt)）
- [CSS を更新する](stories/css-を更新する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L924)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/css-を更新する.stree.txt)）
- [JS を更新する](stories/js-を更新する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L932)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/js-を更新する.stree.txt)）
- [管理画面トップからブロック一覧へ進む](stories/管理画面トップからブロック一覧へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1059)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理画面トップからブロック一覧へ進む.stree.txt)）
- [管理画面トップからレイアウト一覧へ進む](stories/管理画面トップからレイアウト一覧へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1097)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理画面トップからレイアウト一覧へ進む.stree.txt)）
- [管理画面トップから特定商取引法の画面へ進む](stories/管理画面トップから特定商取引法の画面へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1183)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理画面トップから特定商取引法の画面へ進む.stree.txt)）

</details>

<a id="flow-admin-open-shop"></a>

### 売れる状態に店を設定する

管理者が基本情報、支払方法、配送方法、税率を設定する。

- 終わりの状態: 店の設定が保存されている。
- 確かめ方: 税率一覧が表示される。
- 遷移図: [基本情報 → 支払方法一覧 → 配送方法一覧 → 税率ルール一覧](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-open-shop&tagOnly=1&label=title "BaseInfo → PaymentList → DeliveryList → TaxRuleList")

テスト「[基本情報を更新し、支払方法、配送方法、税率の一覧へ進む](stories/基本情報を更新し-支払方法-配送方法-税率の一覧へ進む.md)」（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L539)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/基本情報を更新し-支払方法-配送方法-税率の一覧へ進む.stree.txt)）は、基本情報（`/admin/base-info`）から次の順に進む。

1. 基本情報を更新する（ショップ名 = Story Shop、ショップ名フリガナ = ストーリーショップ、ショップ名英語 = Story Shop、会社名 = Story Company、郵便番号 = 1500001、都道府県 = 13、市区町村 = 渋谷区、番地・建物名 = 1-1、電話番号 = 0312345678、営業時間 = 10:00-18:00、送信元/BCC メールアドレス = shop@example.com、お問い合わせ用メールアドレス = shop@example.com、返信先メールアドレス = shop@example.com、Return-Path メールアドレス = shop@example.com、`POST 200`）
2. 支払方法一覧を見る
3. 配送方法一覧を見る
4. 税率ルール一覧を見る。ここで終わりの状態に着く ✓

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-admin-open-shop`
- rel: `doUpdateBaseInfo` → `goPaymentList` → `goDeliveryList` → `goTaxRuleList`
- Be の記録: `UpdateBaseInfoInput` → `BaseInfoUpdated`、`GetAdminPaymentListInput` → `AdminPaymentListFetched`、`GetAdminDeliveryListInput` → `AdminDeliveryListFetched`、`GetAdminTaxRuleListInput` → `AdminTaxRuleListFetched`
- テストが辿る URI:

  ```text
  page://self/admin/base-info#link=self:doUpdateBaseInfo?shopName=Story%20Shop&shopKana=%E3%82%B9%E3%83%88%E3%83%BC%E3%83%AA%E3%83%BC%E3%82%B7%E3%83%A7%E3%83%83%E3%83%97&shopNameEng=Story%20Shop&companyName=Story%20Company&postalCode=1500001&pref=13&addr01=%E6%B8%8B%E8%B0%B7%E5%8C%BA&addr02=1-1&phoneNumber=0312345678&businessHour=10%3A00-18%3A00&shopEmail01=shop%40example.com&shopEmail02=shop%40example.com&shopEmail03=shop%40example.com&shopEmail04=shop%40example.com&csrfToken=fake-csrf-token-bemart-2026,self:goPaymentList,self:goDeliveryList,self:goTaxRuleList
  ```

</details>

<details markdown="1"><summary>ほかの行（9）</summary>

- [支払方法、配送方法、税率の一覧を順にたどり、営業日カレンダーへ進む](stories/支払方法-配送方法-税率の一覧を順にたどり-営業日カレンダーへ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1239)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/支払方法-配送方法-税率の一覧を順にたどり-営業日カレンダーへ進む.stree.txt)）
- [基本情報から一覧を経て支払方法へ進む](stories/基本情報から一覧を経て支払方法へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L484)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/基本情報から一覧を経て支払方法へ進む.stree.txt)）
- [基本情報を更新し、もう一度表示する](stories/基本情報を更新し-もう一度表示する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L462)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/基本情報を更新し-もう一度表示する.stree.txt)）
- [メールテンプレートから支払方法一覧へ進む](stories/メールテンプレートから支払方法一覧へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L695)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/メールテンプレートから支払方法一覧へ進む.stree.txt)）
- [管理画面トップから配送方法一覧へ進む](stories/管理画面トップから配送方法一覧へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1089)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理画面トップから配送方法一覧へ進む.stree.txt)）
- [管理画面トップから支払方法一覧へ進む](stories/管理画面トップから支払方法一覧へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1139)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理画面トップから支払方法一覧へ進む.stree.txt)）
- [管理画面トップから税率一覧へ進む](stories/管理画面トップから税率一覧へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1169)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理画面トップから税率一覧へ進む.stree.txt)）
- [作成した支払方法がその URL で表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1990)
- [作成した配送方法がその URL で表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1998)

</details>

<a id="flow-admin-change-shop-terms"></a>

### 売り方の条件を変える

店を開いたあとで、管理者が支払方法、配送方法、税率、営業日、マスタデータを変える。最初の設定は「売れる状態に店を設定する」。

- 終わりの状態: 変えた条件が保存されている。
- 確かめ方: 配送方法の編集ページに変えた内容が出る。
- 遷移図: [配送方法一覧 → 配送方法](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-change-shop-terms&tagOnly=1&label=title "DeliveryList → Delivery")

テスト「[一覧から開いた配送方法を更新する](stories/一覧から開いた配送方法を更新する.md)」（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L492)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/一覧から開いた配送方法を更新する.stree.txt)）は、配送方法一覧（`/admin/delivery/delivery-list`）から次の順に進む。

1. 配送方法詳細を見る（配送方法ID = del-yamato）
2. 配送方法を更新する（配送方法ID = del-yamato、配送業者名 = Story Delivery、`visible` = 1、`PUT 303`）。ここで終わりの状態に着く ✓

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-admin-change-shop-terms`
- rel: `goDelivery` → `doUpdateDelivery`
- Be の記録: `GetAdminDeliveryListInput` → `AdminDeliveryListFetched`、`UpdateDeliveryInput` → `DeliveryUpdated`
- テストが辿る URI:

  ```text
  page://self/admin/delivery/delivery-list#link=self:goDelivery?deliveryId=del-yamato,self:doUpdateDelivery?deliveryId=del-yamato&deliveryName=Story%20Delivery&visible=1&csrfToken=fake-csrf-token-bemart-2026
  ```

</details>

<details markdown="1"><summary>ほかの行（14）</summary>

- [支払方法、配送方法、税率の一覧を順にたどり、営業日カレンダーへ進む](stories/支払方法-配送方法-税率の一覧を順にたどり-営業日カレンダーへ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1239)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/支払方法-配送方法-税率の一覧を順にたどり-営業日カレンダーへ進む.stree.txt)）
- [マスタデータを選んで更新する](stories/マスタデータを選んで更新する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L962)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/マスタデータを選んで更新する.stree.txt)）
- [基本情報から一覧を経て支払方法へ進む](stories/基本情報から一覧を経て支払方法へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L484)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/基本情報から一覧を経て支払方法へ進む.stree.txt)）
- [支払方法を削除して一覧に戻る](stories/支払方法を削除して一覧に戻る.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L277)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/支払方法を削除して一覧に戻る.stree.txt)）
- [更新した支払方法がもう一度表示される](stories/更新した支払方法がもう一度表示される.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L285)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/更新した支払方法がもう一度表示される.stree.txt)）
- [削除した配送方法が一覧から消える](stories/削除した配送方法が一覧から消える.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L296)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/削除した配送方法が一覧から消える.stree.txt)）
- [削除した税率が一覧から消える](stories/削除した税率が一覧から消える.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L503)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/削除した税率が一覧から消える.stree.txt)）
- [営業日カレンダーに休日を追加する](stories/営業日カレンダーに休日を追加する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L511)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/営業日カレンダーに休日を追加する.stree.txt)）
- [営業日カレンダーの休日を更新する](stories/営業日カレンダーの休日を更新する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L521)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/営業日カレンダーの休日を更新する.stree.txt)）
- [営業日カレンダーから休日を削除する](stories/営業日カレンダーから休日を削除する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L531)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/営業日カレンダーから休日を削除する.stree.txt)）
- [配送方法を一覧で非表示にする](stories/配送方法を一覧で非表示にする.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1306)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/配送方法を一覧で非表示にする.stree.txt)）
- [作成した支払方法がその URL で表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1990)
- [作成した配送方法がその URL で表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1998)
- [存在しない支払方法で遷移が止まる](stories/存在しない支払方法で遷移が止まる.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L331)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/存在しない支払方法で遷移が止まる.stree.txt)）

</details>

<a id="flow-admin-manage-staff"></a>

### 管理者メンバーと権限を整える

管理者がメンバーを登録・更新し、権限を変える。

- 終わりの状態: 権限が更新されている。
- 確かめ方: 権限ページが表示される。
- 遷移図: [管理者メンバー一覧 → 権限ルール](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-manage-staff&tagOnly=1&label=title "MemberList → AuthorityRole")

テスト「[メンバー一覧から権限を変える](stories/メンバー一覧から権限を変える.md)」（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L839)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/メンバー一覧から権限を変える.stree.txt)）は、管理者メンバー一覧（`/admin/member-list`）から次の順に進む。

1. 権限ルールを更新する（ログインID = shop-owner、権限 = 0、`POST 200`）。ここで終わりの状態に着く ✓

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-admin-manage-staff`
- rel: `doUpdateAuthorityRole`
- Be の記録: `UpdateAuthorityRoleInput` → `AuthorityRoleUpdated`
- テストが辿る URI:

  ```text
  page://self/admin/member-list#link=self:doUpdateAuthorityRole?loginId=shop-owner&authority=0&csrfToken=fake-csrf-token-bemart-2026
  ```

</details>

<details markdown="1"><summary>ほかの行（2）</summary>

- [一覧からメンバーを更新する](stories/一覧からメンバーを更新する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L847)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/一覧からメンバーを更新する.stree.txt)）
- [一覧からメンバーを削除する](stories/一覧からメンバーを削除する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L855)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/一覧からメンバーを削除する.stree.txt)）

</details>

<a id="flow-admin-change-design"></a>

### デザインテンプレートを入れ替える

管理者がテンプレートを追加・取得し、使うものを選び、要らないものを削除する。

- 終わりの状態: テンプレート一覧に変更が反映されている。
- 確かめ方: テンプレート一覧が表示される。
- 遷移図: [デザインテンプレート一覧](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-change-design&tagOnly=1&label=title "TemplateList")

テスト「[テンプレートを選び、テンプレート追加画面を開く](stories/テンプレートを選び-テンプレート追加画面を開く.md)」（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L940)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/テンプレートを選び-テンプレート追加画面を開く.stree.txt)）は、デザインテンプレート一覧（`/admin/template/template-list`）から次の順に進む。

1. テンプレートを選択する（テンプレートID = tp-default-sp、`PUT 303`）。ここで終わりの状態に着く ✓

このあとテストは続けて、テンプレート追加を見てテンプレート追加に移る。

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-admin-change-design`
- rel: `doSelectTemplate` → `goTemplateInstall`
- Be の記録: `SelectTemplateInput` → `TemplateSelected`
- テストが辿る URI:

  ```text
  page://self/admin/template/template-list#link=self:doSelectTemplate?templateId=tp-default-sp&csrfToken=fake-csrf-token-bemart-2026,self:goTemplateInstall
  ```

</details>

<details markdown="1"><summary>ほかの行（2）</summary>

- [一覧からテンプレートを削除する](stories/一覧からテンプレートを削除する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L948)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/一覧からテンプレートを削除する.stree.txt)）
- [テンプレートを追加すると、また追加フォームが開く](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1830)

</details>

<a id="flow-admin-extend-with-plugin"></a>

### プラグインで機能を足す

管理者がプラグインを入れて有効にし、要らなくなれば無効にして外す。

- 終わりの状態: プラグインの導入と有効・無効が反映されている。
- 確かめ方: 操作の結果が表示される。
- 遷移図: [プラグイン一覧 → プラグイン](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-extend-with-plugin&tagOnly=1&label=title "PluginList → Plugin")

テスト「[プラグインを有効にする](stories/プラグインを有効にする.md)」（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1338)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/プラグインを有効にする.stree.txt)）は、プラグイン一覧（`/admin/plugin-list`）から次の順に進む。

1. プラグインを有効化する（プラグインコード = Sample/DisabledPlugin、`POST 200`）。ここで終わりの状態に着く ✓

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-admin-extend-with-plugin`
- rel: `doEnablePlugin`
- Be の記録: `EnablePluginInput` → `PluginEnabled`
- テストが辿る URI:

  ```text
  page://self/admin/plugin-list#link=self:doEnablePlugin?pluginCode=Sample%2FDisabledPlugin&csrfToken=fake-csrf-token-bemart-2026
  ```

</details>

<details markdown="1"><summary>ほかの行（2）</summary>

- [プラグインを無効にする](stories/プラグインを無効にする.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1346)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/プラグインを無効にする.stree.txt)）
- [プラグインをアンインストールする](stories/プラグインをアンインストールする.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1354)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/プラグインをアンインストールする.stree.txt)）

</details>

<a id="flow-admin-secure-shop"></a>

### 管理画面の守りを固める

管理者が 2 段階認証を設定し、ログイン履歴を見て、セキュリティ設定とパスワードを変える。

- 終わりの状態: セキュリティ設定が保存されている。
- 確かめ方: セキュリティページに設定が出る。
- 遷移図: [二要素認証設定 → 管理画面トップ → ログイン履歴一覧 → セキュリティ設定](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-secure-shop&tagOnly=1&label=title "TwoFactorAuthSet → AdminTop → LoginHistoryList → Security")

テスト「[2 段階認証を設定し、ログイン履歴からセキュリティ設定を更新する](stories/2-段階認証を設定し-ログイン履歴からセキュリティ設定を更新する.md)」（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L796)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/2-段階認証を設定し-ログイン履歴からセキュリティ設定を更新する.stree.txt)）は、二要素認証設定（`/admin/two-factor-auth-set`）から次の順に進む。

1. 二要素認証を設定する（`PUT 303` で管理画面トップに移る）
2. ログイン履歴を見る
3. セキュリティ設定を見る。ここで終わりの状態に着く ✓

このあとテストは続けて、セキュリティ設定を更新して（`PUT 303`）セキュリティ設定に移る。

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-admin-secure-shop`
- rel: `doSetTwoFactorAuth` → `goLoginHistoryList` → `goSecurity` → `doUpdateSecurity`
- Be の記録: `SetTwoFactorAuthInput` → `TwoFactorAuthConfigured`、`GetLoginHistoryListInput` → `LoginHistoryListFetched`、`UpdateSecurityInput` → `SecuritySettingsUpdated`
- テストが辿る URI:

  ```text
  page://self/admin/two-factor-auth-set#link=self:doSetTwoFactorAuth?deviceToken=123456&csrfToken=fake-csrf-token-bemart-2026,self:goLoginHistoryList,self:goSecurity,self:doUpdateSecurity?csrfToken=fake-csrf-token-bemart-2026
  ```

</details>

<details markdown="1"><summary>ほかの行（3）</summary>

- [ログイン履歴からセキュリティ設定へ進んで更新する](stories/ログイン履歴からセキュリティ設定へ進んで更新する.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L863)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/ログイン履歴からセキュリティ設定へ進んで更新する.stree.txt)）
- [管理画面トップからログイン履歴へ進む](stories/管理画面トップからログイン履歴へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1105)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理画面トップからログイン履歴へ進む.stree.txt)）
- [権限からログイン履歴へ進む](stories/権限からログイン履歴へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1277)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/権限からログイン履歴へ進む.stree.txt)）

</details>

<a id="flow-admin-maintain-site"></a>

### 店を一時停止して作業する

管理者がキャッシュを消し、メンテナンスモードを切り替える。

- 終わりの状態: メンテナンスモードが切り替わっている。
- 確かめ方: メンテナンスページに状態が出る。
- 遷移図: [キャッシュ管理 → メンテナンス管理](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-maintain-site&tagOnly=1&label=title "ContentCache → Maintenance")

テスト「[キャッシュを消してメンテナンス画面へ進む](stories/キャッシュを消してメンテナンス画面へ進む.md)」（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L887)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/キャッシュを消してメンテナンス画面へ進む.stree.txt)）は、キャッシュ管理（`/admin/content/cache`）から次の順に進む。

1. キャッシュを削除する（`PUT 303` でキャッシュ管理に移る）
2. メンテナンス管理を見る。ここで終わりの状態に着く ✓

<details markdown="1"><summary>テストの詳細</summary>

- タグ: `flow-admin-maintain-site`
- rel: `doClearCache` → `goMaintenance`
- Be の記録: `ClearCacheInput` → `CacheCleared`
- テストが辿る URI:

  ```text
  page://self/admin/content/cache#link=self:doClearCache?csrfToken=fake-csrf-token-bemart-2026,self:goMaintenance
  ```

</details>

<details markdown="1"><summary>ほかの行（3）</summary>

- [キャッシュ管理からメンテナンスとシステム情報へ進む](stories/キャッシュ管理からメンテナンスとシステム情報へ進む.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1263)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/キャッシュ管理からメンテナンスとシステム情報へ進む.stree.txt)）
- [メンテナンスモードを有効にする](stories/メンテナンスモードを有効にする.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L871)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/メンテナンスモードを有効にする.stree.txt)）
- [キャッシュを消す](stories/キャッシュを消す.md)（[テスト](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L879)・[記録](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/キャッシュを消す.stree.txt)）

</details>

## 網羅

始まりから終わりまで通す行があるかが主な物差し。決まりは [`tests/Story/README.md`](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/README.md) にある。

| ストーリー | 通す | 辿った遷移 | 辿っていない遷移 |
|---|---|---|---|
| [商品を見つける](#flow-customer-find-product) | ✓ | 2 / 2 | - |
| [会員が買い物を終える](#flow-customer-purchase) | ✓ | 14 / 16 | `doSelectCartForCheckout`<br>`doShoppingRedirectTo` |
| [会員でない客が買い物を終える](#flow-customer-guest-purchase) | 保留 | 3 / 10 | `doUpdateCartItemQuantity`<br>`doRemoveCartItem`<br>`doSelectCartForCheckout`<br>`doSubmitNonMember`<br>`doShoppingRedirectTo`<br>`doConfirmOrder`<br>`doCheckout` |
| [会員になる](#flow-customer-register) | ✓ | 3 / 4 | `doActivateCustomer` |
| [ログインする](#flow-customer-sign-in) | 保留 | 0 / 2 | `doLogin`<br>`doLogout` |
| [パスワードを再発行する](#flow-customer-reset-password) | 保留 | 1 / 2 | `doResetPassword` |
| [登録情報を変える](#flow-customer-change-profile) | ✓ | 3 / 3 | - |
| [お届け先を管理する](#flow-customer-manage-address) | ✓ | 4 / 4 | - |
| [気になる商品を取っておく](#flow-customer-favorite) | ✓ | 3 / 3 | - |
| [前と同じものを買い直す](#flow-customer-reorder) | 保留 | 2 / 2 | - |
| [退会する](#flow-customer-withdraw) | ✓ | 3 / 3 | - |
| [問い合わせる](#flow-customer-inquiry) | ✓ | 1 / 1 | - |
| [管理画面にログインする](#flow-admin-sign-in) | ✓ | 3 / 4 | `doSetTwoFactorAuth` |
| [商品を登録して売り場に出す](#flow-admin-publish-product) | ✓ | 7 / 7 | - |
| [規格を作り商品に割り当てる](#flow-admin-define-variations) | ✓ | 7 / 7 | - |
| [商品の分類を整える](#flow-admin-organize-catalog) | ✓ | 19 / 21 | `doToggleVisible`<br>`goMasterData` |
| [データを CSV で出し入れする](#flow-admin-exchange-csv) | ✓ | 10 / 12 | `goCsv`<br>`doUpdateCsv` |
| [受注を処理して出荷を知らせる](#flow-admin-fulfill-order) | ✓ | 8 / 12 | `doBulkDeleteOrder`<br>`goOrderPdf`<br>`doUpdateOrderStatusList`<br>`goOrderStatusList` |
| [電話などの注文を代わりに登録する](#flow-admin-create-order) | 保留 | 2 / 2 | - |
| [受注について客にメールを送る](#flow-admin-mail-customer) | ✓ | 6 / 6 | - |
| [出荷結果を CSV で取り込む](#flow-admin-import-shipping) | ✓ | 2 / 2 | - |
| [会員を登録・修正する](#flow-admin-manage-customer) | ✓ | 4 / 9 | `doResendActivationMail`<br>`goCustomerDeliveryEdit`<br>`doCreateCustomerDeliveryAddress`<br>`doUpdateCustomerDeliveryAddress`<br>`doDeleteCustomerDeliveryAddress` |
| [お知らせを出す](#flow-admin-publish-news) | ✓ | 4 / 5 | `doToggleVisible` |
| [ページを作って画面に配置する](#flow-admin-publish-page) | ✓ | 7 / 7 | - |
| [サイトの部品を直す](#flow-admin-edit-site-parts) | ✓ | 13 / 14 | `goBlock` |
| [売れる状態に店を設定する](#flow-admin-open-shop) | ✓ | 6 / 7 | `doCreateTaxRule` |
| [売り方の条件を変える](#flow-admin-change-shop-terms) | ✓ | 19 / 22 | `doSortNoMove`<br>`doCreateTaxRule`<br>`goMasterData` |
| [管理者メンバーと権限を整える](#flow-admin-manage-staff) | ✓ | 3 / 4 | `doCreateMember` |
| [デザインテンプレートを入れ替える](#flow-admin-change-design) | ✓ | 3 / 5 | `doDownloadTemplate`<br>`doInstallTemplate` |
| [プラグインで機能を足す](#flow-admin-extend-with-plugin) | ✓ | 3 / 4 | `doInstallPlugin` |
| [管理画面の守りを固める](#flow-admin-secure-shop) | ✓ | 4 / 6 | `doChangePassword`<br>`goChangePassword` |
| [店を一時停止して作業する](#flow-admin-maintain-site) | ✓ | 3 / 3 | - |
| ストーリーのない遷移 | - | 27 / 40 | `goShoppingLogin`<br>`goAdminTop`<br>`goAuthorityRole`<br>`goContactComplete`<br>`goCustomerAddress`<br>`goCustomerRegistrationComplete`<br>`goImportShippingCsv`<br>`goMypageWithdrawComplete`<br>`goPasswordReset`<br>`goPasswordResetRequest`<br>`goPasswordResetRequestComplete`<br>`goLog`<br>`goShoppingComplete` |

## 機能領域

`feature-*` は図を絞り込むための機能領域で、網羅の対象ではない。

- [マイページ・アカウント](https://be-framework.github.io/BeMart/alps.json.html?tag=feature-account&tagOnly=1&label=title) <sub><code>feature-account</code></sub>
- [商品閲覧](https://be-framework.github.io/BeMart/alps.json.html?tag=feature-browse&tagOnly=1&label=title) <sub><code>feature-browse</code></sub>
- [お気に入り](https://be-framework.github.io/BeMart/alps.json.html?tag=feature-favorite&tagOnly=1&label=title) <sub><code>feature-favorite</code></sub>
- [お問い合わせ](https://be-framework.github.io/BeMart/alps.json.html?tag=feature-inquiry&tagOnly=1&label=title) <sub><code>feature-inquiry</code></sub>
- [購入](https://be-framework.github.io/BeMart/alps.json.html?tag=feature-purchase&tagOnly=1&label=title) <sub><code>feature-purchase</code></sub>
- [会員登録](https://be-framework.github.io/BeMart/alps.json.html?tag=feature-register&tagOnly=1&label=title) <sub><code>feature-register</code></sub>
- [管理画面の認証](https://be-framework.github.io/BeMart/alps.json.html?tag=feature-admin-auth&tagOnly=1&label=title) <sub><code>feature-admin-auth</code></sub>
- [管理：商品](https://be-framework.github.io/BeMart/alps.json.html?tag=feature-admin-catalog&tagOnly=1&label=title) <sub><code>feature-admin-catalog</code></sub>
- [管理：CMS](https://be-framework.github.io/BeMart/alps.json.html?tag=feature-admin-cms&tagOnly=1&label=title) <sub><code>feature-admin-cms</code></sub>
- [管理：コンテンツ](https://be-framework.github.io/BeMart/alps.json.html?tag=feature-admin-content&tagOnly=1&label=title) <sub><code>feature-admin-content</code></sub>
- [管理：会員](https://be-framework.github.io/BeMart/alps.json.html?tag=feature-admin-customer&tagOnly=1&label=title) <sub><code>feature-admin-customer</code></sub>
- [管理：メール](https://be-framework.github.io/BeMart/alps.json.html?tag=feature-admin-mail&tagOnly=1&label=title) <sub><code>feature-admin-mail</code></sub>
- [管理：受注](https://be-framework.github.io/BeMart/alps.json.html?tag=feature-admin-order&tagOnly=1&label=title) <sub><code>feature-admin-order</code></sub>
- [管理：プラグイン](https://be-framework.github.io/BeMart/alps.json.html?tag=feature-admin-plugin&tagOnly=1&label=title) <sub><code>feature-admin-plugin</code></sub>
- [管理：店舗設定](https://be-framework.github.io/BeMart/alps.json.html?tag=feature-admin-shop&tagOnly=1&label=title) <sub><code>feature-admin-shop</code></sub>
- [管理：システム](https://be-framework.github.io/BeMart/alps.json.html?tag=feature-admin-system&tagOnly=1&label=title) <sub><code>feature-admin-system</code></sub>
