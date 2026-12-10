---
title: "帳票 PDF から受注一覧に戻る"
---

[Story Docs](index.md)

# 帳票 PDF から受注一覧に戻る

**Notes**

- **role**: 管理者

**Flow**

[/admin/order/order\-pdf](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/Order/OrderPdf.php#L50)<br>
[/admin/order\-list](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/OrderList.php#L66) `200`

**Story URI**

```text
page://self/admin/order/order-pdf#link=self:goOrderList
```

<details open markdown="1"><summary>Semantic Log (39 lines)</summary>

```text
link_request get 'page://self/admin/order/order-pdf#link=self:goOrderList'
├── uri: page://self/admin/order/order-pdf
├── method: GET
├── links[0]: self:goOrderList
├── resource_request get 'page://self/admin/order/order-pdf'
│   ├── uri: page://self/admin/order/order-pdf
│   ├── method: GET
│   ├── replayable: true
│   └── close resource_response
│       ├── code: 200
│       └── durationMs: [volatile]
├── resource_request get 'page://self/admin/order-list'
│   ├── uri: page://self/admin/order-list
│   ├── method: GET
│   ├── replayable: true
│   ├── becoming GetAdminOrderListInput
│   │   ├── limit: 50
│   │   ├── offset: 0
│   │   ├── being_final AdminOrderListFetched input=[limit, offset] inject=[adminSession, orderQuery]
│   │   │   ├── inject.adminSession: MyVendor\BeMart\Be\Reason\Fake\Service\FakeAdminSession
│   │   │   ├── inject.orderQuery: MyVendor\BeMart\Be\Reason\Query\OrderQueryInterface<Null>
│   │   │   └── close being_final_close
│   │   │       ├── orders[0].orderNo: past0000000000000000000000000001
│   │   │       ├── orders[0].customerId: customer-001
│   │   │       ├── orders[0].total: 12700
│   │   │       ├── orders[0].paymentTotal: 12700
│   │   │       ├── orders[0].orderDate: 2026-04-01 10:00:00
│   │   │       ├── orders[0].orderStatus: 1
│   │   │       ├── count: 1
│   │   │       ├── limit: 50
│   │   │       └── offset: 0
│   │   └── close becoming_close
│   │       └── exit: success
│   └── close resource_response
│       ├── code: 200
│       └── durationMs: [volatile]
└── close link_response
    ├── code: 200
    └── durationMs: [volatile]
```

</details>
