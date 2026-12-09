<?php

namespace App\Http\Controllers;

use App\Models\DeviceLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Connecting the editor to an account without typing a password in the editor: the editor asks for a link, opens this site in the
 * browser, the person signs in here (or is already) and presses Authorize, and the editor collects its own token.
 */
class ConnectController extends Controller
{
    // ---- the editor (JSON) ----

    public function start(Request $r): JsonResponse
    {
        [$link, $device] = DeviceLink::start((string) $r->input('client', 'Ferrum editor'));
        $base = rtrim((string) config('app.url'), '/');

        return response()->json([
            'device_code' => $device,
            'user_code' => $link->user_code,
            'url' => $base.'/connect?code='.$link->user_code,
            'interval' => 2,
            'expires_in' => 600,
        ]);
    }

    public function poll(Request $r): JsonResponse
    {
        $link = DeviceLink::byDevice((string) $r->input('device_code'));
        if (! $link || $link->status === 'done') {
            return response()->json(['status' => 'expired'], 404);
        }
        if ($link->status === 'denied') {
            return response()->json(['status' => 'denied']);
        }
        if ($link->expired() && $link->status === 'pending') {
            return response()->json(['status' => 'expired']);
        }
        if ($link->status === 'approved') {
            $token = $link->collect();
            $u = $link->user;
            if (! $token || ! $u) {
                return response()->json(['status' => 'expired'], 404);
            }

            return response()->json(['status' => 'approved', 'token' => $token, 'user' => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email]]);
        }

        return response()->json(['status' => 'pending']);
    }

    // ---- the browser ----

    public function show(Request $r)
    {
        $link = DeviceLink::byCode((string) $r->query('code'));
        $state = ! $link ? 'unknown' : ($link->status !== 'pending' ? 'used' : ($link->expired() ? 'expired' : 'ready'));

        return view('pages.connect', ['link' => $link, 'state' => $state]);
    }

    public function decide(Request $r): RedirectResponse
    {
        $link = DeviceLink::byCode((string) $r->input('code'));
        if (! $link || $link->status !== 'pending' || $link->expired()) {
            return redirect()->route('connect', ['code' => $r->input('code')])->with('err', 'This request is no longer valid. Start again from the editor.');
        }
        if ($r->input('decision') === 'approve') {
            $link->approve($r->user());

            return redirect()->route('connect.done')->with('ok', 'Connected.');
        }
        $link->deny();

        return redirect()->route('connect.done')->with('info', 'Cancelled. The editor was not connected.');
    }

    public function done()
    {
        return view('pages.connect-done');
    }
}
