<?php

namespace Management\Commands;

class KaikonRollback extends KaikonUpdate
{
    protected $signature = 'kaikon:rollback';

    protected $description = '共有 DB を維持して配置済みの旧版に切り戻す';

    protected bool $rollback = true;
}
