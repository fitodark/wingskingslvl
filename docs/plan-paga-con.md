# "Paga con": monto en efectivo que el agente pregunta por WhatsApp

**Fecha:** 2026-12-05 · **Rama:** wingskings-2.5 · **Origen:** retro de QA

## Problema

El agente de WhatsApp le pregunta al cliente con cuánto va a pagar en efectivo, pero el encargado
no veía ese monto en ningún lado: el ticket que se lleva el repartidor no lo traía y el modal
**Cobrar** abría con "Recibido" vacío.

## Hallazgo: el dato ya se guarda

El agente (`whatsapp-agentkit/agent/tools.py`, `crear_pedido`) inserta `cantidad_recibida` en
**`ventas.cantidadRecibida`** desde que registra el pedido. El POS crea sus ventas con `0` y solo
escribe esa columna al cobrar (`VentaService::cobrar`). **No se agrega columna nueva** (se descartó
`ventas.paga_con`) **ni hay cambios en el agente.**

## Contrato con el agente

| Campo | Efectivo | Transferencia |
|---|---|---|
| `ventas.payment_type` | `1` | `2` |
| `ventas.cantidadRecibida` | monto con el que paga el cliente (igual al total si paga exacto) | igual al total |

- El monto se calcula solo contra el total del pedido: el envío express **no** entra (se paga
  aparte, directo al repartidor). El POS calcula el cambio igual.
- Al cobrar, el POS sobrescribe `cantidadRecibida` con lo realmente recibido.

## Regla en el POS

`Venta::paga_con` (accessor) devuelve el monto solo si: `venta_agente = 1`, venta **abierta**,
`payment_type = 1` (efectivo) y `cantidadRecibida > 0`. En cualquier otro caso es `null` y no se
muestra nada.

## Dónde se muestra

1. **Bandeja**: etiqueta azul "Paga con $ 500.00" en la columna del total.
2. **Botón Ticket** (`printSale`, venta abierta): debajo del total imprime
   `PAGA CON: $500` y `CAMBIO: $135`. Si se agregaron productos y ya no alcanza:
   `FALTA: $40`. El cambio es contra el total con descuento si aplica.
3. **Modal Cobrar**: "Recibido" se llena con el monto y se ve el cambio al abrir; el
   encargado lo puede corregir. Si ya no alcanza, no se llena y aparece un aviso para
   confirmar el monto con el cliente.

Solo aplica a ventas del agente; las ventas que toma el mesero por teléfono no capturan este dato.

## Otro ajuste de la misma retro

Los tickets de **cocina y barra** ya no imprimen el domicilio: solo `Cliente: nombre, (cel)`
(`PrintSales::getPrinterBody`). El ticket de cobro conserva domicilio y referencia.

## Pruebas

- `tests/Feature/PagaConTest.php` (6): cambio, pago exacto, falta, descuento, casos que no
  aplican, bandeja + `data-pagacon` del modal.
- `tests/Feature/TicketExpressTest.php`: cocina sin domicilio. Se corrigió su helper
  (`clientId` → `client_id`; antes la venta quedaba sin cliente).
- Suite: 76 OK. Pendiente: prueba en impresora real y en tablet (modal), con un pedido real
  del agente pagado en efectivo.
