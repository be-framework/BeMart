<a href="../index.md" style="color: black; text-decoration: none;">BeMart Page Resource API Doc</a>

# /admin/mail-template-delete
EC-CUBE doDeleteMailTemplate — POST to the delete resource of a mail template.

The mail-template master still needs a full file-backed delete in
a later adapter pass.




## POST
ALPS `doDeleteMailTemplate` に対応する POST 操作。

**ALPS**: `doDeleteMailTemplate`



### Request

| Name | Type | Description | Default | Required | Constraints | Example |
|------|------|-------------|---------|----------|-------------|---------|
| mailTemplateId | int | メールテンプレートID（入力） - dtb_mail_template.id（int unsigned AUTO_INCREMENT）の正の整数主キー。doUpdateMailTemplate の必須入力で、既存行を指す必要がある。未知 id は MailTemplateNotFoundException（404）。doCreateMailTemplate は既存の最大 id + 1 を採番する Fake観察数値 1〜2; 観察値 '1', '2'。 |  | Required | {"$comment":"\u30e1\u30fc\u30eb\u30c6\u30f3\u30d7\u30ec\u30fc\u30c8ID\uff08\u5165\u529b\uff09\u306f\u696d\u52d9\u4e0aID\u3060\u304c\u3001HTTP\u30d5\u30a9\u30fc\u30e0\u3067\u306f\u6587\u5b57\u5217\u3068\u3057\u3066\u5c4a\u304f\u3002Resource/Semantic\u5c64\u306e\u691c\u8a3c\u3092\u901a\u3059\u305f\u3081transport schema\u3067\u306fstring|integer\u3092\u8a31\u5bb9\u3059\u308b\u3002 Request schema is transport-level; business invalid values are allowed through to Resource/Semantic validation.","minLength":0,"maxLength":128} | 1 |


### Response

[Object: POST /admin/mail-template-delete response](../schemas/post-admin-mail-template-delete.json)

| Name | Type | Description | Required | Constraints | Example |
|------|------|-------------|----------|-------------|---------|
| mailTemplateId | int|null | メールテンプレートID - dtb_mail_template.id（int unsigned AUTO_INCREMENT）の正の整数主キー。doUpdateMailTemplate の必須入力で、既存行を指す必要がある。未知 id は MailTemplateNotFoundException（404）。doCreateMailTemplate は既存の最大 id + 1 を採番する Fake観察数値 1〜2; 観察値 '1', '2'。 | Required | {"minimum":0,"maximum":2147483647,"$comment":"EC-CUBE\u5074\u306e\u63a1\u756aID\u3068\u3057\u3066\u6271\u3046\u3002"} | 1 |
| mailTemplateName | string|null | テンプレート名 - メールテンプレートの表示名 Fake観察文字長 7〜9; 観察値 '注文完了メール', '会員登録完了メール'。 | Required | {"minLength":0,"maxLength":32} | 注文完了メール |
| mailTemplateFileName | string|null | テンプレートファイルパス - メール本文の Twig ファイルのパス（例: 'Mail/order.twig'）。入力値をそのまま保存する。doCreateMailTemplate でだけ設定でき、doUpdateMailTemplate では変わらない Fake観察文字長 15〜15; 観察値 'Mail/order.twig', 'Mail/entry.twig'。 | Required | {"minLength":1,"maxLength":255} | Mail/order.twig |
| message | string|null | 処理メッセージ - /admin/mail-template のレスポンスに含まれる処理結果メッセージ。注文時お問い合わせ欄ではなく、画面遷移や完了表示のための通知文。 | Optional | {"minLength":0,"maxLength":32} | 配送は平日希望です。 |
| transitionId | string | ALPS遷移ID - このレスポンス/操作が対応するALPS遷移ID。クライアントの状態遷移追跡に使う。 | Required | {"minLength":2,"maxLength":96,"pattern":"^(go|do)[A-Z][A-Za-z0-9]*$"} | doAddCartItem |

#### Links

| Relation | URL |
|----------|-----|
| goMailTemplateList | [<code>page://self/admin/mail-template</code>](/admin/mail-template.md) |