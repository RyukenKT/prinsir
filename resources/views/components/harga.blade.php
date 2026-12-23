@props(['quote'])
<dl {{ $attributes->class('kartu text-sm tabular-nums') }}>
    <div class="flex justify-between py-1.5"><dt class="text-abu">Cetak dan opsi</dt><dd>@rupiah($quote['printCost'] + $quote['optionCost'])</dd></div>
    @if ($quote['designCost'])<div class="flex justify-between py-1.5"><dt class="text-abu">Jasa desain</dt><dd>@rupiah($quote['designCost'])</dd></div>@endif
    <div class="mt-2 flex justify-between border-t border-garis pt-3 text-xl font-semibold"><dt>Total</dt><dd>@rupiah($quote['total'])</dd></div>
</dl>
