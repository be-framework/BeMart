---
layout: default
title: "蜂の腰 — いちど意味（ALPS）に絞る"
---

# 蜂の腰 — いちど意味（ALPS）に絞る

BeMart は、EC-CUBE の業務ルールを新しいコードへ直接書き写していません。いちど ALPS プロファイル `alps.json`（[読みやすい形](../alps.json.html)）に集め、そこから各層へ広げています。広い入口が細い 1 点を通り、また広がる形を「蜂の腰」と呼びます。英語では narrow waist、または hourglass（砂時計）です。

```text
 Entity ─────┐                 ┌───── Be ドメイン
 Controller ─┤                 ├───── BEAR リソース
 Twig ───────┼───  ALPS  ──────┼───── SQL・JSON Schema
 試験項目 ───┘    （蜂の腰）   ├───── HTML
                               └───── テスト・ドキュメント
```

## 腰で決めるのは意味だけ

腰に置くのは、ものの名前とその意味、画面、画面から画面への操作です。この作業を**意味設計**と呼びます。URL、テーブル、クラス、見た目は、腰から出たあとに各層で決めます。

どの層も、同じ id を使います。`doAddCartItem` は、ALPS でも、リソースでも、HTML のフォームでも `doAddCartItem` です。名前がそろっているので、層と層を機械で突き合わせられます。

HTML テンプレートのマークアップと DB スキーマは、EC-CUBE から直接移しました。業務ルールではないので、腰は通していません。HTML のリンクとフォームは、ALPS の id で腰とつないでいます。

## なぜ絞るか

- **移す前に、何を移すかが分かる。** 散らばっていた業務ルールが 1 つのファイルに並び、抜けと重なりが見えます。
- **元のシステムの事情を、腰で止められる。** ドメイン層（`be/src/`）は、元のコードではなく ALPS だけから書きました。リソース層と HTML は別です。HTML は EC-CUBE から直接移し、リソース層はその HTML に合わせています。
- **AI に渡せる大きさになる。** エージェントは元のコード全体ではなく、担当する操作の意味を読んで実装します。

## 守ること

1. **元の側から腰に入れる。** 新しい実装の Entity から ALPS を逆に書くと、実装の都合が意味に混ざります。`CartItem` と `Favorite` で実際に起きました（[ALPS 監査](../phases/alps-audit-phase3.md)）。
2. **腰を飛び越えない。** ALPS に無い操作が要ると分かったら、実装だけに足さず、腰に戻して足します。管理者のログインとログアウトは、こうして見つかりました（[G-18](../skills/G-18-alps-absent-transition-protocol.md)）。
3. **両側で数える。** 目で見ただけでは、足りないものに気づけません。
   - 入る側: EC-CUBE の機能と ALPS の対応は [`eccube-feature-alps-status.html`](../eccube-feature-alps-status.html)、結合試験の項目は [実装完了表](../eccube-spec-coverage/IMPLEMENTATION-STATUS.md)
   - 出る側: 状態遷移のテスト（[原則](hypermedia-test-principle.md)）と、HTML のリンクとフォームの監査（[`html-link-audit.md`](../html-link-audit.md)）

## 入口は 1 つではない

BeMart の入口は、今あるシステムでした。新しく作るアプリでは、利用者のストーリーが入口になります（[ストーリーから BEAR.Sunday アプリを作る](https://github.com/bearsunday/BEAR.Kata/blob/1.x/docs/ja/story-driven.md)）。どちらから入っても、腰から先は同じです。
