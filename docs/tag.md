---
layout: default
title: "タグ分類体系"
---

# タグ分類体系

BeMart の ALPS プロファイルのタグ命名規則。タグ 1 つずつの定義は、`alps.json` の隣の [`tags.html`](tags.html)（asd の ALPS Tag Vocabulary の形式）にある。`alps.json` が使うタグはすべて `tags.html` に定義し、`composer cs:story` が食い違いを検査する。

| プレフィックス | カテゴリ | 例 |
|---------------|---------|-----|
| `actor-` | アクター | actor-admin, actor-customer |
| `flow-` | ユーザーストーリー | flow-customer-purchase, flow-admin-publish-product |
| `feature-` | 機能領域（図の絞り込み、機能の分類） | feature-purchase, feature-admin-catalog |
| `src-` | 情報源 | src-entity, src-router |
| `page` / `page-` | HTML画面状態 | page-admin, page-list, page-edit |
| `route-` | 外部/EC-CUBEルート対応 | route-ec-cube |
| （なし） | ドメイン | catalog, order, checkout |

## ユーザーストーリー（`flow-*`）

`flow-*` は、誰かが目的を果たそうとして辿る遷移のまとまり（ユーザーストーリー）だけに使う。途中で失敗して終わる所も含み、目的への道筋にない遷移は、状態を変えるものでも入れない。ストーリーの定義（誰が・何のために・始まりと終わりの状態）は [`tags.html`](tags.html) にあり、`data-start`・`data-goal` に始まりと終わりの状態の id を、`data-start-uri` に始まりのページの path を書く。この 3 つの属性は、asd の ALPS Tag Vocabulary に BeMart が足したもの。

## 機能領域（`feature-*`）

`feature-*` は、図を絞り込むための機能領域で、1 つの機能領域に 1 つのタグを付ける。状態を変える遷移は、どれかの機能領域に入る。網羅の対象ではない。ユーザーストーリー（`flow-*`）は、通る機能領域を `tags.html` の `data-spans` に書く。

ドメイン領域は、原則として prefix なしのドメインタグ（例: `catalog`, `order`, `checkout`）と `actor-*` で表す。

## 画面状態（`page`, `page-*`）

`src-template` は「Twigテンプレート由来」という出自を示すタグです。
一方、`page` / `page-*` は **ブラウザで到達する画面状態** としての役割を明示します。
エンティティ（例: `Order`, `Customer`）と、ルート・テンプレートに対応する画面（例: `AdminOrderEditPage`）を混同しないために使います。
