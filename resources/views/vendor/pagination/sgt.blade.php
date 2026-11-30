{{-- Pagination SGT (DESIGN-3011) : version complète sur PC, courte sur téléphone --}}
@if ($paginator->hasPages())
<nav class="sgt-pagination" role="navigation" aria-label="Pagination">
    <ul class="sgt-pg-long">
        @if ($paginator->onFirstPage())
            <li class="inactif" aria-disabled="true"><span class="sgt-pg" aria-hidden="true"><i class="bi bi-chevron-left"></i></span></li>
        @else
            <li><a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Page précédente"><i class="bi bi-chevron-left" aria-hidden="true"></i></a></li>
        @endif
        @foreach ($elements as $element)
            @if (is_string($element))
                <li class="inactif" aria-disabled="true"><span class="sgt-pg">{{ $element }}</span></li>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <li class="actif" aria-current="page"><span class="sgt-pg">{{ $page }}</span></li>
                    @else
                        <li><a href="{{ $url }}" aria-label="Page {{ $page }}">{{ $page }}</a></li>
                    @endif
                @endforeach
            @endif
        @endforeach
        @if ($paginator->hasMorePages())
            <li><a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Page suivante"><i class="bi bi-chevron-right" aria-hidden="true"></i></a></li>
        @else
            <li class="inactif" aria-disabled="true"><span class="sgt-pg" aria-hidden="true"><i class="bi bi-chevron-right"></i></span></li>
        @endif
    </ul>
    <ul class="sgt-pg-court">
        <li class="{{ $paginator->onFirstPage() ? 'inactif' : '' }}">
            @if ($paginator->onFirstPage())<span class="sgt-pg"><i class="bi bi-chevron-left" aria-hidden="true"></i> Précédent</span>
            @else<a href="{{ $paginator->previousPageUrl() }}" rel="prev"><i class="bi bi-chevron-left" aria-hidden="true"></i> Précédent</a>@endif
        </li>
        <li class="actif"><span class="sgt-pg">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span></li>
        <li class="{{ $paginator->hasMorePages() ? '' : 'inactif' }}">
            @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" rel="next">Suivant <i class="bi bi-chevron-right" aria-hidden="true"></i></a>
            @else<span class="sgt-pg">Suivant <i class="bi bi-chevron-right" aria-hidden="true"></i></span>@endif
        </li>
    </ul>
    <p class="sgt-pg-info">{{ $paginator->firstItem() }} à {{ $paginator->lastItem() }} sur {{ $paginator->total() }}</p>
</nav>
@endif
