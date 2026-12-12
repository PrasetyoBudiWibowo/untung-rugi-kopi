@props(['processing'])

<dialog id="cancel-dialog" class="m-auto w-full max-w-md rounded-xl p-0 shadow-xl backdrop:bg-black/40">
    <form method="POST" action="{{ route('processings.cancel', $processing) }}" data-ajax-form class="space-y-4 p-6">
        @csrf

        <div>
            <h2 class="text-lg font-semibold text-stone-900">Batalkan pengolahan ini?</h2>
            <p class="mt-1 text-sm text-stone-600">
                Pengolahan {{ $processing->ingredient->name }} tanggal
                {{ $processing->processed_at->translatedFormat('d M Y') }}
                tidak akan dihitung lagi dalam modal. Datanya tetap tersimpan di riwayat dan tidak bisa dihapus.
            </p>
        </div>

        <div data-form-alert role="alert"
            class="hidden rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"></div>

        <div>
            <label for="cancel_reason" class="block text-sm font-medium text-stone-700">Alasan pembatalan</label>
            <textarea id="cancel_reason" name="cancel_reason" rows="3" maxlength="255" required
                placeholder="Contoh: salah input hasil jadi"
                class="mt-1 block w-full rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-200"></textarea>
            <p data-error-for="cancel_reason" class="mt-1 text-sm text-red-600"></p>
        </div>

        <div class="flex items-center justify-end gap-3">
            <button type="button" id="cancel-dialog-close"
                class="text-sm text-stone-500 hover:underline">Kembali</button>
            <button type="submit"
                class="rounded-md bg-red-700 px-4 py-2 text-sm font-semibold text-white hover:bg-red-800 disabled:opacity-60">
                Ya, batalkan
            </button>
        </div>
    </form>
</dialog>

<script>
    (function() {
        const dialog = document.getElementById('cancel-dialog');
        const openButton = document.getElementById('cancel-dialog-open');
        const closeButton = document.getElementById('cancel-dialog-close');

        if (!dialog || !openButton || !closeButton) {
            return;
        }

        openButton.addEventListener('click', function() {
            dialog.showModal();
        });

        closeButton.addEventListener('click', function() {
            dialog.close();
        });
    })();
</script>