<x-mail-layout>
    <p>Hola:</p>
    <p>El pedido de libros <strong>{{ $pedido->numero() }}</strong> del grupo familiar <strong>{{ $pedido->grupoFamiliar->codigo }}</strong>
        está <strong>pagado</strong> ({{ \App\Support\Formato::pesos($pedido->total) }}).</p>
    <p>Te avisaremos cuando los libros estén disponibles para retiro.</p>
</x-mail-layout>
