<?php

namespace App\Admin\Http\Controllers;

use App\Admin\Dashboard\Dashboard;
use App\Admin\Support\DashboardRange;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * The first page of the admin. It collects the widgets this person may see (see App\Admin\Dashboard) and the period
 * chosen in the address (?range=last_7, or ?range=custom&from=..&to=..); every widget follows that one period.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, Dashboard $dashboard): View
    {
        $user = $request->user();
        $text = fn ($v) => is_string($v) ? $v : '';
        [$range, $periodErrors] = DashboardRange::fromInput($request->query());

        $panels = array_map(
            fn ($widget) => ['widget' => $widget, 'data' => $widget->data($range, $user)],
            $dashboard->widgetsFor($user),
        );

        return view('admin.dashboard', [
            'panels' => $panels,
            'range' => $range,
            'periodErrors' => $periodErrors,
            // what the picker shows: what was typed, also when it was wrong, so it can be corrected
            'input' => [
                'range' => $text($request->query('range')) ?: $range->key,
                'from' => $text($request->query('from')),
                'to' => $text($request->query('to')),
            ],
        ]);
    }
}
