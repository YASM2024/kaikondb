![App Logo](public/themes/default/assets/app_logo.svg)

## Kaikon-DB

 昆虫文献・分布情報を管理できるオープンソースシステムです。

#### はじめに

 　昆虫に関する情報は、近年の研究の進展とIT技術の発達により急増し、さまざまなレベルのデータが提供されるようになってきました。これらのデータを整理・蓄積し、オープン化していくことは、研究・保全・教育といった多様な分野において重要な役割を果たすと考えられます。  
　一方で、昆虫分野には取扱いを困難にする課題もあります。ひとつめには、哺乳類や鳥類などに比べて分類の難易度が高いために信頼性の高い情報を選定していくことが欠かせません。また、情報源も、発表媒体が海外の学術誌から地方の同好会誌に至るまで非常に幅広く、情報の網羅や整理・統合には多大な労力を要します。  
　こうした課題を踏まえ、私たちはクラウド技術とオープンデータを活用し、分散していた情報を一元的に管理・整理・共有できる統合データベース「Kaikon-DB」を開発しました。誰もが自由に利用・拡張できるこのシステムが、各地域の昆虫相の解明に大きく貢献することを期待しています。

#### 本システムの特徴

1. いつでも、どこでも、データを簡単に検索・編集・共有できます。
2. インターネット経由で、必要なときにすぐにアクセスし、更新できます。複数人での作業もスムーズです。
3. 優れたUIで直感的に操作できます。ミスを防ぎ、データを守ります。
4. ノートやExcelは不要です。入力内容を確認しながら入力でき、意図しない変更からデータを保護します。
5. 各種レンタルサーバに対応し、低コストで柔軟に設置できます。
6. [Xserver](https://www.xserver.ne.jp/)、[Lolipop](https://lolipop.jp/)で動作を確認しています。レガシーな技術で、幅広い環境に対応します。



#### 基本アーキテクチャ

 基本的には、下記のようなLAMP環境にて動作しますが、Windows系のサーバで使用する場合には、[XAMPP](https://www.apachefriends.org/jp/)などのサーバーエミュレータの動作を確認済みです。

- サーバサイドOS：LHEL系LINUX
- WEBサーバ：Apache
- データベース：MySQL
- サーバサイドプログラム：PHP 8.4.1 以上（PHP 8 系）
- クライアントプログラム：JavaScript

 PHP CLI 8.4.1 以上（PHP 8 系）と Composer 2 を用意します。認証画面のビルドは Node.js 24.17.0 と npm 12.0.2 で確認しています。バージョンは `php -v`、`composer --version`、`node -v`、`npm -v` で確認できます。

#### PHP 拡張

| 用途 | 拡張 |
| --- | --- |
| アプリの実行 | `ctype`、`dom`、`fileinfo`、`filter`、`gd`、`hash`、`iconv`、`json`、`libxml`、`mbstring`、`openssl`、`pcre`、`session`、`tokenizer` |
| データベース | `PDO` と、MySQL を使う場合は `pdo_mysql`、SQLite を使う場合は `pdo_sqlite` |
| 開発用パッケージを含む `composer install`、Pest、PHPUnit、Pint | 上記に加えて `date`、`phar`、`Reflection`、`SimpleXML`、`xml`、`xmlwriter`。SQLite を使うテストには `pdo_sqlite` も必要です。 |
| Composer のダウンロードと展開（推奨） | HTTPS 通信には `curl`、ZIP の展開には `zip`。ZIP の展開には `unzip` または `7z` も使えます。 |
| 機能に応じた追加拡張 | JPEG の EXIF による自動回転には `exif`、Linux などでキューワーカーのジョブタイムアウトを使う場合は `pcntl`。 |

`gd` の JPEG と PNG 対応は `php --ri gd` で確認できます。PHP に組み込まれている拡張もあるので、まず `php -m` で読み込まれている拡張を確認してください。Apache や PHP-FPM を使う場合は、Web サーバー側の PHP でもアプリの実行に必要な拡張と DB ドライバーを有効にします。

Windows ではプロジェクトのルートで PowerShell を開き、`php --ini` で CLI が読み込む設定を確認します。PHP の ZIP 配布版で設定ファイルがない場合は、`php.exe` と同じフォルダの `php.ini-development` を `php.ini` にコピーし、`extension_dir` に PHP の `ext` フォルダの絶対パスを指定します。次は MySQL・SQLite の両方を使えるようにする設定例です。既存の行はコメントを外して使ってください。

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

設定後に `php -m` で再確認します。依存パッケージのインストール後は `composer check-platform-reqs` で Composer が宣言している要件も確認できます。使用する DB ドライバーの確認には `php --ri pdo_mysql` または `php --ri pdo_sqlite` を使います。

#### インストール手順

1. このプロジェクトをダウンロードして展開します。
2. 依存パッケージをインストールします。

```
composer install
npm ci
npm run build

```

PHP のパッケージは Composer で、認証画面の JavaScript / CSS は npm で解決します。`npm run build` が `public/build` を生成します。生成した `public/build` を、アプリケーション一式と一緒に公開先へ配置します。

 初期データの自治体CSVは `database/seeders/data/000925835.csv` です。地点のCSVを追加する場合は、同じディレクトリでファイル名を `*landmarks*.csv` に合わせます。

 npm 12 では、依存パッケージ `esbuild` の `postinstall` が許可されていないという警告が出る場合があります。Windows x64 では、クリーンな環境で `npm ci` が Windows 用の esbuild バイナリを導入し、スクリプトの追加許可なしで `npm run build` が完了することを確認しています。

- 設定ファイル .env を作成・修正します。

```
#Linuxの場合
cp .env.example .env
#Windowsの場合
copy .env.example .env

```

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

- マイグレーションと初期化を行います。

```
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan kaikon:init
php artisan kaikon:queue-work

```

検証用のユーザー、雑誌、標本が必要な場合は、`local` または `testing` 環境で `db:seed` の後に `php artisan kaikon:test` を実行します。検証用の管理者は `kaikon-admin@example.test` です。実環境の最初の管理者は `kaikon:init` で作成します。

管理者を強制変更する場合は、サーバーの端末で `php artisan kaikon:init --recover` を実行します。表示された管理者の ID を選び、複数の場合は `1,2,3` のように入力します。新しいメールアドレスに届いた確認コードを10分以内に入力し、変更対象を確認してから実行します。実際に配送できるメール設定が必要です。

強制変更の完了後、新管理者の初期パスワードが端末に一度だけ表示されます。選択した旧管理者は無効化され、標本と操作履歴は元のユーザー ID に紐づいたまま保持されます。

- 公開ファイルへのシンボリックリンクを作成します。

```
php artisan storage:link
```

- config/kaikon.php を修正します。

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



#### その他注意点、＋α事項

- キューワーカーを起動します。

```
#Linuxの場合
cp scripts/queue_work_sample.sh queue_work.sh
chmod 700 queue_work.sh
#Windowsの場合
copy scripts\queue_work_sample.bat queue_work.bat
```

- （これがないと認証メールが送られません）
- ファイル・フォルダのパーミッションを適切に設定します。
- /public へのシンボリックリンクを作成します。

```
#Linuxの場合の例
ln -s /var/www/html/[project_name]/public /var/www/html/[project_open_name]
#Windowsの場合の例
mklink /D C:\inetpub\wwwroot\[project_name]\public C:\inetpub\wwwroot\[project_open_name]

```

- ファビコンを設定します。プロジェクト側の /public/themes/default/assets/favicon.ico を差し替えます。
- 認証画面の CSS / JavaScript を変更したときは、同じ環境で `npm run build` を再実行し、生成された `public/build` を配置し直します。

