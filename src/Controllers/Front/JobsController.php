<?php
// src/Controllers/Front/JobsController.php

namespace App\Controllers\Front;

use App\Controllers\BaseController;

class JobsController extends BaseController
{
    public function index(array $params = []): void
    {
        $this->view('front.jobs.index');
    }

    public function show(array $params): void
    {
        $this->view('front.jobs.show');
    }
}
