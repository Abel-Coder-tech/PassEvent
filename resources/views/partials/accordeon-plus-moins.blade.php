{{-- Accordéons (FAQ…) : « + » quand la question est fermée, « − » quand elle est ouverte, partout sur le site --}}
<style>
    .accordion-button::after,
    .accordion-button:not(.collapsed)::after {
        transform: none !important;
        background-size: 1rem !important;
        background-position: center !important;
        background-repeat: no-repeat !important;
    }
    .accordion-button::after {
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='none' stroke='%23542680' stroke-width='1.8' stroke-linecap='round'%3e%3cpath d='M8 2.5v11M2.5 8h11'/%3e%3c/svg%3e") !important;
    }
    .accordion-button:not(.collapsed)::after {
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='none' stroke='%23542680' stroke-width='1.8' stroke-linecap='round'%3e%3cpath d='M2.5 8h11'/%3e%3c/svg%3e") !important;
    }
</style>
