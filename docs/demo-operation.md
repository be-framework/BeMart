# 公開デモの運用（Fastly + Docker Compose）

商品を更新すると、その商品に依存するページだけが CDN から無効化されるデモ。
1 GB の VM（`VM.Standard.E2.1.Micro`、Ubuntu 24.04）を想定する。

## 設定

`docker-compose.yml` と同じ場所に `.env` を置く（`chmod 600`。コミットしない）。

| 変数 | 内容 |
| --- | --- |
| `BEMART_ALLOWED_ORIGIN` | 公開 URL の origin（例 `https://shop.example`）。違うとフォーム送信が 403 になる |
| `BEMART_FASTLY_API_KEY` | purge 権限だけを持つ Fastly の API トークン |
| `BEMART_FASTLY_SERVICE_ID` | Fastly のサービス ID |
| `BEMART_DEMO_MEMBER_PASSWORD` | 会員 `login-test@example.com` のパスワード |
| `BEMART_DEMO_ADMIN_PASSWORD` | 管理者 `test-admin` のパスワード |

Fastly の 2 つは、両方設定すると有効になる。両方とも空なら CDN なしで動き、片方だけなら起動しない。

API キーはコンパイル済みの DI スクリプト（コンテナ内の `var/`）に埋め込まれる。
コンテナから `var/` を持ち出したり、コンテナをイメージにして配ったりしない。

## 起動

メモリが 1 GB しかないので、先に 2 GB の swap を作る。

```bash
sudo fallocate -l 2G /swapfile && sudo chmod 600 /swapfile && sudo mkswap /swapfile && sudo swapon /swapfile
```

```bash
echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
```

```bash
docker compose -f docker-compose.yml -f docker-compose.demo.yml up -d --build
```

`.env` を変えたら同じコマンドを実行する。コンテナが作り直され、DI も作り直される。

コードを更新したときは、起動のあとに Redis と CDN を空にする。どちらも前の版のページを持ち続ける。

```bash
docker compose -f docker-compose.yml -f docker-compose.demo.yml exec -T app php bin/clear-caches.php
```

## Fastly

- origin はこの VM の 8080 番。VCN のセキュリティリストで、8080 番は
  [Fastly の IP アドレス](https://api.fastly.com/public-ip-list)からだけ開ける
  （Docker が公開するポートは ufw では塞げない）。Fastly と origin の間は平文の HTTP になる。
- Fastly から origin へのリクエストに `X-Forwarded-Proto: https` を付ける。
  付けないと、セッションの Cookie に `Secure` が付かない。
- キャッシュの可否と期間は、アプリのヘッダー（`Surrogate-Control`、`Cache-Control`）のままにする。
  TTL を上書きすると、カートや会員のページが共有される。
- 無効化は、アプリが書き込みのたびに surrogate key で行う。全体は `bemart`。
  purge に失敗した書き込みはエラーになり、CDN に古いページが残る。下の `bin/clear-caches.php` で消す。
- CSS・画像などの静的ファイルには `bemart` が付かない。コードの更新で変えたときは Fastly の画面で Purge All する。

## 日次リセット

`docker/demo-reset.sh` はデータベースを seed から作り直し、セッションと管理画面が書いたファイルを消し、
そのあと Redis を空にして CDN の `bemart` を purge する。途中で失敗すると 0 以外で終わり、
下の設定では 5 分後にやり直す。

```bash
docker compose -f docker-compose.yml -f docker-compose.demo.yml exec -T app docker/demo-reset.sh
```

```ini
# /etc/systemd/system/bemart-demo-reset.service
[Unit]
Description=Reset the BeMart public demo to its seeded state
After=docker.service
Requires=docker.service

[Service]
Type=oneshot
User=ubuntu
WorkingDirectory=/home/ubuntu/BeMart
ExecStart=/usr/bin/docker compose -f docker-compose.yml -f docker-compose.demo.yml exec -T app docker/demo-reset.sh
TimeoutStartSec=900
Restart=on-failure
RestartSec=300
```

```ini
# /etc/systemd/system/bemart-demo-reset.timer
[Unit]
Description=Daily BeMart demo reset

[Timer]
OnCalendar=*-*-* 18:00:00
Persistent=true

[Install]
WantedBy=timers.target
```

```bash
sudo systemctl enable --now bemart-demo-reset.timer
```

## コンテキストと 2 要素認証

`APP_CONTEXT` は `prod-html-eccube-sql-hal-app`。`prod` では開発用の 2 要素認証バイパスが効かない。
管理画面の初回ログインで表示される鍵を認証アプリに登録する。リセットで登録は消える。
