@push('head')
<style>
    .pay-cols { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
    .pay-sign { margin-top:34px; border-top:1px solid #333; width:260px; text-align:center; font-size:.8rem; }
    @media print {
        .no-print, .helpf-launcher, .helpf-panel, [class^="chatf"], [class*=" chatf"] { display:none !important; }
        .pay-receipt { break-inside:avoid; box-shadow:none !important; border:1px solid #999 !important; }
    }
</style>
@endpush
