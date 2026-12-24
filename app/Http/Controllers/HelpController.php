<?php

namespace App\Http\Controllers;

use App\Services\HelpCenter;
use Illuminate\View\View;

class HelpController extends Controller
{
    public function index(HelpCenter $helpCenter): View
    {
        return view('help.index', [
            'articles' => $helpCenter->all(),
            'guides' => $helpCenter->byTopic(HelpCenter::TOPIC_CAREER),
            'siteHelp' => $helpCenter->byTopic(HelpCenter::TOPIC_SITE),
        ]);
    }

    public function show(HelpCenter $helpCenter, string $slug): View
    {
        $article = $helpCenter->find($slug);

        abort_if($article === null, 404);

        return view('help.show', [
            'article' => $article,
            'others' => collect($helpCenter->byTopic($article['topic']))->except($slug)->values(),
        ]);
    }
}
