<?php

namespace Tests\Unit;

use App\Models\User;
use Tests\TestCase;

class ProfilVerifieTest extends TestCase
{
    public function test_un_profil_approuve_avec_documents_est_verifie(): void
    {
        $user = new User(['role' => 'admin', 'statut' => 'actif', 'type' => 'particulier']);

        $this->assertTrue($user->profilVerifie());
    }

    public function test_un_profil_en_attente_n_est_pas_verifie(): void
    {
        foreach (User::STATUTS_EN_COURS_DE_VALIDATION as $statut) {
            $user = new User(['role' => 'admin', 'statut' => $statut, 'type' => 'particulier']);
            $this->assertFalse($user->profilVerifie(), $statut);
        }
    }

    public function test_un_compte_sans_type_n_est_pas_verifie(): void
    {
        $user = new User(['role' => 'admin', 'statut' => 'actif']);

        $this->assertFalse($user->profilVerifie());
    }

    public function test_un_superadmin_n_est_pas_un_organisateur_verifie(): void
    {
        $user = new User(['role' => 'super_admin', 'statut' => 'actif', 'type' => 'particulier']);

        $this->assertFalse($user->profilVerifie());
    }
}
