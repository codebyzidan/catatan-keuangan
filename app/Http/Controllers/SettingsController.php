<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function show(Request $request): View
    {
        $currentSessionId = $request->session()->getId();

        $sessions = DB::table('sessions')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('last_activity')
            ->get()
            ->map(fn (object $session) => (object) [
                'id' => $session->id,
                'ip_address' => $session->ip_address,
                'device' => $this->deviceLabel($session->user_agent),
                'last_active' => Carbon::createFromTimestamp($session->last_activity, config('app.timezone')),
                'is_current' => $session->id === $currentSessionId,
            ]);

        return view('pages.settings.show', [
            'sessions' => $sessions,
        ]);
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->forceFill([
            'password' => $request->validated('password'),
            'must_change_password' => false,
            'remember_token' => null,
        ])->save();

        DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        return redirect()
            ->route('settings.show')
            ->with('success', 'Password diperbarui. Perangkat lain perlu masuk kembali.');
    }

    public function destroySession(Request $request, string $session): RedirectResponse
    {
        $deleted = DB::table('sessions')
            ->where('user_id', $request->user()->id)
            ->where('id', $session)
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        return back()->with(
            'success',
            $deleted > 0 ? 'Sesi perangkat diakhiri.' : 'Sesi tidak ditemukan atau sedang digunakan.'
        );
    }

    public function destroyOtherSessions(Request $request): RedirectResponse
    {
        DB::table('sessions')
            ->where('user_id', $request->user()->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        return back()->with('success', 'Semua sesi perangkat lain telah diakhiri.');
    }

    private function deviceLabel(?string $userAgent): string
    {
        if (! $userAgent) {
            return 'Perangkat tidak dikenal';
        }

        $browser = match (true) {
            str_contains($userAgent, 'Edg') => 'Edge',
            str_contains($userAgent, 'Firefox') => 'Firefox',
            str_contains($userAgent, 'Chrome') => 'Chrome',
            str_contains($userAgent, 'Safari') => 'Safari',
            default => 'Browser lain',
        };

        $platform = match (true) {
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'iPhone'), str_contains($userAgent, 'iPad') => 'iOS',
            str_contains($userAgent, 'Mac OS X') => 'macOS',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => 'Perangkat lain',
        };

        return $browser.' · '.$platform;
    }
}
