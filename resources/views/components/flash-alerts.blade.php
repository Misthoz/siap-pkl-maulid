@if (session('success'))
    <div role="status" class="mb-6">
        <x-alert type="success" title="Berhasil">
            {{ session('success') }}
        </x-alert>
    </div>
@endif

@if (session('error'))
    <div role="alert" class="mb-6">
        <x-alert type="error" title="Tindakan tidak dapat diproses">
            {{ session('error') }}
        </x-alert>
    </div>
@endif

@if ($errors->any())
    <div role="alert" class="mb-6">
        <x-alert type="error" title="Terdapat beberapa data yang perlu Anda perbaiki">
            <ul class="mt-1 list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    </div>
@endif
