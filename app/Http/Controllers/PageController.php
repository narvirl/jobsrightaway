<?php

namespace App\Http\Controllers;

use App\Services\HiringTrends;
use Illuminate\View\View;

class PageController extends Controller
{
    public function about(): View
    {
        return view('pages.about');
    }

    public function trends(HiringTrends $trends): View
    {
        return view('pages.trends', ['trends' => $trends->all()]);
    }

    public function contact(): View
    {
        return view('pages.contact');
    }

    public function privacy(): View
    {
        return view('pages.privacy');
    }

    public function terms(): View
    {
        return view('pages.terms');
    }
}
