---
title: "CSS を更新する"
---

[Story Docs](index.md)

# CSS を更新する

**Diagram**

[`flow-admin-edit-site-parts`](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-edit-site-parts&tagOnly=1&label=title)

<iframe src="https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-edit-site-parts&amp;tagOnly=1&amp;label=title&amp;embed=1" title="ALPS Diagram: flow-admin-edit-site-parts" loading="lazy" style="display:block;width:100%;height:120px;border:0;margin-bottom:16px"></iframe>

**Flow**

[/admin/content/css](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/Content/Css.php#L53)<br>
[/admin/content/css](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/Content/Css.php#L53) `200`

**Story URI**

```text
page://self/admin/content/css#link=self:doUpdateContentCss?css=body%20%7B%20color%3A%20red%3B%20%7D&csrfToken=fake-csrf-token-bemart-2026
```

<details open markdown="1"><summary>Semantic Log (39 lines)</summary>

```text
link_request get 'page://self/admin/content/css#link=self:doUpdateContentCss'
├── uri: page://self/admin/content/css
├── method: GET
├── links[0]: self:doUpdateContentCss
├── resource_request get 'page://self/admin/content/css'
│   ├── uri: page://self/admin/content/css
│   ├── method: GET
│   ├── replayable: true
│   └── close resource_response
│       ├── code: 200
│       └── durationMs: [volatile]
├── resource_request put 'page://self/admin/content/css?css=body+%7B+color%3A+red%3B+%7D&csrfToken=%5BFILTERED%5D'
│   ├── uri: page://self/admin/content/css
│   ├── method: PUT
│   ├── params.css: body { color: red; }
│   ├── params.csrfToken: [FILTERED]
│   ├── replayable: true
│   ├── becoming UpdateContentCssInput
│   │   ├── css: body { color: red; }
│   │   ├── being_final ContentCssUpdated input=[css] inject=[adminSession, assetWriter]
│   │   │   ├── inject.adminSession: MyVendor\BeMart\Be\Reason\Fake\Service\FakeAdminSession
│   │   │   ├── inject.assetWriter: MyVendor\BeMart\Be\Reason\Fake\Service\FakeCustomizeAssetWriter
│   │   │   └── close being_final_close
│   │   │       └── length: 20
│   │   └── close becoming_close
│   │       └── exit: success
│   └── close resource_response
│       ├── code: 303
│       └── durationMs: [volatile]
├── resource_request get 'page://self/admin/content/css'
│   ├── uri: page://self/admin/content/css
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
