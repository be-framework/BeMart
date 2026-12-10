---
title: "受注 CSV から出荷 CSV へ進み、受注一覧に戻る"
---

[Story Docs](index.md)

# 受注 CSV から出荷 CSV へ進み、受注一覧に戻る

**Notes**

- **role**: 管理者

**Diagram**

[`flow-admin-import-shipping`](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-import-shipping&tagOnly=1&label=title)

<iframe src="https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-import-shipping&amp;tagOnly=1&amp;label=title&amp;embed=1" title="ALPS Diagram: flow-admin-import-shipping" loading="lazy" style="display:block;width:100%;height:120px;border:0;margin-bottom:16px"></iframe>

**Flow**

[/admin/order/export\-order](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/Order/ExportOrder.php#L44)<br>
[/admin/order/export\-shipping](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/Order/ExportShipping.php#L44)<br>
[/admin/order\-list](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/OrderList.php#L66) `200`

**Story URI**

```text
page://self/admin/order/export-order#link=self:goExportShipping,self:goOrderList
```

<details open markdown="1"><summary>Semantic Log (70 lines)</summary>

```text
link_request get 'page://self/admin/order/export-order#link=self:goExportShipping,self:goOrderList'
├── uri: page://self/admin/order/export-order
├── method: GET
├── links[0]: self:goExportShipping
├── links[1]: self:goOrderList
├── resource_request get 'page://self/admin/order/export-order'
│   ├── uri: page://self/admin/order/export-order
│   ├── method: GET
│   ├── replayable: true
│   ├── becoming AdminExportOrderInput
│   │   ├── being_final AdminOrderCsvExported inject=[adminSession, orderQuery +1 items]
│   │   │   ├── inject.adminSession: MyVendor\BeMart\Be\Reason\Fake\Service\FakeAdminSession
│   │   │   ├── inject.orderQuery: MyVendor\BeMart\Be\Reason\Query\OrderQueryInterface<Null>
│   │   │   ├── inject.csvColumnConfig: MyVendor\BeMart\Be\Reason\Query\CsvColumnConfigStorageInterface<Null>
│   │   │   └── close being_final_close
│   │   │       ├── csv: orderNo,customerId,orderStatus,orderDate,total,paymentTotal,subtotal,deliveryFeeTotal,charge,discount,tax
past0000000000000000000000000001,customer-001,1,"2026-04-01 10:00:00",12700,12700,11000,600,0,0,1100

│   │   │       └── rowCount: 1
│   │   └── close becoming_close
│   │       └── exit: success
│   └── close resource_response
│       ├── code: 200
│       └── durationMs: [volatile]
├── resource_request get 'page://self/admin/order/export-shipping'
│   ├── uri: page://self/admin/order/export-shipping
│   ├── method: GET
│   ├── replayable: true
│   ├── becoming AdminExportShippingInput
│   │   ├── being_final AdminShippingCsvExported inject=[adminSession, shippingAddresses +1 items]
│   │   │   ├── inject.adminSession: MyVendor\BeMart\Be\Reason\Fake\Service\FakeAdminSession
│   │   │   ├── inject.shippingAddresses: MyVendor\BeMart\Be\Reason\Query\ShippingAddressStorageInterface<Null>
│   │   │   ├── inject.csvColumnConfig: MyVendor\BeMart\Be\Reason\Query\CsvColumnConfigStorageInterface<Null>
│   │   │   └── close being_final_close
│   │   │       ├── csv: orderNo,name01,name02,postalCode,pref,addr01,addr02,phoneNumber,trackingNumber

│   │   │       └── rowCount: 0
│   │   └── close becoming_close
│   │       └── exit: success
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
