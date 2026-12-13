<?php

namespace App\Modulos\Tic\Backend\Controladores;

use App\Modulos\Tic\Backend\Modelos\Articulo;
use App\Modulos\Tic\Backend\Servicios\Motor\PlataformaTiPermisos;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * TIC · Biblioteca de manuales, guías, preguntas frecuentes y políticas por proceso.
 */
class ConocimientoControlador extends Controller
{
    public const TIPOS = [
        'manual' => ['label' => 'Manual', 'icon' => 'fas fa-book'],
        'guia' => ['label' => 'Guía rápida', 'icon' => 'fas fa-route'],
        'faq' => ['label' => 'Pregunta frecuente', 'icon' => 'fas fa-circle-question'],
        'politica' => ['label' => 'Política', 'icon' => 'fas fa-scale-balanced'],
    ];

    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Permisos (PlataformaTiPermisos; admin y owner pasan todo): leer = quien puede pedir ayuda a TI o es del equipo;
     * gestionar (escribir y ver borradores) = equipo de TI (tic-admin, tic-gestionar).
     */
    protected function puede(string $que): bool
    {
        $p = new PlataformaTiPermisos(auth()->user());

        return $que === 'gestionar' ? $p->esEquipo() : ($p->esEquipo() || $p->tiene('tic-solicitar'));
    }

    protected function autorizar(string $que): void
    {
        abort_unless($this->puede($que), 403, 'No tienes permiso para esta opción de TIC.');
    }

    public function index(Request $request)
    {
        $this->autorizar('leer');
        $q = trim((string) $request->query('q'));
        $arts = Articulo::query()->with('autor')
            ->when(! $this->puede('gestionar'), fn ($w) => $w->where('TIAR_ESTADO', 'publicado'))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('TIAR_TITULO', 'ilike', "%$q%")->orWhere('TIAR_RESUMEN', 'ilike', "%$q%")->orWhere('TIAR_CONTENIDO', 'ilike', "%$q%")))
            ->orderByDesc('TIAR_FECHAMODIFICADO')->orderByDesc('TIAR_ID')->get();

        return view('tic::conocimiento.index', [
            'arts' => $arts, 'q' => $q, 'tipos' => self::TIPOS, 'procesos' => collect(config('areas.domains')), 'gestiona' => $this->puede('gestionar'),
            'populares' => $arts->sortByDesc('TIAR_VISTAS')->take(5),
        ]);
    }

    public function show(Articulo $articulo)
    {
        $this->autorizar('leer');
        abort_unless($articulo->TIAR_ESTADO === 'publicado' || $this->puede('gestionar'), 404);
        $articulo->increment('TIAR_VISTAS');
        $relacionados = Articulo::query()->where('TIAR_ID', '!=', $articulo->TIAR_ID)->where('TIAR_ESTADO', 'publicado')
            ->where('TIAR_PROCESO', $articulo->TIAR_PROCESO)->limit(4)->get();

        return view('tic::conocimiento.show', [
            'a' => $articulo, 'html' => Str::markdown((string) $articulo->TIAR_CONTENIDO, ['html_input' => 'escape', 'allow_unsafe_links' => false]),
            'tipos' => self::TIPOS, 'procesos' => collect(config('areas.domains')), 'relacionados' => $relacionados, 'gestiona' => $this->puede('gestionar'),
        ]);
    }

    public function create()
    {
        $this->autorizar('gestionar');

        return view('tic::conocimiento.form', ['a' => new Articulo(['TIAR_TIPO' => 'manual', 'TIAR_ESTADO' => 'publicado']), 'tipos' => self::TIPOS, 'dominios' => config('areas.domains')]);
    }

    public function edit(Articulo $articulo)
    {
        $this->autorizar('gestionar');

        return view('tic::conocimiento.form', ['a' => $articulo, 'tipos' => self::TIPOS, 'dominios' => config('areas.domains')]);
    }

    public function store(Request $request)
    {
        return $this->guardar($request, new Articulo(['USER_ID' => auth()->id()]));
    }

    public function update(Request $request, Articulo $articulo)
    {
        return $this->guardar($request, $articulo);
    }

    /** Vista previa del texto Markdown mientras se escribe. */
    public function vistaPrevia(Request $request)
    {
        $this->autorizar('gestionar');

        return response()->json(['html' => Str::markdown((string) $request->input('texto'), ['html_input' => 'escape', 'allow_unsafe_links' => false])]);
    }

    public function archivo(Articulo $articulo)
    {
        $this->autorizar('leer');
        abort_unless($articulo->TIAR_ARCHIVO && disco_archivos()->exists($articulo->TIAR_ARCHIVO), 404);

        return disco_archivos()->response($articulo->TIAR_ARCHIVO, $articulo->TIAR_ARCHIVONOMBRE ?: 'adjunto');
    }

    protected function guardar(Request $request, Articulo $a)
    {
        $this->autorizar('gestionar');
        $data = $request->validate([
            'TIAR_TITULO' => ['required', 'string', 'max:200'],
            'TIAR_RESUMEN' => ['nullable', 'string', 'max:400'],
            'TIAR_CONTENIDO' => ['nullable', 'string', 'max:200000'],
            'TIAR_TIPO' => ['required', 'in:'.implode(',', array_keys(self::TIPOS))],
            'TIAR_PROCESO' => ['nullable', 'string', 'max:40'],
            'TIAR_ESTADO' => ['required', 'in:borrador,publicado'],
            'archivo' => ['nullable', 'file', 'max:51200', 'mimes:pdf,mp4,webm,png,jpg,jpeg,docx,xlsx,pptx'],
        ], [
            'TIAR_TITULO.required' => 'Ponle un título al artículo.',
            'archivo.max' => 'El archivo pesa más de 50 MB.',
            'archivo.mimes' => 'Ese tipo de archivo no se puede subir: usa PDF, video, Word, Excel, PowerPoint o imagen.',
        ]);
        // Debe tener algo que leer: el archivo (nuevo o el que ya tenía) o el texto
        if (! $request->hasFile('archivo') && ! $a->TIAR_ARCHIVO && trim((string) ($data['TIAR_CONTENIDO'] ?? '')) === '') {
            throw ValidationException::withMessages(['contenido' => 'Sube un archivo o escribe los pasos para poder guardar.']);
        }
        if ($request->hasFile('archivo')) {
            $f = $request->file('archivo');
            $data['TIAR_ARCHIVO'] = $f->store('tic/conocimiento', config('filesystems.archivos'));
            $data['TIAR_ARCHIVONOMBRE'] = $f->getClientOriginalName();
        }
        $a->fill(collect($data)->except('archivo')->all())->save();
        flash_alert('Artículo guardado.', 'success');

        return redirect()->route('tic.conocimiento.show', $a->TIAR_ID);
    }
}
