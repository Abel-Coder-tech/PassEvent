{{--
    Historique des scans de l'organisateur : filtres (événement, agent,
    résultat) et pagination (20 par page).
    Variables : $historiqueScans, $historiqueFiltres, $historiqueEvenements, $historiqueAgents.
--}}
@php
    $libelleResultat = fn ($r) => match ($r) {
        'valide' => ['Validé', 'var(--vert)', 'bi-check-circle-fill'],
        'deja_utilise' => ['Déjà scanné', 'var(--danger)', 'bi-arrow-repeat'],
        default => ['Refusé', 'var(--danger)', 'bi-x-circle-fill'],
    };
@endphp
<div class="panel-card mt-4" id="historique-scans">
    <div class="panel-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h5 class="mb-0"><i class="bi bi-clock-history me-2" style="color: var(--violet);"></i>Historique des scans</h5>
        <span class="text-muted" style="font-size: 0.8rem;">{{ $historiqueScans->total() }} scan{{ $historiqueScans->total() > 1 ? 's' : '' }}</span>
    </div>
    <div class="panel-card-body">
        <form method="GET" action="{{ route('scan.index') }}#historique-scans" class="row g-2 mb-3">
            <div class="col-md-5">
                <select name="h_evenement" class="form-select form-select-sm" onchange="this.form.h_agent.value=''; this.form.submit()">
                    <option value="">Tous les événements</option>
                    @foreach($historiqueEvenements as $evt)
                        <option value="{{ $evt->id }}" @selected($historiqueFiltres['evenement'] == $evt->id)>
                            {{ $evt->titre }}{{ $evt->date_event ? ' — '.$evt->date_event->format('d/m/Y') : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <select name="h_agent" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Tous les agents</option>
                    <option value="organisateur" @selected($historiqueFiltres['agent'] === 'organisateur')>Moi (organisateur)</option>
                    @foreach($historiqueAgents as $agent)
                        <option value="{{ $agent->id }}" @selected((string) $historiqueFiltres['agent'] === (string) $agent->id)>{{ $agent->nom }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="h_resultat" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Tous les résultats</option>
                    <option value="valide" @selected($historiqueFiltres['resultat'] === 'valide')>Validés</option>
                    <option value="refuse" @selected($historiqueFiltres['resultat'] === 'refuse')>Refusés</option>
                </select>
            </div>
        </form>

        @if($historiqueScans->isEmpty())
            <div class="text-center py-4">
                <i class="bi bi-qr-code-scan" style="font-size: 2.5rem; color: var(--gris); opacity: 0.3;"></i>
                <p class="text-muted mt-2 mb-0" style="font-size: 0.85rem;">Aucun scan pour ces filtres.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table custom-table mb-0" style="font-size: 0.82rem;">
                    <thead>
                        <tr>
                            <th>Date et heure</th>
                            <th>Résultat</th>
                            <th>Participant</th>
                            <th>Événement</th>
                            <th>Agent</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($historiqueScans as $scan)
                            @php
                                $details = is_array($scan->details) ? $scan->details : (json_decode((string) $scan->details, true) ?: []);
                                [$libelle, $couleur, $icone] = $libelleResultat($details['resultat'] ?? null);
                            @endphp
                            <tr>
                                <td class="text-nowrap">{{ $scan->created_at->format('d/m/Y H:i:s') }}</td>
                                <td class="text-nowrap" style="color: {{ $couleur }}; font-weight: 600;">
                                    <i class="bi {{ $icone }} me-1"></i>{{ $libelle }}
                                    @if(($details['raison'] ?? null) && ($details['resultat'] ?? null) !== 'valide')
                                        <div class="text-muted fw-normal" style="font-size: 0.72rem;">{{ $details['raison'] }}</div>
                                    @endif
                                </td>
                                <td>
                                    {{ $scan->ticket?->nom_acheteur ?: '—' }}
                                    @if($scan->ticket?->nom_tarif)
                                        <div class="text-muted" style="font-size: 0.72rem;">{{ $scan->ticket->nom_tarif }}</div>
                                    @endif
                                </td>
                                <td>{{ \Illuminate\Support\Str::limit($scan->ticket?->evenement?->titre ?? '—', 30) }}</td>
                                <td>{{ $scan->agent?->nom ?? 'Organisateur' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($historiqueScans->lastPage() > 1)
                <div class="d-flex justify-content-between align-items-center mt-3 gap-2">
                    <a href="{{ $historiqueScans->previousPageUrl() ? $historiqueScans->previousPageUrl().'#historique-scans' : '#' }}"
                       class="btn btn-sm btn-secondary-custom {{ $historiqueScans->onFirstPage() ? 'disabled' : '' }}">
                        <i class="bi bi-chevron-left"></i> Précédent
                    </a>
                    <span class="text-muted" style="font-size: 0.82rem;">
                        Page {{ $historiqueScans->currentPage() }} / {{ $historiqueScans->lastPage() }}
                    </span>
                    <a href="{{ $historiqueScans->nextPageUrl() ? $historiqueScans->nextPageUrl().'#historique-scans' : '#' }}"
                       class="btn btn-sm btn-secondary-custom {{ $historiqueScans->hasMorePages() ? '' : 'disabled' }}">
                        Suivant <i class="bi bi-chevron-right"></i>
                    </a>
                </div>
            @endif
        @endif
    </div>
</div>
