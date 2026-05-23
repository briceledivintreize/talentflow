<?php
// src/Controllers/Front/HomeController.php

namespace App\Controllers\Front;

use App\Controllers\BaseController;

class HomeController extends BaseController
{
    public function index(array $params = []): void
    {
        $this->view('front.home.index');
    }
}
