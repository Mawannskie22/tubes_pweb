<?php

namespace App\Http\Controllers\Superadmin;

use App\Actions\Superadmin\BuildDashboardOverview;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(BuildDashboardOverview $buildOverview): View
    {
        return view('lms.superadmin.dashboard', $buildOverview->handle());
    }
}
