# Kaikon 共通管理コマンド

## 初回インストール方法

初回は `kaikondb/` 直下の `current` に、最初に使う版のディレクトリ名を1行で指定します。`kaikon:update` は現在の版を読み取ってから新版を探すため、初回の設定には使えません。

1. PHP 8.5系推奨（下限8.4.1）、Composer、Node.js、npm を用意し、管理側と初期版（例 `releases/k16.3.3/`）を配置します。Web の公開ルートは `share/public/` にします。
2. `kaikondb/` 直下で次を実行します。`current` が既にある場合は内容を確認し、既存環境の更新には下の「アップデート方法」を使います。

以下の Windows 用コマンドはコマンドプロンプトで実行します。既存の `current` は上書きしません。

[Windowsの場合]

```bat
if not exist current >current echo k16.3.3
type current
```

[Linuxの場合]

```sh
if [ ! -e current ]; then echo k16.3.3 > current; fi
cat current
```

3. [k16.3.3 の初回インストール方法](../releases/k16.3.3/README.md#初回インストール方法) に従い、依存関係と共有設定を準備し、DB の初期化と管理者登録を行います。
4. ルートで `php artisan kaikon:version` を実行し、指定した版が「稼働中」と表示されることを確認します。

## コマンドの実行場所

管理側の依存関係は `management/composer.lock` に固定し、各版の vendor と分離しています。管理コマンドは `management/commands.php` に登録します。ルートの artisan は管理側を先に振り分け、通常の Laravel コマンドとアプリ固有の処理だけを稼働版へ渡します。管理側は `share/.env` を直接読むため、設定変更後はアプリ側の設定キャッシュも更新してください。

`php artisan list kaikon` は共通管理コマンドを表示します。k16.3.3 のアプリ固有コマンドは `php artisan list kaikon-app`、両方を含む全一覧は `php artisan list` で確認できます。稼働版の起動に失敗する場合は `php management/artisan list kaikon` で管理側だけを確認できます。管理操作は通常どおりルートから実行できます。稼働版を検査できない場合の切り戻しでは、管理側の共有設定で DB と APP_KEY を照合し、旧版の起動検査を行います。稼働版名が不正な場合は先に current の内容を確認してください。

テストは管理側が `cd management` 後の `php artisan test`、稼働版はルートの `php artisan test` です。両方ともテスト用 SQLite を使用します。

## 依存関係の定期監査

公開前、依存関係の変更後、毎月の初回点検時に、ルートから次の手順で管理側の `composer.lock` を確認します。公開レジストリへの照会が許可され、非公開依存を含まない環境で実行してください。

```sh
cd management
composer audit --locked --no-dev --no-plugins --no-scripts
composer audit --locked --no-plugins --no-scripts
```

1回目は本番依存、2回目は開発依存を含む全体です。終了コード、勧告ID、影響範囲、修正版、担当者と期限を対象タスクに記録します。通信失敗は未評価とし、重大・高の未解消分は公開前に対処するか承認者に保留理由を報告します。自動更新は行いません。ルートに戻り、[対象版のComposer・npm監査](../releases/k16.3.3/README.md#依存関係の定期監査)も実施してください。対象版が変わった場合はその版の手順を使います。

## PHP 8.5系での依存更新と復旧

PHP 8.5.13 と Laravel 13.48.0 で検証しました。8.4.23 でも両方のロックの拡張・バージョン要件を満たします。8.4 を継続する場合は配布先と同じ環境で回帰試験を行ってください。

1. レンタルサーバーの管理画面で Web 用 PHP を確認し、SSH、cron、キューワーカーの各実行環境でも PHP の絶対パスと `php -v`、`php --ini`、`php -m` を確認します。Web と CLI は設定が異なる場合があります。アプリ README の拡張一覧、GD の PNG・JPEG 対応、利用 DB の PDO ドライバー、管理側での子プロセス起動可否を確認します。必要な環境が揃わない場合は更新を保留します。
2. 現行の PHP 設定と実行パス、current、管理側とアプリのコード・依存一式を退避します。旧版を別名で残し、新版の作業ディレクトリで以下の検証を行います。共有設定と保存データは引き継ぎます。
3. 切替時はメンテナンスに入り、cron とワーカーを停止します。Web・CLI の PHP と管理側を更新し、対象版を切り替えます。PHP-FPM またはホスティング側の PHP を再起動し、キャッシュを再生成してから Web と CLI の動作を確認し、ワーカーと cron を再開します。
4. 異常時は処理を停止し、current と管理側一式、旧 PHP の設定・実行パスをセットで戻します。旧版のロックと vendor を照合し、PHP を再起動してログイン、写真、管理コマンドを確認後、旧 PHP でワーカーと cron を再開します。版の切り戻しだけでは管理側と PHP は戻りません。

管理側と対象版は別々の `vendor` を使います。配布前に両方の旧版のコード、`composer.json`、`composer.lock`、依存一式を組として保管します。管理側は稼働版の切替では戻らないため、管理側の退避先も記録してください。

以下はルートから始める手順です。更新済みの管理側を別の作業場所で組み立て、配布先と同じPHP・拡張で検証します。配布時はロックからインストールし、依存の再解決は行いません。

```sh
cd management
composer validate
composer install --prefer-dist --no-interaction
composer check-platform-reqs
composer audit --locked
composer audit --locked --no-dev
```

合成データのテスト環境で同じ場所から `php artisan test` を実行します。開発依存を省く配布では別の空の作業場所で `composer install --no-dev --prefer-dist --no-interaction` と `composer check-platform-reqs --no-dev` を実行します。[アプリ側の手順](../releases/k16.3.3/README.md#php-85系での依存更新と復旧)も完了してから、管理コマンドの実行や予約処理を止めて配布します。

不具合時は管理操作を停止したまま、旧管理コードと対応する依存一式を復元します。再構築する場合は旧ロックから上記と同じ条件でインストールします。ルートで `php artisan kaikon:version` と `php artisan list kaikon-app` を確認し、対象版と管理側の両方が正常になってから運用を再開します。復旧後は旧版の勧告を再評価してください。

## 新版の開発を始める手順

リポジトリのルートで、旧版と新版のバージョン番号を順に指定して実行します。バージョン番号の先頭に `k` は付けません。

```powershell
.\management\new-release.ps1 16.3.6 16.3.7
```

```bash
bash management/new-release.sh 16.3.6 16.3.7
```

スクリプトは以下の手順のうち、ディレクトリの複製、`VERSION` の更新、旧版の除外ルールの追加を行います。新版のディレクトリが既にある場合は処理を中止します。コピー途中にエラーが起きた場合は、再実行する前に作成途中のコピー先を確認してください。

1. 直前の開発版 `releases/k<旧バージョン>/` を、新しい `releases/k<新バージョン>/` に丸ごと複製します。コピー先が未作成であることを確認し、隠しファイル、空ディレクトリ、`vendor`、`node_modules` も含めます。
2. 新版の `app/Constants/SystemInfo.php` で、`VERSION` を新しいバージョン番号（先頭の `k` を除く）に設定します。開発中の `RELEASED_AT` はコピー元の値を引き継ぎ、リリース直前にリリース当日の日付（`YYYY-MM-DD`）へ更新します。
3. `releases/.gitignore` に `/k<旧バージョン>/*` を1行追加します。既存の除外ルールは残します。すでに Git が追跡している旧版のファイルは、除外ルールを追加した後も追跡されます。
4. 新版の定数と `git status --short --untracked-files=all` を確認します。ここまでで新版での開発を開始できます。稼働版の切り替えは下のアップデート手順で行います。

## アップデート方法

初回移行時も、稼働版の `share/public/build/<稼働版名>/` は切替完了まで残してください。`kaikon:update --check` と `kaikon:update` は稼働版の配布一覧も検証します。「配布一覧がありません」と表示された場合は、稼働版のバックアップから同じ版の distribution.json、manifest.json、assets を一組で復元します。新版のファイルを旧版名で流用しないでください。切替後は旧ページの利用と切り戻しが不要になってから旧版の公開ファイルを整理します。

既存の `current` は手で書き換えません。以下の管理コマンドはすべて `kaikondb/` 直下で実行します。

1. `php artisan kaikon:version` で稼働版を確認します。Web、キュー、定期処理からの書き込みを止め、共有ファイルを変更する前に `php artisan kaikon:backup` を実行します。`php artisan kaikon:backup --verify` で検証し、失敗した場合は更新を中止します。
2. 下の「新版の配置と事前確認」に従って新版を準備し、`php artisan kaikon:update --check` を実行します。検査結果と未適用のマイグレーションを確認します。
3. `php artisan kaikon:update` で更新先を選びます。バックアップと互換性、必要なマイグレーション、切り替えの確認に答えると、コマンドが新版の設定キャッシュを作成し、必要な DB 更新を行ってから `current` を切り替えます。
4. `php artisan kaikon:version` で新版が稼働中であることを確認します。Web 画面とワーカーの動作を確認し、停止した処理を再開します。旧版に戻す場合は `php artisan kaikon:rollback` を使います。切り戻し後の起動検査とキューワーカーへの再起動通知が成功すると、切り戻し前の版の `share/public/build/<版名>/` を削除します。DB と共有ファイルを復元する場合は `kaikon:restore` を使います。

### 管理画面からのアップデート

稼働版が k16.3.9 以降で、管理側も対応版に更新されている環境で利用できます。管理者が `/admin/section-maintenance` から配置済みの新版を指定し、事前検査結果を確認して「アップデートを実行」を押すと、独立した管理用 CLI が申請を処理します。更新先の配布物は下記の手順であらかじめ用意してください。

**初回設定**

1. `management/web-update/` に `inbox/` と `status/` を作り、`inbox/request.lock` を空ファイルとして作成します。Web アカウントには `inbox/` への読み書き、`request.lock` への読み書き、`status/` と生成ファイルへの読み取りを許可します。管理用 CLI アカウントには両ディレクトリへの読み書きと既存の更新・検証に必要な権限を付与します。親ディレクトリ、`status/`、管理コード、リリース本体、`current`、バックアップと鍵の書き込み権限は Web アカウントへ付与しないでください。両ディレクトリの新規ファイルにも必要なアクセス権が継承されるよう設定します。
2. プロジェクトのルートを作業ディレクトリとし、管理用アカウントと CLI 版 PHP で `php artisan kaikon:web-update run` を定期実行します。復元先も事前検査するため、SQLite 環境では CLI 版 PHP に `sqlite3` 拡張が必要です。Windows のタスクスケジューラや Linux の cron など、アプリのキュー・定期処理とは独立した仕組みを使います。標準出力と標準エラーは運用担当者だけが読めるログへ記録し、管理側の処理が長くなる場合もタスクを途中終了しない設定にします。手動運用では検査・実行それぞれの申請後にこのコマンドを実行できます。
3. `php artisan kaikon:web-update status` が動作することを確認します。このコマンドは稼働版の起動に失敗しても管理側で実行できます。画面の申請待ちはページを再読み込みして確認します。

**更新時**

1. 全体をファイル方式のメンテナンスにします。管理者が画面で承認する作業では、`php artisan down --with-secret` が発行する一時アクセス URL を承認者だけに渡します。キューワーカー、定期処理、外部からの書き込みを停止し、実行中の処理が終了したことを確認します。分野別メンテナンスだけでは要件を満たしません。
2. `php artisan kaikon:backup` で直前のバックアップを取得します。画面でその ID と更新先を指定して事前検査を依頼します。管理用 CLI は稼働版・更新先、配布物、共有 DB と APP_KEY、バックアップの整合性と復元先の条件を検査します。
3. 検査を依頼した管理者が、互換性と書き込み停止、必要なマイグレーション、切り替えを承認します。検査結果の有効期間は検査完了から30分です。申請を受け取った CLI は排他ロックの下で全体メンテナンスとワーカー停止を確認し、承認時の状態と照合してから実行します。全体メンテナンス中に画面へアクセスできない場合は CLI で結果を確認します。
4. 切り替え完了後もメンテナンスは継続します。稼働版、マイグレーション、公開ファイル、Web の動作を確認してから `php artisan up` を実行し、ワーカーと定期処理を再開します。

**中断・失敗時の CLI 復旧**

最初に `php artisan kaikon:web-update status` を実行し、`current`、更新先、バックアップ ID、最後に記録した工程を確認します。詳細は管理用 CLI のログと対象版のログにあります。

| 状態・工程 | 対応 |
| --- | --- |
| `failed`、事前検査・再検査・展開・キャッシュ | 原因を解消し、`php artisan kaikon:version` で稼働版を確認して事前検査を依頼し直します。展開済みの同版資材は再検査されます。 |
| `running` のまま中断した疑い | 管理プロセスとその子プロセスが停止したことを確認します。実際の稼働版、適用済みマイグレーション、公開ファイルを照合してから復旧方法を決めます。 |
| `recovery_required`、マイグレーション・切り替え・起動検査 | メンテナンスを維持します。 `php artisan kaikon:version`、稼働版の `php artisan migrate:status`、必要に応じて新版ディレクトリでの `php artisan migrate:status` で確認します。自動切り戻しが成功しても共有 DB と公開ファイルの変更は残ります。旧版が現在の DB で動作できることを確認できた場合は `php artisan kaikon:rollback` を使えます。共有データも戻す場合は `php artisan kaikon:restore --check <ID>` で確認し、下記の復元手順に従います。 |
| `recovery_required`、`queue_restart` | 新版への切り替えは完了しています。ワーカーを手動で再起動し、処理できることを確認します。 |

`running` のまま中断した実行または `recovery_required` の対応を完了したら、`php artisan kaikon:web-update acknowledge` で復旧を記録します。この操作で管理画面から再申請できるようになります。稼働版と共有データを確認した後に公開を再開してください。

### 新版の配置と事前確認

Web の公開ルートは `share/public` のみです。`share/.env`、`share/storage` を各版で共有します。16.3.5 以降のプロジェクト設定は `share/config/kaikon.php` です。初回は `kaikon.example.php` を同じディレクトリにコピーし、許可IPと表示内容を設定してください。旧版からは表示文言・許可IPと、旧 .env のテーマ、英語名、4分野の表示設定、対象都道府県を引き継ぎます。[16.3.5 の移行手順](../releases/k16.3.5/README.md#アップデート方法)を参照してください。旧版への切り戻し前に旧 .env の該当項目を戻してください。設定変更後は対象版の設定キャッシュを更新してください。
k16.3.3 以降は初回のみ management/Commands/KaikonUpdate.php と management/Services/ReleaseManager.php を更新してください。以後、vendor と public/build 同梱の版はサーバー側で Composer・npm の実行は不要です。Git から取得する場合は版内で composer install を実行してください。通常の php artisan コマンドは kaikondb 直下で実行します。特定の版を検証する場合はその版のディレクトリで実行します。各サンプルスクリプトの PRJ_PATH は kaikondb 直下を指定します。
開発時は `php artisan serve --host=127.0.0.1 --port=8000` で起動し、環境設定の変更後は再起動します。

1. 新版を `releases/<新版名>/` として現行版の隣に配置し、依存関係、設定キャッシュ、テストを確認します。
2. 共有の静的ファイルと DB は両版で使える状態を維持します。SQLite では、ルートの `share/.env` に `DB_CONNECTION=sqlite` と `DB_DATABASE=kaikondb.sqlite` を指定します。ファイル名は `share/database/` を基準に解決し、未指定時も `database.sqlite` を使います。別の場所を使う場合は `DB_DATABASE="C:/data/database.sqlite"` などの絶対パスを指定できます。設定変更後はルートで `php artisan config:cache` を実行します。
3. 信頼できる版だけを配置し、以下のコマンドを kaikondb 直下で実行します。事前チェックでも配置済みの PHP が実行されます。k16.3.3 では内部検査に `kaikon-app:probe` を使い、従来の `kaikon:probe` にも対応します。共通化前の旧版は版内の `kaikon:version --probe` を使います。共有パス、DB、APP_KEY、未適用のマイグレーションを対象版の別プロセスで検査します。

| コマンド | 動作 |
| --- | --- |
| `php artisan kaikon:version` | 稼働版と配置済みの版を新しい順に表示 |
| `php artisan kaikon:update --check` | 稼働版と全新版を検査。設定キャッシュ作成、マイグレーション、切り替えは実行しない |
| `php artisan kaikon:update` | 新版を選択し、確認後に対象版の設定キャッシュを作成。未適用のマイグレーションは個別に実行許可を確認し、切り替える |
| `php artisan kaikon:rollback` | 配置済みの旧版を選択して切り戻し、成功後に切り戻し前の版の公開ビルドを削除する。旧版に未適用のマイグレーションがある場合は中止 |

切り替え前に DB と共有ファイルのバックアップを別途取得し、新旧両版で使えることを確認してください。互換性を確認できない場合はキャンセルします。DB の変更は旧版が稼働中に始まります。途中で失敗した場合は DB の適用状況を確認してください。k16.3.3 以降は --check で同梱物を検査し、確認後に share/public/build/<版名>/ へ展開します。既存の同版と内容が異なる場合は上書きせず停止します。DB 更新や切替に失敗した場合も展開済みのファイルは残り、同じ内容で再試行できます。

切り替えは排他制御のもとでルートの `current` を置換します。ルートの Artisan で切り替え後の検査に失敗した場合は元の版名に戻します。DB と共有ファイルは復元しません。成功履歴は `share/storage/app/private/releases.log` に記録します。切り替え後に Web 画面と常駐プロセスを確認してください。`queue:restart` は終了通知のため、プロセス管理ツールを使わない場合はワーカーを再起動してください。

## バックアップの作成と検証

kaikondb 直下で実行します。更新前は Web とキュー、定期処理による書き込みを止めてください。更新コマンドとバックアップは同時に実行できません。バックアップ単体ではアプリの書き込みを停止しません。

```
php artisan kaikon:backup
php artisan kaikon:backup --list
php artisan kaikon:backup --verify
```

一覧の ID を一つだけ検証する場合は `php artisan kaikon:backup --verify <ID>` の `<ID>` を実際の値に置き換えます。ID を省略すると全件検証します。検証対象がない場合や、1件でも検証に失敗した場合は終了コード 1 です。一覧表示だけでは内容を検証しません。

保存先は非公開の `share/backups/<ID>/` です。初回に生成する **`share/.backup-key` を別の安全な保管先にもコピーしてください**。紛失すると署名検証と環境設定の復号ができません。`.env` と、存在する場合は `share/config/kaikon.php` を暗号化します。DB、ユーザーのファイル、鍵にアクセスできるアカウントを OS の権限設定で制限してください。バックアップ本体も別媒体に保管してください。自動削除は行いません。

| 対象 | 保存内容と検査 |
|---|---|
| SQLite | `VACUUM INTO` で複製し、読み取り専用で整合性、外部キー、各テーブルの行数を検査 |
| MySQL | MySQL 8 の `mysqldump` で SQL を出力し、テーブル名と1行ずつ出力した INSERT の件数を照合 |
| 設定と版 | `env.enc` と `kaikon.enc` は AES-256-GCM で暗号化し復号を確認。`current` は稼働版名を記録 |
| 共有ファイル | `share/public` と `share/storage/app` をコピーし、元のサイズと SHA-256 を照合 |

MySQL では `mysqldump` を PATH に置いてください。Windows の標準インストール先も検索します。テーブル、ビュー、トリガー、ルーチン、イベントの出力権限が必要です。SQL の復元試験は実施しません。

検証では `manifest.json` の HMAC と全ファイルの一覧、サイズ、SHA-256 を照合し、DB と環境設定を再検査します。通常の `public/storage` リンクは実体を一度だけ保存します。`public/hot`、リリース用ロック、フレームワークのキャッシュ・ログ、リリース本体、management、外部ストレージは対象外です。ほかのリンクがある場合は処理を中止します。検証は保存時点の内容を対象とし、現行データとの差分や版間の互換性は判定しません。

## バックアップからの復元

**復元すると、保存後に追加したデータも削除されます。** DB、`share/.env`、`share/public`、`share/storage/app`、ルートの `current` が対象です。`kaikon.enc` を含む場合は `share/config/kaikon.php` も復元します。旧バックアップなど、共有設定を含まない場合は現在の設定を維持します。配布用の例やワーカーの PID とハートビートは復元しません。版の選択だけを戻す場合は `kaikon:rollback` を使います。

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
