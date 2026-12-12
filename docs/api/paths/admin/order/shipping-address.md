<a href="../index.md" style="color: black; text-decoration: none;">BeMart Page Resource API Doc</a>

# /admin/order/shipping-address
EC-CUBE doSelectShippingAddress (admin side) — 受注の配送先を
アドレス帳から選ぶ (Wave 9η).

POST /admin/order/shipping-address → doSelectShippingAddress

POST means "pick from the address book" (lookup by addressId, copy
fields). Overwriting the row with explicit fields
(doUpdateShippingAddress) is {@see \ShippingAddressUpdate}.

Note on actor scope: ALPS marks the two transitions `actor-customer`
(checkout flow). The Wave 9η iteration adds an admin-side entry
point because the back-office order-edit screen needs to manage the
shipping target after the order is finalized. The customer-side
renderers (Wave 3H static forms) still exist at
`page://self/shopping/shipping{,-edit}`.

Failure mapping (both methods):
  - Invalid CSRF                          → 403
  - SemanticVariableException             → 400
  - UnauthorizedAdminAccessException      → 403
  - OrderNotFoundException                → 404
  - AddressNotFoundException (POST only)  → 404




## GET
EC-CUBE 出荷登録 / 配送先編集 — Order Tier-2.

Thin GET renderer for `admin/Order/shipping.twig` (~709 lines).
The POST method below carries the address-book-pick
transition; this GET serves the editor shell
keyed by the order being shipped. BeMart has no Be transition to
READ an order's current shipping target, so the editor renders a
blank shipping form — the render-smoke test exercises this with
empty JSON-backed fake storage. AUTHZ is a direct admin-session check
(Pattern B — no Be transition is invoked on the GET path).

**ALPS**: `doSelectShippingAddress`



### Request

| Name | Type | Description | Default | Required | Constraints | Example |
|------|------|-------------|---------|----------|-------------|---------|
| orderNo | string | 注文番号（入力） - 顧客向けの注文番号。フォーマットはカスタマイズ可能 Fake観察文字長 32〜32; 観察値 'order-001'。 |  | Optional | {"minLength":0,"maxLength":64,"default":"","$comment":"Request schema is transport-level; business invalid values are allowed through to Resource/Semantic validation."} | order-001 |


### Response

[Object: GET /admin/order/shipping-address response](../schemas/get-admin-order-shipping-address.json)

| Name | Type | Description | Required | Constraints | Example |
|------|------|-------------|----------|-------------|---------|
| form | object|array|null | 入力フォーム - Aura/WebForm由来のフォームオブジェクト。フレームワーク内部構造のためschemaでは存在と型のみを契約する。 | Optional | {"$comment":"Aura/WebForm\u7531\u6765\u306e\u4e0d\u900f\u660e\u30d5\u30a9\u30fc\u30e0\u8868\u73fe\u3002Resource\u5883\u754c\u3067\u306f\u30d5\u30a9\u30fc\u30e0\u306e\u5b58\u5728\u3068\u30b3\u30f3\u30c6\u30ad\u30b9\u30c8\u3060\u3051\u3092\u5951\u7d04\u3057\u3001\u5185\u90e8\u69cb\u9020\u306f\u30d5\u30ec\u30fc\u30e0\u30ef\u30fc\u30af\u5883\u754c\u306b\u59d4\u306d\u308b\u305f\u3081\u8ffd\u52a0\u30ad\u30fc\u5236\u7d04\u3092\u7f6e\u304b\u306a\u3044\u3002"} |  |
| orderNo | string|null | 注文番号 - 顧客向けの注文番号。フォーマットはカスタマイズ可能 Fake観察文字長 32〜32; 観察値 'order-001'。 | Required | {"minLength":0,"maxLength":64} | order-001 |

#### Links

| Relation | URL |
|----------|-----|
| doUpdateOrderShippingAddress | [<code>page://self/admin/order/shipping-address-update</code>](/admin/order/shipping-address-update.md) |
| doSelectShippingAddress | [<code>page://self/admin/order/shipping-address</code>](/admin/order/shipping-address.md) |
## POST
doSelectShippingAddress — pick an address-book row for the order.

**ALPS**: `doSelectShippingAddress`



### Request

| Name | Type | Description | Default | Required | Constraints | Example |
|------|------|-------------|---------|----------|-------------|---------|
| orderNo | string | 注文番号（入力） - 顧客向けの注文番号。フォーマットはカスタマイズ可能 Fake観察文字長 32〜32; 観察値 'order-001'。 |  | Required | {"minLength":0,"maxLength":64,"$comment":"Request schema is transport-level; business invalid values are allowed through to Resource/Semantic validation."} | order-001 |
| addressId | string | 配送先住所ID（入力） - dtb_customer_address.id の不透明な文字列ハンドル。BeMart の AddressEntity 層は数値ではなく文字列として保持する。Fake 実装は 32桁hex を生成し、SQL 実装は dtb_customer_address.id (int unsigned AUTO_INCREMENT) を文字列化して使用（同インターフェイス・異 ID 形状）。所有者は customerId、AUTHZ 検査は CustomerAddressUpdated / CustomerAddressDeleted で getById → customerId 一致確認の順で実施 Fake観察文字長 32〜32; 観察値 'address-001'。 |  | Required | {"minLength":0,"maxLength":128,"$comment":"BeMart/Fake\u5883\u754c\u3067\u89b3\u5bdf\u3055\u308c\u308b\u4e0d\u900f\u660e\u306a\u6587\u5b57\u5217ID\u3002DB\u63a1\u756a\u5024\u3068\u3057\u3066\u306e\u6570\u5024\u6f14\u7b97\u306b\u306f\u4f7f\u308f\u306a\u3044\u3002 Request schema is transport-level; business invalid values are allowed through to Resource/Semantic validation."} | address-001 |


### Response

[Object: POST /admin/order/shipping-address response](../schemas/post-admin-order-shipping-address.json)

| Name | Type | Description | Required | Constraints | Example |
|------|------|-------------|----------|-------------|---------|
| message | string|null | 注文メッセージ - /admin/order/shipping-address のレスポンスに含まれる処理結果メッセージ。注文時お問い合わせ欄ではなく、画面遷移や完了表示のための通知文。 | Optional | {"minLength":0,"maxLength":32} | 配送は平日希望です。 |

#### Links

| Relation | URL |
|----------|-----|
| goOrder | [<code>page://self/admin/order{?orderNo}</code>](/admin/order.md) |
| doUpdateOrderShippingAddress | [<code>page://self/admin/order/shipping-address-update</code>](/admin/order/shipping-address-update.md) |