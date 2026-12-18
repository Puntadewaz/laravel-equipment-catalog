<?php

namespace App\Enums;

/**
 * The fixed list of permissions. Admins choose which role holds which permission, but cannot create new ones.
 *
 * Each case is also a Gate (`can:` middleware, `@can`, `Gate::allows`) and is synced into the
 * `permissions` table by RoleSeeder. Add a case here, then run the seeder.
 */
enum Ability: string
{
    case ViewEquipment = 'equipment.view';
    case CreateEquipment = 'equipment.create';
    case UpdateEquipment = 'equipment.update';
    case DeleteEquipment = 'equipment.delete';
    case ViewEquipmentCode = 'equipment.view_code';
    case ViewCategories = 'category.view';
    case ManageCategories = 'category.manage';
    case ManageUsers = 'user.manage';
    case ManageRoles = 'role.manage';

    /**
     * Permissions that keep the admin area reachable. The system `admin` role must always hold them,
     * and at least one active user must hold both.
     *
     * @return list<self>
     */
    public static function adminCore(): array
    {
        return [self::ManageUsers, self::ManageRoles];
    }

    public function label(): string
    {
        return match ($this) {
            self::ViewEquipment => 'Melihat peralatan',
            self::CreateEquipment => 'Menambah peralatan',
            self::UpdateEquipment => 'Mengubah peralatan',
            self::DeleteEquipment => 'Menghapus peralatan',
            self::ViewEquipmentCode => 'Melihat kode peralatan',
            self::ViewCategories => 'Melihat kategori',
            self::ManageCategories => 'Kelola kategori (tambah, ubah, hapus)',
            self::ManageUsers => 'Kelola pengguna',
            self::ManageRoles => 'Kelola role dan hak akses',
        };
    }

    /**
     * Section heading used to group the checkboxes in the role form.
     */
    public function group(): string
    {
        return match ($this) {
            self::ViewEquipment, self::CreateEquipment, self::UpdateEquipment,
            self::DeleteEquipment, self::ViewEquipmentCode => 'Peralatan',
            self::ViewCategories, self::ManageCategories => 'Kategori',
            self::ManageUsers, self::ManageRoles => 'Administrasi',
        };
    }
}
