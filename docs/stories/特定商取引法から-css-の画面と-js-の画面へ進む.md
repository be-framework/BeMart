---
title: "特定商取引法から CSS の画面と JS の画面へ進む"
---

[Story Docs](index.md)

# 特定商取引法から CSS の画面と JS の画面へ進む

**Diagram**

[`flow-admin-edit-site-parts`](https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-edit-site-parts&tagOnly=1&label=title)

<iframe src="https://be-framework.github.io/BeMart/alps.json.html?tag=flow-admin-edit-site-parts&amp;tagOnly=1&amp;label=title&amp;embed=1" title="ALPS Diagram: flow-admin-edit-site-parts" loading="lazy" style="display:block;width:100%;height:120px;border:0;margin-bottom:16px"></iframe>

**Flow**

[/admin/trade\-law](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/TradeLaw.php#L61)<br>
[/admin/content/css](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/Content/Css.php#L53)<br>
[/admin/content/js](https://github.com/be-framework/BeMart/blob/1.x/src/Resource/Page/Admin/Content/Js.php#L53) `200`

**Story URI**

```text
page://self/admin/trade-law#link=self:goContentCss,self:goContentJs
```

<details open markdown="1"><summary>Semantic Log (39 lines)</summary>

```text
link_request get 'page://self/admin/trade-law#link=self:goContentCss,self:goContentJs'
├── uri: page://self/admin/trade-law
├── method: GET
├── links[0]: self:goContentCss
├── links[1]: self:goContentJs
├── resource_request get 'page://self/admin/trade-law'
│   ├── uri: page://self/admin/trade-law
│   ├── method: GET
│   ├── replayable: true
│   ├── becoming GetTradeLawInput
│   │   ├── being_final TradeLawFetched inject=[adminSession, tradeLawStorage]
│   │   │   ├── inject.adminSession: MyVendor\BeMart\Be\Reason\Fake\Service\FakeAdminSession
│   │   │   ├── inject.tradeLawStorage: MyVendor\BeMart\Be\Reason\Query\TradeLawStorageInterface<Null>
│   │   │   └── close being_final_close
│   │   │       └── tradeLawBody: 販売業者: 株式会社BeMart
所在地: 東京都千代田区神田1-1-1
連絡先: 03-1234-5678
│   │   └── close becoming_close
│   │       └── exit: success
│   └── close resource_response
│       ├── code: 200
│       └── durationMs: [volatile]
├── resource_request get 'page://self/admin/content/css'
│   ├── uri: page://self/admin/content/css
│   ├── method: GET
│   ├── replayable: true
│   └── close resource_response
│       ├── code: 200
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
