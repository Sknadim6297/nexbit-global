<?php

declare(strict_types=1);

namespace App\Controllers;

class Home extends ClientWebsiteController
{
    public function index()
    {
        return $this->home();
    }
}
