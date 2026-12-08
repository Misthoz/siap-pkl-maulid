@props([
    'id',
    'title' => 'Konfirmasi tindakan',
    'titleId' => null,
    'closedby' => 'any',
])

@php
    $resolvedTitleId = $titleId ?: $id.'-title';
@endphp

<dialog id="{{ $id }}" closedby="{{ $closedby }}" aria-labelledby="{{ $resolvedTitleId }}" {{ $attributes->merge(['class' => 'rounded-none']) }}>
    <div class="p-6">
        <div class="flex items-start justify-between gap-4">
            <h2 id="{{ $resolvedTitleId }}" data-dialog-title class="type-subhead text-ink">
                {{ $title }}
            </h2>
            <form method="dialog">
                <button
                    type="submit"
                    value="cancel"
                    aria-label="Tutup dialog"
                    class="-mr-2 -mt-2 inline-flex h-11 w-11 items-center justify-center rounded-none text-ink-muted hover:bg-layer-hover hover:text-ink cursor-pointer"
                >
                    <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </form>
        </div>

        <div class="mt-3 type-body text-ink-muted">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="mt-6 flex flex-wrap justify-end gap-2">
                {{ $footer }}
            </div>
        @endisset
    </div>
</dialog>
