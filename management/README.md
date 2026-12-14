# Kaikon 共通管理コマンド

管理コマンドは kaikondb 直下で実行します。初回は PHP 8.4.1 以上と Composer を用意し、ルートで次を実行します。

```powershell
composer install --working-dir=management
php artisan kaikon:version
php artisan list kaikon
```

管理側の依存関係は `management/composer.lock` に固定し、各版の vendor と分離しています。管理コマンドは `management/commands.php` に登録します。ルートの artisan は管理側を先に振り分け、通常の Laravel コマンドとアプリ固有の処理だけを稼働版へ渡します。管理側は `share/.env` を直接読むため、設定変更後はアプリ側の設定キャッシュも更新してください。

`php artisan list kaikon` は稼働版と管理側の一覧をまとめて表示します。稼働版の起動に失敗する場合は `php management/artisan list kaikon` で管理側だけを確認できます。管理操作は通常どおりルートから実行できます。稼働版を検査できない場合の切り戻しでは、管理側の共有設定で DB と APP_KEY を照合し、旧版の起動検査を行います。稼働版名が不正な場合は先に current の内容を確認してください。

テストは管理側が `cd management` 後の `php artisan test`、稼働版はルートの `php artisan test` です。両方ともテスト用 SQLite を使用します。

## リリースの配置と切り替え

Web の公開ルートは `share/public` のみです。`share/.env`、`share/storage` を各版で共有します。
Composer と npm の依存関係は各版にインストールします。通常の php artisan コマンドは kaikondb 直下で実行します。特定の版を検証する場合はその版のディレクトリで実行します。各サンプルスクリプトの PRJ_PATH は kaikondb 直下を指定します。
開発時は `php artisan serve --host=127.0.0.1 --port=8000` で起動し、環境設定の変更後は再起動します。

1. 新版を `releases/<新版名>/` として現行版の隣に配置し、依存関係、設定キャッシュ、テストを確認します。
2. 共有の静的ファイルと DB は両版で使える状態を維持します。SQLite では、ルートの `share/.env` に `DB_CONNECTION=sqlite` と `DB_DATABASE=kaikondb.sqlite` を指定します。ファイル名は `share/database/` を基準に解決し、未指定時も `database.sqlite` を使います。別の場所を使う場合は `DB_DATABASE="C:/data/database.sqlite"` などの絶対パスを指定できます。設定変更後はルートで `php artisan config:cache` を実行します。
3. 信頼できる版だけを配置し、以下のコマンドを kaikondb 直下で実行します。事前チェックでも配置済みの PHP が実行されます。新版では内部検査コマンド `kaikon:probe` を実装します。共通化前の旧版は版内の `kaikon:version --probe` を使います。共有パス、DB、APP_KEY、未適用のマイグレーションを対象版の別プロセスで検査します。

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

```powershell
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

