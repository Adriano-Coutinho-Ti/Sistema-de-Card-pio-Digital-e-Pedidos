<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\LgpdConsentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PrivacyPreferenceController extends Controller
{
    public function __construct(private LgpdConsentService $consents) {}

    public function show(): View
    {
        return view('privacy.cookies');
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $choice = $request->validate(['choice' => ['required', 'in:all,reject,selected']])['choice'];
        $analytics = $choice === 'all' || ($choice === 'selected' && $request->boolean('analytics'));
        $marketing = $choice === 'all' || ($choice === 'selected' && $request->boolean('marketing'));

        $response = $request->expectsJson()
            ? response()->json(['analytics' => $analytics, 'marketing' => $marketing])
            : back()->with('success', 'Preferências de cookies salvas.');

        return $response->withCookie(cookie(LgpdConsentService::COOKIE,
            $this->consents->saveCookieChoice($request, $analytics, $marketing), 60 * 24 * 180));
    }

    /** Um clique no e-mail. A assinatura do link é conferida pelo middleware "signed". */
    public function unsubscribe(Request $request, string $token): View
    {
        $user = User::where('marketing_unsubscribe_token', $token)->first();

        if ($user !== null) {
            $this->consents->revokeMarketing($request, $user);
            $request->session()->now('success', 'Você saiu da lista de marketing.');
        }

        return view('privacy.unsubscribed', ['found' => $user !== null]);
    }
}
