![App Logo](public/themes/default/assets/app_logo.svg)

## Kaikon-DB

 昆虫文献・分布情報を管理できるオープンソースシステム

#### はじめに

 　昆虫に関する情報は、近年の研究の進展とIT技術の発達により急増し、さまざまなレベルのデータが提供されるようになってきました。これらのデータを整理・蓄積し、オープン化していくことは、研究・保全・教育といった多様な分野において重要な役割を果たすと考えられます。  
　一方で、昆虫分野には取扱いを困難にする課題もあります。ひとつめには、哺乳類や鳥類などに比べて分類の難易度が高いために信頼性の高い情報を選定していくことが欠かせません。また、情報源も、発表媒体が海外の学術誌から地方の同好会誌に至るまで非常に幅広く、情報の網羅や整理・統合には多大な労力を要します。  
　こうした課題を踏まえ、私たちはクラウド技術とオープンデータを活用し、分散していた情報を一元的に管理・整理・共有できる統合データベース「Kaikon-DB」を開発しました。誰もが自由に利用・拡張できるこのシステムが、各地域の昆虫相の解明に大きく貢献することを期待しています。

#### 本システムの特徴

1. いつでも、どこでも。データを簡単検索･編集･共有
2.  インターネット経由で、必要なときに即アクセス＆更新。複数人での作業もスムーズに。
3. 優れたUIで直感操作！ミスを防ぎ、データを守る
4.  ノートやExcelは不要。入力内容を確認しながら入力でき、意図しない変更からデータを保護。
5. 各種レンタルサーバに対応。低コストで柔軟に設置可能
6. [Xserver](https://www.xserver.ne.jp/)、[Lolipop](https://lolipop.jp/)で動作確認済み。レガシーな技術で、幅広い環境に対応します。

#### 基本アーキテクチャ

 基本的には、下記のようなLAMP環境にて動作しますが、Windows系のサーバで使用する場合には、[XAMPP](https://www.apachefriends.org/jp/)などのサーバーエミュレータの動作を確認済みです。

- サーバサイドＯＳ：LHEL系LINUX
- ＷＥＢサーバ：Apache
- データベース：MySQL
- サーバサイドプログラム：PHP 8.2 以上（gd 拡張）
- クライアントプログラム：JavaScript

公開先は上記の LAMP 環境で動作し、Node.js は不要。依存関係の解決と認証画面のビルドは、PHP 8.2 以上、Composer、Node.js 18 以上がある環境で行い、できた一式を公開先へ配置する。

#### インストール手順

1. このプロジェクトをダウンロードして展開する
2. 依存パッケージのインストール

```
composer install
npm install
npm run build

```

PHP のパッケージは Composer、認証画面の JavaScript / CSS は npm で解決する。`npm run build` が `public/build` を生成する。このディレクトリは Git で管理しない。中のファイル名（`app-` に続く文字列）はそのビルド内容から決まるハッシュであり、生成した `public/build` をアプリケーション一式と一緒に公開先へ配置する。

- 設定ファイル.envの作成・修正

```
#Linuxの場合
cp .env.example .env
#Windowsの場合
copy .env.example .env

```

```
#.env の該当行を適宜修正する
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

- マイグレーション・初期化

```
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan kaikon:init
php artisan kaikon:queue-work

```

- 公開ファイルへのシンボリックリンク

```
php artisan storage:link
```

- config/kaikon.phpの修正

```
# 各設定値を入力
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

- キューワーカーを起動

```
#Linuxの場合
cp scripts/queue_work_sample.sh queue_work.sh
chmod 700 queue_work.sh
#Windowsの場合
copy scripts\queue_work_sample.bat queue_work.bat
```

- （これがないと認証メールが送られません）
- ファイル・フォルダのパーミッションの適切な設定
- /publicへのシンボリックリンク

```
#Linuxの場合の例
ln -s /var/www/html/[project_name]/public /var/www/html/[project_open_name]
#Windowsの場合の例
mklink /D C:\inetpub\wwwroot\[project_name]\public C:\inetpub\wwwroot\[project_open_name]

```

- ファビコンの設定　プロジェクト側 /public/themes/default/assets/favicon.icoを差替え
- 認証画面の CSS / JavaScript を変更したときは、同じ環境で `npm run build` を再実行し、生成された `public/build` を配置し直す

