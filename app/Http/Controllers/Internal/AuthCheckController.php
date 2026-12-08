<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AuthCheckController extends Controller
{
    /**
     * Endpoint interno usado por nginx (auth_request) para validar la sesion
     * de Laravel y comunicar la identidad al backend Rust via cabeceras.
     */
    public function check(Request $request)
    {
        $ip = $request->ip();
        $fromLoopback = in_array($ip, ['127.0.0.1', '::1'], true);

        $expected = (string) env('INTERNAL_AUTH_TOKEN', '');
        $provided = (string) $request->header('X-Internal-Token', '');
        $tokenOk = $expected !== '' && hash_equals($expected, $provided);

        if (! $fromLoopback && ! $tokenOk) {
            abort(403);
        }

        $user = $request->user();

        if (! $user) {
            return response('', 401);
        }

        return response('', 200)->withHeaders([
            'X-User-Id' => (string) $user->id,
            'X-User-Name' => Str::ascii((string) $user->name),
            'X-User-Role' => (string) $user->role,
            'X-Company-Id' => (string) ($user->company_id ?? ''),
        ]);
    }
}
