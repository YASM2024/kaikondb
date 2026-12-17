![App Logo](resources/themes/default/assets/app_logo.svg)

## Kaikon-DB

 昆虫文献・分布情報を管理できるオープンソースシステムです。

#### はじめに

 　昆虫に関する情報は、近年の研究の進展とIT技術の発達により急増し、さまざまなレベルのデータが提供されるようになってきました。これらのデータを整理・蓄積し、オープン化していくことは、研究・保全・教育といった多様な分野において重要な役割を果たすと考えられます。  
　一方で、昆虫分野には取扱いを困難にする課題もあります。ひとつめには、哺乳類や鳥類などに比べて分類の難易度が高いために信頼性の高い情報を選定していくことが欠かせません。また、情報源も、発表媒体が海外の学術誌から地方の同好会誌に至るまで非常に幅広く、情報の網羅や整理・統合には多大な労力を要します。  
　こうした課題を踏まえ、私たちはクラウド技術とオープンデータを活用し、分散していた情報を一元的に管理・整理・共有できる統合データベース「Kaikon-DB」を開発しました。誰もが自由に利用・拡張できるこのシステムが、各地域の昆虫相の解明に大きく貢献することを期待しています。

#### 本システムの特徴

1. いつでも、どこでも、データを簡単に検索・編集・共有できます。<br>
   インターネット経由で、必要なときにすぐにアクセスし、更新できます。複数人での作業もスムーズです。
2. 優れたUIで直感的に操作できます。ミスを防ぎ、データを守ります。<br>
   ノートやExcelは不要です。入力内容を確認しながら入力でき、意図しない変更からデータを保護します。
3. 各種レンタルサーバに対応し、低コストで柔軟に設置できます。<br>
   [Xserver](https://www.xserver.ne.jp/)、[Lolipop](https://lolipop.jp/)で動作を確認しています。レガシーな技術で、幅広い環境に対応します。



#### 基本アーキテクチャ

 基本的には、下記のようなLAMP環境にて動作しますが、Windows系のサーバで使用する場合には、[XAMPP](https://www.apachefriends.org/jp/)などのサーバーエミュレータの動作を確認済みです。

- サーバサイドOS：LINUX
- WEBサーバ：Apache
- データベース：MySQL
- サーバサイドプログラム：PHP 8.5系推奨（Composerの下限は8.4.1）
- クライアントプログラム：JavaScript

#### PHP 拡張

| 用途 | 拡張 |
| --- | --- |
| アプリの実行 | `ctype`、`dom`、`fileinfo`、`filter`、`gd`、`hash`、`iconv`、`json`、`libxml`、`mbstring`、`openssl`、`pcre`、`session`、`tokenizer` |
| データベース | `PDO` と、MySQL を使う場合は `pdo_mysql`、SQLite を使う場合は `pdo_sqlite` |
| 開発用パッケージを含む `composer install`、Pest、PHPUnit、Pint | 上記に加えて `date`、`phar`、`Reflection`、`SimpleXML`、`xml`、`xmlwriter`。SQLite を使うテストには `pdo_sqlite` も必要です。 |
| Composer のダウンロードと展開（推奨） | HTTPS 通信には `curl`、ZIP の展開には `zip`。ZIP の展開には `unzip` または `7z` も使えます。 |
| 機能に応じた追加拡張 | JPEG の EXIF による自動回転には `exif`、Linux などでキューワーカーのジョブタイムアウトを使う場合は `pcntl`。 |

```ini
extension=curl
extension=fileinfo
extension=gd
extension=mbstring
extension=openssl
extension=pdo_mysql
extension=pdo_sqlite
extension=zip
```

#### 管理コマンド

[共通管理の手順](../../management/README.md) に従い、ルートの `php artisan` で版の確認・更新・切り戻し・バックアップ・復元を行います。k16.3.1 のアプリ固有コマンドは `php artisan list kaikon-app` で確認できます。版検査用に非表示の `kaikon-app:probe` を提供します。管理コマンドの実装や vendor を各版にコピーする必要はありません。

Web の公開ルートは `share/public` です。`share/.env`、`share/storage`、`share/database` を各版で共有します。SQLite では `DB_DATABASE=kaikondb.sqlite` を `share/database/kaikondb.sqlite` として解決します。絶対パスも利用できます。
開発サーバーはルートで `php artisan serve --host=127.0.0.1 --port=8000` を実行します。環境設定の変更後は設定キャッシュを更新し、版を切り替えたらサーバーとワーカーを再起動してください。サンプルスクリプトの PRJ_PATH は kaikondb 直下です。

ルートの `php artisan` は、標準コマンド（例 `php artisan route:list`）と `kaikon-app:*` を `current` が指す稼働版で実行します。特定の版を指定する場合は、その版のディレクトリで実行します。

#### ホーム画面のモザイク画像を再生成する

ホーム画面を開いても画像は生成されません。画像がない場合やすぐに更新したい場合は、`releases/k16.3.1/` で次のコマンドを実行します。k16.3.1 が稼働版の場合は `kaikondb/` 直下でも実行できます。

```
php artisan kaikon-app:photo-mosaic
```

k16.3.1 ではユーザー ID 1 の承認済み写真を ID の降順に使い、PC 用の `home-mosaic.jpg`（最大40枚）とスマートフォン用の `home-mosaic-sm.jpg`（最大8枚）をその場で生成します。**対象写真が0枚の場合は、既存の両画像を削除します。**

ユーザー ID 1 の写真を承認したとき、承認を取り消したとき、承認済み写真を削除したときは、再生成ジョブが自動で登録されます。非同期キューを使う場合はワーカーの稼働が必要です。

#### 初回インストール方法

新規環境で k16.3.1 を最初の稼働版にする手順です。既存環境では下の「アップデート方法」を使います。

1. プロジェクトを展開し、`kaikondb/` 直下で `current` を作成します。既にある場合は内容が `k16.3.1` であることを確認してから次に進みます。

以下の Windows 用コマンドはコマンドプロンプトで実行します。既存の `current` は上書きしません。

[Windowsの場合]

```bat
if not exist current >current echo k16.3.1
type current
```

[Linuxの場合]

```sh
if [ ! -e current ]; then echo k16.3.1 > current; fi
cat current
```

2. ルートから順に実行し、管理側とアプリ側の依存関係をそれぞれ導入してアプリをビルドします。

```
cd management
composer install
cd ..

cd releases
cd k16.3.1
composer install
npm ci
npm run build
```

PHP のパッケージは Composer で、全テーマの JavaScript / CSS は npm と Vite で解決します。
初期データの自治体CSVは `database/seeders/data/000925835.csv` です。地点のCSVを追加する場合は、同じディレクトリでファイル名を `*landmarks*.csv` に合わせます。

3. `releases/k16.3.1/` からルートに戻り、`share` に移動します。`.env` がない場合だけ `.env.example` をコピーします。

```
cd ..
cd ..
cd share
```

[Windowsの場合]

```bat
if not exist .env copy .env.example .env
```

[Linuxの場合]

```sh
if [ ! -e .env ]; then cp .env.example .env; fi
```

接続先の空の DB を用意し、`share/.env` の `APP_URL`、DB、管理者、メール設定を環境に合わせて編集します。

```
#.env の該当行を適宜修正します
APP_NAME="【例】山梨県の昆虫データベース"
APP_NAME_EN="【例】Insect Database of Yamanashi"
LITERATURES=1
SPECIMENS=0
INVENTORY=1
PHOTOS=1
ADMIN_NAME="【例】miyazaki yasuo"
ADMIN_EMAIL="【例】miyazaki.yasuo@example.com"
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kaikondb
DB_USERNAME=root
DB_PASSWORD=
SESSION_EXPIRE_ON_CLOSE=true
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=587
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_SCHEME=null
MAIL_FROM_ADDRESS="hello@example.com"

```

4. `kaikondb/` 直下に戻り、`kaikon:version` で k16.3.1 が稼働中であることを確認します。鍵の生成は `APP_KEY` が空の新規環境でのみ行います。

```
cd ..
php artisan kaikon:version
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan storage:link
```

5. 実環境では、ルートで最初の管理者を登録します。登録時に認証メールが送信されます。

```
php artisan kaikon:admin
```

検証用のユーザー、雑誌、標本が必要な場合は、`local` または `testing` 環境で `db:seed` の後に `php artisan kaikon-app:test` を実行します。検証用の管理者は `kaikon-admin@example.test` です。非同期ジョブは別途 `php artisan queue:work --tries=3` で処理します。

管理者を強制変更する場合は、サーバーの端末で `php artisan kaikon:admin --recover` を実行します。表示された管理者の ID を選び、複数の場合は `1,2,3` のように入力します。新しいメールアドレスに届いた確認コードを10分以内に入力し、変更対象を確認してから実行します。実際に配送できるメール設定が必要です。

強制変更の完了後、新管理者の初期パスワードが端末に一度だけ表示されます。選択した旧管理者は無効化され、標本と操作履歴は元のユーザー ID に紐づいたまま保持されます。

6. `releases/k16.3.1/config/kaikon.php` の表示内容を設定します。

```
# 各設定値を入力します
    'FirstMessage' => [
        'ja' => '【例】山梨の昆虫を調べよう。',
        'en' => '【例】Let’s explore Yamanashi’s insects.',
    ],
    'SubTitle' => [
        'ja' => '【例】-山梨県の昆虫総まとめプロジェクト-',
        'en' => '【例】-Yamanashi Prefecture’s Insect Biodiversity Project-',
    ],
    'OrganizationName' => [
        'ja' => '【例】かいの国昆虫ネットワーク',
        'en' => '【例】Entomorogical Network of Yamanashi, Japan',
    ],
    'ExpandedArea' => [
        'ja' => '【例】運営情報',
        'en' => '【例】Operation',
    ],
    'StartingYear' => '【例】2021',


```



#### アップデート方法

旧版から k16.3.1 に更新する例です。既存の `current`、`share/.env`、`APP_KEY` を維持します。初回用の `key:generate` や `db:seed` は実行しません。

1. [共通管理のアップデート方法](../../management/README.md#アップデート方法) に従い、ルートで稼働版を確認し、書き込みを停止してバックアップを作成・検証します。
2. 旧版を残して `releases/k16.3.1/` を配置します。ビルド結果は共有の `share/public/build/` に反映されるため、旧版との互換性を確認してからルートで次を実行します。

```
cd releases
cd k16.3.1
composer install
npm ci
npm run build
cd ..
cd ..
php artisan kaikon:update --check
```

3. 検査に成功し、DB の変更内容を確認したら、ルートで `php artisan kaikon:update` を実行して k16.3.1 を選択します。必要なマイグレーションは確認後に更新コマンドが実行します。
4. `php artisan kaikon:version` で k16.3.1 が稼働中であることを確認し、`php artisan list kaikon-app` でアプリ固有コマンドを確認します。Web 画面とワーカーの動作を確認して、停止した処理を再開します。

#### その他注意点、＋α事項

- 以下のサンプルスクリプトと相対パスは `releases/k16.3.1/` が基準です。キューワーカーの起動スクリプトを準備します。

[Windowsの場合]

```bat
copy scripts\queue_work_sample.bat queue_work.bat
```

[Linuxの場合]

```sh
cp scripts/queue_work_sample.sh queue_work.sh
chmod 700 queue_work.sh
```

- （これがないと認証メールが送られません）
- ファイル・フォルダのパーミッションを適切に設定します。
- share/public へのシンボリックリンクを作成します。

[Windowsの場合]

```bat
mklink /D C:\inetpub\wwwroot\[project_open_name] C:\inetpub\wwwroot\[project_name]\share\public
```

[Linuxの場合]

```sh
ln -s /var/www/html/[project_name]/share/public /var/www/html/[project_open_name]
```

- ファビコンを設定します。プロジェクト側の resources/themes/default/assets/favicon.ico を差し替えます。
- 静的ファイルを変更したら、次の手順で対象版を再ビルドします。

### 静的ファイルの配布と再取得

対象版のディレクトリで `npm ci` を実行します。開発中の `npm run dev` は対象版内の `resources/js/`、`resources/themes/`、`resources/fonts/` を配信します。配布キーは js/、themes/、fonts/ のまま維持します。旧版用の共有原本は変更しません。待機画像とサンプル画像は `resources/themes/default/assets/` を使用します。地図・投稿画像・プロフィール画像は共有します。公開前に開発サーバーを止め、対象版の `bootstrap/cache/vite.hot` が残っていないことを確認します。開発中の再取得操作は無効です。

1. 対象版のディレクトリで `php -v` と `npm run build` を実行します。Node から PHP CLI を呼び出すため、PATH には対象版の PHP が必要です。初回も同じ手順です。通常のビルドは稼働版を切り替えずに、その版の配布一覧を更新します。稼働中の版をビルドする場合は次回のページ読込から変更が反映されます。
2. Vite は版内の `bootstrap/cache/assets-<UUID>/` に候補を作ります。`scripts/publish-assets.php` が候補の版名、一覧、Vite の依存先、全配信ファイルの SHA-256 を検証します。検証後に `share/public/build/<版名>/<世代>/assets/` へ新規配置し、再照合します。同じ内容を再ビルドした場合は正常な世代をそのまま使います。
3. Vite マニフェストを含む一覧は `share/storage/app/private/distribution/<版名>/` に置きます。直前の正常な一覧を `previous.json` に残し、最後に `distribution.json` を同じディレクトリで改名します。管理画面からの再取得も同じ `publish.lock` で排他します。競合した場合は状態を確認して再実行してください。Web 用 PHP と CLI の双方がこの版の管理先と公開世代を作成・更新できるようにします。静的配信先のスクリプト実行と一覧表示を無効にしてください。
4. `php artisan kaikon-app:probe` と管理画面の「設定値一覧」で配布を確認します。不整合を検出すると同じ版の直前の世代を再検証して配信し、再取得と版切替の検査は失敗します。復旧先がなければ配信を停止します。正常な候補を再配布し、再検査してください。別の版や旧形式の一覧は読みません。旧版の公開ファイル・一覧と共有 build 直下の旧マニフェストはそのままにします。
5. 別環境で作る場合は非公開の候補ディレクトリ一式を同名の対象版へ転送し、対象版から `php scripts/publish-assets.php <候補の絶対パス>` を実行します。信頼できる候補だけを使います。バックアップと復旧では公開世代と非公開一覧を同じ時点で揃えます。ビルド・再取得中はバックアップを避けてください。

PowerShell で隔離試験する例です。対象版のディレクトリから実行します。試験先は公開領域外に置きます。従来の `--outDir` 指定は使用できません。

```powershell
$env:KAIKON_ASSET_STAGE = [IO.Path]::GetFullPath("$PWD/../../tasks/0038-stage")
try {
    npm run build
    if ($LASTEXITCODE) { throw 'ビルド失敗' }
    php artisan test tests/Feature/DistributionTest.php
    if ($LASTEXITCODE) { throw '配布試験失敗' }
    node tests/e2e/distribution.cjs
    if ($LASTEXITCODE) { throw 'ブラウザ試験失敗' }
} finally {
    Remove-Item Env:KAIKON_ASSET_STAGE
}
```

Administrator と Developer は「設定値一覧」で「静的ファイルの再取得を促す」を実行できます。全ファイルを別世代に複製するため、次回のページ読込から URL が変わります。旧画面が追加取得できるように旧世代を保持します。配布ごとに候補と配信物、再取得ごとに配信物一組分の空き容量を確保してください。中断時の未参照世代や一時ファイルも自動削除しません。

HTML は個人向けに `Cache-Control: private, no-cache`、機密画面には `no-store`、ハッシュ付き静的ファイルには `Cache-Control: public, max-age=31536000, immutable` を推奨します。

新規入口は `build-assets.js` に追加します。モジュールは相対import、同期実行が必要な従来のスクリプトはfilesに登録し、Bladeからは `\App\Support\Distribution::url(...)` を使用します。公開URLに日付や時刻を付ける必要はありません。

### PHP 8.5系での依存更新と復旧

PHP 8.5.13 と Laravel 13.48.0 で検証しました。8.4.23 でも両方のロックの拡張・バージョン要件を満たします。8.4 を継続する場合は配布先と同じ環境で回帰試験を行ってください。

1. レンタルサーバーの管理画面で Web 用 PHP を確認し、SSH、cron、キューワーカーの各実行環境でも PHP の絶対パスと `php -v`、`php --ini`、`php -m` を確認します。Web と CLI は設定が異なる場合があります。アプリ README の拡張一覧、GD の PNG・JPEG 対応、利用 DB の PDO ドライバー、管理側での子プロセス起動可否を確認します。必要な環境が揃わない場合は更新を保留します。
2. 現行の PHP 設定と実行パス、current、管理側とアプリのコード・依存一式を退避します。旧版を別名で残し、新版の作業ディレクトリで以下の検証を行います。共有設定と保存データは引き継ぎます。
3. 切替時はメンテナンスに入り、cron とワーカーを停止します。Web・CLI の PHP と管理側を更新し、対象版を切り替えます。PHP-FPM またはホスティング側の PHP を再起動し、キャッシュを再生成してから Web と CLI の動作を確認し、ワーカーと cron を再開します。
4. 異常時は処理を停止し、current と管理側一式、旧 PHP の設定・実行パスをセットで戻します。旧版のロックと vendor を照合し、PHP を再起動してログイン、写真、管理コマンドを確認後、旧 PHP でワーカーと cron を再開します。版の切り戻しだけでは管理側と PHP は戻りません。

Laravel 13系、Intervention Image 4系を使用します。アプリと[共通管理コマンド](../../management/README.md#php-85系での依存更新と復旧)は別々のロックファイルから配布します。旧版のコード、依存一式、各ロックファイルを復旧用に保管してください。

ルートから始め、配布先と同じPHP・拡張の隔離したテスト環境で確認します。

```sh
cd releases/k16.3.1
composer validate
composer install --prefer-dist --no-interaction
composer check-platform-reqs
composer audit --locked
composer audit --locked --no-dev
cd ../..
php artisan test
```

ルートのテストは `current` が対象版を指す場合の手順です。別の版を検証する場合はその版のディレクトリから実行します。開発依存を省く配布物は別の空の作業場所で `composer install --no-dev --prefer-dist --no-interaction` と `composer check-platform-reqs --no-dev` で確認します。

配布時はメンテナンス中にワーカーと定期処理を止め、検証済みのアプリと依存一式を揃えて反映します。認証・検索・写真表示を確認し、常駐処理を再起動します。異常時は旧コードと旧依存一式を組で戻すか、旧ロックから同条件で再構築してください。管理側も復旧し、動作と旧版の勧告を確認してから公開を再判断します。この依存更新のために共有DBや利用者ファイルを巻き戻す必要はありません。

### 依存関係の定期監査

公開前、依存関係の変更後、毎月の初回点検時に、対象版のディレクトリで実行します。管理コマンドは別のロックファイルを使うため、[管理側の監査](../../management/README.md#依存関係の定期監査)も実施します。

公開レジストリへ照会可能な環境で、依存名と配布元に非公開情報がないことを確認してから実行します。認証情報、環境設定、プロジェクトファイルは送付しません。

```sh
cd releases/k16.3.1
composer audit --locked --no-dev --no-plugins --no-scripts
composer audit --locked --no-plugins --no-scripts
npm audit --package-lock-only --omit=dev --ignore-scripts
npm audit --package-lock-only --include=dev --ignore-scripts
```

各ツールの1回目が本番依存、2回目が開発依存を含む全体です。差分を開発専用として記録します。npmの開発依存からブラウザに配布されるコードもあるため、全体の結果も確認します。必要なら各コマンドにComposerは `--format=json`、npmは `--json` を追加してください。

各実行直後にPowerShellでは `$LASTEXITCODE`、Linuxでは `$?` を確認し、ルートの対象タスクに日時・版・コマンド・終了コード・対象件数・勧告ID・対象版と修正版・影響範囲・担当・期限を記録します。通信失敗や応答の欠落、監査対象外は未評価として再確認します。重大・高の未解消分は公開前に修正するか、保留理由を添えて承認者に報告します。監査中に自動更新は行わず、更新後には再監査と回帰試験を実施します。
