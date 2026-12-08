---
title: "CSV からカテゴリをインポートする"
---

[Story Docs](index.md)

# CSV からカテゴリをインポートする

**Diagram**

[`flow-admin-exchange-csv`](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-exchange-csv&tagOnly=1&label=title)

<iframe src="https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-exchange-csv&amp;tagOnly=1&amp;label=title&amp;embed=1" title="ALPS Diagram: flow-admin-exchange-csv" loading="lazy" style="display:block;width:100%;height:120px;border:0;margin-bottom:16px"></iframe>

**Flow**

[/admin/category/category\-list](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/Category/CategoryList.php#L64)<br>
[/admin/category/csv](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/Category/Csv.php#L79)<br>
[/admin/category/category\-list](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/Category/CategoryList.php#L64) `200`

**Story URI**

```text
page://self/admin/category/category-list#link=self:doImportCategoryCsv?csv=categoryId%2CcategoryName%0D%0Acat-story%2CStory%0D%0A&csrfToken=fake-csrf-token-bemart-2026
```

<details open markdown="1"><summary>Semantic Log (76 lines)</summary>

```text
link_request get 'page://self/admin/category/category-list#link=self:doImportCategoryCsv'
├── uri: page://self/admin/category/category-list
├── method: GET
├── links[0]: self:doImportCategoryCsv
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
├── resource_request post 'page://self/admin/category/csv?csv=categoryId%2CcategoryName%0D%0Acat-story%2CStory%0D%0A&csrfToken=%5BFILTERED%5D'
│   ├── uri: page://self/admin/category/csv
│   ├── method: POST
│   ├── params.csv: categoryId,categoryName
cat-story,Story

│   ├── params.csrfToken: [FILTERED]
│   ├── replayable: true
│   ├── becoming ImportCategoryCsvInput
│   │   ├── csv: categoryId,categoryName
cat-story,Story

│   │   ├── being_final CategoryCsvImported input=[csv] inject=[adminSession, categories, categoryIds]
│   │   │   ├── inject.adminSession: MyVendor\BeMart\Be\Reason\Fake\Service\FakeAdminSession
│   │   │   ├── inject.categories: MyVendor\BeMart\Be\Reason\Query\CategoryStorageInterface<Null>
│   │   │   ├── inject.categoryIds: MyVendor\BeMart\Be\Reason\Query\CategoryIdQueryInterface<Null>
│   │   │   └── close being_final_close
│   │   │       ├── accepted: true
│   │   │       ├── lineCount: 2
│   │   │       ├── imported: 1
│   │   │       ├── deleted: 0
│   │   │       └── message: カテゴリCSVを取り込みました（登録/更新 1件・削除 0件）。
│   │   └── close becoming_close
│   │       └── exit: success
│   └── close resource_response
│       ├── code: 303
│       └── durationMs: [volatile]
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
└── close link_response
    ├── code: 200
    └── durationMs: [volatile]
```

</details>
