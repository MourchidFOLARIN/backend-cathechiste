<?php

namespace App\Enums;

enum UserRole: string
{
    case Catechumene = 'catechumene';
    case Catechiste = 'catechiste';
    case ResponsableLocal = 'responsable_local';
    case CurePrincipal = 'cure_principal';
    case DirecteurParoissial = 'directeur_paroissial';
    case AdminTechnique = 'admin_technique';

    public function label(): string
    {
        return match ($this) {
            self::Catechumene => 'Catéchumène',
            self::Catechiste => 'Catéchiste',
            self::ResponsableLocal => 'Responsable local',
            self::CurePrincipal => 'Curé principal',
            self::DirecteurParoissial => 'Directeur paroissial',
            self::AdminTechnique => 'Administrateur technique',
        };
    }

    public function hasPedagogicalAccess(): bool
    {
        return $this !== self::AdminTechnique;
    }

    public function canManageAccounts(): bool
    {
        return in_array($this, [self::AdminTechnique, self::CurePrincipal], true);
    }

    public function canResetPasswords(): bool
    {
        return in_array($this, [
            self::AdminTechnique,
            self::CurePrincipal,
            self::ResponsableLocal,
        ], true);
    }

    public function requiresActionReason(): bool
    {
        return $this === self::DirecteurParoissial;
    }
}
