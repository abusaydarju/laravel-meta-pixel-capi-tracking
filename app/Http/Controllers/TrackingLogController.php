<?php

namespace App\Http\Controllers;

use App\Models\TrackingEventLog;

class TrackingLogController extends Controller
{
    /** Browser + server pairs grouped by shared event_id. */
    public function index()
    {
        $pairs = TrackingEventLog::latest()
            ->take(60)
            ->get()
            ->groupBy('event_id')
            ->map(fn ($rows) => [
                'event_name' => $rows->first()->event_name,
                'event_id' => $rows->first()->event_id,
                'browser' => $rows->firstWhere('source', 'browser'),
                'server' => $rows->firstWhere('source', 'server'),
                'created_at' => $rows->first()->created_at,
            ])
            ->values();

        return view('tracking.log', ['pairs' => $pairs]);
    }
}
