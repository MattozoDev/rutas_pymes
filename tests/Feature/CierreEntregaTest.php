<?php

namespace Tests\Feature;

use App\Enums\EstadoEntrega;
use App\Models\Entrega;
use App\Services\CierreEntrega;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CierreEntregaTest extends TestCase
{
    public function test_marca_en_camino_una_sola_vez_aunque_se_pulse_dos_veces(): void
    {
        $entrega = $this->entregaGuardada(EstadoEntrega::Asignada);
        $copiaDesactualizada = Entrega::query()->findOrFail($entrega->id);
        $cierreEntrega = app(CierreEntrega::class);

        $this->assertTrue($cierreEntrega->marcarEnCamino($entrega));
        $this->assertFalse($cierreEntrega->marcarEnCamino($copiaDesactualizada));
        $this->assertSame(EstadoEntrega::EnCamino, $entrega->refresh()->estado);
    }

    #[TestWith([EstadoEntrega::Entregada])]
    #[TestWith([EstadoEntrega::NoEntregada])]
    public function test_no_reabre_una_entrega_cerrada(EstadoEntrega $estado): void
    {
        $entrega = $this->entregaGuardada($estado);

        $this->assertFalse(app(CierreEntrega::class)->marcarEnCamino($entrega));
        $this->assertSame($estado, $entrega->refresh()->estado);
    }

    /**
     * Las migraciones usan SQL propio de PostgreSQL; aquí basta con las columnas que lee el servicio.
     */
    private function entregaGuardada(EstadoEntrega $estado): Entrega
    {
        Schema::create('rutas', fn (Blueprint $tabla) => $tabla->uuid('id')->primary());
        Schema::create('entregas', function (Blueprint $tabla): void {
            $tabla->uuid('id')->primary();
            $tabla->uuid('ruta_id')->nullable();
            $tabla->string('estado');
            $tabla->timestamps();
        });

        $entrega = (new Entrega)->forceFill(['id' => (string) Str::uuid(), 'estado' => $estado]);
        $entrega->save();

        return $entrega;
    }
}
