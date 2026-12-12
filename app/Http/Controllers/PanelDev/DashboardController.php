<?php

namespace App\Http\Controllers\PanelDev;

use App\Enums\StoreStatus;
use App\Http\Controllers\Controller;
use App\Models\Store;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $count = fn (StoreStatus $status) => Store::where('status', $status)->count();

        return view('panel-dev.dashboard', [
            'active' => $count(StoreStatus::Active),
            'trial' => $count(StoreStatus::Trial),
            'overdue' => $count(StoreStatus::Overdue),
            'recent' => Store::latest('id')->limit(5)->get(),
        ]);
    }
}
