<?php

namespace Tests\Unit;

use App\Models\Evenement;
use App\Models\EvenementDate;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class VignetteDateTest extends TestCase
{
    #[DataProvider('cas')]
    public function test_la_vignette_resume_les_dates(array $dates, string $jour, string $mois, ?string $detail, string $periode): void
    {
        app()->setLocale('fr');
        Carbon::setLocale('fr');

        $evenement = new Evenement;
        $evenement->setRelation('dates', collect($dates)->map(
            fn ($date) => (new EvenementDate)->forceFill(['date_debut' => $date])
        ));

        $this->assertSame(compact('jour', 'mois', 'detail'), $evenement->vignetteDate());
        $this->assertSame($periode, $evenement->periodeTexte());
    }

    public static function cas(): array
    {
        return [
            'un jour' => [['2026-12-31 09:30:00'], '31', 'déc.', null, '31 déc. 2026'],
            'deux seances le meme jour' => [['2027-01-08 18:00:00', '2027-01-08 14:00:00'], '8', 'janv.', null, '8 janv. 2027'],
            'jours suivis, meme heure' => [['2027-01-08 14:37:00', '2027-01-09 14:37:00'], '8–9', 'janv.', '2 jours', 'Du 8 au 9 janvier'],
            'jours suivis, heures differentes' => [['2026-12-02 18:00:00', '2026-12-03 18:00:00', '2026-12-04 16:00:00'], '2–4', 'déc.', '3 jours', 'Du 2 au 4 décembre'],
            'a cheval sur deux mois' => [['2027-01-31 18:00:00', '2027-02-01 18:00:00'], '31–1', 'janv. – févr.', '2 jours', 'Du 31 janvier au 1er février'],
            'dates espacees' => [['2027-01-08 18:00:00', '2027-01-15 18:00:00', '2027-01-22 18:00:00'], '8', 'janv.', '+2 dates', '3 dates, du 8 au 22 janvier'],
        ];
    }

    public function test_sans_aucune_date_il_n_y_a_pas_de_vignette(): void
    {
        $evenement = new Evenement;
        $evenement->setRelation('dates', collect());

        $this->assertNull($evenement->vignetteDate());
        $this->assertNull($evenement->periodeTexte());
    }
}
