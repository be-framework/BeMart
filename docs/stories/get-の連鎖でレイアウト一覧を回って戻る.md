---
title: "GET の連鎖でレイアウト一覧を回って戻る"
---

[Story Docs](index.md)

# GET の連鎖でレイアウト一覧を回って戻る

**Diagram**

[`flow-admin-publish-page`](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-page&tagOnly=1&label=title), [`flow-admin-edit-site-parts`](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-edit-site-parts&tagOnly=1&label=title)

<iframe src="https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-publish-page,flow-admin-edit-site-parts&amp;tagOnly=1&amp;label=title&amp;embed=1" title="ALPS Diagram: flow-admin-publish-page, flow-admin-edit-site-parts" loading="lazy" style="display:block;width:100%;height:120px;border:0;margin-bottom:16px"></iframe>

**Flow**

[/admin/layout/layout\-list](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/Layout/LayoutList.php#L37)<br>
[/admin/layout/layout](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/Layout/Layout.php#L63)<br>
[/admin/layout/layout\-list](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/Layout/LayoutList.php#L37)<br>
[/admin/layout/layout](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/Layout/Layout.php#L63) `200`

**Story URI**

```text
page://self/admin/layout/layout-list#link=self:goLayout?layoutId=lo-pc-default,self:goLayoutList,self:goLayout?layoutId=lo-pc-default
```

<details open markdown="1"><summary>Semantic Log (89 lines)</summary>

```text
link_request get 'page://self/admin/layout/layout-list#link=self:goLayout,self:goLayoutList,self:goLayout'
├── uri: page://self/admin/layout/layout-list
├── method: GET
├── links[0]: self:goLayout
├── links[1]: self:goLayoutList
├── links[2]: self:goLayout
├── resource_request get 'page://self/admin/layout/layout-list'
│   ├── uri: page://self/admin/layout/layout-list
│   ├── method: GET
│   ├── replayable: true
│   ├── becoming GetAdminLayoutListInput
│   │   ├── being_final AdminLayoutListFetched inject=[adminSession, layouts]
│   │   │   ├── inject.adminSession: MyVendor\BeMart\Be\Reason\Fake\Service\FakeAdminSession
│   │   │   ├── inject.layouts: MyVendor\BeMart\Be\Reason\Query\LayoutStorageInterface<Null>
│   │   │   └── close being_final_close
│   │   │       ├── count: 2
│   │   │       ├── layouts[0].layoutId: lo-pc-default
│   │   │       ├── layouts[0].layoutName: PC標準
│   │   │       ├── layouts[0].deviceType: 10
│   │   │       ├── layouts[1].layoutId: lo-sp-default
│   │   │       ├── layouts[1].layoutName: スマホ標準
│   │   │       └── layouts[1].deviceType: 2
│   │   └── close becoming_close
│   │       └── exit: success
│   └── close resource_response
│       ├── code: 200
│       └── durationMs: [volatile]
├── resource_request get 'page://self/admin/layout/layout?layoutId=lo-pc-default'
│   ├── uri: page://self/admin/layout/layout
│   ├── method: GET
│   ├── params.layoutId: lo-pc-default
│   ├── replayable: true
│   ├── becoming GetAdminLayoutInput
│   │   ├── layoutId: lo-pc-default
│   │   ├── being_final AdminLayoutFetched input=[layoutId] inject=[adminSession, layouts]
│   │   │   ├── inject.adminSession: MyVendor\BeMart\Be\Reason\Fake\Service\FakeAdminSession
│   │   │   ├── inject.layouts: MyVendor\BeMart\Be\Reason\Query\LayoutStorageInterface<Null>
│   │   │   └── close being_final_close
│   │   │       ├── layoutId: lo-pc-default
│   │   │       ├── layoutName: PC標準
│   │   │       └── deviceType: 10
│   │   └── close becoming_close
│   │       └── exit: success
│   └── close resource_response
│       ├── code: 200
│       └── durationMs: [volatile]
├── resource_request get 'page://self/admin/layout/layout-list'
│   ├── uri: page://self/admin/layout/layout-list
│   ├── method: GET
│   ├── replayable: true
│   ├── becoming GetAdminLayoutListInput
│   │   ├── being_final AdminLayoutListFetched inject=[adminSession, layouts]
│   │   │   ├── inject.adminSession: MyVendor\BeMart\Be\Reason\Fake\Service\FakeAdminSession
│   │   │   ├── inject.layouts: MyVendor\BeMart\Be\Reason\Query\LayoutStorageInterface<Null>
│   │   │   └── close being_final_close
│   │   │       ├── count: 2
│   │   │       ├── layouts[0].layoutId: lo-pc-default
│   │   │       ├── layouts[0].layoutName: PC標準
│   │   │       ├── layouts[0].deviceType: 10
│   │   │       ├── layouts[1].layoutId: lo-sp-default
│   │   │       ├── layouts[1].layoutName: スマホ標準
│   │   │       └── layouts[1].deviceType: 2
│   │   └── close becoming_close
│   │       └── exit: success
│   └── close resource_response
│       ├── code: 200
│       └── durationMs: [volatile]
├── resource_request get 'page://self/admin/layout/layout?layoutId=lo-pc-default'
│   ├── uri: page://self/admin/layout/layout
│   ├── method: GET
│   ├── params.layoutId: lo-pc-default
│   ├── replayable: true
│   ├── becoming GetAdminLayoutInput
│   │   ├── layoutId: lo-pc-default
│   │   ├── being_final AdminLayoutFetched input=[layoutId] inject=[adminSession, layouts]
│   │   │   ├── inject.adminSession: MyVendor\BeMart\Be\Reason\Fake\Service\FakeAdminSession
│   │   │   ├── inject.layouts: MyVendor\BeMart\Be\Reason\Query\LayoutStorageInterface<Null>
│   │   │   └── close being_final_close
│   │   │       ├── layoutId: lo-pc-default
│   │   │       ├── layoutName: PC標準
│   │   │       └── deviceType: 10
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
