<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

class AdminController extends Controller
{
    public function index()
    {
        $breadcrumbs = [
            [
                'title' => 'Головна',
                'link' => '#',
                'active' => true,
            ],
        ];

        return view('admin.pages.index', compact('breadcrumbs'));
    }
}
