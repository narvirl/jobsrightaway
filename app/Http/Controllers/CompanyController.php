<?php

namespace App\Http\Controllers;

use App\Models\JobListing;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? '');

        $companies = JobListing::active()
            ->where('company', '!=', 'Confidential')
            ->when($search !== '', fn ($query) => $query->where('company', 'like', "%{$search}%"))
            ->selectRaw('company, count(*) as total, sum(case when work_mode = ? then 1 else 0 end) as remote_total, max(posted_at) as latest_post', ['remote'])
            ->groupBy('company')
            ->orderByDesc('total')
            ->paginate(36)
            ->withQueryString();

        return view('companies.index', ['companies' => $companies, 'search' => $search]);
    }
}
