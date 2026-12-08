{{--
    Bandeau d'en-tête violet des pages organisateur (modèle : Co-parrainage).
    Pas de boutons dans le bandeau : les actions restent en dehors.
    <x-hero chip="Tickets" icone="bi-ticket-perforated" titre="..." texte="..."
            :etapes="[['val' => 12, 'lib' => 'Vendus'], ['val' => '80%', 'lib' => 'Scannés', 'accent' => true]]"
            :fleches="true" />
    Les étapes forment un parcours (flèches) ou de simples pastilles (fleches=false).
--}}
@props(['chip' => null, 'icone' => null, 'titre', 'texte' => null, 'etapes' => [], 'fleches' => true])

@once
<style>
.px-hero {
    display: flex; align-items: center; justify-content: space-between; gap: 1.5rem; flex-wrap: wrap;
    padding: 1.6rem 1.8rem; margin-bottom: 1.25rem; border-radius: 18px; color: #fff;
    background: radial-gradient(circle at 85% 20%, rgba(153,114,176,.55), transparent 55%), linear-gradient(135deg, #2c1745 0%, var(--violet) 100%);
}
.px-hero-texte { max-width: 520px; }
.px-hero-chip { display: inline-block; padding: .25rem .7rem; border-radius: 999px; background: rgba(255,255,255,.14); font-size: .75rem; font-weight: 600; margin-bottom: .6rem; }
.px-hero h2.px-hero-titre { font-size: 1.35rem; font-weight: 700; margin: 0 0 .35rem; color: #fff; }
.px-hero p { margin: 0; font-size: .88rem; color: rgba(255,255,255,.75); }
.px-hero-etapes { display: flex; align-items: center; gap: .6rem; }
.px-hero-etape { display: flex; flex-direction: column; align-items: center; min-width: 84px; padding: .7rem .9rem; border-radius: 14px; background: rgba(255,255,255,.1); }
.px-hero-etape.accent { background: var(--accent); color: var(--sombre); }
.px-hero-val { font-size: 1.45rem; font-weight: 800; line-height: 1.1; white-space: nowrap; }
.px-hero-lib { font-size: .72rem; text-transform: uppercase; letter-spacing: .04em; opacity: .8; }
.px-hero-fleche { opacity: .5; }
@media (max-width: 575.98px) {
    .px-hero { padding: 1.2rem; }
    /* Grille sans flèches : 3 pastilles sur une ligne, 4 en 2 × 2 */
    .px-hero-etapes { width: 100%; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .5rem; }
    .px-hero-etapes.n2, .px-hero-etapes.n4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .px-hero-fleche { display: none; }
    .px-hero-etape { min-width: 0; padding: .6rem .3rem; text-align: center; }
    .px-hero-val { font-size: clamp(.78rem, 3.8vw, 1.15rem); }
    .px-hero-lib { font-size: .64rem; letter-spacing: .02em; line-height: 1.2; overflow-wrap: anywhere; }
}
</style>
@endonce

<section {{ $attributes->merge(['class' => 'px-hero']) }}>
    <div class="px-hero-texte">
        @if($chip)
        <span class="px-hero-chip">@if($icone)<i class="bi {{ $icone }} me-1"></i>@endif {{ $chip }}</span>
        @endif
        <h2 class="px-hero-titre">{{ $titre }}</h2>
        @if($texte)<p>{{ $texte }}</p>@endif
    </div>
    @if(count($etapes))
    <div class="px-hero-etapes n{{ count($etapes) }}">
        @foreach($etapes as $etape)
            @if(! $loop->first && $fleches)<i class="bi bi-chevron-right px-hero-fleche"></i>@endif
            <div class="px-hero-etape {{ ! empty($etape['accent']) ? 'accent' : '' }}">
                <span class="px-hero-val">{{ $etape['val'] }}</span>
                <span class="px-hero-lib">{{ $etape['lib'] }}</span>
            </div>
        @endforeach
    </div>
    @endif
</section>
