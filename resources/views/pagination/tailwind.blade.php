@if ($paginator->hasPages())
    <nav class="flex items-center justify-between text-sm">
        <p class="text-slate-500">
            {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} de {{ $paginator->total() }}
        </p>
        <div class="flex gap-1">
            @if ($paginator->onFirstPage())
                <span class="rounded-lg px-3 py-1.5 text-slate-400">Anterior</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="rounded-lg px-3 py-1.5 text-slate-700 hover:bg-white">Anterior</a>
            @endif
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="rounded-lg px-3 py-1.5 text-slate-700 hover:bg-white">Próxima</a>
            @else
                <span class="rounded-lg px-3 py-1.5 text-slate-400">Próxima</span>
            @endif
        </div>
    </nav>
@endif
