<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Migrations\Migration;

class AddMaxOrderItemsAgentToConfigs extends Migration
{
    /**
     * Máximo de productos que el agente de WhatsApp toma en un pedido (alitas y boneless cuentan
     * por pieza, lo demás por unidad). Un pedido más grande no lo registra el agente: le pide al
     * cliente que lo concrete por teléfono con la sucursal. Lo lee whatsapp-agentkit
     * (obtener_limite_pedido); si la clave falta o no es un número mayor a 0, usa 50.
     * Si la clave ya existe se respeta su valor.
     *
     * @return void
     */
    public function up()
    {
        if (DB::table('configs')->where('key', 'max_order_items_agent')->exists()) {
            return;
        }
        DB::table('configs')->insert([
            'key' => 'max_order_items_agent',
            'value' => '50',
            'order' => '1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @return void
     */
    public function down()
    {
        DB::table('configs')->where('key', 'max_order_items_agent')->delete();
    }
}
