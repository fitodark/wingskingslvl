<?php

namespace Tests\Feature;

use App\Client;
use App\Traits\PrintSales;
use App\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * "Paga con": el agente de WhatsApp guarda en ventas.cantidadRecibida el monto con el que el
 * cliente dice que pagará en efectivo. El POS lo muestra en la bandeja, en el ticket que se
 * lleva el repartidor y lo propone en el modal Cobrar.
 */
class PagaConTest extends TestCase
{
    use RefreshDatabase;

    private function ventaDelAgente(array $datos = [])
    {
        $cliente = Client::create([
            'name' => 'Ana WhatsApp', 'phone' => '5500000505', 'address' => 'Calle 5',
            'reference' => 'Reja verde', 'active' => 1,
        ]);
        return $this->ventaAbierta($this->usuario('mesero'), array_merge([
            'type' => Venta::TIPO_DOMICILIO, 'client_id' => $cliente->id, 'activo' => 1,
            'montoTotal' => 365, 'cantidadRecibida' => 500, 'payment_type' => Venta::PAGO_EFECTIVO,
            'venta_agente' => 1, 'apply_discount' => 0,
        ], $datos));
    }

    private function textoTicket(Venta $venta)
    {
        $impresora = new class {
            use PrintSales;
        };
        return $impresora->textoPagaCon($venta);
    }

    public function test_venta_del_agente_en_efectivo_imprime_paga_con_y_cambio()
    {
        $venta = $this->ventaDelAgente();

        $this->assertSame(500.0, $venta->paga_con);
        $this->assertSame("PAGA CON: $500\nCAMBIO: $135\n", $this->textoTicket($venta));
    }

    public function test_pago_exacto_imprime_cambio_cero()
    {
        $venta = $this->ventaDelAgente(['cantidadRecibida' => 365]);

        $this->assertSame("PAGA CON: $365\nCAMBIO: $0\n", $this->textoTicket($venta));
    }

    public function test_si_ya_no_alcanza_imprime_lo_que_falta()
    {
        // Se agregaron productos después de que el cliente dijo con cuánto paga.
        $venta = $this->ventaDelAgente(['montoTotal' => 540]);

        $this->assertSame("PAGA CON: $500\nFALTA: $40\n", $this->textoTicket($venta));
    }

    public function test_con_descuento_el_cambio_es_sobre_el_total_con_descuento()
    {
        $venta = $this->ventaDelAgente(['apply_discount' => 1, 'montoTotalDescuento' => 328.5]);

        $this->assertSame("PAGA CON: $500\nCAMBIO: $171.5\n", $this->textoTicket($venta));
    }

    public function test_no_aplica_en_transferencia_ventas_del_pos_ni_ventas_cerradas()
    {
        $this->assertNull($this->ventaDelAgente(['payment_type' => Venta::PAGO_TRANSFERENCIA, 'cantidadRecibida' => 365])->paga_con);
        $this->assertNull($this->ventaDelAgente(['venta_agente' => 0, 'payment_type' => null])->paga_con);
        $this->assertNull($this->ventaDelAgente(['estatus' => Venta::ESTATUS_CERRADA])->paga_con);
        $this->assertNull($this->ventaDelAgente(['cantidadRecibida' => 0])->paga_con);

        $this->assertSame('', $this->textoTicket($this->ventaDelAgente(['venta_agente' => 0])));
    }

    public function test_la_bandeja_muestra_paga_con_y_lo_pasa_al_modal_cobrar()
    {
        $this->config('discountPercentage', '0');
        $venta = $this->ventaDelAgente();

        $html = $this->actingAs($this->usuario('encargado'))->get(route('bandeja'))->assertOk()->json('html');

        $this->assertStringContainsString('Paga con $ 500.00', $html);
        $this->assertStringContainsString('data-ventaid="' . $venta->ventaId . '"', $html);
        $this->assertStringContainsString('data-pagacon="500"', $html);
    }
}
