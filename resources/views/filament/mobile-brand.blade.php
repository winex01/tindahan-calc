<style>
    .mobile-brand { min-width: 0; margin-inline-end: 8px; }

    @media (min-width: 1024px) {
        .mobile-brand { display: none; }
    }
</style>

<div class="mobile-brand">
    @include('filament.brand')
</div>
