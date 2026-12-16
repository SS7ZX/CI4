<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

final class Demo extends BaseConfig
{
    public bool $loginEnabled;

    public function __construct()
    {
        parent::__construct();

        $this->loginEnabled = in_array(ENVIRONMENT, ['development', 'testing'], true)
            && filter_var(env('CV_DEMO_LOGIN_ENABLED', false), FILTER_VALIDATE_BOOL);
    }

    public function isLoginEnabled(): bool
    {
        return in_array(ENVIRONMENT, ['development', 'testing'], true) && $this->loginEnabled;
    }
}
