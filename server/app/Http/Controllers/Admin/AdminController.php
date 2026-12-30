<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminController extends Controller
{
    public function kiosk(Request $request)
    {
        // Login to the Kiosk user
        Auth::loginUsingId(1, true);
        $request->session()->regenerate();

        // Redirect to the stripe page
        return redirect()->route('transactions.create');
    }
}
