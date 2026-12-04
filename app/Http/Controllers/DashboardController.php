<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller {
    public function index(Request $request) {
        if ($request->user()->isLeader()) {
            return redirect()->route('leader.dashboard');
        }

        return $request->user()->isAdmin()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('tickets.index');
    }
}
