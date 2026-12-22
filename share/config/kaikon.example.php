<?php

// 文献レコード補完ジョブ（旧名称の設定もこの値を使用）
$literatureRecordsCompletion = 1;

return [
    /**
     * 画面テーマ。resources/themes と public/themes のフォルダ名。
     * default / simple
     */
    'theme' => 'default',

    'ProjectTitle' => [
        'ja' => env('APP_NAME', 'プロジェクト名'),
        'en' => 'Kaikon-DB',
    ],
    'FirstMessage' => [
        'ja' => '地域の昆虫を調べよう。',
        'en' => 'Explore local insects.',
    ],
    'SubTitle' => [
        'ja' => '昆虫調査プロジェクト',
        'en' => 'Insect Survey Project',
    ],
    'OrganizationName' => [
        'ja' => '運営団体名',
        'en' => 'Organization Name',
    ],
    'ExpandedArea' => [
        'ja' => '運営情報',
        'en' => 'Operation',
    ],
    'Administrator' => env('ADMIN_NAME', 'システム管理者名'),
    'Email'         => env('ADMIN_EMAIL', 'email@example.com'),
    'Version'       => \App\Constants\SystemInfo::VERSION,
    'StartingYear'  => '2026',

    /**
     * 情報提供フォーム（Google Forms など）の URL
     */
    'SupportFormUrl' => '',

    /**
     * 表示設定（1:表示 0:非表示）
     */
    'LITERATURES' => '1',
    'SPECIMENS'   => '0',
    'INVENTORY'   => '1',
    'PHOTOS'      => '1',

    /**
     * プロジェクト対象都道府県（JIS 都道府県コード 1–47）
     * prefectures テーブルの id と対応。分布マップ SVG の選択に使用。
     */
    'PPREFECTURE' => '',

    /**
     * アイドルタイムアウト（秒）
     * 0 以下は無効（ホスト側の session.lifetime と併用可）
     */
    'SESSION_IDLE_TIMEOUT_SECONDS' => env('SESSION_IDLE_TIMEOUT_SECONDS', 0),

    /**
     * ジョブ / リスナーの有効・無効
     * - 1: 有効, 0: 無効
     * - ダッシュボードのシステム管理に表示する
     */
    'FEATURES' => [
        'jobs' => [
            'email_queue'                => 0,   // メールをキュー経由で送る
            'literature_records_completion' => $literatureRecordsCompletion,
            'article_records_completion' => $literatureRecordsCompletion, // 旧名称との互換用
            'backup_worker'              => 0, // バックアップワーカー稼働の監視を有効化
        ],
        'listeners' => [
            // 0: user_login_logs への INSERT のみ抑止（ログイン通知用ペイロードは scoped コンテキストに常に store される）
            'log_user_login'             => 1,
            'log_user_logout'            => 1,
            'log_failed_login'           => 1,
        ],
    ],

    /**
     * アカウント作成・ログインを許可するIPアドレス
     * 
     */
    'TRUSTED_IPS' => [
        // 運用前にログインを許可する IP アドレスまたは CIDR を追加してください。
        '127.0.0.1',
        '::1',
    ],
];
