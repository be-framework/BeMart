---
title: "規格一覧から規格分類 CSV へ進む"
---

[Story Docs](index.md)

# 規格一覧から規格分類 CSV へ進む

**Diagram**

[`flow-admin-exchange-csv`](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-exchange-csv&tagOnly=1&label=title)

<iframe src="https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-exchange-csv&amp;tagOnly=1&amp;label=title&amp;embed=1" title="ALPS Diagram: flow-admin-exchange-csv" loading="lazy" style="display:block;width:100%;height:120px;border:0;margin-bottom:16px"></iframe>

**Flow**

[/admin/class\-name/class\-name\-list](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/ClassName/ClassNameList.php#L57)<br>
[/admin/class\-category/class\-category\-export](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/ClassCategory/ClassCategoryExport.php#L43) `200`

**Story URI**

```text
page://self/admin/class-name/class-name-list#link=self:goExportClassCategory
```

<details open markdown="1"><summary>Semantic Log (46 lines)</summary>

```text
link_request get 'page://self/admin/class-name/class-name-list#link=self:goExportClassCategory'
├── uri: page://self/admin/class-name/class-name-list
├── method: GET
├── links[0]: self:goExportClassCategory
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
├── resource_request get 'page://self/admin/class-category/class-category-export'
│   ├── uri: page://self/admin/class-category/class-category-export
│   ├── method: GET
│   ├── replayable: true
│   ├── becoming ExportClassCategoryInput
│   │   ├── being_final ClassCategoryCsvExported input=[classNameId] inject=[adminSession, csv]
│   │   │   ├── inject.adminSession: MyVendor\BeMart\Be\Reason\Fake\Service\FakeAdminSession
│   │   │   ├── inject.csv: MyVendor\BeMart\Be\Reason\Fake\Service\FakeClassCsvCompatibility
│   │   │   └── close being_final_close
│   │   │       ├── document.size: 65
│   │   │       ├── document.content: 規格分類ID,規格名ID,規格分類名
cc-red,cn-color,赤

│   │   │       ├── document.fileName: class_category.csv
│   │   │       └── document.contentDisposition: attachment; filename="class_category.csv"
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
