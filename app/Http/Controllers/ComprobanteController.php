<?php

namespace App\Http\Controllers;

use App\Models\Comprobante;
use App\Services\ComprobanteDigital;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ComprobanteController extends Controller
{
    public function __construct(private ComprobanteDigital $comprobanteDigital) {}

    public function show(Comprobante $comprobante): View
    {
        Gate::authorize('view', $comprobante);

        return $this->documento(
            $comprobante->load(ComprobanteDigital::RELACIONES),
            $this->comprobanteDigital->vencimientoEnlace(),
            esVistaPublica: false,
        );
    }

    public function publico(Request $request, string $comprobante): View
    {
        $registro = Comprobante::query()
            ->withoutGlobalScopes()
            ->with(ComprobanteDigital::RELACIONES)
            ->findOrFail($comprobante);

        return $this->documento($registro, $this->vencimientoVigente($request, $registro), esVistaPublica: true);
    }

    public function evidencia(Request $request, string $comprobante): StreamedResponse
    {
        $registro = Comprobante::query()->withoutGlobalScopes()->findOrFail($comprobante);

        $this->vencimientoVigente($request, $registro);

        abort_if($registro->evidencia_path === null || ! Storage::exists($registro->evidencia_path), 404);

        return Storage::response($registro->evidencia_path);
    }

    /**
     * La vista pública conserva el vencimiento del enlace abierto, para que visitarla no lo renueve.
     */
    private function vencimientoVigente(Request $request, Comprobante $comprobante): CarbonInterface
    {
        if ($request->has('expires')) {
            return Carbon::createFromTimestamp($request->integer('expires'));
        }

        $vence = $this->comprobanteDigital->vencimientoEnlaceSinFecha($comprobante);

        if ($vence === null || $vence->isPast()) {
            throw new InvalidSignatureException;
        }

        return $vence;
    }

    private function documento(Comprobante $comprobante, CarbonInterface $vence, bool $esVistaPublica): View
    {
        return view('comprobantes.documento', [
            'comprobante' => $comprobante,
            'esVistaPublica' => $esVistaPublica,
            'vence' => $vence,
            'urlPublica' => $this->comprobanteDigital->urlPublica($comprobante, $vence),
            'urlEvidencia' => $this->comprobanteDigital->urlEvidencia($comprobante, $vence),
            'codigoVerificacion' => $this->comprobanteDigital->codigoVerificacion($comprobante),
            'enlaceWhatsapp' => $this->comprobanteDigital->enlaceWhatsapp($comprobante, $vence),
        ]);
    }
}
