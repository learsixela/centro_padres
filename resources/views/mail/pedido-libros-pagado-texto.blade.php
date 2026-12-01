Hola:

El pedido de libros {{ $pedido->numero() }} del grupo familiar {{ $pedido->grupoFamiliar->codigo }} está PAGADO ({{ \App\Support\Formato::pesos($pedido->total) }}).

Te avisaremos cuando los libros estén disponibles para retiro.

{{ config('cpp.responsable.nombre') }}
