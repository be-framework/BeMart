# ユーザーストーリー

`composer story:flows` が `tags.html`・`alps.json`・`tests/Story/LinkStories.php` から作る。手で編集しない。✓ は始まりから終わりまで通すテストの行があるストーリー。

## お客さま

- [商品を見つける](#flow-customer-find-product) ✓
- [会員が買い物を終える](#flow-customer-purchase) ✓
- [会員でない客が買い物を終える](#flow-customer-guest-purchase) —
- [会員になる](#flow-customer-register) ✓
- [ログインする](#flow-customer-sign-in) —
- [パスワードを再発行する](#flow-customer-reset-password) —
- [登録情報を変える](#flow-customer-change-profile) ✓
- [お届け先を管理する](#flow-customer-manage-address) —
- [気になる商品を取っておく](#flow-customer-favorite) —
- [前と同じものを買い直す](#flow-customer-reorder) —
- [退会する](#flow-customer-withdraw) ✓
- [問い合わせる](#flow-customer-inquiry) ✓

## 管理者

- [管理画面にログインする](#flow-admin-sign-in) —
- [商品を登録して売り場に出す](#flow-admin-publish-product) —
- [規格を作り商品に割り当てる](#flow-admin-define-variations) —
- [商品の分類を整える](#flow-admin-organize-catalog) ✓
- [データを CSV で出し入れする](#flow-admin-exchange-csv) ✓
- [受注を処理して出荷を知らせる](#flow-admin-fulfill-order) ✓
- [電話などの注文を代わりに登録する](#flow-admin-create-order) —
- [受注について客にメールを送る](#flow-admin-mail-customer) ✓
- [出荷結果を CSV で取り込む](#flow-admin-import-shipping) —
- [会員を登録・修正する](#flow-admin-manage-customer) ✓
- [お知らせを出す](#flow-admin-publish-news) ✓
- [ページを作って画面に配置する](#flow-admin-publish-page) —
- [サイトの部品を直す](#flow-admin-edit-site-parts) ✓
- [売れる状態に店を設定する](#flow-admin-open-shop) —
- [売り方の条件を変える](#flow-admin-change-shop-terms) ✓
- [管理者メンバーと権限を整える](#flow-admin-manage-staff) ✓
- [デザインテンプレートを入れ替える](#flow-admin-change-design) ✓
- [プラグインで機能を足す](#flow-admin-extend-with-plugin) ✓
- [管理画面の守りを固める](#flow-admin-secure-shop) —
- [店を一時停止して作業する](#flow-admin-maintain-site) —

## お客さまのストーリー

<a id="flow-customer-find-product"></a>

### 商品を見つける

<sub><code>flow-customer-find-product</code></sub>

- 概要: 客が欲しい商品を見つける。
- ALPS の図: [Top → ProductList → Product](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-find-product&tagOnly=1&label=title)
- テスト: [客が一覧で商品を見つけてカートに入れる](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L90) — [GET 200 → GET 200 → GET 200 → POST 201 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/客が一覧で商品を見つけてカートに入れる.stree.txt)
- サンプル URL:

  ```text
  page://self/#link=self:goProductList?nameKeyword=sample,self:goProduct?productCode=sample-001,self:doAddCartItem?productCode=sample-001&quantity=1&csrfToken=fake-csrf-token-bemart-2026
  ```

<details markdown="1"><summary>ほかの行（7）</summary>

- [商品詳細から一覧に戻り、カートへ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L155) — [GET 200 → GET 200 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/商品詳細から一覧に戻り-カートへ進む.stree.txt)
- [商品規格を登録し、一覧を表示する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L939) — [GET 200 → POST 201 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/商品規格を登録し-一覧を表示する.stree.txt)
- [商品規格の画面から商品と一覧へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L931) — [GET 200 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/商品規格の画面から商品と一覧へ進む.stree.txt)
- [管理画面トップから商品一覧へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L982) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理画面トップから商品一覧へ進む.stree.txt)
- [カテゴリの編集から商品一覧へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L999) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/カテゴリの編集から商品一覧へ進む.stree.txt)
- [マイページから商品一覧へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1339) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/マイページから商品一覧へ進む.stree.txt)
- [過去の注文からその商品へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1292) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/過去の注文からその商品へ進む.stree.txt)

</details>

<a id="flow-customer-purchase"></a>

### 会員が買い物を終える

<sub><code>flow-customer-purchase</code></sub>

- 概要: ログインした会員がカートの商品を注文する。カートの中身とお届け先を直してから注文できる。
- ALPS の図: [Mypage → Cart → CheckoutEntry → ShoppingConfirm → ShoppingComplete](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title)
- テスト: [注文手続きで注文を確認して確定する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1483) — [GET 200 → GET 200 → GET 200 → POST 200 → POST 201 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/注文手続きで注文を確認して確定する.stree.txt)
- サンプル URL:

  ```text
  page://self/mypage#link=self:goCart,self:goCheckoutEntry,self:doConfirmOrder?preOrderId=aceface0000000000000000000000000000a11ce&payment=2&csrfToken=fake-csrf-token-bemart-2026,self:doCheckout?preOrderId=aceface0000000000000000000000000000a11ce&csrfToken=fake-csrf-token-bemart-2026
  ```

<details markdown="1"><summary>ほかの行（11）</summary>

- [購入完了からマイページへ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1491) — [GET 200 → GET 200 → GET 200 → POST 200 → POST 201 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/購入完了からマイページへ進む.stree.txt)
- [お届け先の選択から複数お届け先へ進み、注文手続きに戻る](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1515) — [GET 200 → GET 200 → GET 200 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/お届け先の選択から複数お届け先へ進み-注文手続きに戻る.stree.txt)
- [注文手続きでお届け先を選ぶ](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1499) — [GET 200 → GET 200 → GET 200 → POST 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/注文手続きでお届け先を選ぶ.stree.txt)
- [注文手続きでお届け先を編集する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1507) — [GET 200 → GET 200 → GET 200 → POST 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/注文手続きでお届け先を編集する.stree.txt)
- [お届け先の画面どうしを行き来する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L171) — [GET 200 → GET 200 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/お届け先の画面どうしを行き来する.stree.txt)
- [カートに商品を入れて外す](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1475) — [GET 200 → POST 201 → GET 200 → DELETE 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/カートに商品を入れて外す.stree.txt)
- [複数お届け先から新しいお届け先を追加し、複数お届け先に戻る](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L187) — [GET 200 → GET 200 → POST 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/複数お届け先から新しいお届け先を追加し-複数お届け先に戻る.stree.txt)
- [マイページからカートへ進み、商品を追加する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1459) — [GET 200 → GET 200 → POST 201 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/マイページからカートへ進み-商品を追加する.stree.txt)
- [カートの数量を変える](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1467) — [GET 200 → PUT 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/カートの数量を変える.stree.txt)
- [複数お届け先の編集から一覧に戻る](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L179) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/複数お届け先の編集から一覧に戻る.stree.txt)
- [お届け先の変更からお届け先の選択に戻る](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L213) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/お届け先の変更からお届け先の選択に戻る.stree.txt)

</details>

<a id="flow-customer-guest-purchase"></a>

### 会員でない客が買い物を終える

<sub><code>flow-customer-guest-purchase</code></sub>

- 概要: 会員登録をしない客が、お届け先を入力して注文する。カートの中身を直してから注文できる。
- ALPS の図: [Cart → ShoppingLogin → ShoppingNonMember](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-guest-purchase&tagOnly=1&label=title)
- テスト: [客がカートに商品を入れ、非会員として注文手続きへ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L82) — [GET 200 → POST 201 → GET 200 → GET 303 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/客がカートに商品を入れ-非会員として注文手続きへ進む.stree.txt)
- サンプル URL:

  ```text
  page://self/cart#link=self:doAddCartItem?productCode=sample-001&quantity=1&csrfToken=fake-csrf-token-bemart-2026,self:goCheckoutEntry,self:goShoppingNonMember
  ```

<details markdown="1"><summary>ほかの行（1）</summary>

- [客が一覧で商品を見つけてカートに入れる](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L90) — [GET 200 → GET 200 → GET 200 → POST 201 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/客が一覧で商品を見つけてカートに入れる.stree.txt)

</details>

<a id="flow-customer-register"></a>

### 会員になる

<sub><code>flow-customer-register</code></sub>

- 概要: 客が会員登録をし、メールのリンクで本登録する。
- ALPS の図: [Top → CustomerRegistration → CustomerRegistrationComplete](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-register&tagOnly=1&label=title)
- テスト: [客がトップページから会員登録する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1665)
- サンプル URL:

  ```text
  page://self/#link=self:goCustomerRegistration,self:doRegisterCustomer?email=story%40example.com&email_confirm=story%40example.com&password=Story-pass-2026&password_confirm=Story-pass-2026&name01=%E7%89%A9%E8%AA%9E&name02=%E5%A4%AA%E9%83%8E&kana01=%E3%83%A2%E3%83%8E%E3%82%AC%E3%82%BF%E3%83%AA&kana02=%E3%82%BF%E3%83%AD%E3%82%A6&phoneNumber=0312345678&postalCode=1000001&pref=13&addr01=%E5%8D%83%E4%BB%A3%E7%94%B0%E5%8C%BA&addr02=%E5%8D%83%E4%BB%A3%E7%94%B01-1&csrfToken=fake-csrf-token-bemart-2026
  ```

<details markdown="1"><summary>ほかの行（3）</summary>

- [会員登録確認からトップに戻り、ログインへ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L120) — [GET 200 → GET 200 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/会員登録確認からトップに戻り-ログインへ進む.stree.txt)
- [ログイン画面から会員登録フォームへ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L128) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/ログイン画面から会員登録フォームへ進む.stree.txt)
- [注文手続きのログインから会員登録フォームへ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L163) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/注文手続きのログインから会員登録フォームへ進む.stree.txt)

</details>

<a id="flow-customer-sign-in"></a>

### ログインする

<sub><code>flow-customer-sign-in</code></sub>

- 概要: 会員がログインし、終わればログアウトする。
- ALPS の図: [図](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-sign-in&tagOnly=1&label=title)
- テスト: —

<a id="flow-customer-reset-password"></a>

### パスワードを再発行する

<sub><code>flow-customer-reset-password</code></sub>

- 概要: 会員が忘れたパスワードを新しくする。
- ALPS の図: [Login → PasswordResetRequest → Login](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-reset-password&tagOnly=1&label=title)
- テスト: [ログイン画面からパスワードの再発行を依頼する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L136) — [GET 200 → POST 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/ログイン画面からパスワードの再発行を依頼する.stree.txt)
- サンプル URL:

  ```text
  page://self/login#link=self:doRequestPasswordReset?email=alice%40example.com&csrfToken=fake-csrf-token-bemart-2026,self:goLogin
  ```

<a id="flow-customer-change-profile"></a>

### 登録情報を変える

<sub><code>flow-customer-change-profile</code></sub>

- 概要: 会員が自分の登録情報を変える。
- ALPS の図: [Mypage → MypageChange → MypageChangeComplete](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-change-profile&tagOnly=1&label=title)
- テスト: [会員情報を変更して完了画面に着き、マイページに戻る](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1347) — [GET 200 → GET 200 → POST 200 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/会員情報を変更して完了画面に着き-マイページに戻る.stree.txt)
- サンプル URL:

  ```text
  page://self/mypage#link=self:goMypageChange,self:doUpdateCustomer?email=alice%40example.com&name01=%E5%B1%B1%E7%94%B0&name02=%E3%82%A2%E3%83%AA%E3%82%B9&kana01=%E3%83%A4%E3%83%9E%E3%83%80&kana02=%E3%82%A2%E3%83%AA%E3%82%B9&phoneNumber=0312345678&postalCode=1500001&pref=13&addr01=%E6%B8%8B%E8%B0%B7%E5%8C%BA&addr02=%E7%A5%9E%E5%8D%971-1&csrfToken=fake-csrf-token-bemart-2026,self:goMypageChangeComplete,self:goMypage
  ```

<a id="flow-customer-manage-address"></a>

### お届け先を管理する

<sub><code>flow-customer-manage-address</code></sub>

- 概要: 会員がお届け先を追加・変更・削除する。
- ALPS の図: [CustomerAddressList](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-manage-address&tagOnly=1&label=title)
- テスト: [お届け先一覧でお届け先を更新して削除する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1415) — [GET 200 → PUT 303 → GET 200 → DELETE 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/お届け先一覧でお届け先を更新して削除する.stree.txt)
- サンプル URL:

  ```text
  page://self/mypage/address-list#link=self:doUpdateCustomerAddress?addressId=addr00000000000000000000000000a1&addr01=%E6%B8%AF%E5%8C%BA&csrfToken=fake-csrf-token-bemart-2026,self:doDeleteCustomerAddress?addressId=addr00000000000000000000000000a1&csrfToken=fake-csrf-token-bemart-2026
  ```

<details markdown="1"><summary>ほかの行（2）</summary>

- [会員情報変更からお届け先一覧へ進み、お届け先を追加する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1404) — [GET 200 → GET 200 → POST 201 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/会員情報変更からお届け先一覧へ進み-お届け先を追加する.stree.txt)
- [お届け先画面からお届け先一覧に戻る](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1426) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/お届け先画面からお届け先一覧に戻る.stree.txt)

</details>

<a id="flow-customer-favorite"></a>

### 気になる商品を取っておく

<sub><code>flow-customer-favorite</code></sub>

- 概要: 会員が商品をお気に入りに入れ、一覧で見る。
- ALPS の図: [Mypage → CustomerFavoriteProductList](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-favorite&tagOnly=1&label=title)
- テスト: [お気に入り一覧でお気に入りを追加して削除する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1361) — [GET 200 → GET 200 → POST 201 → GET 200 → DELETE 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/お気に入り一覧でお気に入りを追加して削除する.stree.txt)
- サンプル URL:

  ```text
  page://self/mypage#link=self:goFavoriteList,self:doAddFavorite?productCode=sample-001&csrfToken=fake-csrf-token-bemart-2026,self:doRemoveFavorite?productCode=sample-001&csrfToken=fake-csrf-token-bemart-2026
  ```

<details markdown="1"><summary>ほかの行（1）</summary>

- [お届け先一覧からマイページを経てお気に入りへ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1434) — [GET 200 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/お届け先一覧からマイページを経てお気に入りへ進む.stree.txt)

</details>

<a id="flow-customer-reorder"></a>

### 前と同じものを買い直す

<sub><code>flow-customer-reorder</code></sub>

- 概要: 会員が過去の注文の商品をカートに入れ直す。
- ALPS の図: [MypageHistory → Cart](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-reorder&tagOnly=1&label=title)
- テスト: [過去の注文を買い直す](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1300) — [GET 200 → POST 201 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/過去の注文を買い直す.stree.txt)
- サンプル URL:

  ```text
  page://self/mypage/history?orderNo=past0000000000000000000000000001#link=self:doReorder?orderNo=past0000000000000000000000000001&csrfToken=fake-csrf-token-bemart-2026
  ```

<details markdown="1"><summary>ほかの行（1）</summary>

- [注文履歴から過去の注文を開く](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1284) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/注文履歴から過去の注文を開く.stree.txt)

</details>

<a id="flow-customer-withdraw"></a>

### 退会する

<sub><code>flow-customer-withdraw</code></sub>

- 概要: 会員が退会する。
- ALPS の図: [Mypage → MypageWithdraw → MypageWithdrawConfirm → MypageWithdrawComplete](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-withdraw&tagOnly=1&label=title)
- テスト: [退会を確認して完了する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1369) — [GET 200 → GET 200 → GET 200 → POST 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/退会を確認して完了する.stree.txt)
- サンプル URL:

  ```text
  page://self/mypage#link=self:goMypageWithdraw,self:goMypageWithdrawConfirm,self:doWithdrawCustomer?csrfToken=fake-csrf-token-bemart-2026
  ```

<details markdown="1"><summary>ほかの行（1）</summary>

- [お気に入り一覧から退会へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1383) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/お気に入り一覧から退会へ進む.stree.txt)

</details>

<a id="flow-customer-inquiry"></a>

### 問い合わせる

<sub><code>flow-customer-inquiry</code></sub>

- 概要: 客が店に問い合わせる。
- ALPS の図: [Top → ContactForm → ContactComplete](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-inquiry&tagOnly=1&label=title)
- テスト: [問い合わせに受付番号が返る](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L66) — [GET 200 → GET 200 → POST 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/問い合わせに受付番号が返る.stree.txt)
- サンプル URL:

  ```text
  page://self/#link=self:goContactForm,self:doSubmitContact?contactName01=%E5%B1%B1%E7%94%B0&contactName02=%E5%A4%AA%E9%83%8E&contactEmail=yamada%40example.com&contactContents=A%20story%20asks%20a%20question.&csrfToken=fake-csrf-token-bemart-2026
  ```

<details markdown="1"><summary>ほかの行（1）</summary>

- [断られた問い合わせで遷移が止まる](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L74) — [GET 200 → GET 200 → POST 400](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/断られた問い合わせで遷移が止まる.stree.txt)

</details>

## 管理者のストーリー

<a id="flow-admin-sign-in"></a>

### 管理画面にログインする

<sub><code>flow-admin-sign-in</code></sub>

- 概要: 管理者が 2 段階認証を含めてログインし、作業が終わればログアウトする。
- ALPS の図: [AdminLogin → TwoFactorAuth](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-sign-in&tagOnly=1&label=title)
- テスト: [管理者がログインし、2 段階認証を求められる](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L731) — [GET 200 → POST 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理者がログインし-2-段階認証を求められる.stree.txt)
- サンプル URL:

  ```text
  page://self/admin/login#link=self:doAdminLogin?loginId=test-admin&password=local-dev-admin-password&csrfToken=fake-csrf-token-bemart-2026
  ```

<details markdown="1"><summary>ほかの行（1）</summary>

- [管理者が管理画面トップからログアウトする](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L741) — [GET 200 → POST 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理者が管理画面トップからログアウトする.stree.txt)

</details>

<a id="flow-admin-publish-product"></a>

### 商品を登録して売り場に出す

<sub><code>flow-admin-publish-product</code></sub>

- 概要: 管理者が商品を登録・編集・複製し、公開する。要らなくなった商品は削除する。
- ALPS の図: [ProductClass → Product](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-product&tagOnly=1&label=title)
- テスト: [商品規格の画面から商品と一覧へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L931) — [GET 200 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/商品規格の画面から商品と一覧へ進む.stree.txt)
- サンプル URL:

  ```text
  page://self/admin/product/product-class?productCode=admin-active-001#link=self:goProduct?productCode=admin-active-001,self:goProductList
  ```

<details markdown="1"><summary>ほかの行（5）</summary>

- [作成した商品をコピーし、コピーがその URL で表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1724)
- [更新した商品が表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L241) — [GET 200 → PUT 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/更新した商品が表示される.stree.txt)
- [削除した商品が一覧から消える](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L252) — [GET 200 → DELETE 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/削除した商品が一覧から消える.stree.txt)
- [ステータスの一括変更ですべての商品コードを送る](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L344) — [GET 200 → POST 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/ステータスの一括変更ですべての商品コードを送る.stree.txt)
- [作成した商品がその URL で表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1716)

</details>

<a id="flow-admin-define-variations"></a>

### 規格を作り商品に割り当てる

<sub><code>flow-admin-define-variations</code></sub>

- 概要: 管理者が規格と規格分類を作り、商品の規格を登録する。
- ALPS の図: [ProductClass](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-define-variations&tagOnly=1&label=title)
- テスト: [商品規格を登録し、一覧を表示する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L939) — [GET 200 → POST 201 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/商品規格を登録し-一覧を表示する.stree.txt)
- サンプル URL:

  ```text
  page://self/admin/product/product-class?productCode=admin-active-001#link=self:doRegisterProductClass?productCode=admin-active-001&price02=1000&stock=5&csrfToken=fake-csrf-token-bemart-2026,self:goProductList
  ```

<details markdown="1"><summary>ほかの行（6）</summary>

- [規格分類一覧を開き、また規格一覧を表示する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L552) — [GET 200 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/規格分類一覧を開き-また規格一覧を表示する.stree.txt)
- [規格に規格分類を追加する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1114) — [GET 200 → POST 201 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/規格に規格分類を追加する.stree.txt)
- [リンクのクエリで href テンプレートが埋まる](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L263) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/リンクのクエリで-href-テンプレートが埋まる.stree.txt)
- [new リンクで規格一覧の横に規格分類一覧が並ぶ](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L271) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/new-リンクで規格一覧の横に規格分類一覧が並ぶ.stree.txt)
- [管理画面トップから規格分類一覧へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L963) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理画面トップから規格分類一覧へ進む.stree.txt)
- [作成した規格がその URL で表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1743)

</details>

<a id="flow-admin-organize-catalog"></a>

### 商品の分類を整える

<sub><code>flow-admin-organize-catalog</code></sub>

- 概要: 管理者がカテゴリ、タグ、規格、規格分類を作り、直し、並べ替え、削除する。マスタデータの名前も整える。
- ALPS の図: [CategoryList → Category](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-organize-catalog&tagOnly=1&label=title)
- テスト: [一覧から開いたカテゴリを更新する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L598) — [GET 200 → GET 200 → PUT 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/一覧から開いたカテゴリを更新する.stree.txt)
- サンプル URL:

  ```text
  page://self/admin/category/category-list#link=self:goCategory?categoryId=cat-food,self:doUpdateCategory?categoryId=cat-food&categoryName=Story%20Food&csrfToken=fake-csrf-token-bemart-2026
  ```

<details markdown="1"><summary>ほかの行（18）</summary>

- [一覧から開いたカテゴリを削除する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L609) — [GET 200 → GET 200 → DELETE 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/一覧から開いたカテゴリを削除する.stree.txt)
- [マスタデータを選んで更新する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L888) — [GET 200 → PUT 200 → PUT 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/マスタデータを選んで更新する.stree.txt)
- [規格分類一覧を開き、また規格一覧を表示する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L552) — [GET 200 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/規格分類一覧を開き-また規格一覧を表示する.stree.txt)
- [商品一覧からカテゴリ一覧とその CSV へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L991) — [GET 200 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/商品一覧からカテゴリ一覧とその-csv-へ進む.stree.txt)
- [一覧から規格を更新する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L534) — [GET 200 → PUT 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/一覧から規格を更新する.stree.txt)
- [削除した規格が一覧から消える](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L544) — [GET 200 → DELETE 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/削除した規格が一覧から消える.stree.txt)
- [一覧から規格分類を更新する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L560) — [GET 200 → PUT 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/一覧から規格分類を更新する.stree.txt)
- [削除した規格分類が一覧から消える](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L571) — [GET 200 → DELETE 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/削除した規格分類が一覧から消える.stree.txt)
- [削除したタグが一覧から消える](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L625) — [GET 200 → DELETE 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/削除したタグが一覧から消える.stree.txt)
- [規格に規格分類を追加する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1114) — [GET 200 → POST 201 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/規格に規格分類を追加する.stree.txt)
- [規格分類一覧から規格一覧に戻る](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L582) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/規格分類一覧から規格一覧に戻る.stree.txt)
- [一覧からカテゴリを開く](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L590) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/一覧からカテゴリを開く.stree.txt)
- [管理画面トップから規格一覧へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L965) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理画面トップから規格一覧へ進む.stree.txt)
- [管理画面トップからタグ一覧へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L984) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理画面トップからタグ一覧へ進む.stree.txt)
- [タグの並び順を変える](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1098) — [GET 200 → PUT 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/タグの並び順を変える.stree.txt)
- [作成したカテゴリがその URL で表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1735)
- [作成した規格がその URL で表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1743)
- [作成したタグがその URL で表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1767)

</details>

<a id="flow-admin-exchange-csv"></a>

### データを CSV で出し入れする

<sub><code>flow-admin-exchange-csv</code></sub>

- 概要: 管理者が商品、カテゴリ、規格、規格分類を CSV で取り出して取り込み、受注と会員を CSV で取り出す。
- ALPS の図: [ProductList → ProductCsv → ProductList](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-exchange-csv&tagOnly=1&label=title)
- テスト: [商品一覧から商品 CSV へ進み、商品をインポートする](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1130) — [GET 200 → GET 200 → POST 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/商品一覧から商品-csv-へ進み-商品をインポートする.stree.txt)
- サンプル URL:

  ```text
  page://self/admin/product-list#link=self:goExportProduct,self:doImportProductCsv?csv=productCode%2CproductName%2Cprice02%0D%0Astory-csv-001%2CStory%20CSV%20Product%2C1200%0D%0A&csrfToken=fake-csrf-token-bemart-2026
  ```

<details markdown="1"><summary>ほかの行（12）</summary>

- [送り状番号を更新し、受注メールを作って確認し、送る](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1216) — [GET 200 → PUT 200 → GET 200 → GET 200 → POST 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/送り状番号を更新し-受注メールを作って確認し-送る.stree.txt)
- [商品一覧からカテゴリ一覧とその CSV へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L991) — [GET 200 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/商品一覧からカテゴリ一覧とその-csv-へ進む.stree.txt)
- [エクスポートした CSV から規格をインポートする](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L899) — [GET 200 → POST 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/エクスポートした-csv-から規格をインポートする.stree.txt)
- [エクスポートした CSV から規格分類をインポートする](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L907) — [GET 200 → POST 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/エクスポートした-csv-から規格分類をインポートする.stree.txt)
- [CSV からカテゴリをインポートする](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1122) — [GET 200 → POST 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/csv-からカテゴリをインポートする.stree.txt)
- [カテゴリをエクスポートする](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L617) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/カテゴリをエクスポートする.stree.txt)
- [会員 CSV から規格 CSV へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L915) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/会員-csv-から規格-csv-へ進む.stree.txt)
- [商品一覧から商品 CSV へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L923) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/商品一覧から商品-csv-へ進む.stree.txt)
- [カテゴリ一覧から受注 CSV へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1007) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/カテゴリ一覧から受注-csv-へ進む.stree.txt)
- [規格一覧から規格分類 CSV へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1015) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/規格一覧から規格分類-csv-へ進む.stree.txt)
- [受注一覧から会員 CSV へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1023) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/受注一覧から会員-csv-へ進む.stree.txt)
- [会員一覧から規格 CSV へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1031) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/会員一覧から規格-csv-へ進む.stree.txt)

</details>

<a id="flow-admin-fulfill-order"></a>

### 受注を処理して出荷を知らせる

<sub><code>flow-admin-fulfill-order</code></sub>

- 概要: 管理者が受注を編集し、状態と送り状番号を更新して、出荷を知らせる。帳票を出し、要らない受注は削除する。
- ALPS の図: [OrderList → Order](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-fulfill-order&tagOnly=1&label=title)
- テスト: [受注を一覧から選んで編集し、ステータスを変える](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1181) — [GET 200 → GET 200 → PUT 200 → POST 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/受注を一覧から選んで編集し-ステータスを変える.stree.txt)
- サンプル URL:

  ```text
  page://self/admin/order-list#link=self:goOrder?orderNo=past0000000000000000000000000001,self:doUpdateOrder?orderNo=past0000000000000000000000000001&discount=100&csrfToken=fake-csrf-token-bemart-2026,self:doUpdateOrderStatus?orderNo=past0000000000000000000000000001&orderStatus=5&csrfToken=fake-csrf-token-bemart-2026
  ```

<details markdown="1"><summary>ほかの行（5）</summary>

- [送り状番号を更新し、受注メールを作って確認し、送る](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1216) — [GET 200 → PUT 200 → GET 200 → GET 200 → POST 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/送り状番号を更新し-受注メールを作って確認し-送る.stree.txt)
- [受注を一覧から編集画面で開いて更新する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1193) — [GET 200 → GET 200 → PUT 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/受注を一覧から編集画面で開いて更新する.stree.txt)
- [受注のお届け先を更新する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1247) — [GET 200 → GET 200 → PUT 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/受注のお届け先を更新する.stree.txt)
- [受注ページから出荷通知を送る](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1236) — [GET 200 → POST 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/受注ページから出荷通知を送る.stree.txt)
- [受注ページから帳票 PDF を要求すると、未実装（501）が返る](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1228) — [GET 200 → GET 501](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/受注ページから帳票-pdf-を要求すると-未実装-501-が返る.stree.txt)

</details>

<a id="flow-admin-create-order"></a>

### 電話などの注文を代わりに登録する

<sub><code>flow-admin-create-order</code></sub>

- 概要: 管理者が客に代わって受注を登録する。
- ALPS の図: [OrderList → AdminOrderEditPage → Order](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-create-order&tagOnly=1&label=title)
- テスト: [受注を一覧から編集画面で開いて更新する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1193) — [GET 200 → GET 200 → PUT 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/受注を一覧から編集画面で開いて更新する.stree.txt)
- サンプル URL:

  ```text
  page://self/admin/order-list#link=self:goOrderEdit?orderNo=past0000000000000000000000000001,self:doUpdateOrder?orderNo=past0000000000000000000000000001&discount=100&csrfToken=fake-csrf-token-bemart-2026
  ```

<details markdown="1"><summary>ほかの行（1）</summary>

- [空の編集画面からの受注作成は、明細が不完全なので断られる](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1204) — [GET 200 → GET 200 → POST 400](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/空の編集画面からの受注作成は-明細が不完全なので断られる.stree.txt)

</details>

<a id="flow-admin-mail-customer"></a>

### 受注について客にメールを送る

<sub><code>flow-admin-mail-customer</code></sub>

- 概要: 管理者が受注のメールを作り、確認して送る。
- ALPS の図: [Order → OrderMail → OrderMailConfirm → MailHistory](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-mail-customer&tagOnly=1&label=title)
- テスト: [送り状番号を更新し、受注メールを作って確認し、送る](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1216) — [GET 200 → PUT 200 → GET 200 → GET 200 → POST 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/送り状番号を更新し-受注メールを作って確認し-送る.stree.txt)
- サンプル URL:

  ```text
  page://self/admin/order?orderNo=past0000000000000000000000000001#link=self:doUpdateTrackingNumber?orderNo=past0000000000000000000000000001&trackingNumber=TRK0001&csrfToken=fake-csrf-token-bemart-2026,self:goOrderMail?orderNo=past0000000000000000000000000001,self:goOrderMailConfirm?orderNo=past0000000000000000000000000001,self:doSendOrderMail?orderNo=past0000000000000000000000000001&csrfToken=fake-csrf-token-bemart-2026,self:goExportOrder
  ```

<details markdown="1"><summary>ほかの行（3）</summary>

- [メールテンプレートの件名を更新する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L633) — [GET 200 → POST 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/メールテンプレートの件名を更新する.stree.txt)
- [削除したメールテンプレートが画面から消える](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L643) — [GET 200 → DELETE 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/削除したメールテンプレートが画面から消える.stree.txt)
- [管理画面トップからメールテンプレート一覧へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L974) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理画面トップからメールテンプレート一覧へ進む.stree.txt)

</details>

<a id="flow-admin-import-shipping"></a>

### 出荷結果を CSV で取り込む

<sub><code>flow-admin-import-shipping</code></sub>

- 概要: 管理者が出荷の結果を CSV で取り込む。
- ALPS の図: [OrderCsv → ShippingCsv → OrderList](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-import-shipping&tagOnly=1&label=title)
- テスト: [受注 CSV から出荷 CSV へ進み、受注一覧に戻る](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L703) — [GET 200 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/受注-csv-から出荷-csv-へ進み-受注一覧に戻る.stree.txt)
- サンプル URL:

  ```text
  page://self/admin/order/export-order#link=self:goExportShipping,self:goOrderList
  ```

<details markdown="1"><summary>ほかの行（1）</summary>

- [出荷 CSV をインポートする](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1162) — [GET 200 → POST 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/出荷-csv-をインポートする.stree.txt)

</details>

<a id="flow-admin-manage-customer"></a>

### 会員を登録・修正する

<sub><code>flow-admin-manage-customer</code></sub>

- 概要: 管理者が会員を登録し、登録情報とお届け先を直す。要らなくなった会員は削除する。
- ALPS の図: [CustomerList → Customer](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-manage-customer&tagOnly=1&label=title)
- テスト: [作成した会員がその URL で表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1775)
- サンプル URL:

  ```text
  page://self/admin/customer-list#link=self:doCreateCustomer?email=story-customer%40example.com&password=Story-pass-2026&name01=%E7%AE%A1%E7%90%86&name02=%E9%A1%A7%E5%AE%A2&kana01=%E3%82%AB%E3%83%B3%E3%83%AA&kana02=%E3%82%B3%E3%82%AD%E3%83%A3%E3%82%AF&phoneNumber=0312345678&postalCode=1000001&pref=13&addr01=%E5%8D%83%E4%BB%A3%E7%94%B0%E5%8C%BA&addr02=%E7%AE%A1%E7%90%861-1&csrfToken=fake-csrf-token-bemart-2026
  ```

<details markdown="1"><summary>ほかの行（3）</summary>

- [会員を一覧から開き、また一覧を表示する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L659) — [GET 200 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/会員を一覧から開き-また一覧を表示する.stree.txt)
- [会員の登録情報を更新する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L667) — [GET 200 → POST 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/会員の登録情報を更新する.stree.txt)
- [削除した会員が一覧から消える](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L678) — [GET 200 → POST 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/削除した会員が一覧から消える.stree.txt)

</details>

<a id="flow-admin-publish-news"></a>

### お知らせを出す

<sub><code>flow-admin-publish-news</code></sub>

- 概要: 管理者が新着情報を作り、更新し、表示を切り替え、削除する。
- ALPS の図: [NewsList → News](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-news&tagOnly=1&label=title)
- テスト: [新着情報を一覧から開いて更新する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L368) — [GET 200 → GET 200 → PUT 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/新着情報を一覧から開いて更新する.stree.txt)
- サンプル URL:

  ```text
  page://self/admin/news/news-list#link=self:goNews?newsId=nw-welcome,self:doUpdateNews?newsTitle=Story%20News&publishDate=2027-03-02%2000%3A00%3A00&newsDescription=Updated%20by%20a%20story.&linkMethod=0&csrfToken=fake-csrf-token-bemart-2026
  ```

<details markdown="1"><summary>ほかの行（5）</summary>

- [削除した新着情報が一覧から消える](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1657)
- [一覧から開いた新着情報を削除する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L379) — [GET 200 → GET 200 → DELETE 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/一覧から開いた新着情報を削除する.stree.txt)
- [新着情報を一覧から開き、また一覧を表示する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L842) — [GET 200 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/新着情報を一覧から開き-また一覧を表示する.stree.txt)
- [新着情報の ID で次のリンクの href テンプレートが埋まる](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1655)
- [作成した新着情報がその URL で表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1653)

</details>

<a id="flow-admin-publish-page"></a>

### ページを作って画面に配置する

<sub><code>flow-admin-publish-page</code></sub>

- 概要: 管理者がページを作り、レイアウトに配置する。
- ALPS の図: [NewsList → PageList → BlockList → LayoutList](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-page&tagOnly=1&label=title)
- テスト: [新着情報、ページ、ブロック、レイアウトの一覧を順にたどる](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1047) — [GET 200 → GET 200 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/新着情報-ページ-ブロック-レイアウトの一覧を順にたどる.stree.txt)
- サンプル URL:

  ```text
  page://self/admin/news/news-list#link=self:goPageList,self:goBlockList,self:goLayoutList
  ```

<details markdown="1"><summary>ほかの行（7）</summary>

- [レイアウト一覧からレイアウトを開いて更新する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L314) — [GET 200 → GET 200 → PUT 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/レイアウト一覧からレイアウトを開いて更新する.stree.txt)
- [GET の連鎖でレイアウト一覧を回って戻る](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L325) — [GET 200 → GET 200 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/get-の連鎖でレイアウト一覧を回って戻る.stree.txt)
- [一覧からページを更新する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L306) — [GET 200 → PUT 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/一覧からページを更新する.stree.txt)
- [削除したページが一覧から消える](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L393) — [GET 200 → DELETE 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/削除したページが一覧から消える.stree.txt)
- [管理画面トップからブロック一覧へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L961) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理画面トップからブロック一覧へ進む.stree.txt)
- [管理画面トップからレイアウト一覧へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L970) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理画面トップからレイアウト一覧へ進む.stree.txt)
- [作成したページがその URL で表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1700)

</details>

<a id="flow-admin-edit-site-parts"></a>

### サイトの部品を直す

<sub><code>flow-admin-edit-site-parts</code></sub>

- 概要: 管理者がブロックを作り、ブロック、レイアウト、特定商取引法、CSS、JavaScript を直す。
- ALPS の図: [BlockList → Block](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-edit-site-parts&tagOnly=1&label=title)
- テスト: [作成したブロックがその URL で表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1708)
- サンプル URL:

  ```text
  page://self/admin/block/block-list#link=self:doCreateBlock?blockName=Story%20Block&blockFileName=story_block_new&csrfToken=fake-csrf-token-bemart-2026
  ```

<details markdown="1"><summary>ほかの行（12）</summary>

- [新着情報、ページ、ブロック、レイアウトの一覧を順にたどる](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1047) — [GET 200 → GET 200 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/新着情報-ページ-ブロック-レイアウトの一覧を順にたどる.stree.txt)
- [レイアウト一覧からレイアウトを開いて更新する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L314) — [GET 200 → GET 200 → PUT 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/レイアウト一覧からレイアウトを開いて更新する.stree.txt)
- [GET の連鎖でレイアウト一覧を回って戻る](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L325) — [GET 200 → GET 200 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/get-の連鎖でレイアウト一覧を回って戻る.stree.txt)
- [特定商取引法から CSS の画面と JS の画面へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1055) — [GET 200 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/特定商取引法から-css-の画面と-js-の画面へ進む.stree.txt)
- [ブロックを更新してブロック一覧に戻る](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L401) — [GET 200 → PUT 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/ブロックを更新してブロック一覧に戻る.stree.txt)
- [削除したブロックが一覧から消える](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L412) — [GET 200 → DELETE 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/削除したブロックが一覧から消える.stree.txt)
- [特定商取引法を更新する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L420) — [GET 200 → POST 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/特定商取引法を更新する.stree.txt)
- [CSS を更新する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L850) — [GET 200 → PUT 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/css-を更新する.stree.txt)
- [JS を更新する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L858) — [GET 200 → PUT 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/js-を更新する.stree.txt)
- [管理画面トップからブロック一覧へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L961) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理画面トップからブロック一覧へ進む.stree.txt)
- [管理画面トップからレイアウト一覧へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L970) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理画面トップからレイアウト一覧へ進む.stree.txt)
- [管理画面トップから特定商取引法の画面へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L989) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理画面トップから特定商取引法の画面へ進む.stree.txt)

</details>

<a id="flow-admin-open-shop"></a>

### 売れる状態に店を設定する

<sub><code>flow-admin-open-shop</code></sub>

- 概要: 管理者が基本情報、支払方法、配送方法、税率を設定する。
- ALPS の図: [PaymentList → DeliveryList → TaxRuleList](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-open-shop&tagOnly=1&label=title)
- テスト: [支払方法、配送方法、税率の一覧を順にたどり、営業日カレンダーへ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1039) — [GET 200 → GET 200 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/支払方法-配送方法-税率の一覧を順にたどり-営業日カレンダーへ進む.stree.txt)
- サンプル URL:

  ```text
  page://self/admin/payment/payment-list#link=self:goDeliveryList,self:goTaxRuleList,self:goCalendar
  ```

<details markdown="1"><summary>ほかの行（8）</summary>

- [基本情報から一覧を経て支払方法へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L465) — [GET 200 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/基本情報から一覧を経て支払方法へ進む.stree.txt)
- [基本情報を更新し、もう一度表示する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L443) — [GET 200 → POST 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/基本情報を更新し-もう一度表示する.stree.txt)
- [メールテンプレートから支払方法一覧へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L651) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/メールテンプレートから支払方法一覧へ進む.stree.txt)
- [管理画面トップから配送方法一覧へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L968) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理画面トップから配送方法一覧へ進む.stree.txt)
- [管理画面トップから支払方法一覧へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L979) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理画面トップから支払方法一覧へ進む.stree.txt)
- [管理画面トップから税率一覧へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L986) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理画面トップから税率一覧へ進む.stree.txt)
- [作成した支払方法がその URL で表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1751)
- [作成した配送方法がその URL で表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1759)

</details>

<a id="flow-admin-change-shop-terms"></a>

### 売り方の条件を変える

<sub><code>flow-admin-change-shop-terms</code></sub>

- 概要: 店を開いたあとで、管理者が支払方法、配送方法、税率、営業日、マスタデータを変える。最初の設定は「売れる状態に店を設定する」。
- ALPS の図: [DeliveryList → Delivery](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-change-shop-terms&tagOnly=1&label=title)
- テスト: [一覧から開いた配送方法を更新する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L473) — [GET 200 → GET 200 → PUT 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/一覧から開いた配送方法を更新する.stree.txt)
- サンプル URL:

  ```text
  page://self/admin/delivery/delivery-list#link=self:goDelivery?deliveryId=del-yamato,self:doUpdateDelivery?deliveryId=del-yamato&deliveryName=Story%20Delivery&visible=1&csrfToken=fake-csrf-token-bemart-2026
  ```

<details markdown="1"><summary>ほかの行（14）</summary>

- [支払方法、配送方法、税率の一覧を順にたどり、営業日カレンダーへ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1039) — [GET 200 → GET 200 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/支払方法-配送方法-税率の一覧を順にたどり-営業日カレンダーへ進む.stree.txt)
- [マスタデータを選んで更新する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L888) — [GET 200 → PUT 200 → PUT 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/マスタデータを選んで更新する.stree.txt)
- [基本情報から一覧を経て支払方法へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L465) — [GET 200 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/基本情報から一覧を経て支払方法へ進む.stree.txt)
- [支払方法を削除して一覧に戻る](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L279) — [GET 200 → DELETE 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/支払方法を削除して一覧に戻る.stree.txt)
- [更新した支払方法がもう一度表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L287) — [GET 200 → PUT 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/更新した支払方法がもう一度表示される.stree.txt)
- [削除した配送方法が一覧から消える](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L298) — [GET 200 → DELETE 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/削除した配送方法が一覧から消える.stree.txt)
- [削除した税率が一覧から消える](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L484) — [GET 200 → DELETE 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/削除した税率が一覧から消える.stree.txt)
- [営業日カレンダーに休日を追加する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L492) — [GET 200 → POST 201 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/営業日カレンダーに休日を追加する.stree.txt)
- [営業日カレンダーの休日を更新する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L502) — [GET 200 → POST 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/営業日カレンダーの休日を更新する.stree.txt)
- [営業日カレンダーから休日を削除する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L512) — [GET 200 → DELETE 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/営業日カレンダーから休日を削除する.stree.txt)
- [配送方法を一覧で非表示にする](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1106) — [GET 200 → PUT 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/配送方法を一覧で非表示にする.stree.txt)
- [作成した支払方法がその URL で表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1751)
- [作成した配送方法がその URL で表示される](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1759)
- [存在しない支払方法で遷移が止まる](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L333) — [GET 200 → GET 404](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/存在しない支払方法で遷移が止まる.stree.txt)

</details>

<a id="flow-admin-manage-staff"></a>

### 管理者メンバーと権限を整える

<sub><code>flow-admin-manage-staff</code></sub>

- 概要: 管理者がメンバーを登録・更新し、権限を変える。
- ALPS の図: [MemberList → AuthorityRole](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-manage-staff&tagOnly=1&label=title)
- テスト: [メンバー一覧から権限を変える](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L773) — [GET 200 → POST 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/メンバー一覧から権限を変える.stree.txt)
- サンプル URL:

  ```text
  page://self/admin/member-list#link=self:doUpdateAuthorityRole?loginId=shop-owner&authority=0&csrfToken=fake-csrf-token-bemart-2026
  ```

<details markdown="1"><summary>ほかの行（2）</summary>

- [一覧からメンバーを更新する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L781) — [GET 200 → PUT 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/一覧からメンバーを更新する.stree.txt)
- [一覧からメンバーを削除する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L789) — [GET 200 → DELETE 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/一覧からメンバーを削除する.stree.txt)

</details>

<a id="flow-admin-change-design"></a>

### デザインテンプレートを入れ替える

<sub><code>flow-admin-change-design</code></sub>

- 概要: 管理者がテンプレートを追加・取得し、使うものを選び、要らないものを削除する。
- ALPS の図: [TemplateList](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-change-design&tagOnly=1&label=title)
- テスト: [テンプレートを選び、テンプレート追加画面を開く](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L866) — [GET 200 → PUT 303 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/テンプレートを選び-テンプレート追加画面を開く.stree.txt)
- サンプル URL:

  ```text
  page://self/admin/template/template-list#link=self:doSelectTemplate?templateId=tp-default-sp&csrfToken=fake-csrf-token-bemart-2026,self:goTemplateInstall
  ```

<details markdown="1"><summary>ほかの行（2）</summary>

- [一覧からテンプレートを削除する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L874) — [GET 200 → DELETE 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/一覧からテンプレートを削除する.stree.txt)
- [テンプレートを追加すると、また追加フォームが開く](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1603)

</details>

<a id="flow-admin-extend-with-plugin"></a>

### プラグインで機能を足す

<sub><code>flow-admin-extend-with-plugin</code></sub>

- 概要: 管理者がプラグインを入れて有効にし、要らなくなれば無効にして外す。
- ALPS の図: [PluginList → Plugin](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-extend-with-plugin&tagOnly=1&label=title)
- テスト: [プラグインを有効にする](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1138) — [GET 200 → POST 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/プラグインを有効にする.stree.txt)
- サンプル URL:

  ```text
  page://self/admin/plugin-list#link=self:doEnablePlugin?pluginCode=Sample%2FDisabledPlugin&csrfToken=fake-csrf-token-bemart-2026
  ```

<details markdown="1"><summary>ほかの行（2）</summary>

- [プラグインを無効にする](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1146) — [GET 200 → POST 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/プラグインを無効にする.stree.txt)
- [プラグインをアンインストールする](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1154) — [GET 200 → DELETE 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/プラグインをアンインストールする.stree.txt)

</details>

<a id="flow-admin-secure-shop"></a>

### 管理画面の守りを固める

<sub><code>flow-admin-secure-shop</code></sub>

- 概要: 管理者が 2 段階認証を設定し、ログイン履歴を見て、セキュリティ設定とパスワードを変える。
- ALPS の図: [LoginHistoryList → Security](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-secure-shop&tagOnly=1&label=title)
- テスト: [ログイン履歴からセキュリティ設定へ進んで更新する](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L797) — [GET 200 → GET 200 → PUT 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/ログイン履歴からセキュリティ設定へ進んで更新する.stree.txt)
- サンプル URL:

  ```text
  page://self/admin/login-history#link=self:goSecurity,self:doUpdateSecurity?csrfToken=fake-csrf-token-bemart-2026
  ```

<details markdown="1"><summary>ほかの行（2）</summary>

- [管理画面トップからログイン履歴へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L972) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/管理画面トップからログイン履歴へ進む.stree.txt)
- [権限からログイン履歴へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1077) — [GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/権限からログイン履歴へ進む.stree.txt)

</details>

<a id="flow-admin-maintain-site"></a>

### 店を一時停止して作業する

<sub><code>flow-admin-maintain-site</code></sub>

- 概要: 管理者がキャッシュを消し、メンテナンスモードを切り替える。
- ALPS の図: [ContentCache → Maintenance](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-maintain-site&tagOnly=1&label=title)
- テスト: [キャッシュ管理からメンテナンスとシステム情報へ進む](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L1063) — [GET 200 → GET 200 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/キャッシュ管理からメンテナンスとシステム情報へ進む.stree.txt)
- サンプル URL:

  ```text
  page://self/admin/content/cache#link=self:goMaintenance,self:goSystemInfo
  ```

<details markdown="1"><summary>ほかの行（2）</summary>

- [メンテナンスモードを有効にする](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L805) — [GET 200 → PUT 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/メンテナンスモードを有効にする.stree.txt)
- [キャッシュを消す](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/LinkStories.php#L813) — [GET 200 → PUT 303 → GET 200](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/golden/キャッシュを消す.stree.txt)

</details>

## 網羅

始まりから終わりまで通す行があるかが主な物差し。決まりは [`tests/Story/README.md`](https://github.com/be-framework/BeMart/blob/1.x/tests/Story/README.md) にある。

| ストーリー | 通す | 辿った遷移 | 辿っていない遷移 |
|---|---|---|---|
| [商品を見つける](#flow-customer-find-product) | ✓ | 2 / 2 | - |
| [会員が買い物を終える](#flow-customer-purchase) | ✓ | 14 / 16 | `doSelectCartForCheckout`<br>`doShoppingRedirectTo` |
| [会員でない客が買い物を終える](#flow-customer-guest-purchase) | — | 3 / 10 | `doUpdateCartItemQuantity`<br>`doRemoveCartItem`<br>`doSelectCartForCheckout`<br>`doSubmitNonMember`<br>`doShoppingRedirectTo`<br>`doConfirmOrder`<br>`doCheckout` |
| [会員になる](#flow-customer-register) | ✓ | 3 / 4 | `doActivateCustomer` |
| [ログインする](#flow-customer-sign-in) | — | 0 / 2 | `doLogin`<br>`doLogout` |
| [パスワードを再発行する](#flow-customer-reset-password) | — | 1 / 2 | `doResetPassword` |
| [登録情報を変える](#flow-customer-change-profile) | ✓ | 3 / 3 | - |
| [お届け先を管理する](#flow-customer-manage-address) | — | 4 / 4 | - |
| [気になる商品を取っておく](#flow-customer-favorite) | — | 3 / 3 | - |
| [前と同じものを買い直す](#flow-customer-reorder) | — | 2 / 2 | - |
| [退会する](#flow-customer-withdraw) | ✓ | 3 / 3 | - |
| [問い合わせる](#flow-customer-inquiry) | ✓ | 1 / 1 | - |
| [管理画面にログインする](#flow-admin-sign-in) | — | 2 / 4 | `doSetTwoFactorAuth`<br>`doVerifyTwoFactorAuth` |
| [商品を登録して売り場に出す](#flow-admin-publish-product) | — | 6 / 6 | - |
| [規格を作り商品に割り当てる](#flow-admin-define-variations) | — | 4 / 4 | - |
| [商品の分類を整える](#flow-admin-organize-catalog) | ✓ | 19 / 21 | `doToggleVisible`<br>`goMasterData` |
| [データを CSV で出し入れする](#flow-admin-exchange-csv) | ✓ | 10 / 12 | `goCsv`<br>`doUpdateCsv` |
| [受注を処理して出荷を知らせる](#flow-admin-fulfill-order) | ✓ | 8 / 12 | `doBulkDeleteOrder`<br>`goOrderPdf`<br>`doUpdateOrderStatusList`<br>`goOrderStatusList` |
| [電話などの注文を代わりに登録する](#flow-admin-create-order) | — | 2 / 2 | - |
| [受注について客にメールを送る](#flow-admin-mail-customer) | ✓ | 6 / 6 | - |
| [出荷結果を CSV で取り込む](#flow-admin-import-shipping) | — | 2 / 2 | - |
| [会員を登録・修正する](#flow-admin-manage-customer) | ✓ | 4 / 9 | `doResendActivationMail`<br>`goCustomerDeliveryEdit`<br>`doCreateCustomerDeliveryAddress`<br>`doUpdateCustomerDeliveryAddress`<br>`doDeleteCustomerDeliveryAddress` |
| [お知らせを出す](#flow-admin-publish-news) | ✓ | 4 / 5 | `doToggleVisible` |
| [ページを作って画面に配置する](#flow-admin-publish-page) | — | 7 / 7 | - |
| [サイトの部品を直す](#flow-admin-edit-site-parts) | ✓ | 13 / 14 | `goBlock` |
| [売れる状態に店を設定する](#flow-admin-open-shop) | — | 6 / 7 | `doCreateTaxRule` |
| [売り方の条件を変える](#flow-admin-change-shop-terms) | ✓ | 19 / 22 | `doSortNoMove`<br>`doCreateTaxRule`<br>`goMasterData` |
| [管理者メンバーと権限を整える](#flow-admin-manage-staff) | ✓ | 3 / 4 | `doCreateMember` |
| [デザインテンプレートを入れ替える](#flow-admin-change-design) | ✓ | 3 / 5 | `doDownloadTemplate`<br>`doInstallTemplate` |
| [プラグインで機能を足す](#flow-admin-extend-with-plugin) | ✓ | 3 / 4 | `doInstallPlugin` |
| [管理画面の守りを固める](#flow-admin-secure-shop) | — | 3 / 6 | `doChangePassword`<br>`doSetTwoFactorAuth`<br>`goChangePassword` |
| [店を一時停止して作業する](#flow-admin-maintain-site) | — | 3 / 3 | - |
| ストーリーのない遷移 | - | 27 / 41 | `goProductClass`<br>`goShoppingLogin`<br>`goAdminTop`<br>`goAuthorityRole`<br>`goContactComplete`<br>`goCustomerAddress`<br>`goCustomerRegistrationComplete`<br>`goImportShippingCsv`<br>`goMypageWithdrawComplete`<br>`goPasswordReset`<br>`goPasswordResetRequest`<br>`goPasswordResetRequestComplete`<br>`goLog`<br>`goShoppingComplete` |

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
