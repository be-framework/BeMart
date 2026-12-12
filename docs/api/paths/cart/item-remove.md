<a href="../index.md" style="color: black; text-decoration: none;">BeMart Page Resource API Doc</a>

# /cart/item-remove
EC-CUBE doRemoveCartItem — remove an item from the cart.






## POST
**ALPS**: `doRemoveCartItem`



### Request

| Name | Type | Description | Default | Required | Constraints | Example |
|------|------|-------------|---------|----------|-------------|---------|
| productCode | string | 商品コード（入力） - SKU/品番。在庫管理や受注明細での識別に使用 商品を識別するSKU。Fake corpusではASCII英数・ハイフン中心で、受注明細/カート明細の結合キーになる。 Fake観察文字長 10〜26。 |  | Required | {"minLength":0,"maxLength":64,"$comment":"Request schema is transport-level; business invalid values are allowed through to Resource/Semantic validation."} | sample-001 |
| sessionPrefix | string | セッション接頭辞（入力） - 購入フローのカートキーを構成するセッションスコープの接頭辞。saleTypeId と組み合わせて販売種別ごとのカートを分離する。 Fake観察文字長 16〜23; 観察値 'session-prefix-1', 'session-checkout-pilot5'。 | session-prefix-1 | Optional | {"minLength":0,"maxLength":128,"default":"session-prefix-1","$comment":"Request schema is transport-level; business invalid values are allowed through to Resource/Semantic validation."} | session-prefix-1 |


### Response

[Object: POST /cart/item-remove response](../schemas/post-cart-item-remove.json)

| Name | Type | Description | Required | Constraints | Example |
|------|------|-------------|----------|-------------|---------|
| cartKey | string | カートキー - カート分離キー。形式: {セッションプレフィックス}_{販売種別ID}。EC-CUBEは販売種別ごとにカートを分離するため、異なる販売種別の商品は別カートになる 販売種別ごとにカートを分離するキー。ALPSのcartKeyはセッション接頭辞と販売種別IDから構成される。 Fake観察文字長 18〜23; 観察値 'session-prefix-1_1', 'session-prefix-1_2', 'session-checkout-pilot5'。 | Required | {"minLength":3,"maxLength":128,"pattern":"^.+_[0-9]+$"} | session-prefix-1_1 |
| productCode | string | 商品コード - SKU/品番。在庫管理や受注明細での識別に使用 商品を識別するSKU。Fake corpusではASCII英数・ハイフン中心で、受注明細/カート明細の結合キーになる。 Fake観察文字長 10〜26。 | Required | {"minLength":0,"maxLength":64} | sample-001 |
| totalPrice | int | カート合計金額 - カート内の税込合計金額。PurchaseFlow.calculateTotal()で毎回再計算されるキャッシュ値。受注のtotalとは別プロパティ Fake観察数値 0〜3600; 観察値 '0', '1500', '3600'。 | Required | {"minimum":0,"maximum":999999999} | 0 |
| deliveryFeeTotal | int|null | 送料合計 - 全配送先の送料合計（スナップショット）。deliveryFeeAmount（地域別送料）+ deliveryFee（商品別送料）×数量 の合計。DeliveryFeePreprocessorで計算。カートと受注の両方で使用 Fake観察数値 0〜800; 観察値 '600', '0', '500', '800', '700'。 | Required | {"minimum":0,"maximum":999999999} | 600 |

#### Links

| Relation | URL |
|----------|-----|
| goCart | [<code>page://self/cart</code>](/cart.md) |