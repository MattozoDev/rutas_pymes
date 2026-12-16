<x-mail::message>
# Tu pedido va en camino

Hola {{ $entrega->pedido?->cliente?->nombre }}, tu pedido **{{ $entrega->pedido?->codigo }}** de **{{ $entrega->empresa?->nombre }}** va en camino.

<x-mail::table>
| | |
|:--|:--|
@if ($llegada)
| Llegada aproximada | **{{ $llegada->format('H:i') }}** |
@endif
| Dirección | {{ $entrega->pedido?->direccion_entrega }}{{ $entrega->pedido?->comuna ? ', '.$entrega->pedido->comuna : '' }} |
| Repartidor | {{ $entrega->repartidor?->nombre }} |
</x-mail::table>

@if ($llegada)
La hora es una estimación y puede variar según el tránsito.
@endif

[Aviso de privacidad]({{ route('privacidad') }})

{{ $entrega->empresa?->nombre }}
</x-mail::message>
