@props(['documentId' => null, 'printerName' => null, 'copies' => 1, 'variant' => 'primary'])

<button
    x-data="{
        async printWithQZ() {
            try {
                const content = document.documentElement.outerHTML;
                const result = await window.QZTray.printHTML(content, {
                    printerName: @js($printerName),
                    copies: @js($copies),
                    landscape: @js(false),
                    margins: { top: 0, right: 0, bottom: 0, left: 0 }
                });
                this.showToast(`Cetak ke printer: ${result.printer}`, 'success');
            } catch (error) {
                console.error('Print error:', error);
                this.showToast('Gagal cetak: ' + error.message, 'error');
            }
        },
        showToast(message, type) {
            const event = new CustomEvent('toast', {
                detail: { message, type }
            });
            window.dispatchEvent(event);
        }
    }"
    @click="printWithQZ()"
    @class=[
        'inline-flex items-center gap-2 px-4 py-2.5 rounded-lg font-medium transition-colors text-sm',
        'bg-blue-600 text-white hover:bg-blue-700' => $variant === 'primary',
        'bg-gray-200 text-gray-900 hover:bg-gray-300 dark:bg-zinc-700 dark:text-gray-100 dark:hover:bg-zinc-600' => $variant === 'secondary',
    ]
    {{ $attributes }}
>
    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4H9a2 2 0 00-2 2v2a2 2 0 002 2h10a2 2 0 002-2v-2a2 2 0 00-2-2m-6-4V5a2 2 0 012-2h2a2 2 0 012 2v8" />
    </svg>
    {{ $slot }}
</button>
