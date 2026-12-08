@extends('layouts.app')

@section('title', 'Générer un code promo - PaxEvent')

@section('page-title', 'Générer un code promo')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Tableau de bord</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.codes-promos.index') }}">Codes promo</a></li>
    <li class="breadcrumb-item active" aria-current="page">Générer</li>
@endsection

@section('content')
<div class="page-content">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="panel-card">
                <div class="panel-card-header">
                    <h5><i class="bi bi-tag me-2" style="color: var(--violet);"></i>Nouveau code promo</h5>
                </div>
                <div class="panel-card-body">
                    @if($evenements->isEmpty())
                        <p class="text-muted text-center py-3 mb-0">Aucun événement à venir : créez d'abord un événement.</p>
                    @else
                    <form method="POST" action="{{ route('admin.codes-promos.store') }}">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label">Événement</label>
                            <select name="evenement_id" id="createEventSelect" class="form-select @error('evenement_id') is-invalid @enderror" required onchange="loadTarifs(this.value)">
                                <option value="">-- Sélectionner un événement --</option>
                                @foreach($evenements as $event)
                                    <option value="{{ $event->id }}" @selected(old('evenement_id', $selectedEvent) == $event->id)>{{ $event->titre }}</option>
                                @endforeach
                            </select>
                            @error('evenement_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Tarif concerné</label>
                            <select name="tarif_id" id="createTarifSelect" class="form-select @error('tarif_id') is-invalid @enderror" required>
                                <option value="">Choisissez d'abord un événement</option>
                            </select>
                            @error('tarif_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Réduction</label>
                            <div class="input-group">
                                <input type="number" name="valeur_reduction" class="form-control @error('valeur_reduction') is-invalid @enderror" value="{{ old('valeur_reduction') }}" placeholder="Ex : 10" min="0" step="0.01" required>
                                <select name="type_reduction" class="form-select" style="max-width:120px;">
                                    <option value="pourcentage" @selected(old('type_reduction') === 'pourcentage')>%</option>
                                    <option value="fixe" @selected(old('type_reduction') === 'fixe')>FCFA</option>
                                </select>
                            </div>
                            @error('valeur_reduction') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nombre de codes</label>
                            <input type="number" name="count" class="form-control" value="{{ old('count', 1) }}" min="1" max="100">
                        </div>

                        <details class="mb-4" @if(old('prefixe') || old('max_utilisations') || old('date_expiration') || $errors->has('date_expiration')) open @endif>
                            <summary class="small fw-semibold" style="color: var(--violet); cursor: pointer;">Options (facultatif)</summary>
                            <div class="row g-3 mt-1">
                                <div class="col-sm-4">
                                    <label class="form-label small">Préfixe</label>
                                    <input type="text" name="prefixe" class="form-control form-control-sm" value="{{ old('prefixe') }}" placeholder="PROMO" maxlength="10">
                                </div>
                                <div class="col-sm-4">
                                    <label class="form-label small">Utilisations max</label>
                                    <input type="number" name="max_utilisations" class="form-control form-control-sm" value="{{ old('max_utilisations') }}" placeholder="Illimité" min="1">
                                </div>
                                <div class="col-sm-4">
                                    <label class="form-label small">Expire le</label>
                                    <input type="datetime-local" name="date_expiration" class="form-control form-control-sm @error('date_expiration') is-invalid @enderror" value="{{ old('date_expiration') }}">
                                </div>
                            </div>
                        </details>

                        <div class="d-flex gap-2">
                            <a href="{{ route('admin.codes-promos.index') }}" class="btn btn-secondary-custom py-2" style="border-radius: 8px;">Annuler</a>
                            <button type="submit" class="btn text-white flex-grow-1 py-2" style="background: var(--violet-clair); border-radius: 8px;">
                                <i class="bi bi-magic me-1"></i> Générer
                            </button>
                        </div>
                    </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const tarifsData = @json($tarifsData);
const ancienTarif = @json(old('tarif_id'));

function loadTarifs(eventId) {
    const select = document.getElementById('createTarifSelect');
    select.innerHTML = '<option value="">-- Sélectionner un tarif --</option>';
    (tarifsData[eventId] || []).forEach(t => {
        const opt = document.createElement('option');
        opt.value = t.id;
        opt.textContent = t.label;
        if (String(t.id) === String(ancienTarif)) opt.selected = true;
        select.appendChild(opt);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const ev = document.getElementById('createEventSelect');
    if (ev && ev.value) loadTarifs(ev.value);
});
</script>
@endsection
