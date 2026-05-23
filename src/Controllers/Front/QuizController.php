<?php
// src/Controllers/Front/QuizController.php

namespace App\Controllers\Front;

use App\Controllers\BaseController;

class QuizController extends BaseController
{
    public function start(array $params): void
    {
        $this->view('front.quiz.start');
    }
}
