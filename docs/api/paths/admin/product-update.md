<a href="../index.md" style="color: black; text-decoration: none;">BeMart Page Resource API Doc</a>

# /admin/product-update
EC-CUBE doUpdateProduct — POST to the update resource of a product.






## POST
doUpdateProduct — edit an existing product (partial overwrite).

**ALPS**: `doUpdateProduct`



### Request

| Name | Type | Description | Default | Required | Constraints | Example |
|------|------|-------------|---------|----------|-------------|---------|
| productCode | string | 商品コード（入力） - SKU/品番。在庫管理や受注明細での識別に使用 商品を識別するSKU。Fake corpusではASCII英数・ハイフン中心で、受注明細/カート明細の結合キーになる。 Fake観察文字長 10〜26。 |  | Required | {"minLength":0,"maxLength":64,"$comment":"Request schema is transport-level; business invalid values are allowed through to Resource/Semantic validation."} | sample-001 |
| productName | string | 商品名（入力） - 商品の表示名 Fake観察文字長 6〜17。 |  | Optional | {"minLength":0,"maxLength":128,"$comment":"Request schema is transport-level; business invalid values are allowed through to Resource/Semantic validation."} | サンプル商品 A |
| price02 | int | 販売価格（入力） - 実際の販売価格（税抜）。税計算・小計計算のベース Fake観察数値 800〜28000。 |  | Optional | {"$comment":"\u8ca9\u58f2\u4fa1\u683c\uff08\u5165\u529b\uff09\u306f\u672c\u6765\u6570\u5024/\u5217\u6319\u306e\u696d\u52d9\u5024\u3060\u304c\u3001HTTP\u30d5\u30a9\u30fc\u30e0\u3067\u306f\u6587\u5b57\u5217\u3068\u3057\u3066\u5c4a\u304f\u3002Resource/Semantic\u5c64\u306e400\u5fdc\u7b54\u3092\u596a\u308f\u306a\u3044\u305f\u3081transport schema\u3067\u306f\u6587\u5b57\u5217\u5165\u529b\u3092\u8a31\u5bb9\u3059\u308b\u3002 Request schema is transport-level; business invalid values are allowed through to Resource/Semantic validation."} | 3500 |
| stock |  | 在庫数（入力） - 物理在庫数。stockUnlimited=trueの場合は無視される。注文確定時に引き当てが行われる Fake観察数値 0〜100; 観察値 '0', '10', '20', '50', '5', '7', '100', '3'; null 9/73。 |  | Optional | {"$comment":"\u5728\u5eab\u6570\uff08\u5165\u529b\uff09\u306f\u672c\u6765\u6570\u5024\u306e\u696d\u52d9\u5024\u3060\u304c\u3001HTTP\u30d5\u30a9\u30fc\u30e0\u3067\u306f\u6587\u5b57\u5217\u3068\u3057\u3066\u5c4a\u304d\u3001\u7a7a\u6b04\u306f\u7a7a\u6587\u5b57\u5217\u306b\u306a\u308b\u3002Resource/Semantic\u5c64\u306e400\u5fdc\u7b54\u3092\u596a\u308f\u306a\u3044\u305f\u3081transport schema\u3067\u306f\u6587\u5b57\u5217\u5165\u529b\u3092\u8a31\u5bb9\u3059\u308b\u3002 Request schema is transport-level; business invalid values are allowed through to Resource/Semantic validation."} | 0 |
| productStatus | int | 商品ステータス（入力） - 1=公開（フロント表示）, 2=非公開（フロント非表示）, 3=廃止（論理削除、管理画面でもデフォルト非表示） Fake観察数値 1〜3; 観察値 '1', '2', '3'。 |  | Optional | {"$comment":"\u5546\u54c1\u30b9\u30c6\u30fc\u30bf\u30b9\uff08\u5165\u529b\uff09\u306f\u672c\u6765\u6570\u5024/\u5217\u6319\u306e\u696d\u52d9\u5024\u3060\u304c\u3001HTTP\u30d5\u30a9\u30fc\u30e0\u3067\u306f\u6587\u5b57\u5217\u3068\u3057\u3066\u5c4a\u304f\u3002Resource/Semantic\u5c64\u306e400\u5fdc\u7b54\u3092\u596a\u308f\u306a\u3044\u305f\u3081transport schema\u3067\u306f\u6587\u5b57\u5217\u5165\u529b\u3092\u8a31\u5bb9\u3059\u308b\u3002 Request schema is transport-level; business invalid values are allowed through to Resource/Semantic validation."} | 1 |
| description | string | 詳細説明文（入力） - 商品詳細ページに表示する説明文 Fake観察文字長 12〜32; 観察値 'Stock-unlimited fixture', 'Wave 8 admin grid: visible row', 'Wave 8 admin grid: hidden row', 'Wave 8 admin grid: withdrawn row', '管理画面から名称変更した、彩り豊かなジェラートセットです。', '管理画面から作成した商品'; null 1/7。 |  | Optional | {"minLength":0,"maxLength":128,"$comment":"Request schema is transport-level; business invalid values are allowed through to Resource/Semantic validation."} | Stock-unlimited fixture |
| searchWord | string | 検索ワード（入力） - フロント検索でヒットさせるためのキーワード。画面には表示されない検索補助データ Fake観察文字長 9〜15; 観察値 '管理 active', '管理 withdrawn', '管理 hidden', 'ジェラート ギフト 彩 api', 'ui create'; null 10/42。 |  | Optional | {"minLength":0,"maxLength":1000,"$comment":"Request schema is transport-level; business invalid values are allowed through to Resource/Semantic validation."} | 管理 active |
| note | string | 商品備考（入力） - 管理者のみが参照する内部メモ。フロントには表示されない Fake観察文字長 11〜25; 観察値 'internal note A', 'internal note C', 'internal note B', '管理画面名称変更 smoke 2026-05-23', 'Codex smoke'; null 10/42。 |  | Optional | {"minLength":0,"maxLength":1000,"$comment":"Request schema is transport-level; business invalid values are allowed through to Resource/Semantic validation."} | internal note A |


### Response

[Object: POST /admin/product-update response](../schemas/post-admin-product-update.json)

| Name | Type | Description | Required | Constraints | Example |
|------|------|-------------|----------|-------------|---------|
| stock | int|null | 在庫数 - 物理在庫数。stockUnlimited=trueの場合は無視される。注文確定時に引き当てが行われる Fake観察数値 0〜100; 観察値 '0', '10', '20', '50', '5', '7', '100', '3'; null 9/73。 | Optional | {"minimum":0,"maximum":2147483647} | 0 |
| productName | string|null | 商品名 - 商品の表示名 Fake観察文字長 6〜17。 | Required | {"minLength":0,"maxLength":128} | サンプル商品 A |
| productCode | string | 商品コード - SKU/品番。在庫管理や受注明細での識別に使用 商品を識別するSKU。Fake corpusではASCII英数・ハイフン中心で、受注明細/カート明細の結合キーになる。 Fake観察文字長 10〜26。 | Required | {"minLength":0,"maxLength":64} | sample-001 |
| description | string|null | 詳細説明文 - 商品詳細ページに表示する説明文 Fake観察文字長 12〜32; 観察値 'Stock-unlimited fixture', 'Wave 8 admin grid: visible row', 'Wave 8 admin grid: hidden row', 'Wave 8 admin grid: withdrawn row', '管理画面から名称変更した、彩り豊かなジェラートセットです。', '管理画面から作成した商品'; null 1/7。 | Optional | {"minLength":0,"maxLength":128} | Stock-unlimited fixture |
| productStatus | int|null | 商品ステータス - 1=公開（フロント表示）, 2=非公開（フロント非表示）, 3=廃止（論理削除、管理画面でもデフォルト非表示） Fake観察数値 1〜3; 観察値 '1', '2', '3'。 | Required | {"enum":[1,2,3]} | 1 |
| price02 | int|null | 販売価格 - 実際の販売価格（税抜）。税計算・小計計算のベース Fake観察数値 800〜28000。 | Required | {"minimum":0,"maximum":999999999} | 3500 |

#### Links

| Relation | URL |
|----------|-----|
| goProductList | [<code>page://self/products</code>](/products.md) |