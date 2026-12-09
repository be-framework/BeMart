---
title: "JS を更新する"
---

[Story Docs](index.md)

# JS を更新する

**Diagram**

[`flow-admin-edit-site-parts`](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-edit-site-parts&tagOnly=1&label=title)

<iframe src="https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-edit-site-parts&amp;tagOnly=1&amp;label=title&amp;embed=1" title="ALPS Diagram: flow-admin-edit-site-parts" loading="lazy" style="display:block;width:100%;height:120px;border:0;margin-bottom:16px"></iframe>

**Flow**

[/admin/content/js](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/Content/Js.php#L53)<br>
[/admin/content/js](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/Content/Js.php#L53) `200`

**Story URI**

```text
page://self/admin/content/js#link=self:doUpdateContentJs?js=console.log%281%29%3B&csrfToken=fake-csrf-token-bemart-2026
```

<details open markdown="1"><summary>Semantic Log (39 lines)</summary>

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
├── resource_request put 'page://self/admin/content/js?js=console.log%281%29%3B&csrfToken=%5BFILTERED%5D'
│   ├── uri: page://self/admin/content/js
│   ├── method: PUT
│   ├── params.js: console.log(1);
│   ├── params.csrfToken: [FILTERED]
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
