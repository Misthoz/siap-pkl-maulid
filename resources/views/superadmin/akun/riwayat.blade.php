@extends('layouts.admin')

@section('title', 'Riwayat Akun Admin')

@section('breadcrumb')
    <a href="{{ route('superadmin.akun.index') }}" class="text-primary hover:underline">Kelola akun admin</a>
    <span aria-hidden="true">/</span>
    <span>Riwayat akun admin</span>
@endsection

@section('page-title', 'Riwayat akun admin')
@section('page-subtitle', 'Catatan lengkap pembuatan akun admin internal, perubahan profil, pengaturan ulang password, dan perubahan peran.')

@section('page-actions')
    <x-button variant="tertiary" :href="route('superadmin.akun.index')">
        Kembali ke kelola akun
    </x-button>
@endsection

@section('content')
<div class="space-y-6">
    <x-table caption="Riwayat pembuatan dan perubahan akun admin" caption-id="riwayat-akun-caption">
        <x-slot:head>
            <tr>
                <th>Waktu</th>
                <th>Akun target</th>
                <th>Aksi</th>
                <th>Keterangan</th>
                <th>Dilakukan oleh</th>
            </tr>
        </x-slot:head>

        @forelse ($histories as $history)
            <tr>
                <th scope="row" class="type-body-sm font-normal text-ink whitespace-nowrap tabular-nums">
                    {{ $history->created_at?->locale('id')->translatedFormat('d F Y') }}, {{ $history->created_at?->format('H.i') }} WITA
                </th>
                <td>
                    <div class="font-semibold text-ink">{{ $history->targetUser?->name ?? '-' }}</div>
                    <div class="type-body-sm text-ink-muted">{{ '@'.($history->targetUser?->username ?? '-') }}</div>
                </td>
                <td>
                    <span class="inline-block rounded-none border border-hairline bg-surface-1 px-2 py-0.5 type-body-sm text-ink tabular-nums">
                        {{ $history->aksi }}
                    </span>
                </td>
                <td class="type-body-sm text-ink">
                    <p>{{ $history->keterangan }}</p>
                    @if ($history->perubahan)
                        <div class="mt-1.5 overflow-auto rounded-none border border-hairline bg-surface-1 p-2.5 type-body-sm text-ink-muted tabular-nums">{{ json_encode($history->perubahan, JSON_UNESCAPED_UNICODE) }}</div>
                    @endif
                </td>
                <td class="type-body-sm text-ink">
                    {{ $history->actor?->name ?? 'Sistem' }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="py-8 text-center type-body-sm text-ink-muted">
                    Belum ada riwayat perubahan akun admin yang tercatat.
                </td>
            </tr>
        @endforelse
    </x-table>

    <div>
        {{ $histories->links() }}
    </div>
</div>
@endsection
