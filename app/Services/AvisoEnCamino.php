<?php

namespace App\Services;

use App\Mail\PedidoEnCaminoMail;
use App\Models\Empresa;
use App\Models\Entrega;
use App\Models\Pedido;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Mail;
use Throwable;

final class AvisoEnCamino
{
    /**
     * @var list<string>
     */
    private const RELACIONES = [
        'empresa',
        'pedido.cliente',
        'repartidor',
        'vehiculo',
        'ruta.entregas.pedido',
    ];

    private const REDONDEO_MINUTOS = 5;

    /**
     * Estima la llegada desde la última parada cerrada de la ruta o, si no hay ninguna, desde la empresa.
     */
    public function llegadaEstimada(Entrega $entrega): ?CarbonInterface
    {
        $entrega->loadMissing(self::RELACIONES);

        $ultimaParada = $entrega->ruta?->entregas
            ->filter(fn (Entrega $parada): bool => $parada->estaFinalizada())
            ->sortByDesc('finalizada_at')
            ->first();

        $origen = $this->coordenadas($ultimaParada !== null ? $ultimaParada->pedido : $entrega->empresa);
        $destino = $this->coordenadas($entrega->pedido);

        if ($origen === null || $destino === null) {
            return null;
        }

        $tipoVehiculo = $entrega->vehiculo?->tipo;
        $minutos = RuteoCalles::calcular([$origen, $destino], $tipoVehiculo)['duracion_min']
            ?? PlanificadorRuta::estimarDuracionMin(
                PlanificadorRuta::distanciaKm($origen['lat'], $origen['lng'], $destino['lat'], $destino['lng']),
                0,
                $tipoVehiculo,
            );

        return now(config('app.zona_horaria_negocio'))
            ->addMinutes($minutos)
            ->ceilMinutes(self::REDONDEO_MINUTOS);
    }

    public function enviarAlCliente(Entrega $entrega, ?CarbonInterface $llegada): bool
    {
        $entrega->loadMissing(self::RELACIONES);

        $correo = $entrega->pedido?->cliente?->email;

        if (blank($correo)) {
            return false;
        }

        try {
            Mail::to($correo)->send(new PedidoEnCaminoMail($entrega, $llegada));
        } catch (Throwable $excepcion) {
            report($excepcion);

            return false;
        }

        return true;
    }

    public function enlaceWhatsapp(Entrega $entrega, ?CarbonInterface $llegada): string
    {
        $entrega->loadMissing(self::RELACIONES);

        return EnlaceWhatsapp::crear($entrega->pedido?->cliente?->telefono, sprintf(
            'Hola %s, tu pedido %s de %s va en camino.%s',
            $entrega->pedido?->cliente?->nombre,
            $entrega->pedido?->codigo,
            $entrega->empresa?->nombre,
            $llegada !== null ? " Llegada aproximada: {$llegada->format('H:i')} (puede variar según el tránsito)." : '',
        ));
    }

    /**
     * @return array{lat: float, lng: float}|null
     */
    private function coordenadas(Pedido|Empresa|null $lugar): ?array
    {
        if ($lugar?->latitud === null || $lugar->longitud === null) {
            return null;
        }

        return ['lat' => (float) $lugar->latitud, 'lng' => (float) $lugar->longitud];
    }
}
