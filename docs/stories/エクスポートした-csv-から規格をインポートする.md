---
title: "エクスポートした CSV から規格をインポートする"
---

[Story Docs](index.md)

# エクスポートした CSV から規格をインポートする

**Diagram**

[`flow-admin-exchange-csv`](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-exchange-csv&tagOnly=1&label=title)

<iframe src="https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-exchange-csv&amp;tagOnly=1&amp;label=title&amp;embed=1" title="ALPS Diagram: flow-admin-exchange-csv" loading="lazy" style="display:block;width:100%;height:120px;border:0;margin-bottom:16px"></iframe>

**Flow**

[/admin/class\-name/class\-name\-export](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/ClassName/ClassNameExport.php#L39)<br>
[/admin/product/csv\-class\-name](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/Product/CsvClassName.php#L73)<br>
[/admin/class\-name/class\-name\-list](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/ClassName/ClassNameList.php#L57) `200`

**Story URI**

```text
page://self/admin/class-name/class-name-export#link=self:doImportClassNameCsv?csv=%E8%A6%8F%E6%A0%BC%E5%90%8DID%2C%E8%A6%8F%E6%A0%BC%E5%90%8D%0D%0Acn-color%2CColor%0D%0A&csrfToken=fake-csrf-token-bemart-2026
```

<details open markdown="1"><summary>Semantic Log (68 lines)</summary>

```text
link_request get 'page://self/admin/class-name/class-name-export#link=self:doImportClassNameCsv'
├── uri: page://self/admin/class-name/class-name-export
├── method: GET
├── links[0]: self:doImportClassNameCsv
├── resource_request get 'page://self/admin/class-name/class-name-export'
│   ├── uri: page://self/admin/class-name/class-name-export
│   ├── method: GET
│   ├── replayable: true
│   ├── becoming ExportClassNameInput
│   │   ├── being_final ClassNameCsvExported inject=[adminSession, csv]
│   │   │   ├── inject.adminSession: MyVendor\BeMart\Be\Reason\Fake\Service\FakeAdminSession
│   │   │   ├── inject.csv: MyVendor\BeMart\Be\Reason\Fake\Service\FakeClassCsvCompatibility
│   │   │   └── close being_final_close
│   │   │       ├── document.size: 43
│   │   │       ├── document.content: 規格名ID,規格名
cn-color,カラー

│   │   │       ├── document.fileName: class_name.csv
│   │   │       └── document.contentDisposition: attachment; filename="class_name.csv"
│   │   └── close becoming_close
│   │       └── exit: success
│   └── close resource_response
│       ├── code: 200
│       └── durationMs: [volatile]
├── resource_request post 'page://self/admin/product/csv-class-name?csv=%E8%A6%8F%E6%A0%BC%E5%90%8DID%2C%E8%A6%8F%E6%A0%BC%E5%90%8D%0D%0Acn-color%2CColor%0D%0A&csrfToken=%5BFILTERED%5D'
│   ├── uri: page://self/admin/product/csv-class-name
│   ├── method: POST
│   ├── params.csv: 規格名ID,規格名
cn-color,Color

│   ├── params.csrfToken: [FILTERED]
│   ├── replayable: true
│   ├── becoming ImportClassNameCsvInput
│   │   ├── csv: 規格名ID,規格名
cn-color,Color

│   │   ├── being_final ClassNameCsvImported input=[csv] inject=[adminSession, csvService]
│   │   │   ├── inject.adminSession: MyVendor\BeMart\Be\Reason\Fake\Service\FakeAdminSession
│   │   │   ├── inject.csvService: MyVendor\BeMart\Be\Reason\Fake\Service\FakeClassCsvCompatibility
│   │   │   └── close being_final_close
│   │   │       └── accepted: 1
│   │   └── close becoming_close
│   │       └── exit: success
│   └── close resource_response
│       ├── code: 303
│       └── durationMs: [volatile]
├── resource_request get 'page://self/admin/class-name/class-name-list'
│   ├── uri: page://self/admin/class-name/class-name-list
│   ├── method: GET
│   ├── replayable: true
│   ├── becoming GetAdminClassNameListInput
│   │   ├── being_final AdminClassNameListFetched inject=[adminSession, classNames]
│   │   │   ├── inject.adminSession: MyVendor\BeMart\Be\Reason\Fake\Service\FakeAdminSession
│   │   │   ├── inject.classNames: MyVendor\BeMart\Be\Reason\Query\ClassNameStorageInterface<Null>
│   │   │   └── close being_final_close
│   │   │       ├── count: 2
│   │   │       ├── classNames[0].classNameId: cn-color
│   │   │       ├── classNames[0].name: Color
│   │   │       ├── classNames[1].classNameId: cn-size
│   │   │       └── classNames[1].name: Size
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
