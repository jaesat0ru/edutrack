<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class HistoryController extends Controller
{
    public function index(Request $request): View
    {
        $events = $request->user()
            ->historyEvents()
            ->latest()
            ->limit(100)
            ->get();

        return view('dashboard.history', compact('events'));
    }
}
