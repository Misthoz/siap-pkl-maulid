@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="no-print">
        <div class="flex items-center justify-between gap-2 sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="inline-flex min-h-11 items-center rounded-none border border-hairline bg-surface-2 px-4 py-2 type-body-sm font-semibold text-ink-subtle cursor-not-allowed">
                    {!! __('pagination.previous') !!}
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex min-h-11 items-center rounded-none border border-hairline bg-canvas px-4 py-2 type-body-sm font-semibold text-ink transition hover:bg-surface-1 hover:border-primary">
                    {!! __('pagination.previous') !!}
                </a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex min-h-11 items-center rounded-none border border-hairline bg-canvas px-4 py-2 type-body-sm font-semibold text-ink transition hover:bg-surface-1 hover:border-primary">
                    {!! __('pagination.next') !!}
                </a>
            @else
                <span class="inline-flex min-h-11 items-center rounded-none border border-hairline bg-surface-2 px-4 py-2 type-body-sm font-semibold text-ink-subtle cursor-not-allowed">
                    {!! __('pagination.next') !!}
                </span>
            @endif
        </div>

        <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between sm:gap-4">
            <div>
                <p class="type-body-sm text-ink-muted tabular-nums">
                    Menampilkan
                    @if ($paginator->firstItem())
                        <span class="font-semibold text-ink">{{ $paginator->firstItem() }}</span>
                        &ndash;
                        <span class="font-semibold text-ink">{{ $paginator->lastItem() }}</span>
                    @else
                        {{ $paginator->count() }}
                    @endif
                    dari
                    <span class="font-semibold text-ink">{{ $paginator->total() }}</span>
                    data
                </p>
            </div>

            <div>
                <span class="inline-flex rtl:flex-row-reverse rounded-none">
                    {{-- Previous Page Link --}}
                    @if ($paginator->onFirstPage())
                        <span aria-disabled="true" aria-label="{{ __('pagination.previous') }}">
                            <span class="inline-flex min-h-10 min-w-10 items-center justify-center rounded-none border border-hairline bg-surface-2 px-2.5 py-2 text-ink-subtle cursor-not-allowed" aria-hidden="true">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                                </svg>
                            </span>
                        </span>
                    @else
                        <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex min-h-10 min-w-10 items-center justify-center rounded-none border border-hairline bg-canvas px-2.5 py-2 text-ink transition hover:bg-surface-1 hover:text-primary" aria-label="{{ __('pagination.previous') }}">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                            </svg>
                        </a>
                    @endif

                    {{-- Pagination Elements --}}
                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <span aria-disabled="true">
                                <span class="inline-flex min-h-10 items-center -ml-px rounded-none border border-hairline bg-canvas px-3.5 py-2 type-body-sm text-ink-muted cursor-default">{{ $element }}</span>
                            </span>
                        @endif

                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                @if ($page == $paginator->currentPage())
                                    <span aria-current="page">
                                        <span class="relative z-10 inline-flex min-h-10 min-w-10 items-center justify-center -ml-px rounded-none border border-primary bg-primary-tint px-3.5 py-2 type-body-sm font-semibold text-primary tabular-nums cursor-default">{{ $page }}</span>
                                    </span>
                                @else
                                    <a href="{{ $url }}" class="inline-flex min-h-10 min-w-10 items-center justify-center -ml-px rounded-none border border-hairline bg-canvas px-3.5 py-2 type-body-sm text-ink tabular-nums transition hover:bg-surface-1 hover:text-primary" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">
                                        {{ $page }}
                                    </a>
                                @endif
                            @endforeach
                        @endif
                    @endforeach

                    {{-- Next Page Link --}}
                    @if ($paginator->hasMorePages())
                        <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex min-h-10 min-w-10 items-center justify-center -ml-px rounded-none border border-hairline bg-canvas px-2.5 py-2 text-ink transition hover:bg-surface-1 hover:text-primary" aria-label="{{ __('pagination.next') }}">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                            </svg>
                        </a>
                    @else
                        <span aria-disabled="true" aria-label="{{ __('pagination.next') }}">
                            <span class="inline-flex min-h-10 min-w-10 items-center justify-center -ml-px rounded-none border border-hairline bg-surface-2 px-2.5 py-2 text-ink-subtle cursor-not-allowed" aria-hidden="true">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                </svg>
                            </span>
                        </span>
                    @endif
                </span>
            </div>
        </div>
    </nav>
@endif
