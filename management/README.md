# Kaikon 共通管理コマンド

## 初回インストール方法

初回は `kaikondb/` 直下の `current` に、最初に使う版のディレクトリ名を1行で指定します。`kaikon:update` は現在の版を読み取ってから新版を探すため、初回の設定には使えません。

1. PHP 8.4.1 以上、Composer、Node.js、npm を用意し、管理側と初期版（例 `releases/k16.3/`）を配置します。Web の公開ルートは `share/public/` にします。
2. `kaikondb/` 直下で次を実行します。`current` が既にある場合は内容を確認し、既存環境の更新には下の「アップデート方法」を使います。

以下の Windows 用コマンドはコマンドプロンプトで実行します。既存の `current` は上書きしません。

[Windowsの場合]

```bat
if not exist current >current echo k16.3
type current
```

[Linuxの場合]

```sh
if [ ! -e current ]; then echo k16.3 > current; fi
cat current
```

3. [k16.3 の初回インストール方法](../releases/k16.3/README.md#初回インストール方法) に従い、依存関係と共有設定を準備し、DB の初期化と管理者登録を行います。
4. ルートで `php artisan kaikon:version` を実行し、指定した版が「稼働中」と表示されることを確認します。

## コマンドの実行場所

管理側の依存関係は `management/composer.lock` に固定し、各版の vendor と分離しています。管理コマンドは `management/commands.php` に登録します。ルートの artisan は管理側を先に振り分け、通常の Laravel コマンドとアプリ固有の処理だけを稼働版へ渡します。管理側は `share/.env` を直接読むため、設定変更後はアプリ側の設定キャッシュも更新してください。

`php artisan list kaikon` は共通管理コマンドを表示します。k16.3 のアプリ固有コマンドは `php artisan list kaikon-app`、両方を含む全一覧は `php artisan list` で確認できます。稼働版の起動に失敗する場合は `php management/artisan list kaikon` で管理側だけを確認できます。管理操作は通常どおりルートから実行できます。稼働版を検査できない場合の切り戻しでは、管理側の共有設定で DB と APP_KEY を照合し、旧版の起動検査を行います。稼働版名が不正な場合は先に current の内容を確認してください。

テストは管理側が `cd management` 後の `php artisan test`、稼働版はルートの `php artisan test` です。両方ともテスト用 SQLite を使用します。

## アップデート方法

既存の `current` は手で書き換えません。以下の管理コマンドはすべて `kaikondb/` 直下で実行します。

1. `php artisan kaikon:version` で稼働版を確認します。Web、キュー、定期処理からの書き込みを止め、共有ファイルを変更する前に `php artisan kaikon:backup` を実行します。`php artisan kaikon:backup --verify` で検証し、失敗した場合は更新を中止します。
2. 下の「新版の配置と事前確認」に従って新版を準備し、`php artisan kaikon:update --check` を実行します。検査結果と未適用のマイグレーションを確認します。
3. `php artisan kaikon:update` で更新先を選びます。バックアップと互換性、必要なマイグレーション、切り替えの確認に答えると、コマンドが新版の設定キャッシュを作成し、必要な DB 更新を行ってから `current` を切り替えます。
4. `php artisan kaikon:version` で新版が稼働中であることを確認します。Web 画面とワーカーの動作を確認し、停止した処理を再開します。旧版に戻す場合は `php artisan kaikon:rollback` を使います。**DB と共有ファイルは切り戻しの対象外です。**

### 新版の配置と事前確認

Web の公開ルートは `share/public` のみです。`share/.env`、`share/storage` を各版で共有します。
Composer と npm の依存関係は各版にインストールします。通常の php artisan コマンドは kaikondb 直下で実行します。特定の版を検証する場合はその版のディレクトリで実行します。各サンプルスクリプトの PRJ_PATH は kaikondb 直下を指定します。
開発時は `php artisan serve --host=127.0.0.1 --port=8000` で起動し、環境設定の変更後は再起動します。

1. 新版を `releases/<新版名>/` として現行版の隣に配置し、依存関係、設定キャッシュ、テストを確認します。
2. 共有の静的ファイルと DB は両版で使える状態を維持します。SQLite では、ルートの `share/.env` に `DB_CONNECTION=sqlite` と `DB_DATABASE=kaikondb.sqlite` を指定します。ファイル名は `share/database/` を基準に解決し、未指定時も `database.sqlite` を使います。別の場所を使う場合は `DB_DATABASE="C:/data/database.sqlite"` などの絶対パスを指定できます。設定変更後はルートで `php artisan config:cache` を実行します。
3. 信頼できる版だけを配置し、以下のコマンドを kaikondb 直下で実行します。事前チェックでも配置済みの PHP が実行されます。k16.3 では内部検査に `kaikon-app:probe` を使い、従来の `kaikon:probe` にも対応します。共通化前の旧版は版内の `kaikon:version --probe` を使います。共有パス、DB、APP_KEY、未適用のマイグレーションを対象版の別プロセスで検査します。

| コマンド | 動作 |
| --- | --- |
| `php artisan kaikon:version` | 稼働版と配置済みの版を新しい順に表示 |
| `php artisan kaikon:update --check` | 稼働版と全新版を検査。設定キャッシュ作成、マイグレーション、切り替えは実行しない |
| `php artisan kaikon:update` | 新版を選択し、確認後に対象版の設定キャッシュを作成。未適用のマイグレーションは個別に実行許可を確認し、切り替える |
| `php artisan kaikon:rollback` | 配置済みの旧版を選択して切り戻す。旧版に未適用のマイグレーションがある場合は中止 |

切り替え前に DB と共有ファイルのバックアップを別途取得し、新旧両版で使えることを確認してください。互換性を確認できない場合はキャンセルします。DB の変更は旧版が稼働中に始まります。途中で失敗した場合は DB の適用状況を確認してください。資産のビルドも共有先に反映されるため、事前に互換性の確認が必要です。

切り替えは排他制御のもとでルートの `current` を置換します。ルートの Artisan で切り替え後の検査に失敗した場合は元の版名に戻します。DB と共有ファイルは復元しません。成功履歴は `share/storage/app/private/releases.log` に記録します。切り替え後に Web 画面と常駐プロセスを確認してください。`queue:restart` は終了通知のため、プロセス管理ツールを使わない場合はワーカーを再起動してください。

## バックアップの作成と検証

kaikondb 直下で実行します。更新前は Web とキュー、定期処理による書き込みを止めてください。更新コマンドとバックアップは同時に実行できません。バックアップ単体ではアプリの書き込みを停止しません。

```
php artisan kaikon:backup
php artisan kaikon:backup --list
php artisan kaikon:backup --verify
```

一覧の ID を一つだけ検証する場合は `php artisan kaikon:backup --verify <ID>` の `<ID>` を実際の値に置き換えます。ID を省略すると全件検証します。検証対象がない場合や、1件でも検証に失敗した場合は終了コード 1 です。一覧表示だけでは内容を検証しません。

保存先は非公開の `share/backups/<ID>/` です。初回に生成する **`share/.backup-key` を別の安全な保管先にもコピーしてください**。紛失すると署名検証と環境設定の復号ができません。暗号化対象は `.env` のみです。DB、ユーザーのファイル、鍵にアクセスできるアカウントを OS の権限設定で制限してください。バックアップ本体も別媒体に保管してください。自動削除は行いません。

| 対象 | 保存内容と検査 |
|---|---|
| SQLite | `VACUUM INTO` で複製し、読み取り専用で整合性、外部キー、各テーブルの行数を検査 |
| MySQL | MySQL 8 の `mysqldump` で SQL を出力し、テーブル名と1行ずつ出力した INSERT の件数を照合 |
| 設定と版 | `env.enc` は AES-256-GCM で暗号化し復号を確認。`current` は稼働版名を記録 |
| 共有ファイル | `share/public` と `share/storage/app` をコピーし、元のサイズと SHA-256 を照合 |

MySQL では `mysqldump` を PATH に置いてください。Windows の標準インストール先も検索します。テーブル、ビュー、トリガー、ルーチン、イベントの出力権限が必要です。SQL の復元試験は実施しません。

検証では `manifest.json` の HMAC と全ファイルの一覧、サイズ、SHA-256 を照合し、DB と環境設定を再検査します。通常の `public/storage` リンクは実体を一度だけ保存します。`public/hot`、リリース用ロック、フレームワークのキャッシュ・ログ、リリース本体、management、外部ストレージは対象外です。ほかのリンクがある場合は処理を中止します。検証は保存時点の内容を対象とし、現行データとの差分や版間の互換性は判定しません。

## バックアップからの復元

**復元すると、保存後に追加したデータも削除されます。** DB、`share/.env`、`share/public`、`share/storage/app`、ルートの `current` が対象です。ワーカーの PID とハートビートは復元しません。版の選択だけを戻す場合は `kaikon:rollback` を使います。

1. kaikondb 直下で `php artisan kaikon:backup --list` を実行します。`php artisan kaikon:restore --check` で対象を選ぶと上書きせずに検査できます。ID が分かる場合は `php artisan kaikon:restore <ID> --check` を使えます。
2. 保存時の版、元の鍵、読み書きできる現在の DB、退避用の空き容量を用意します。SQLite は PHP の sqlite3 拡張が必要です。MySQL 8 は mysql と mysqldump、インポート権限、保存時と同じテーブル名の一覧が必要です。共有 DB の接続設定が変わった場合や DB_URL 指定時は処理を中止します。新規環境への移設や壊れた DB の修復には対応していません。
3. Vite 開発サーバー、ワーカー、定期実行、外部からの書き込みを停止します。`php artisan down` を実行し、進行中の処理が終わるまで待ちます。ファイル方式のメンテナンスが必要です。
4. `php artisan kaikon:restore` で一覧から選ぶか、`php artisan kaikon:restore <ID>` を実行します。確認の既定値は「いいえ」です。同意後に現状を自動バックアップし、退避 ID を表示します。退避と再検証が成功するまで上書きは始まりません。
5. 完了後もメンテナンスは継続します。`php artisan kaikon:version` と `php artisan migrate:status` で版と DB を確認します。設定キャッシュはクリアされるため、必要なら `php artisan config:cache` を実行します。確認後に `php artisan up` で公開し、常駐プロセスと定期実行を再開します。

途中でエラーが発生すると退避データから自動復旧を試みます。MySQL の SQL インポートや複数ファイルの更新は一括で取り消せません。電源断、強制終了、自動復旧失敗時は公開を止めたまま退避 ID を確認してください。稼働版が起動できないときは、ファイル方式の場合に限り `php management/artisan down` で共有メンテナンスに入れます。復元先のリリース自体は起動できる必要があります。更新処理との自動連携は行いません。


## 管理者の登録と交代

共有DBのマイグレーションとロール投入後、kaikondb 直下で `php artisan kaikon:admin` を実行します。share/.env の ADMIN_NAME、ADMIN_EMAIL、APP_URL、APP_KEY、メール設定を確認してください。初期パスワードは端末に表示されます。認証メールは即時送信し、認証リンクは Web 側の /verify-email/{id}/{hash} で処理します。メール送信に失敗しても登録は残ります。

交代時は `php artisan kaikon:admin --recover` を実行し、対象IDと新しいアドレスを入力してメールの確認コードを照合します。選択した旧管理者のアカウントを無効化します。

管理者登録はキューワーカーを起動しません。通常の非同期処理には別途 Release の `php artisan queue:work --tries=3` を運用してください。

標準の queue:work は share/storage/framework/queue-worker-<PID>.pid を実行中に作成します。強制終了でファイルが残った場合、復元前に該当プロセスが停止していることを確認してください。旧版の PID ファイルも復元の停止条件です。
