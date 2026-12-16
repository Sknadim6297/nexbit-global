<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

class ClientDemo extends BaseConfig
{
    public bool $enabled;

    public function __construct()
    {
        parent::__construct();
        $this->enabled = filter_var(env('CLIENT_DEMO_MODE', false), FILTER_VALIDATE_BOOLEAN);
    }
}