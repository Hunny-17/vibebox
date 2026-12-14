<?php

require_once __DIR__.'/../../core/Controller.php';

final class AppearanceController extends Controller
{
    public function index(): void
    {
        header('Cache-Control: private, no-store');
        $this->view('appearance/index',['title'=>'Icon Studio']);
    }
}
