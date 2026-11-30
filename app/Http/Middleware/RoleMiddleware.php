<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Guru;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $role = $request->session()->get('auth_role');

        if (! $role) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu.');
        }

        $akses = [$role];

        if ($role === 'guru') {
            $guru = Guru::find($request->session()->get('auth_id'));
            if ($guru) {
                $akses[] = $guru->jenis_guru === 'wali_kelas' ? 'guru_wali_kelas' : 'guru_mapel';
            }
        }

        if (count(array_intersect($akses, $roles)) === 0) {
            abort(403, 'Anda tidak memiliki hak akses ke halaman ini.');
        }

        return $next($request);
    }
}