@props([
    'caption' => null,
    'captionId' => 'table-caption-'.uniqid(),
    'captionHidden' => false,
    'responsiveStack' => false,
    'loading' => false,
    'error' => null,
    'emptyMessage' => null,
    'colspan' => 1,
])

@if ($error)
    <div role="alert" {{ $attributes }}>
        <x-alert type="error" title="Gagal memuat data tabel">
            {{ $error }}
        </x-alert>
    </div>
@else
    <div tabindex="0" role="region" aria-labelledby="{{ $captionId }}" {{ $attributes->merge(['class' => 'table-wrapper rounded-none']) }}>
        <table class="carbon-table" @if ($responsiveStack) data-responsive-stack @endif @if ($loading) aria-busy="true" @endif>
            @if ($caption)
                <caption id="{{ $captionId }}" @class(['visually-hidden' => $captionHidden])>
                    {{ $caption }}
                </caption>
            @endif

            @isset($head)
                <thead>
                    {{ $head }}
                </thead>
            @endisset

            <tbody>
                @if ($loading)
                    <tr>
                        <td colspan="{{ $colspan }}" role="status" class="py-8 text-center type-body-sm text-ink-muted">
                            Memuat data...
                        </td>
                    </tr>
                @elseif (trim((string) $slot) === '' && $emptyMessage)
                    <tr>
                        <td colspan="{{ $colspan }}" class="py-8 text-center type-body-sm text-ink-muted">
                            {{ $emptyMessage }}
                        </td>
                    </tr>
                @else
                    {{ $slot }}
                @endif
            </tbody>
        </table>
    </div>
@endif
