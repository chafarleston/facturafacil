<?php

namespace Tests\MySQL\Preventas;

use App\Http\Middleware\SystemLock;
use App\Models\CashRegister;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\Preventa;
use App\Models\Product;
use App\Models\User;
use App\Services\PreventaNumberService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PreventaStateTest extends TestCase
{
    use DatabaseTransactions;

    private Company $company;
    private User $user;
    private Product $product;
    private CashRegister $cashRegister;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(SystemLock::class);

        $this->company = Company::create([
            'ruc' => '20100000001',
            'razon_social' => 'Empresa Preventas E2E',
            'estado' => 'ACTIVO',
        ]);
        $this->company->is_main = true;
        $this->company->save();
        Company::clearCache();

        $this->user = User::create([
            'name' => 'Admin Preventas',
            'email' => 'preventas.e2e@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'company_id' => $this->company->id,
        ]);

        $this->product = Product::create([
            'company_id' => $this->company->id,
            'codigo' => 'PREV-001',
            'descripcion' => 'Producto Preventa',
            'precio' => 118,
            'igv_percent' => 18,
            'stock' => 100,
            'estado' => 'ACTIVO',
        ]);

        $this->cashRegister = CashRegister::create([
            'company_id' => $this->company->id,
            'user_id' => $this->user->id,
            'monto_apertura' => 0,
            'estado' => 'ABIERTA',
            'fecha_apertura' => now(),
        ]);
    }

    public function test_no_se_convierte_una_cotizacion_rechazada(): void
    {
        $quote = $this->createPreventa('cotizacion', 'RECHAZADO');

        $response = $this->actingAs($this->user)
            ->post(route('preventas.convert', $quote->id));

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertSame(0, $quote->children()->count());
        $this->assertSame('RECHAZADO', $quote->fresh()->estado);
    }

    public function test_una_cotizacion_convertida_no_se_edita_ni_elimina_ni_duplica(): void
    {
        $quote = $this->createPreventa('cotizacion', 'APROBADO');

        $this->actingAs($this->user)
            ->post(route('preventas.convert', $quote->id))
            ->assertRedirect();

        $this->assertSame(1, $quote->children()->count());

        $this->actingAs($this->user)
            ->post(route('preventas.convert', $quote->id))
            ->assertRedirect(route('preventas.show', $quote->children()->first()));

        $this->assertSame(1, $quote->children()->count());

        $this->actingAs($this->user)
            ->put(route('preventas.update', $quote->id), [])
            ->assertRedirect(route('preventas.show', $quote))
            ->assertSessionHas('error');

        $this->actingAs($this->user)
            ->delete(route('preventas.destroy', $quote->id))
            ->assertRedirect(route('preventas.show', $quote))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('preventas', ['id' => $quote->id]);
    }

    public function test_no_se_factura_un_pedido_cancelado(): void
    {
        $order = $this->createPreventa('pedido', 'CANCELADO');

        $response = $this->actingAs($this->user)
            ->post(route('preventas.invoice', $order->id), [
                'document_type' => 'NV',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertNull($order->fresh()->invoice_id);
        $this->assertSame(0, Invoice::count());
    }

    public function test_facturar_un_pedido_es_idempotente_y_bloquea_edicion(): void
    {
        $order = $this->createPreventa('pedido', 'PENDIENTE');

        $response = $this->actingAs($this->user)
            ->post(route('preventas.invoice', $order->id), [
                'document_type' => 'NV',
            ]);

        $response->assertRedirect();
        $this->assertNull($response->getSession()->get('error'), (string) $response->getSession()->get('error'));

        $order->refresh();

        $this->assertNotNull($order->invoice_id);
        $this->assertSame(1, Invoice::count());

        $this->cashRegister->refresh();
        $this->assertSame(1, (int) $this->cashRegister->cantidad_ventas);
        $this->assertSame(118.0, (float) $this->cashRegister->total_ventas);
        $this->assertSame(118.0, (float) $this->cashRegister->ventas_efectivo);
        $this->assertSame(0.0, (float) $this->cashRegister->ventas_otro);

        $invoiceId = $order->invoice_id;

        $this->actingAs($this->user)
            ->post(route('preventas.invoice', $order->id), [
                'document_type' => 'NV',
            ])
            ->assertRedirect(route('invoices.show', $invoiceId));

        $this->assertSame(1, Invoice::count());

        $this->cashRegister->refresh();
        $this->assertSame(1, (int) $this->cashRegister->cantidad_ventas);
        $this->assertSame(118.0, (float) $this->cashRegister->total_ventas);

        $this->actingAs($this->user)
            ->put(route('preventas.update', $order->id), [])
            ->assertRedirect(route('preventas.show', $order))
            ->assertSessionHas('error');

        $this->actingAs($this->user)
            ->delete(route('preventas.destroy', $order->id))
            ->assertRedirect(route('preventas.show', $order))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('preventas', ['id' => $order->id]);
    }

    public function test_factura_a_credito_se_registra_en_ventas_otro(): void
    {
        $order = $this->createPreventa('pedido', 'PENDIENTE', 'CREDITO');

        $this->actingAs($this->user)
            ->post(route('preventas.invoice', $order->id), [
                'document_type' => 'NV',
            ])
            ->assertRedirect();

        $this->cashRegister->refresh();

        $this->assertSame(1, (int) $this->cashRegister->cantidad_ventas);
        $this->assertSame(118.0, (float) $this->cashRegister->total_ventas);
        $this->assertSame(0.0, (float) $this->cashRegister->ventas_efectivo);
        $this->assertSame(118.0, (float) $this->cashRegister->ventas_otro);
    }

    private function createPreventa(string $tipo, string $estado, string $paymentCondition = 'CONTADO'): Preventa
    {
        $numero = app(PreventaNumberService::class)->next($this->company->id, $tipo);

        $preventa = Preventa::create([
            'company_id' => $this->company->id,
            'user_id' => $this->user->id,
            'tipo' => $tipo,
            'numero' => $numero,
            'cliente_nombre' => 'Cliente Preventa',
            'cliente_documento' => '88888888',
            'titulo' => 'Prueba de estado',
            'document_type' => '03',
            'payment_condition' => $paymentCondition,
            'credit_days' => $paymentCondition === 'CREDITO' ? 30 : null,
            'monto' => 118,
            'subtotal' => 100,
            'igv' => 18,
            'estado' => $estado,
            'fecha' => now()->format('Y-m-d'),
        ]);

        $preventa->items()->create([
            'product_id' => $this->product->id,
            'descripcion' => $this->product->descripcion,
            'cantidad' => 1,
            'precio_unitario' => 118,
            'igv_percent' => 18,
            'subtotal' => 100,
            'igv' => 18,
            'total' => 118,
        ]);

        return $preventa;
    }
}
