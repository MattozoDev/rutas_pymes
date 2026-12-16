<?php

namespace Tests\Feature;

use App\Mail\PedidoEnCaminoMail;
use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Entrega;
use App\Models\Pedido;
use App\Models\Repartidor;
use App\Models\Ruta;
use App\Models\Vehiculo;
use App\Services\AvisoEnCamino;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class AvisoEnCaminoTest extends TestCase
{
    private const URL_RUTEO = 'routing.openstreetmap.de/*';

    public function test_estima_la_llegada_desde_la_empresa_en_hora_local_redondeada_a_cinco_minutos(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 15:00', 'America/Santiago'));
        $this->fingirRuteo(segundos: 701);

        $llegada = (new AvisoEnCamino)->llegadaEstimada($this->entrega());

        $this->assertSame('15:15', $llegada?->format('H:i'));
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/-70.646000,-33.459800;-70.609300,-33.431400'));
    }

    public function test_estima_la_llegada_desde_la_ultima_parada_cerrada(): void
    {
        $this->fingirRuteo(segundos: 300);
        $entrega = $this->entrega([
            $this->paradaCerrada(-33.4000, -70.6000, '2026-12-15 14:50'),
            $this->paradaCerrada(-33.5000, -70.7000, '2026-12-15 14:20'),
        ]);

        (new AvisoEnCamino)->llegadaEstimada($entrega);

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/-70.600000,-33.400000;-70.609300,-33.431400'));
    }

    public function test_usa_la_distancia_en_linea_recta_si_falla_el_ruteo(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 15:00', 'America/Santiago'));
        Http::preventStrayRequests();
        Http::fake([self::URL_RUTEO => Http::response('error', 503)]);

        $llegada = (new AvisoEnCamino)->llegadaEstimada($this->entrega());

        $this->assertSame('15:15', $llegada?->format('H:i'));
    }

    public function test_no_estima_la_llegada_si_el_pedido_no_tiene_coordenadas(): void
    {
        Http::preventStrayRequests();
        $entrega = $this->entrega();
        $entrega->pedido->latitud = null;

        $this->assertNull((new AvisoEnCamino)->llegadaEstimada($entrega));
    }

    public function test_envia_el_correo_al_cliente(): void
    {
        Mail::fake();
        $llegada = Carbon::parse('2026-12-15 15:15');

        $this->assertTrue((new AvisoEnCamino)->enviarAlCliente($this->entrega(), $llegada));

        Mail::assertSent(PedidoEnCaminoMail::class, fn (PedidoEnCaminoMail $correo): bool => $correo->hasTo('ana@example.com')
            && $correo->llegada === $llegada);
    }

    public function test_no_envia_correo_si_el_cliente_no_tiene_email(): void
    {
        Mail::fake();
        $entrega = $this->entrega();
        $entrega->pedido->cliente->email = null;

        $this->assertFalse((new AvisoEnCamino)->enviarAlCliente($entrega, null));

        Mail::assertNothingSent();
    }

    public function test_reporta_el_error_y_continua_si_falla_el_envio(): void
    {
        Exceptions::fake();
        Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP caído'));

        $this->assertFalse((new AvisoEnCamino)->enviarAlCliente($this->entrega(), null));

        Exceptions::assertReported(RuntimeException::class);
    }

    public function test_el_correo_muestra_la_hora_aproximada(): void
    {
        $correo = new PedidoEnCaminoMail($this->entrega(), Carbon::parse('2026-12-15 15:15'));

        $correo->assertHasSubject('Tu pedido PED-001 va en camino');
        $correo->assertSeeInOrderInHtml(['Ana Pérez', 'PED-001', 'Almacén Sur', 'Llegada aproximada', '15:15', 'Av. Providencia 100']);
    }

    public function test_el_correo_omite_la_hora_si_no_hay_estimacion(): void
    {
        $correo = new PedidoEnCaminoMail($this->entrega(), null);

        $correo->assertSeeInHtml('va en camino');
        $correo->assertDontSeeInHtml('Llegada aproximada');
    }

    public function test_el_enlace_de_whatsapp_incluye_telefono_chileno_y_hora(): void
    {
        $enlace = (new AvisoEnCamino)->enlaceWhatsapp($this->entrega(), Carbon::parse('2026-12-15 15:15'));

        $this->assertStringStartsWith('https://wa.me/56912345678?text=', $enlace);
        $this->assertStringContainsString('pedido PED-001 de Almacén Sur va en camino. Llegada aproximada: 15:15', rawurldecode($enlace));
    }

    private function fingirRuteo(int $segundos): void
    {
        Http::preventStrayRequests();
        Http::fake([self::URL_RUTEO => Http::response(['code' => 'Ok', 'routes' => [['distance' => 5000, 'duration' => $segundos]]])]);
    }

    /**
     * Las migraciones usan SQL propio de PostgreSQL, por eso los modelos se arman en memoria.
     *
     * @param  list<Entrega>  $paradasCerradas
     */
    private function entrega(array $paradasCerradas = []): Entrega
    {
        $cliente = (new Cliente)->forceFill(['nombre' => 'Ana Pérez', 'email' => 'ana@example.com', 'telefono' => '9 1234 5678']);
        $pedido = (new Pedido)->forceFill([
            'codigo' => 'PED-001',
            'direccion_entrega' => 'Av. Providencia 100',
            'comuna' => 'Providencia',
            'latitud' => -33.4314,
            'longitud' => -70.6093,
        ])->setRelation('cliente', $cliente);

        $entrega = new Entrega;

        return $entrega
            ->setRelation('pedido', $pedido)
            ->setRelation('empresa', (new Empresa)->forceFill(['nombre' => 'Almacén Sur', 'latitud' => -33.4598, 'longitud' => -70.6460]))
            ->setRelation('repartidor', (new Repartidor)->forceFill(['nombre' => 'Luis Soto']))
            ->setRelation('vehiculo', (new Vehiculo)->forceFill(['tipo' => 'auto']))
            ->setRelation('ruta', (new Ruta)->setRelation('entregas', new Collection($paradasCerradas)));
    }

    private function paradaCerrada(float $latitud, float $longitud, string $finalizadaAt): Entrega
    {
        return (new Entrega)
            ->forceFill(['estado' => 'entregada', 'finalizada_at' => $finalizadaAt])
            ->setRelation('pedido', (new Pedido)->forceFill(['latitud' => $latitud, 'longitud' => $longitud]));
    }
}
