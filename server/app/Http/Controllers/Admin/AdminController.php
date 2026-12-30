<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AdminController extends Controller
{
    public function kiosk(Request $request)
    {
        // Login to the Kiosk user
        Log::info('Kiosk login', ['user_id' => Auth::id(), 'ip' => $request->ip()]);
        Auth::loginUsingId(1, true);
        $request->session()->regenerate();

        // Redirect to the stripe page
        return redirect()->route('transactions.create');
    }
}
