<?php

namespace App\Http\Controllers;

use App\Services\SystemMapService;
use Illuminate\Http\Request;

/**
 * Página interactiva que explica la arquitectura del sistema:
 * rutas, controladores, servicios, modelos, vistas y flujos.
 */
class SystemMapController extends Controller
{
    public function index(Request $request, SystemMapService $service)
    {
        $map = $service->data($request->boolean('refresh'));

        return view('system-map.index', compact('map'));
    }
}
