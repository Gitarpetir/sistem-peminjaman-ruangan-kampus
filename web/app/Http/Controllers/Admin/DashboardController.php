<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardAdminService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardAdminService $dashboard): View
    {
        return view('admin.dashboard', $dashboard->ringkasan());
    }
}
