<?php

namespace App\Http\Controllers;

use App\Actions\DecideFix;
use App\Models\Investigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DecisionController extends Controller
{
    public function approve(Request $request, Investigation $investigation, DecideFix $decide): RedirectResponse
    {
        $decide->approve($investigation, $request->user());

        return back();
    }

    public function reject(Request $request, Investigation $investigation, DecideFix $decide): RedirectResponse
    {
        $decide->reject($investigation, $request->user());

        return back();
    }
}
