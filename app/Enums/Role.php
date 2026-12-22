<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Technician = 'technician';
    case Viewer = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin IT',
            self::Technician => 'Teknisi',
            self::Viewer => 'Viewer / Manajer',
        };
    }

    /**
     * @return list<string>
     */
    public function abilities(): array
    {
        return match ($this) {
            self::Admin => [
                'view_master', 'manage_master', 'manage_accounts', 'manage_item_groups',
                'manage_items', 'add_mutation', 'manage_mutations', 'export', 'export_reports',
                'view_schedules', 'manage_schedules', 'fill_maintenance',
                'manage_maintenance', 'view_realization',
            ],
            self::Technician => [
                'view_master', 'add_mutation', 'export', 'view_schedules', 'fill_maintenance',
                'view_realization',
            ],
            self::Viewer => ['export', 'export_reports', 'view_realization'],
        };
    }

    public function allows(string $ability): bool
    {
        return in_array($ability, $this->abilities(), true);
    }
}
