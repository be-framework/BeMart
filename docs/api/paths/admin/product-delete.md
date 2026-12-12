<a href="../index.md" style="color: black; text-decoration: none;">BeMart Page Resource API Doc</a>

# /admin/product-delete
EC-CUBE doDeleteProduct — POST to the delete resource of a product.






## POST
doDeleteProduct — soft-delete (status=3). Idempotent replay
surfaces `alreadyDeleted=true`.

**ALPS**: `doDeleteProduct`



### Request

| Name | Type | Description | Default | Required | Constraints | Example |
|------|------|-------------|---------|----------|-------------|---------|
| productCode | string | 商品コード（入力） - SKU/品番。在庫管理や受注明細での識別に使用 商品を識別するSKU。Fake corpusではASCII英数・ハイフン中心で、受注明細/カート明細の結合キーになる。 Fake観察文字長 10〜26。 |  | Required | {"minLength":0,"maxLength":64,"$comment":"Request schema is transport-level; business invalid values are allowed through to Resource/Semantic validation."} | sample-001 |


### Response

[Object: POST /admin/product-delete response](../schemas/post-admin-product-delete.json)

| Name | Type | Description | Required | Constraints | Example |
|------|------|-------------|----------|-------------|---------|
| alreadyDeleted | boolean|null | 既削除フラグ - /admin/product の処理状態を示す既削除フラグ。画面表示や冪等処理結果の分岐に使う真偽値。 | Required |  |  |
| productName | string|null | 商品名 - 商品の表示名 Fake観察文字長 6〜17。 | Required | {"minLength":0,"maxLength":128} | サンプル商品 A |
| productCode | string | 商品コード - SKU/品番。在庫管理や受注明細での識別に使用 商品を識別するSKU。Fake corpusではASCII英数・ハイフン中心で、受注明細/カート明細の結合キーになる。 Fake観察文字長 10〜26。 | Required | {"minLength":0,"maxLength":64} | sample-001 |
| message | string|null | 商品メッセージ - /admin/product のレスポンスに含まれる処理結果メッセージ。注文時お問い合わせ欄ではなく、画面遷移や完了表示のための通知文。 | Optional | {"minLength":0,"maxLength":32} | 配送は平日希望です。 |
