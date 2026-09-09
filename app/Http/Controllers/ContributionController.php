<?php

namespace App\Http\Controllers;

use App\Services\ContributionService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContributionController extends Controller
{
    public function index(Request $request, ContributionService $contributionService): View
    {
        return view('dashboard.contribution', $contributionService->forUser($request->user()));
    }
}