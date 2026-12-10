<?php

namespace Tests\Feature;

use App\Http\Middleware\CanonicaliserHote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CanonicaliserHoteTest extends TestCase
{
    private function passer(Request $request)
    {
        return (new CanonicaliserHote())->handle($request, fn () => response('ok'));
    }

    public function test_www_est_redirige_vers_le_domaine_nu_en_gardant_le_chemin_et_la_query(): void
    {
        $reponse = $this->passer(Request::create('https://www.paxevent.com/evenements/test?x=1'));

        $this->assertSame(301, $reponse->getStatusCode());
        $this->assertSame('https://paxevent.com/evenements/test?x=1', $reponse->headers->get('Location'));
    }

    public function test_le_domaine_nu_passe_sans_redirection(): void
    {
        $this->assertSame(200, $this->passer(Request::create('https://paxevent.com/evenements'))->getStatusCode());
    }

    public function test_les_liens_daffiliation_atteignent_le_controleur(): void
    {
        $this->assertSame(200, $this->passer(Request::create('https://www.paxevent.com/r/CODE123'))->getStatusCode());
    }

    public function test_les_post_ne_sont_pas_rediriges(): void
    {
        $this->assertSame(200, $this->passer(Request::create('https://www.paxevent.com/paiement/webhook', 'POST'))->getStatusCode());
    }

    public function test_une_url_signee_est_resignee_sur_le_domaine_nu(): void
    {
        config(['app.url' => 'https://www.paxevent.com']);
        URL::forceRootUrl('https://www.paxevent.com');
        URL::forceScheme('https');

        $urlSignee = URL::signedRoute('evenements.public');
        $reponse = $this->passer(Request::create($urlSignee));
        $cible = $reponse->headers->get('Location');

        $this->assertSame(301, $reponse->getStatusCode());
        $this->assertStringStartsWith('https://paxevent.com/', $cible);
        $this->assertTrue(URL::hasValidSignature(Request::create($cible)));
    }
}
