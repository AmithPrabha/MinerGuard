<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMinerRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MinerController extends Controller
{
    public function index(Request $request): View
    {
        return view('miners.index', ['miners' => $request->user()->miners()->latest('id')->paginate(15)]);
    }

    public function store(StoreMinerRequest $request): RedirectResponse
    {
        $miner = $request->user()->miners()->create($request->validated());

        return to_route('miners.show', $miner)->with('status', 'Miner added.');
    }

    public function show(Request $request, string $minerId): View
    {
        $miner = $request->user()->miners()->findOrFail($minerId);
        Gate::authorize('view', $miner);

        return view('miners.show', compact('miner'));
    }
}
