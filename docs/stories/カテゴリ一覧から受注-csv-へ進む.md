---
title: "カテゴリ一覧から受注 CSV へ進む"
---

[Story Docs](index.md)

# カテゴリ一覧から受注 CSV へ進む

**Diagram**

[`flow-admin-exchange-csv`](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-exchange-csv&tagOnly=1&label=title)

<iframe src="https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-exchange-csv&amp;tagOnly=1&amp;label=title&amp;embed=1" title="ALPS Diagram: flow-admin-exchange-csv" loading="lazy" style="display:block;width:100%;height:120px;border:0;margin-bottom:16px"></iframe>

**Flow**

[/admin/category/category\-list](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/Category/CategoryList.php#L64)<br>
[/admin/order/export\-order](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/Order/ExportOrder.php#L44) `200`

**Story URI**

```text
page://self/admin/category/category-list#link=self:goExportOrder
```

<details open markdown="1"><summary>Semantic Log (47 lines)</summary>

```text
link_request get 'page://self/admin/category/category-list#link=self:goExportOrder'
├── uri: page://self/admin/category/category-list
├── method: GET
├── links[0]: self:goExportOrder
├── resource_request get 'page://self/admin/category/category-list'
│   ├── uri: page://self/admin/category/category-list
│   ├── method: GET
│   ├── replayable: true
│   ├── becoming GetAdminCategoryListInput
│   │   ├── being_final AdminCategoryListFetched inject=[adminSession, categories]
│   │   │   ├── inject.adminSession: MyVendor\BeMart\Be\Reason\Fake\Service\FakeAdminSession
│   │   │   ├── inject.categories: MyVendor\BeMart\Be\Reason\Query\CategoryStorageInterface<Null>
│   │   │   └── close being_final_close
│   │   │       ├── count: 2
│   │   │       ├── categories[0].categoryId: cat-food
│   │   │       ├── categories[0].categoryName: Food
│   │   │       ├── categories[0].sortNo: 10
│   │   │       ├── categories[1].categoryId: cat-drinks
│   │   │       ├── categories[1].categoryName: Drinks
│   │   │       └── categories[1].sortNo: 20
│   │   └── close becoming_close
│   │       └── exit: success
│   └── close resource_response
│       ├── code: 200
│       └── durationMs: [volatile]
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
└── close link_response
    ├── code: 200
    └── durationMs: [volatile]
```

</details>
