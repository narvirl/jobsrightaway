<?php

namespace App\Http\Controllers;

use App\Models\JobListing;
use App\Services\SearchText;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class CompanyController extends Controller
{
    private const PER_PAGE = 36;

    public function index(Request $request): View
    {
        $validated = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $search = trim((string) ($validated['q'] ?? ''));
        $page = max(1, (int) $request->input('page', 1));

        $allItems = Cache::flexible('companies.index.'.sha1($search), [300, 3600], function () use ($search) {
            return JobListing::active()
                ->where('company', '!=', 'Confidential')
                ->when($search !== '', fn ($q) => $q->where('company', 'like', '%'.SearchText::withoutWildcards($search).'%'))
                ->selectRaw('company, count(*) as total, sum(case when work_mode = ? then 1 else 0 end) as remote_total, max(posted_at) as latest_post', ['remote'])
                ->groupBy('company')
                ->orderByDesc('total')
                ->get()
                ->map(fn ($row) => [
                    'company' => $row->company,
                    'total' => $row->total,
                    'remote_total' => $row->remote_total,
                    'latest_post' => $row->latest_post,
                ])
                ->all();
        });

        $companies = (new LengthAwarePaginator(
            collect(array_slice($allItems, ($page - 1) * self::PER_PAGE, self::PER_PAGE))
                ->map(fn ($item) => (object) $item),
            count($allItems),
            self::PER_PAGE,
            $page,
            ['path' => route('companies.index')]
        ))->withQueryString();

        return view('companies.index', ['companies' => $companies, 'search' => $search]);
    }
}
