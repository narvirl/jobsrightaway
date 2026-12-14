<?php

namespace App\Http\Controllers;

use App\Services\HelpCenter;
use Illuminate\View\View;

class HelpController extends Controller
{
    public function index(HelpCenter $helpCenter): View
    {
        return view('help.index', ['articles' => $helpCenter->all()]);
    }

    public function show(HelpCenter $helpCenter, string $slug): View
    {
        $article = $helpCenter->find($slug);

        abort_if($article === null, 404);

        return view('help.show', [
            'article' => $article,
            'others' => collect($helpCenter->all())->except($slug)->values(),
        ]);
    }
}
