![App Logo](../../share/public/themes/default/assets/app_logo.svg)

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
- サーバサイドプログラム：PHP 8.4.1 以上（PHP 8 系）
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

[共通管理の手順](../../management/README.md) に従い、ルートの `php artisan` で版の確認・更新・切り戻し・バックアップ・復元を行います。k16.3 のアプリ固有コマンドは `php artisan list kaikon-app` で確認できます。版検査用に非表示の `kaikon-app:probe` を提供します。管理コマンドの実装や vendor を各版にコピーする必要はありません。

Web の公開ルートは `share/public` です。`share/.env`、`share/storage`、`share/database` を各版で共有します。SQLite では `DB_DATABASE=kaikondb.sqlite` を `share/database/kaikondb.sqlite` として解決します。絶対パスも利用できます。
開発サーバーはルートで `php artisan serve --host=127.0.0.1 --port=8000` を実行します。環境設定の変更後は設定キャッシュを更新し、版を切り替えたらサーバーとワーカーを再起動してください。サンプルスクリプトの PRJ_PATH は kaikondb 直下です。

ルートの `php artisan` は、標準コマンド（例 `php artisan route:list`）と `kaikon-app:*` を `current` が指す稼働版で実行します。特定の版を指定する場合は、その版のディレクトリで実行します。

#### ホーム画面のモザイク画像を再生成する

ホーム画面を開いても画像は生成されません。画像がない場合やすぐに更新したい場合は、`releases/k16.3/` で次のコマンドを実行します。k16.3 が稼働版の場合は `kaikondb/` 直下でも実行できます。

```
php artisan kaikon-app:photo-mosaic
```

k16.3 ではユーザー ID 1 の承認済み写真を ID の降順に使い、PC 用の `home-mosaic.jpg`（最大40枚）とスマートフォン用の `home-mosaic-sm.jpg`（最大8枚）をその場で生成します。**対象写真が0枚の場合は、既存の両画像を削除します。**

ユーザー ID 1 の写真を承認したとき、承認を取り消したとき、承認済み写真を削除したときは、再生成ジョブが自動で登録されます。非同期キューを使う場合はワーカーの稼働が必要です。

#### 初回インストール方法

新規環境で k16.3 を最初の稼働版にする手順です。既存環境では下の「アップデート方法」を使います。

1. プロジェクトを展開し、`kaikondb/` 直下で `current` を作成します。既にある場合は内容が `k16.3` であることを確認してから次に進みます。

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

2. ルートから順に実行し、管理側とアプリ側の依存関係をそれぞれ導入してアプリをビルドします。

```
cd management
composer install
cd ..

cd releases
cd k16.3
composer install
npm ci
npm run build
```

PHP のパッケージは Composer で、認証画面の JavaScript / CSS は npm で解決します。
初期データの自治体CSVは `database/seeders/data/000925835.csv` です。地点のCSVを追加する場合は、同じディレクトリでファイル名を `*landmarks*.csv` に合わせます。

3. `releases/k16.3/` からルートに戻り、`share` に移動します。`.env` がない場合だけ `.env.example` をコピーします。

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

4. `kaikondb/` 直下に戻り、`kaikon:version` で k16.3 が稼働中であることを確認します。鍵の生成は `APP_KEY` が空の新規環境でのみ行います。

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

6. `releases/k16.3/config/kaikon.php` の表示内容を設定します。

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

旧版から k16.3 に更新する例です。既存の `current`、`share/.env`、`APP_KEY` を維持します。初回用の `key:generate` や `db:seed` は実行しません。

1. [共通管理のアップデート方法](../../management/README.md#アップデート方法) に従い、ルートで稼働版を確認し、書き込みを停止してバックアップを作成・検証します。
2. 旧版を残して `releases/k16.3/` を配置します。ビルド結果は共有の `share/public/build/` に反映されるため、旧版との互換性を確認してからルートで次を実行します。

```
cd releases
cd k16.3
composer install
npm ci
npm run build
cd ..
cd ..
php artisan kaikon:update --check
```

3. 検査に成功し、DB の変更内容を確認したら、ルートで `php artisan kaikon:update` を実行して k16.3 を選択します。必要なマイグレーションは確認後に更新コマンドが実行します。
4. `php artisan kaikon:version` で k16.3 が稼働中であることを確認し、`php artisan list kaikon-app` でアプリ固有コマンドを確認します。Web 画面とワーカーの動作を確認して、停止した処理を再開します。

#### その他注意点、＋α事項

- 以下のサンプルスクリプトと相対パスは `releases/k16.3/` が基準です。キューワーカーの起動スクリプトを準備します。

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

- ファビコンを設定します。プロジェクト側の ../../share/public/themes/default/assets/favicon.ico を差し替えます。
- 認証画面の CSS / JavaScript を変更したときは、同じ環境で `npm run build` を再実行し、生成された `../../share/public/build` を配置し直します。

