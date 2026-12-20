<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AshMirror\SaveAdsRequest;
use App\Services\AshMirror\MirrorAds;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AshMirrorController extends Controller
{
    public function index(MirrorAds $ads): Response
    {
        return Inertia::render('Admin/AshMirror/Index', ['ads' => $ads->get()]);
    }

    public function updateAds(SaveAdsRequest $request, MirrorAds $ads): RedirectResponse
    {
        $ads->save($request->validated());

        return back()->with('success', 'Saved. Phones pick this up the next time AshMirror is opened online.');
    }
}
