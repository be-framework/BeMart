---
title: "出荷 CSV をインポートする"
---

[Story Docs](index.md)

# 出荷 CSV をインポートする

**Notes**

- **role**: 管理者

**Diagram**

[`flow-admin-import-shipping`](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-import-shipping&tagOnly=1&label=title)

<iframe src="https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-import-shipping&amp;tagOnly=1&amp;label=title&amp;embed=1" title="ALPS Diagram: flow-admin-import-shipping" loading="lazy" style="display:block;width:100%;height:120px;border:0;margin-bottom:16px"></iframe>

**Flow**

[/admin/order/export\-shipping](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/Order/ExportShipping.php#L44)<br>
[/admin/order/import\-shipping](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/Order/ImportShipping.php#L81) `200`

**Story URI**

```text
page://self/admin/order/export-shipping#link=self:doImportShippingCsv?csv=orderNo%2CtrackingNumber%0D%0Apast0000000000000000000000000001%2CTRK0002%0D%0A&csrfToken=fake-csrf-token-bemart-2026
```

<details open markdown="1"><summary>Semantic Log (52 lines)</summary>

```text
link_request get 'page://self/admin/order/export-shipping#link=self:doImportShippingCsv'
├── uri: page://self/admin/order/export-shipping
├── method: GET
├── links[0]: self:doImportShippingCsv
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
├── resource_request post 'page://self/admin/order/import-shipping?csv=orderNo%2CtrackingNumber%0D%0Apast0000000000000000000000000001%2CTRK0002%0D%0A&csrfToken=%5BFILTERED%5D'
│   ├── uri: page://self/admin/order/import-shipping
│   ├── method: POST
│   ├── params.csv: orderNo,trackingNumber
past0000000000000000000000000001,TRK0002

│   ├── params.csrfToken: [FILTERED]
│   ├── replayable: true
│   ├── becoming AdminImportShippingCsvInput
│   │   ├── csv: orderNo,trackingNumber
past0000000000000000000000000001,TRK0002

│   │   ├── being_final AdminShippingCsvImported input=[csv] inject=[adminSession, orderQuery +1 items]
│   │   │   ├── inject.adminSession: MyVendor\BeMart\Be\Reason\Fake\Service\FakeAdminSession
│   │   │   ├── inject.orderQuery: MyVendor\BeMart\Be\Reason\Query\OrderQueryInterface<Null>
│   │   │   ├── inject.shippingAddresses: MyVendor\BeMart\Be\Reason\Query\ShippingAddressStorageInterface<Null>
│   │   │   └── close being_final_close
│   │   │       ├── accepted: true
│   │   │       ├── lineCount: 2
│   │   │       ├── imported: 1
│   │   │       ├── skipped: 0
│   │   │       └── message: 配送CSVを取り込みました（更新 1件・対象外 0件）。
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
