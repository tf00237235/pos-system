<?php

namespace App\Filament\Concerns;

trait HasPermissionGate
{
    protected static function permissionName(): string
    {
        return 'manage products';
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can(static::permissionName()) ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can(static::permissionName()) ?? false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->can(static::permissionName()) ?? false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->can(static::permissionName()) ?? false;
    }
}
