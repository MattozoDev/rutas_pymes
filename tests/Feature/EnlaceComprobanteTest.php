<?php

namespace Tests\Feature;

use App\Mail\ComprobanteEntregaMail;
use App\Models\Comprobante;
use App\Services\ComprobanteDigital;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

class EnlaceComprobanteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-15 15:00', 'America/Santiago'));
    }

    public function test_el_enlace_publico_funciona_hasta_que_vence(): void
    {
        $url = app(ComprobanteDigital::class)->urlPublica($this->comprobante());

        $this->travel(29)->days();
        $this->get($url)->assertOk()->assertSee('C-0001')->assertSee('Enlace disponible hasta el 14/01/2027');

        $this->travel(2)->days();
        $this->get($url)->assertForbidden()->assertSee('Este enlace ya no está disponible')->assertDontSee('C-0001');
    }

    public function test_abrir_el_enlace_no_renueva_su_vencimiento(): void
    {
        $url = app(ComprobanteDigital::class)->urlPublica($this->comprobante());

        $this->travel(29)->days();

        $this->get($url)->assertViewHas('urlPublica', $url);
    }

    public function test_la_foto_vence_junto_con_el_enlace(): void
    {
        Storage::fake();
        Storage::put('evidencias/foto.jpg', 'contenido');
        $url = app(ComprobanteDigital::class)->urlEvidencia($this->comprobante());

        $this->get($url)->assertOk();

        $this->travel(31)->days();
        $this->get($url)->assertForbidden();
    }

    public function test_un_enlace_antiguo_sin_fecha_vence_desde_la_emision(): void
    {
        Storage::fake();
        Storage::put('evidencias/foto.jpg', 'contenido');
        $parametros = ['comprobante' => $this->comprobante()->id];
        $enlace = URL::signedRoute('comprobantes.publico', $parametros);
        $foto = URL::signedRoute('comprobantes.evidencia', $parametros);

        $this->get($enlace)->assertOk();
        $this->get($foto)->assertOk();

        $this->travel(31)->days();
        $this->get($enlace)->assertForbidden();
        $this->get($foto)->assertForbidden();
    }

    public function test_rechaza_un_enlace_con_el_vencimiento_alterado(): void
    {
        $url = app(ComprobanteDigital::class)->urlPublica($this->comprobante());
        $alterado = preg_replace('/expires=\d+/', 'expires='.now()->addYear()->timestamp, $url);

        $this->get($alterado)->assertForbidden();
    }

    public function test_el_aviso_de_privacidad_es_publico(): void
    {
        $this->get(route('privacidad'))
            ->assertOk()
            ->assertSee('Aviso de privacidad')
            ->assertSee('vence a los 30 días');
    }

    public function test_la_pantalla_de_ingreso_enlaza_el_aviso_de_privacidad(): void
    {
        $this->get(route('filament.admin.auth.login'))->assertOk()->assertSee(route('privacidad'));
    }

    public function test_el_correo_del_comprobante_informa_el_plazo_y_el_aviso_de_privacidad(): void
    {
        $correo = new ComprobanteEntregaMail($this->comprobante(), 'https://example.com/c/1');

        $correo->assertSeeInHtml('disponible por 30 días');
        $correo->assertSeeInHtml(route('privacidad'));
    }

    /**
     * Las migraciones usan SQL propio de PostgreSQL; aquí basta con las columnas que lee el controlador.
     */
    private function comprobante(): Comprobante
    {
        Schema::create('comprobantes', function (Blueprint $tabla): void {
            $tabla->uuid('id')->primary();
            foreach (['empresa_id', 'pedido_id', 'repartidor_id', 'entrega_id', 'motivo_no_entrega', 'observaciones', 'receptor_nombre', 'enviado_a'] as $columna) {
                $tabla->string($columna)->nullable();
            }
            $tabla->string('codigo');
            $tabla->string('resultado');
            $tabla->string('evidencia_path')->nullable();
            $tabla->timestamp('emitido_at');
            $tabla->timestamp('enviado_cliente_at')->nullable();
            $tabla->timestamp('created_at')->nullable();
        });

        $comprobante = (new Comprobante)->forceFill([
            'id' => (string) Str::uuid(),
            'codigo' => 'C-0001',
            'resultado' => 'entregado',
            'evidencia_path' => 'evidencias/foto.jpg',
            'emitido_at' => now(),
        ]);
        $comprobante->save();

        return $comprobante;
    }
}
