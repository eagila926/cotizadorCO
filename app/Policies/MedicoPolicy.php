<?php

namespace App\Policies;

use App\Models\Medico;
use App\Models\User;

class MedicoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActivo()
            && in_array($user->rol, [
                User::ROLE_ADMIN,
                User::ROLE_VISITADOR,
            ], true);
    }

    public function view(User $user, Medico $medico): bool
    {
        if (!$this->viewAny($user)) {
            return false;
        }

        return $user->isAdmin()
            || (int) $medico->user_id === (int) $user->id_user;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Medico $medico): bool
    {
        return $this->view($user, $medico);
    }

    public function gestionarFirma(
        User $user,
        Medico $medico
    ): bool {
        return $this->update($user, $medico);
    }

    public function reasignar(User $user): bool
    {
        return $user->isActivo() && $user->isAdmin();
    }

    public function revocarFirma(
        User $user,
        Medico $medico
    ): bool {
        return $user->isActivo() && $user->isAdmin();
    }

    public function delete(User $user, Medico $medico): bool
    {
        return false;
    }
}