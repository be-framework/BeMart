---
title: "JS を更新する"
---

[Story Docs](index.md)

# JS を更新する

**Notes**

- **role**: 管理者

**Flow**

[/admin/content/js](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/Content/Js.php#L53)<br>
[/admin/content/js](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/Content/Js.php#L53) `200`

**Story URI**

```text
page://self/admin/content/js#link=self:doUpdateContentJs?js=console.log%281%29%3B
```

<details open markdown="1"><summary>Semantic Log (38 lines)</summary>

```text
link_request get 'page://self/admin/content/js#link=self:doUpdateContentJs'
├── uri: page://self/admin/content/js
├── method: GET
├── links[0]: self:doUpdateContentJs
├── resource_request get 'page://self/admin/content/js'
│   ├── uri: page://self/admin/content/js
│   ├── method: GET
│   ├── replayable: true
│   └── close resource_response
│       ├── code: 200
│       └── durationMs: [volatile]
├── resource_request post 'page://self/admin/content/js?js=console.log%281%29%3B'
│   ├── uri: page://self/admin/content/js
│   ├── method: POST
│   ├── params.js: console.log(1);
│   ├── replayable: true
│   ├── becoming UpdateContentJsInput
│   │   ├── js: console.log(1);
│   │   ├── being_final ContentJsUpdated input=[js] inject=[adminSession, assetWriter]
│   │   │   ├── inject.adminSession: MyVendor\BeMart\Be\Reason\Fake\Service\FakeAdminSession
│   │   │   ├── inject.assetWriter: MyVendor\BeMart\Be\Reason\Fake\Service\FakeCustomizeAssetWriter
│   │   │   └── close being_final_close
│   │   │       └── length: 15
│   │   └── close becoming_close
│   │       └── exit: success
│   └── close resource_response
│       ├── code: 303
│       └── durationMs: [volatile]
├── resource_request get 'page://self/admin/content/js'
│   ├── uri: page://self/admin/content/js
│   ├── method: GET
│   ├── replayable: true
│   └── close resource_response
│       ├── code: 200
│       └── durationMs: [volatile]
└── close link_response
    ├── code: 200
    └── durationMs: [volatile]
```

</details>
