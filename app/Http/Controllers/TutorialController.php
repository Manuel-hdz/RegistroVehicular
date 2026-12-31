<?php

namespace App\Http\Controllers;

use App\Models\PersonnelDocument;
use App\Support\Tutorials;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TutorialController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $canUpload = $user->role === 'superadmin';
        $missing = $canUpload ? array_filter(config('tutoriales.videos'), fn (string $slug) => ! Tutorials::uploaded($slug), ARRAY_FILTER_USE_KEY) : [];

        return view('tutorials.index', [
            'groups' => collect(Tutorials::for($user))->groupBy('area', true),
            'canUpload' => $canUpload,
            'missing' => $missing,
            'maxMb' => intdiv(PersonnelDocument::maxKilobytes(), 1024),
        ]);
    }

    /** Uno por petición: la pantalla los manda en fila para no rebasar el límite de subida del servidor. */
    public function store(Request $request): JsonResponse
    {
        $request->validate(['video' => ['required', 'file', 'mimetypes:video/mp4', 'max:'.PersonnelDocument::maxKilobytes()]], [
            'video.mimetypes' => 'El archivo debe ser un video MP4.',
            'video.max' => 'El video pesa más de lo permitido.',
            'video.uploaded' => 'El video no llegó completo o pesa más de lo permitido.',
        ]);
        $slug = pathinfo($request->file('video')->getClientOriginalName(), PATHINFO_FILENAME);
        if (! array_key_exists($slug, config('tutoriales.videos'))) {
            throw ValidationException::withMessages(['video' => 'El nombre del archivo no está en la lista de tutoriales.']);
        }
        abort_unless($request->file('video')->storeAs('tutoriales', $slug.'.mp4', 'local') !== false, 500, 'No se pudo guardar el video.');

        return response()->json(['titulo' => config('tutoriales.videos')[$slug]['titulo']]);
    }

    /** BinaryFileResponse atiende las peticiones por partes (Range), que Safari exige para reproducir. */
    public function video(Request $request, string $slug): BinaryFileResponse
    {
        $tutorial = config('tutoriales.videos')[$slug] ?? null;
        abort_unless($tutorial && Tutorials::uploaded($slug), 404);
        abort_unless(Tutorials::allows($request->user(), $tutorial), 403);

        return response()->file(Storage::disk('local')->path(Tutorials::path($slug)), ['Content-Type' => 'video/mp4', 'Cache-Control' => 'private, max-age=3600']);
    }
}
