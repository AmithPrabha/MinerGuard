<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePoolRequest;
use App\Services\PoolUpdateService;
use Illuminate\Http\RedirectResponse;

class MinerPoolController extends Controller
{
    public function __invoke(UpdatePoolRequest $request, string $minerId, PoolUpdateService $service): RedirectResponse
    {
        $changed = $service->update($request->user(), $minerId, $request->validated('pool_url'), $request->ip());

        return to_route('miners.show', $minerId)->with('status', $changed ? 'Stored pool configuration updated.' : 'The stored pool already matches.');
    }
}
