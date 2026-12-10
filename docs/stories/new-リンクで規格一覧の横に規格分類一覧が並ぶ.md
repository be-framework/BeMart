---
title: "new リンクで規格一覧の横に規格分類一覧が並ぶ"
---

[Story Docs](index.md)

# new リンクで規格一覧の横に規格分類一覧が並ぶ

**Notes**

- **role**: 管理者

**Diagram**

[`flow-admin-define-variations`](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-define-variations&tagOnly=1&label=title)

<iframe src="https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-define-variations&amp;tagOnly=1&amp;label=title&amp;embed=1" title="ALPS Diagram: flow-admin-define-variations" loading="lazy" style="display:block;width:100%;height:120px;border:0;margin-bottom:16px"></iframe>

**Flow**

[/admin/class\-name/class\-name\-list](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/ClassName/ClassNameList.php#L57)<br>
[/admin/class\-category/class\-category\-list](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/ClassCategory/ClassCategoryList.php#L62)<br>
[/admin/class\-name/class\-name\-list](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/ClassName/ClassNameList.php#L57) `200`

**Story URI**

```text
page://self/admin/class-name/class-name-list#link=new:goClassCategoryList?classNameId=cn-color
```

<details open markdown="1"><summary>Semantic Log (50 lines)</summary>

```text
link_request get 'page://self/admin/class-name/class-name-list#link=new:goClassCategoryList'
├── uri: page://self/admin/class-name/class-name-list
├── method: GET
├── links[0]: new:goClassCategoryList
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
├── resource_request get 'page://self/admin/class-category/class-category-list?classNameId=cn-color'
│   ├── uri: page://self/admin/class-category/class-category-list
│   ├── method: GET
│   ├── params.classNameId: cn-color
│   ├── replayable: true
│   ├── becoming GetAdminClassCategoryListInput
│   │   ├── classNameId: cn-color
│   │   ├── being_final AdminClassCategoryListFetched input=[classNameId] inject=[adminSession, classCategories]
│   │   │   ├── inject.adminSession: MyVendor\BeMart\Be\Reason\Fake\Service\FakeAdminSession
│   │   │   ├── inject.classCategories: MyVendor\BeMart\Be\Reason\Query\ClassCategoryStorageInterface<Null>
│   │   │   └── close being_final_close
│   │   │       ├── classNameId: cn-color
│   │   │       ├── count: 2
│   │   │       ├── classCategories[0].classCategoryId: cc-red
│   │   │       ├── classCategories[0].classNameId: cn-color
│   │   │       ├── classCategories[0].name: Red
│   │   │       ├── classCategories[1].classCategoryId: cc-blue
│   │   │       ├── classCategories[1].classNameId: cn-color
│   │   │       └── classCategories[1].name: Blue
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
