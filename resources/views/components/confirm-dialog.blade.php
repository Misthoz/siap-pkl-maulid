<x-modal id="siap-confirm-dialog" title="Konfirmasi tindakan" title-id="confirm-dialog-title">
    <div class="flex items-start gap-3">
        <svg aria-hidden="true" class="mt-0.5 h-5 w-5 shrink-0 text-warning-text" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
        </svg>
        <p data-dialog-message class="type-body text-ink-muted">
            Lanjutkan tindakan ini? Tindakan yang sudah diproses tidak dapat dibatalkan.
        </p>
    </div>

    <x-slot:footer>
        <form method="dialog" class="flex flex-wrap justify-end gap-2">
            <x-button type="submit" value="cancel" variant="tertiary" autofocus>
                Batal
            </x-button>
            <x-button type="submit" value="confirm" variant="primary" data-dialog-confirm>
                Lanjutkan
            </x-button>
        </form>
    </x-slot:footer>
</x-modal>
