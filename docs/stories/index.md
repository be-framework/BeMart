---
title: "Story Docs"
---

# Story Docs

[![ALPS Diagram](../alps.svg)](../alps.svg)

Story (171) · Flow (31)

| Story | Flow |
| --- | --- |
| **flow-customer-inquiry** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-inquiry&tagOnly=1&label=title "ALPS Diagram") | |
| [問い合わせに受付番号が返る](問い合わせに受付番号が返る.md) | /<br>/contact (1)<br>/contact/complete `200` |
| [断られた問い合わせで遷移が止まる](断られた問い合わせで遷移が止まる.md) | /<br>/contact `400` |
| **flow-customer-guest-purchase** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-guest-purchase&tagOnly=1&label=title "ALPS Diagram") | |
| [客がカートに商品を入れ、非会員として注文手続きへ進む](客がカートに商品を入れ-非会員として注文手続きへ進む.md) | /cart<br>/cart/item (4)<br>/shopping/non\-member `200` |
| [客が一覧で商品を見つけてカートに入れる](客が一覧で商品を見つけてカートに入れる.md) | /<br>/products (3)<br>/cart `200` |
| **flow-customer-find-product** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-find-product&tagOnly=1&label=title "ALPS Diagram") | |
| [客が一覧で商品を見つけてカートに入れる](客が一覧で商品を見つけてカートに入れる.md) | /<br>/products (3)<br>/cart `200` |
| [商品詳細から一覧に戻り、カートへ進む](商品詳細から一覧に戻り-カートへ進む.md) | /products<br>/product (2)<br>/cart `200` |
| [マイページから商品一覧へ進む](マイページから商品一覧へ進む.md) | /mypage<br>/products `200` |
| [過去の注文からその商品へ進む](過去の注文からその商品へ進む.md) | /mypage/history<br>/product `200` |
| **flow-customer-register** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-register&tagOnly=1&label=title "ALPS Diagram") | |
| [会員登録確認からトップに戻り、ログインへ進む](会員登録確認からトップに戻り-ログインへ進む.md) | /entry<br>/entry/confirm (2)<br>/login `200` |
| [ログイン画面から会員登録フォームへ進む](ログイン画面から会員登録フォームへ進む.md) | /login<br>/entry `200` |
| [注文手続きのログインから会員登録フォームへ進む](注文手続きのログインから会員登録フォームへ進む.md) | /shopping/login<br>/entry `200` |
| **flow-customer-reset-password** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-reset-password&tagOnly=1&label=title "ALPS Diagram") | |
| [ログイン画面からパスワードの再発行を依頼する](ログイン画面からパスワードの再発行を依頼する.md) | /login<br>/forgot\-password (1)<br>/login `200` |
| **flow-customer-purchase** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-purchase&tagOnly=1&label=title "ALPS Diagram") | |
| [お届け先の画面どうしを行き来する](お届け先の画面どうしを行き来する.md) | /shopping/shipping<br>/shopping/shipping\-edit (2)<br>/shopping/shipping\-multiple `200` |
| [複数お届け先の編集から一覧に戻る](複数お届け先の編集から一覧に戻る.md) | /shopping/shipping\-multiple\-edit<br>/shopping/shipping\-multiple `200` |
| [複数お届け先から新しいお届け先を追加し、複数お届け先に戻る](複数お届け先から新しいお届け先を追加し-複数お届け先に戻る.md) | /shopping/shipping\-multiple<br>/shopping/shipping\-multiple\-edit (1)<br>/shopping/shipping\-multiple `200` |
| [お届け先の変更からお届け先の選択に戻る](お届け先の変更からお届け先の選択に戻る.md) | /shopping/shipping\-edit<br>/shopping/shipping `200` |
| [マイページからカートへ進み、商品を追加する](マイページからカートへ進み-商品を追加する.md) | /mypage<br>/cart (2)<br>/cart `200` |
| [カートの数量を変える](カートの数量を変える.md) | /cart<br>/cart/item (1)<br>/cart `200` |
| [カートに商品を入れて外す](カートに商品を入れて外す.md) | /cart<br>/cart/item (3)<br>/cart `200` |
| [注文手続きで注文を確認して確定する](注文手続きで注文を確認して確定する.md) | /mypage<br>/cart (4)<br>/shopping/complete `200` |
| [購入完了からマイページへ進む](購入完了からマイページへ進む.md) | /mypage<br>/cart (5)<br>/mypage `200` |
| [注文手続きでお届け先を選ぶ](注文手続きでお届け先を選ぶ.md) | /cart<br>/shopping (2)<br>/shopping `200` |
| [注文手続きでお届け先を編集する](注文手続きでお届け先を編集する.md) | /cart<br>/shopping (2)<br>/shopping `200` |
| [お届け先の選択から複数お届け先へ進み、注文手続きに戻る](お届け先の選択から複数お届け先へ進み-注文手続きに戻る.md) | /cart<br>/shopping (3)<br>/shopping `200` |
| **flow-admin-publish-product** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-product&tagOnly=1&label=title "ALPS Diagram") | |
| [更新した商品が表示される](更新した商品が表示される.md) | /admin/product<br>/admin/product `200` |
| [削除した商品が一覧から消える](削除した商品が一覧から消える.md) | /admin/product<br>/admin/product\-list `200` |
| [ステータスの一括変更ですべての商品コードを送る](ステータスの一括変更ですべての商品コードを送る.md) | /admin/product\-list<br>/admin/product\-bulk\-status (1)<br>/admin/product\-list `200` |
| [商品一覧から商品を開いて更新する](商品一覧から商品を開いて更新する.md) | /admin/product\-list<br>/admin/product `200` |
| [商品規格の画面から商品と一覧へ進む](商品規格の画面から商品と一覧へ進む.md) | /admin/product/product\-class<br>/admin/product/edit (1)<br>/admin/product\-list `200` |
| [商品規格を登録し、一覧を表示する](商品規格を登録し-一覧を表示する.md) | /admin/product/product\-class<br>/admin/product\-list `200` |
| [管理画面トップから商品一覧へ進む](管理画面トップから商品一覧へ進む.md) | /admin/<br>/admin/product\-list `200` |
| [カテゴリの編集から商品一覧へ進む](カテゴリの編集から商品一覧へ進む.md) | /admin/category/edit<br>/admin/product\-list `200` |
| **flow-admin-define-variations** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-define-variations&tagOnly=1&label=title "ALPS Diagram") | |
| [リンクのクエリで href テンプレートが埋まる](リンクのクエリで-href-テンプレートが埋まる.md) | /admin/class\-name/class\-name\-list<br>/admin/class\-category/class\-category\-list `200` |
| [new リンクで規格一覧の横に規格分類一覧が並ぶ](new-リンクで規格一覧の横に規格分類一覧が並ぶ.md) | /admin/class\-name/class\-name\-list<br>/admin/class\-category/class\-category\-list (1)<br>/admin/class\-name/class\-name\-list `200` |
| [規格分類一覧を開き、また規格一覧を表示する](規格分類一覧を開き-また規格一覧を表示する.md) | /admin/class\-name/class\-name\-list<br>/admin/class\-category/class\-category\-list (1)<br>/admin/class\-name/class\-name\-list `200` |
| [商品規格を登録し、一覧を表示する](商品規格を登録し-一覧を表示する.md) | /admin/product/product\-class<br>/admin/product\-list `200` |
| [規格名を作り、商品の画面から規格設定へ進み、規格を登録する](規格名を作り-商品の画面から規格設定へ進み-規格を登録する.md) | /admin/class\-name/class\-name\-list<br>/admin/product\-list (2)<br>/admin/product/product\-class `200` |
| [商品の画面から規格設定へ進み、規格を登録する](商品の画面から規格設定へ進み-規格を登録する.md) | /admin/product<br>/admin/product/product\-class `200` |
| [管理画面トップから規格分類一覧へ進む](管理画面トップから規格分類一覧へ進む.md) | /admin/<br>/admin/class\-category/class\-category\-list `200` |
| [規格に規格分類を追加する](規格に規格分類を追加する.md) | /admin/class\-category/class\-category\-list<br>/admin/class\-category/class\-category\-list `200` |
| **flow-admin-change-shop-terms** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-change-shop-terms&tagOnly=1&label=title "ALPS Diagram") | |
| [支払方法を削除して一覧に戻る](支払方法を削除して一覧に戻る.md) | /admin/payment/payment<br>/admin/payment/payment\-list `200` |
| [更新した支払方法がもう一度表示される](更新した支払方法がもう一度表示される.md) | /admin/payment/payment<br>/admin/payment/payment `200` |
| [削除した配送方法が一覧から消える](削除した配送方法が一覧から消える.md) | /admin/delivery/delivery\-list<br>/admin/delivery/delivery (1)<br>/admin/delivery/delivery\-list `200` |
| [存在しない支払方法で遷移が止まる](存在しない支払方法で遷移が止まる.md) | /admin/payment/payment\-list<br>/admin/payment/payment `404` |
| [基本情報から一覧を経て支払方法へ進む](基本情報から一覧を経て支払方法へ進む.md) | /admin/base\-info<br>/admin/payment/payment\-list (1)<br>/admin/payment/payment `200` |
| [一覧から開いた配送方法を更新する](一覧から開いた配送方法を更新する.md) | /admin/delivery/delivery\-list<br>/admin/delivery/delivery `200` |
| [削除した税率が一覧から消える](削除した税率が一覧から消える.md) | /admin/tax\-rule/tax\-rule\-list<br>/admin/tax\-rule/tax\-rule (1)<br>/admin/tax\-rule/tax\-rule\-list `200` |
| [営業日カレンダーに休日を追加する](営業日カレンダーに休日を追加する.md) | /admin/calendar<br>/admin/calendar `200` |
| [営業日カレンダーの休日を更新する](営業日カレンダーの休日を更新する.md) | /admin/calendar<br>/admin/calendar `200` |
| [営業日カレンダーから休日を削除する](営業日カレンダーから休日を削除する.md) | /admin/calendar<br>/admin/calendar `200` |
| [マスタデータを選んで更新する](マスタデータを選んで更新する.md) | /admin/master\-data<br>/admin/master\-data\-edit (1)<br>/admin/master\-data `200` |
| [支払方法、配送方法、税率の一覧を順にたどり、営業日カレンダーへ進む](支払方法-配送方法-税率の一覧を順にたどり-営業日カレンダーへ進む.md) | /admin/payment/payment\-list<br>/admin/delivery/delivery\-list (2)<br>/admin/calendar `200` |
| [配送方法を一覧で非表示にする](配送方法を一覧で非表示にする.md) | /admin/delivery/delivery\-list<br>/admin/toggle\-visible `200` |
| **flow-admin-publish-page** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-page&tagOnly=1&label=title "ALPS Diagram") | |
| [一覧からページを更新する](一覧からページを更新する.md) | /admin/page/page\-list<br>/admin/page/page `200` |
| [レイアウト一覧からレイアウトを開いて更新する](レイアウト一覧からレイアウトを開いて更新する.md) | /admin/layout/layout\-list<br>/admin/layout/layout (1)<br>/admin/layout/layout\-list `200` |
| [GET の連鎖でレイアウト一覧を回って戻る](get-の連鎖でレイアウト一覧を回って戻る.md) | /admin/layout/layout\-list<br>/admin/layout/layout (2)<br>/admin/layout/layout `200` |
| [削除したページが一覧から消える](削除したページが一覧から消える.md) | /admin/page/page\-list<br>/admin/page/page (1)<br>/admin/page/page\-list `200` |
| [ページを更新し、ブロックとレイアウトの一覧へ進む](ページを更新し-ブロックとレイアウトの一覧へ進む.md) | /admin/page/page\-list<br>/admin/page/page (2)<br>/admin/layout/layout\-list `200` |
| [管理画面トップからブロック一覧へ進む](管理画面トップからブロック一覧へ進む.md) | /admin/<br>/admin/block/block\-list `200` |
| [管理画面トップからレイアウト一覧へ進む](管理画面トップからレイアウト一覧へ進む.md) | /admin/<br>/admin/layout/layout\-list `200` |
| [新着情報、ページ、ブロック、レイアウトの一覧を順にたどる](新着情報-ページ-ブロック-レイアウトの一覧を順にたどる.md) | /admin/news/news\-list<br>/admin/page/page\-list (2)<br>/admin/layout/layout\-list `200` |
| **flow-admin-edit-site-parts** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-edit-site-parts&tagOnly=1&label=title "ALPS Diagram") | |
| [レイアウト一覧からレイアウトを開いて更新する](レイアウト一覧からレイアウトを開いて更新する.md) | /admin/layout/layout\-list<br>/admin/layout/layout (1)<br>/admin/layout/layout\-list `200` |
| [GET の連鎖でレイアウト一覧を回って戻る](get-の連鎖でレイアウト一覧を回って戻る.md) | /admin/layout/layout\-list<br>/admin/layout/layout (2)<br>/admin/layout/layout `200` |
| [ブロックを更新してブロック一覧に戻る](ブロックを更新してブロック一覧に戻る.md) | /admin/block/block<br>/admin/block/block\-list `200` |
| [削除したブロックが一覧から消える](削除したブロックが一覧から消える.md) | /admin/block/block<br>/admin/block/block\-list `200` |
| [特定商取引法を更新する](特定商取引法を更新する.md) | /admin/trade\-law<br>/admin/trade\-law `200` |
| [CSS を更新する](css-を更新する.md) | /admin/content/css<br>/admin/content/css `200` |
| [JS を更新する](js-を更新する.md) | /admin/content/js<br>/admin/content/js `200` |
| [管理画面トップからブロック一覧へ進む](管理画面トップからブロック一覧へ進む.md) | /admin/<br>/admin/block/block\-list `200` |
| [管理画面トップからレイアウト一覧へ進む](管理画面トップからレイアウト一覧へ進む.md) | /admin/<br>/admin/layout/layout\-list `200` |
| [管理画面トップから特定商取引法の画面へ進む](管理画面トップから特定商取引法の画面へ進む.md) | /admin/<br>/admin/trade\-law `200` |
| [新着情報、ページ、ブロック、レイアウトの一覧を順にたどる](新着情報-ページ-ブロック-レイアウトの一覧を順にたどる.md) | /admin/news/news\-list<br>/admin/page/page\-list (2)<br>/admin/layout/layout\-list `200` |
| [特定商取引法から CSS の画面と JS の画面へ進む](特定商取引法から-css-の画面と-js-の画面へ進む.md) | /admin/trade\-law<br>/admin/content/css (1)<br>/admin/content/js `200` |
| **flow-admin-publish-news** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-news&tagOnly=1&label=title "ALPS Diagram") | |
| [新着情報を一覧から開いて更新する](新着情報を一覧から開いて更新する.md) | /admin/news/news\-list<br>/admin/news/news `200` |
| [一覧から開いた新着情報を削除する](一覧から開いた新着情報を削除する.md) | /admin/news/news\-list<br>/admin/news/news (1)<br>/admin/news/news\-list `200` |
| [新着情報を一覧から開き、また一覧を表示する](新着情報を一覧から開き-また一覧を表示する.md) | /admin/news/news\-list<br>/admin/news/news (1)<br>/admin/news/news\-list `200` |
| **flow-admin-open-shop** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-open-shop&tagOnly=1&label=title "ALPS Diagram") | |
| [基本情報を更新し、もう一度表示する](基本情報を更新し-もう一度表示する.md) | /admin/base\-info<br>/admin/base\-info `200` |
| [基本情報から一覧を経て支払方法へ進む](基本情報から一覧を経て支払方法へ進む.md) | /admin/base\-info<br>/admin/payment/payment\-list (1)<br>/admin/payment/payment `200` |
| [基本情報を更新し、支払方法、配送方法、税率の一覧へ進む](基本情報を更新し-支払方法-配送方法-税率の一覧へ進む.md) | /admin/base\-info<br>/admin/payment/payment\-list (2)<br>/admin/tax\-rule/tax\-rule\-list `200` |
| [メールテンプレートから支払方法一覧へ進む](メールテンプレートから支払方法一覧へ進む.md) | /admin/mail\-template<br>/admin/payment/payment\-list `200` |
| [管理画面トップから配送方法一覧へ進む](管理画面トップから配送方法一覧へ進む.md) | /admin/<br>/admin/delivery/delivery\-list `200` |
| [管理画面トップから支払方法一覧へ進む](管理画面トップから支払方法一覧へ進む.md) | /admin/<br>/admin/payment/payment\-list `200` |
| [管理画面トップから税率一覧へ進む](管理画面トップから税率一覧へ進む.md) | /admin/<br>/admin/tax\-rule/tax\-rule\-list `200` |
| [支払方法、配送方法、税率の一覧を順にたどり、営業日カレンダーへ進む](支払方法-配送方法-税率の一覧を順にたどり-営業日カレンダーへ進む.md) | /admin/payment/payment\-list<br>/admin/delivery/delivery\-list (2)<br>/admin/calendar `200` |
| **flow-admin-organize-catalog** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-organize-catalog&tagOnly=1&label=title "ALPS Diagram") | |
| [一覧から規格を更新する](一覧から規格を更新する.md) | /admin/class\-name/class\-name\-list<br>/admin/class\-name/class\-name (1)<br>/admin/class\-name/class\-name\-list `200` |
| [削除した規格が一覧から消える](削除した規格が一覧から消える.md) | /admin/class\-name/class\-name\-list<br>/admin/class\-name/class\-name (1)<br>/admin/class\-name/class\-name\-list `200` |
| [規格分類一覧を開き、また規格一覧を表示する](規格分類一覧を開き-また規格一覧を表示する.md) | /admin/class\-name/class\-name\-list<br>/admin/class\-category/class\-category\-list (1)<br>/admin/class\-name/class\-name\-list `200` |
| [一覧から規格分類を更新する](一覧から規格分類を更新する.md) | /admin/class\-category/class\-category\-list<br>/admin/class\-category/class\-category (1)<br>/admin/class\-category/class\-category\-list `200` |
| [削除した規格分類が一覧から消える](削除した規格分類が一覧から消える.md) | /admin/class\-category/class\-category\-list<br>/admin/class\-category/class\-category (1)<br>/admin/class\-category/class\-category\-list `200` |
| [規格分類一覧から規格一覧に戻る](規格分類一覧から規格一覧に戻る.md) | /admin/class\-category/class\-category\-list<br>/admin/class\-name/class\-name\-list `200` |
| [一覧からカテゴリを開く](一覧からカテゴリを開く.md) | /admin/category/category\-list<br>/admin/category/category `200` |
| [一覧から開いたカテゴリを更新する](一覧から開いたカテゴリを更新する.md) | /admin/category/category\-list<br>/admin/category/category `200` |
| [一覧から開いたカテゴリを削除する](一覧から開いたカテゴリを削除する.md) | /admin/category/category\-list<br>/admin/category/category (1)<br>/admin/category/category\-list `200` |
| [削除したタグが一覧から消える](削除したタグが一覧から消える.md) | /admin/tag/tag\-list<br>/admin/tag/tag (1)<br>/admin/tag/tag\-list `200` |
| [マスタデータを選んで更新する](マスタデータを選んで更新する.md) | /admin/master\-data<br>/admin/master\-data\-edit (1)<br>/admin/master\-data `200` |
| [管理画面トップから規格一覧へ進む](管理画面トップから規格一覧へ進む.md) | /admin/<br>/admin/class\-name/class\-name\-list `200` |
| [管理画面トップからタグ一覧へ進む](管理画面トップからタグ一覧へ進む.md) | /admin/<br>/admin/tag/tag\-list `200` |
| [商品一覧からカテゴリ一覧とその CSV へ進む](商品一覧からカテゴリ一覧とその-csv-へ進む.md) | /admin/product\-list<br>/admin/category/category\-list (1)<br>/admin/category/csv `200` |
| [タグの並び順を変える](タグの並び順を変える.md) | /admin/tag/tag\-list<br>/admin/sort\-no\-move `200` |
| [規格に規格分類を追加する](規格に規格分類を追加する.md) | /admin/class\-category/class\-category\-list<br>/admin/class\-category/class\-category\-list `200` |
| **flow-admin-exchange-csv** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-exchange-csv&tagOnly=1&label=title "ALPS Diagram") | |
| [カテゴリをエクスポートする](カテゴリをエクスポートする.md) | /admin/category/category\-list<br>/admin/category/csv `200` |
| [エクスポートした CSV から規格をインポートする](エクスポートした-csv-から規格をインポートする.md) | /admin/class\-name/class\-name\-export<br>/admin/product/csv\-class\-name (1)<br>/admin/class\-name/class\-name\-list `200` |
| [エクスポートした CSV から規格分類をインポートする](エクスポートした-csv-から規格分類をインポートする.md) | /admin/class\-category/class\-category\-export<br>/admin/product/csv\-class\-category (1)<br>/admin/class\-category/class\-category\-list `200` |
| [会員 CSV から規格 CSV へ進む](会員-csv-から規格-csv-へ進む.md) | /admin/customer\-csv<br>/admin/class\-name/class\-name\-export `200` |
| [商品一覧から商品 CSV へ進む](商品一覧から商品-csv-へ進む.md) | /admin/product\-list<br>/admin/product\-csv `200` |
| [商品一覧からカテゴリ一覧とその CSV へ進む](商品一覧からカテゴリ一覧とその-csv-へ進む.md) | /admin/product\-list<br>/admin/category/category\-list (1)<br>/admin/category/csv `200` |
| [カテゴリ一覧から受注 CSV へ進む](カテゴリ一覧から受注-csv-へ進む.md) | /admin/category/category\-list<br>/admin/order/export\-order `200` |
| [規格一覧から規格分類 CSV へ進む](規格一覧から規格分類-csv-へ進む.md) | /admin/class\-name/class\-name\-list<br>/admin/class\-category/class\-category\-export `200` |
| [受注一覧から会員 CSV へ進む](受注一覧から会員-csv-へ進む.md) | /admin/order\-list<br>/admin/customer\-csv `200` |
| [会員一覧から規格 CSV へ進む](会員一覧から規格-csv-へ進む.md) | /admin/customer\-list<br>/admin/class\-name/class\-name\-export `200` |
| [CSV からカテゴリをインポートする](csv-からカテゴリをインポートする.md) | /admin/category/category\-list<br>/admin/category/csv (1)<br>/admin/category/category\-list `200` |
| [商品一覧から商品 CSV へ進み、商品をインポートする](商品一覧から商品-csv-へ進み-商品をインポートする.md) | /admin/product\-list<br>/admin/product\-csv (1)<br>/admin/product\-list `200` |
| [送り状番号を更新し、受注メールを作って確認し、送る](送り状番号を更新し-受注メールを作って確認し-送る.md) | /admin/order<br>/admin/order/tracking\-number (4)<br>/admin/order/export\-order `200` |
| **flow-admin-mail-customer** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-mail-customer&tagOnly=1&label=title "ALPS Diagram") | |
| [メールテンプレートの件名を更新する](メールテンプレートの件名を更新する.md) | /admin/mail\-template<br>/admin/mail\-template `200` |
| [削除したメールテンプレートが画面から消える](削除したメールテンプレートが画面から消える.md) | /admin/mail\-template<br>/admin/mail\-template `200` |
| [管理画面トップからメールテンプレート一覧へ進む](管理画面トップからメールテンプレート一覧へ進む.md) | /admin/<br>/admin/mail\-template `200` |
| [送り状番号を更新し、受注メールを作って確認し、送る](送り状番号を更新し-受注メールを作って確認し-送る.md) | /admin/order<br>/admin/order/tracking\-number (4)<br>/admin/order/export\-order `200` |
| **flow-admin-manage-customer** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-manage-customer&tagOnly=1&label=title "ALPS Diagram") | |
| [会員を一覧から開き、また一覧を表示する](会員を一覧から開き-また一覧を表示する.md) | /admin/customer\-list<br>/admin/customer (1)<br>/admin/customer\-list `200` |
| [会員の登録情報を更新する](会員の登録情報を更新する.md) | /admin/customer<br>/admin/customer `200` |
| [削除した会員が一覧から消える](削除した会員が一覧から消える.md) | /admin/customer\-list<br>/admin/delete\-customer (1)<br>/admin/customer\-list `200` |
| **flow-admin-import-shipping** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-import-shipping&tagOnly=1&label=title "ALPS Diagram") | |
| [受注 CSV から出荷 CSV へ進み、受注一覧に戻る](受注-csv-から出荷-csv-へ進み-受注一覧に戻る.md) | /admin/order/export\-order<br>/admin/order/export\-shipping (1)<br>/admin/order\-list `200` |
| [出荷 CSV をインポートする](出荷-csv-をインポートする.md) | /admin/order/export\-shipping<br>/admin/order/import\-shipping `200` |
| [受注一覧から出荷 CSV へ進み、出荷結果を取り込む](受注一覧から出荷-csv-へ進み-出荷結果を取り込む.md) | /admin/order\-list<br>/admin/order/export\-shipping (1)<br>/admin/order/import\-shipping `200` |
| **flow-admin-sign-in** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-sign-in&tagOnly=1&label=title "ALPS Diagram") | |
| [管理者がログインし、2 段階認証を求められる](管理者がログインし-2-段階認証を求められる.md) | /admin/login<br>/admin/two\-factor\-auth `200` |
| [管理者がログインし、2 段階認証を確かめて管理画面トップに着く](管理者がログインし-2-段階認証を確かめて管理画面トップに着く.md) | /admin/login<br>/admin/two\-factor\-auth (1)<br>/admin/ `200` |
| [管理者が管理画面トップからログアウトする](管理者が管理画面トップからログアウトする.md) | /admin/<br>/admin/logout (1)<br>/admin/login `200` |
| **flow-admin-secure-shop** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-secure-shop&tagOnly=1&label=title "ALPS Diagram") | |
| [2 段階認証を設定し、ログイン履歴からセキュリティ設定を更新する](2-段階認証を設定し-ログイン履歴からセキュリティ設定を更新する.md) | /admin/two\-factor\-auth\-set<br>/admin/ (2)<br>/admin/security `200` |
| [ログイン履歴からセキュリティ設定へ進んで更新する](ログイン履歴からセキュリティ設定へ進んで更新する.md) | /admin/login\-history<br>/admin/security `200` |
| [管理画面トップからログイン履歴へ進む](管理画面トップからログイン履歴へ進む.md) | /admin/<br>/admin/login\-history `200` |
| [権限からログイン履歴へ進む](権限からログイン履歴へ進む.md) | /admin/authority\-role<br>/admin/login\-history `200` |
| **flow-admin-manage-staff** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-manage-staff&tagOnly=1&label=title "ALPS Diagram") | |
| [メンバー一覧から権限を変える](メンバー一覧から権限を変える.md) | /admin/member\-list<br>/admin/authority\-role `200` |
| [一覧からメンバーを更新する](一覧からメンバーを更新する.md) | /admin/member\-list<br>/admin/member `200` |
| [一覧からメンバーを削除する](一覧からメンバーを削除する.md) | /admin/member\-list<br>/admin/member `200` |
| **flow-admin-maintain-site** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-maintain-site&tagOnly=1&label=title "ALPS Diagram") | |
| [メンテナンスモードを有効にする](メンテナンスモードを有効にする.md) | /admin/content/maintenance<br>/admin/content/maintenance `200` |
| [キャッシュを消す](キャッシュを消す.md) | /admin/content/cache<br>/admin/content/cache `200` |
| [キャッシュを消してメンテナンス画面へ進む](キャッシュを消してメンテナンス画面へ進む.md) | /admin/content/cache<br>/admin/content/maintenance `200` |
| [キャッシュ管理からメンテナンスとシステム情報へ進む](キャッシュ管理からメンテナンスとシステム情報へ進む.md) | /admin/content/cache<br>/admin/content/maintenance (1)<br>/admin/system `200` |
| **flow-admin-change-design** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-change-design&tagOnly=1&label=title "ALPS Diagram") | |
| [テンプレートを選び、テンプレート追加画面を開く](テンプレートを選び-テンプレート追加画面を開く.md) | /admin/template/template\-list<br>/admin/template/template\-add `200` |
| [一覧からテンプレートを削除する](一覧からテンプレートを削除する.md) | /admin/template/template\-list<br>/admin/template/template\-list `200` |
| **flow-admin-extend-with-plugin** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-extend-with-plugin&tagOnly=1&label=title "ALPS Diagram") | |
| [プラグインを有効にする](プラグインを有効にする.md) | /admin/plugin\-list<br>/admin/plugin\-enable `200` |
| [プラグインを無効にする](プラグインを無効にする.md) | /admin/plugin\-list<br>/admin/plugin\-disable `200` |
| [プラグインをアンインストールする](プラグインをアンインストールする.md) | /admin/plugin\-list<br>/admin/plugin `200` |
| **flow-admin-fulfill-order** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-fulfill-order&tagOnly=1&label=title "ALPS Diagram") | |
| [受注を一覧から選んで編集し、ステータスを変える](受注を一覧から選んで編集し-ステータスを変える.md) | /admin/order\-list<br>/admin/order (1)<br>/admin/order\-status `200` |
| [受注を一覧から編集画面で開いて更新する](受注を一覧から編集画面で開いて更新する.md) | /admin/order\-list<br>/admin/order/edit (1)<br>/admin/order `200` |
| [送り状番号を更新し、受注メールを作って確認し、送る](送り状番号を更新し-受注メールを作って確認し-送る.md) | /admin/order<br>/admin/order/tracking\-number (4)<br>/admin/order/export\-order `200` |
| [受注ページから帳票 PDF を要求すると、未実装（501）が返る](受注ページから帳票-pdf-を要求すると-未実装-501-が返る.md) | /admin/order<br>/admin/order/export\-order\-pdf `501` |
| [受注ページから出荷通知を送る](受注ページから出荷通知を送る.md) | /admin/order<br>/admin/order/shipping\-notify\-mail `200` |
| [受注のお届け先を更新する](受注のお届け先を更新する.md) | /admin/order<br>/admin/order/shipping\-address `200` |
| **flow-admin-create-order** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-create-order&tagOnly=1&label=title "ALPS Diagram") | |
| [受注を一覧から編集画面で開いて更新する](受注を一覧から編集画面で開いて更新する.md) | /admin/order\-list<br>/admin/order/edit (1)<br>/admin/order `200` |
| [空の編集画面からの受注作成は、明細が不完全なので断られる](空の編集画面からの受注作成は-明細が不完全なので断られる.md) | /admin/order\-list<br>/admin/order/edit (1)<br>/admin/order/create `400` |
| **flow-customer-change-profile** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-change-profile&tagOnly=1&label=title "ALPS Diagram") | |
| [会員情報を変更して完了画面に着き、マイページに戻る](会員情報を変更して完了画面に着き-マイページに戻る.md) | /mypage<br>/mypage/change (2)<br>/mypage `200` |
| **flow-customer-favorite** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-favorite&tagOnly=1&label=title "ALPS Diagram") | |
| [お気に入り一覧でお気に入りを追加して削除する](お気に入り一覧でお気に入りを追加して削除する.md) | /mypage<br>/mypage/favorite\-list (4)<br>/mypage/favorite\-list `200` |
| [商品ページでお気に入りに追加する](商品ページでお気に入りに追加する.md) | /product<br>/mypage/favorite (1)<br>/mypage/favorite\-list `200` |
| [お届け先一覧からマイページを経てお気に入りへ進む](お届け先一覧からマイページを経てお気に入りへ進む.md) | /mypage/address\-list<br>/mypage (1)<br>/mypage/favorite\-list `200` |
| **flow-customer-withdraw** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-withdraw&tagOnly=1&label=title "ALPS Diagram") | |
| [退会を確認して完了する](退会を確認して完了する.md) | /mypage<br>/mypage/withdraw (3)<br>/mypage/withdraw\-complete `200` |
| [お気に入り一覧から退会へ進む](お気に入り一覧から退会へ進む.md) | /mypage/favorite\-list<br>/mypage/withdraw `200` |
| **flow-customer-manage-address** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-manage-address&tagOnly=1&label=title "ALPS Diagram") | |
| [会員情報変更からお届け先一覧へ進み、お届け先を追加する](会員情報変更からお届け先一覧へ進み-お届け先を追加する.md) | /mypage/change\-complete<br>/mypage/address\-list `200` |
| [お届け先一覧でお届け先を更新して削除する](お届け先一覧でお届け先を更新して削除する.md) | /mypage/address\-list<br>/mypage/address (3)<br>/mypage/address\-list `200` |
| [お届け先画面からお届け先一覧に戻る](お届け先画面からお届け先一覧に戻る.md) | /mypage/address<br>/mypage/address\-list `200` |
| [会員トップからお届け先一覧へ進み、お届け先を追加する](会員トップからお届け先一覧へ進み-お届け先を追加する.md) | /mypage<br>/mypage/address\-list `200` |
| **flow-customer-reorder** [↗](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-customer-reorder&tagOnly=1&label=title "ALPS Diagram") | |
| [注文履歴から過去の注文を開く](注文履歴から過去の注文を開く.md) | /mypage/order\-history<br>/mypage/history `200` |
| [過去の注文を買い直す](過去の注文を買い直す.md) | /mypage/history<br>/mypage/reorder (1)<br>/cart `200` |
| **Untagged** | |
| [どのヘルプページからもトップに戻る](どのヘルプページからもトップに戻る.md) | /<br>/help/about (8)<br>/help/trade\-law `200` |
| [購入エラーからカートに戻る](購入エラーからカートに戻る.md) | /shopping/error<br>/cart `200` |
| [購入完了からトップに戻り、カートへ進む](購入完了からトップに戻り-カートへ進む.md) | /shopping/complete<br>/ (1)<br>/cart `200` |
| [購入完了からカートに戻る](購入完了からカートに戻る.md) | /shopping/complete<br>/cart `200` |
| [ページを一覧から開き、また一覧を表示する](ページを一覧から開き-また一覧を表示する.md) | /admin/page/page\-list<br>/admin/page/page (1)<br>/admin/page/page\-list `200` |
| [お届け先の編集から会員一覧に戻る](お届け先の編集から会員一覧に戻る.md) | /admin/customer\-delivery\-edit<br>/admin/customer\-list `200` |
| [帳票 PDF から受注一覧に戻る](帳票-pdf-から受注一覧に戻る.md) | /admin/order/order\-pdf<br>/admin/order\-list `200` |
| [2 段階認証の画面からログインに戻る](2-段階認証の画面からログインに戻る.md) | /admin/two\-factor\-auth<br>/admin/login `200` |
| [2 段階認証の設定からログインに戻る](2-段階認証の設定からログインに戻る.md) | /admin/two\-factor\-auth\-set<br>/admin/login `200` |
| [管理画面トップからメンバー一覧とメンバーへ進む](管理画面トップからメンバー一覧とメンバーへ進む.md) | /admin/<br>/admin/member\-list (1)<br>/admin/member `200` |
| [メンバーを一覧から開き、また一覧を表示する](メンバーを一覧から開き-また一覧を表示する.md) | /admin/member\-list<br>/admin/member (1)<br>/admin/member\-list `200` |
| [管理画面トップからキャッシュ管理へ進む](管理画面トップからキャッシュ管理へ進む.md) | /admin/<br>/admin/content/cache `200` |
| [テンプレート追加からテンプレート一覧に戻る](テンプレート追加からテンプレート一覧に戻る.md) | /admin/template/template\-add<br>/admin/template/template\-list `200` |
| [管理画面トップから基本情報へ進む](管理画面トップから基本情報へ進む.md) | /admin/<br>/admin/base\-info `200` |
| [管理画面トップから会員一覧へ進む](管理画面トップから会員一覧へ進む.md) | /admin/<br>/admin/customer\-list `200` |
| [管理画面トップから新着情報一覧へ進む](管理画面トップから新着情報一覧へ進む.md) | /admin/<br>/admin/news/news\-list `200` |
| [管理画面トップから受注一覧へ進む](管理画面トップから受注一覧へ進む.md) | /admin/<br>/admin/order\-list `200` |
| [管理画面トップからページ一覧へ進む](管理画面トップからページ一覧へ進む.md) | /admin/<br>/admin/page/page\-list `200` |
| [管理画面トップからプラグイン一覧へ進む](管理画面トップからプラグイン一覧へ進む.md) | /admin/<br>/admin/plugin\-list `200` |
| [管理画面トップからテンプレート一覧へ進む](管理画面トップからテンプレート一覧へ進む.md) | /admin/<br>/admin/template/template\-list `200` |
| [セキュリティ設定から 2 段階認証の設定へ進み、2 段階認証の画面に戻る](セキュリティ設定から-2-段階認証の設定へ進み-2-段階認証の画面に戻る.md) | /admin/security<br>/admin/two\-factor\-auth\-set (1)<br>/admin/two\-factor\-auth `200` |
| [マイページから注文履歴へ進む](マイページから注文履歴へ進む.md) | /mypage<br>/mypage/order\-history `200` |
| [会員情報変更画面からマイページに戻る](会員情報変更画面からマイページに戻る.md) | /mypage/change<br>/mypage `200` |
| [退会確認からマイページに戻る](退会確認からマイページに戻る.md) | /mypage/withdraw\-confirm<br>/mypage `200` |
| [ログインした会員の注文手続きがエラー画面で終わり、カートに戻る](ログインした会員の注文手続きがエラー画面で終わり-カートに戻る.md) | /shopping<br>/shopping/error (1)<br>/cart `200` |
