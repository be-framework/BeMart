<a href="../index.md" style="color: black; text-decoration: none;">BeMart Page Resource API Doc</a>

# /admin/customer-delivery-delete
EC-CUBE doDeleteCustomerDeliveryAddress — admin drops one address row of a
customer ({@see CustomerDeliveryEdit} creates and updates them).






## POST
Remove one customer delivery address. The Be Final guards the
AdminSession (403 first) then verifies the address is owned by the
route-param customer before deleting.

**ALPS**: `doDeleteCustomerDeliveryAddress`



### Request

| Name | Type | Description | Default | Required | Constraints | Example |
|------|------|-------------|---------|----------|-------------|---------|
| customerId | string | 会員ID - 対象会員の不透明ID（route param）。 |  | Required | {"minLength":1,"maxLength":128,"pattern":"^[A-Za-z0-9._:@/-]+$","$comment":"Request schema is transport-level; business invalid values are allowed through to Resource/Semantic validation."} | 0123456789abcdef0123456789abcdef |
| addressId | string | 配送先ID - 削除対象の配送先ID。 |  | Required | {"minLength":1,"maxLength":128,"pattern":"^[A-Za-z0-9._:@/-]+$","$comment":"Request schema is transport-level; business invalid values are allowed through to Resource/Semantic validation."} | address-001 |


### Response

[Object: POST /admin/customer-delivery-delete response](../schemas/post-admin-customer-delivery-delete.json)

| Name | Type | Description | Required | Constraints | Example |
|------|------|-------------|----------|-------------|---------|
| addressId | string|null | 配送先ID - dtb_customer_address.id の不透明な文字列ハンドル。サーバ採番。 | Required | {"minLength":0,"maxLength":128,"pattern":"^[A-Za-z0-9._:@/-]*$"} | address-001 |
| customerId | string|null | 会員ID - dtb_customer.id の不透明な文字列ハンドル。管理画面では route param 由来。 | Required | {"minLength":0,"maxLength":128,"pattern":"^[A-Za-z0-9._:@/-]*$"} | 0123456789abcdef0123456789abcdef |

#### Links

| Relation | URL |
|----------|-----|
| goCustomer | [<code>page://self/admin/customer</code>](/admin/customer.md) |
| goCustomerList | [<code>page://self/admin/customer-list</code>](/admin/customer-list.md) |