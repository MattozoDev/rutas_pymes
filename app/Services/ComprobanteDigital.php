<?php

namespace App\Services;

use App\Mail\ComprobanteEntregaMail;
use App\Models\Comprobante;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

final class ComprobanteDigital
{
    /**
     * @var list<string>
     */
    public const RELACIONES = [
        'empresa',
        'pedido.cliente',
        'repartidor',
        'entrega.vehiculo',
    ];

    public function vencimientoEnlace(): CarbonInterface
    {
        return now()->addDays(config('app.dias_enlace_comprobante'));
    }

    /**
     * Los enlaces enviados antes de que existiera el vencimiento se cuentan desde la emisión.
     */
    public function vencimientoEnlaceSinFecha(Comprobante $comprobante): ?CarbonInterface
    {
        return $comprobante->emitido_at?->copy()->addDays(config('app.dias_enlace_comprobante'));
    }

    public function urlPublica(Comprobante $comprobante, ?CarbonInterface $vence = null): string
    {
        return URL::temporarySignedRoute(
            'comprobantes.publico',
            $vence ?? $this->vencimientoEnlace(),
            ['comprobante' => $comprobante->id],
        );
    }

    public function urlEvidencia(Comprobante $comprobante, ?CarbonInterface $vence = null): ?string
    {
        if ($comprobante->evidencia_path === null) {
            return null;
        }

        return URL::temporarySignedRoute(
            'comprobantes.evidencia',
            $vence ?? $this->vencimientoEnlace(),
            ['comprobante' => $comprobante->id],
        );
    }

    public function codigoVerificacion(Comprobante $comprobante): string
    {
        $huella = hash_hmac('sha256', implode('|', [
            $comprobante->id,
            $comprobante->codigo,
            $comprobante->resultado?->value,
            $comprobante->receptor_nombre,
            $comprobante->emitido_at?->toIso8601String(),
        ]), (string) config('app.key'));

        return strtoupper(substr($huella, 0, 4).'-'.substr($huella, 4, 4));
    }

    public function enlaceWhatsapp(Comprobante $comprobante, ?CarbonInterface $vence = null): string
    {
        $texto = sprintf(
            'Hola %s, %s ha registrado la entrega de tu pedido %s (%s). Revisa tu comprobante %s aquí: %s',
            $comprobante->pedido?->cliente?->nombre,
            $comprobante->empresa?->nombre,
            $comprobante->pedido?->codigo,
            mb_strtolower((string) $comprobante->resultado?->getLabel()),
            $comprobante->codigo,
            $this->urlPublica($comprobante, $vence),
        );

        return EnlaceWhatsapp::crear($comprobante->pedido?->cliente?->telefono, $texto);
    }

    public function enviarAlCliente(Comprobante $comprobante, ?string $correo = null): bool
    {
        $correo ??= $comprobante->pedido?->cliente?->email;

        if (blank($correo)) {
            return false;
        }

        Mail::to($correo)->send(new ComprobanteEntregaMail($comprobante, $this->urlPublica($comprobante)));

        $comprobante->forceFill([
            'enviado_cliente_at' => now(),
            'enviado_a' => $correo,
        ])->save();

        return true;
    }
}
