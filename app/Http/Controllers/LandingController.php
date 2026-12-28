<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LandingController extends Controller
{
    /**
     * Halaman pembuka (publik): ditampilkan sebelum login.
     * Yang sudah login langsung dilewatkan ke halaman utama sesuai role-nya.
     */
    public function index(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('home');
        }

        return view('landing');
    }
}
