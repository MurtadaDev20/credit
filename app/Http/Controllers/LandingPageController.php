<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Services\SettingService;

class LandingPageController extends Controller
{
    public function __invoke(SettingService $settings)
    {
        return view('landing', [
            'landing' => $settings->landingData(),
            'plans' => Plan::query()
                ->where('is_active', true)
                ->orderBy('price_monthly')
                ->get(),
        ]);
    }
}
