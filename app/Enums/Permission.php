<?php

namespace App\Enums;

enum Permission: string
{
    case RequestsCreate = 'requests.create';
    case RequestsViewOwn = 'requests.view_own';
    case RequestsCancelOwn = 'requests.cancel_own';
    case RequestsViewAll = 'requests.view_all';
    case RequestsProcess = 'requests.process';
    case RequestsDecide = 'requests.decide';
    case RequestsReopen = 'requests.reopen';
    case DocumentsAccess = 'documents.access';
    case DocumentsShare = 'documents.share';
    case DocumentsManage = 'documents.manage';
    case DocumentsRestrict = 'documents.restrict';
    case AccessExtend = 'access.extend';
    case AccessRevoke = 'access.revoke';
    case CategoriesManage = 'document_categories.manage';
    case SettingsManage = 'settings.manage';
    case PermissionsManage = 'permissions.manage';
    case AuditView = 'audit.view';
    case ReportsView = 'reports.view';

    /** @return list<Role> roles that hold this permission unless it is revoked for the user */
    public function defaultRoles(): array
    {
        return match ($this) {
            self::RequestsCreate, self::RequestsViewOwn, self::RequestsCancelOwn,
            self::DocumentsAccess, self::DocumentsShare => [Role::Doctor],

            self::RequestsProcess, self::RequestsDecide, self::RequestsReopen,
            self::DocumentsManage, self::AccessExtend, self::AccessRevoke => [Role::MedicalRecords],

            self::RequestsViewAll, self::DocumentsRestrict => [Role::MedicalRecords, Role::Admin],

            self::CategoriesManage, self::SettingsManage, self::PermissionsManage,
            self::AuditView, self::ReportsView => [Role::Admin],
        };
    }

    /**
     * Roles that may ever hold this permission. A per-user grant outside this
     * list has no effect, so an administrator cannot give anyone (themselves
     * included) the means to open patient documents.
     *
     * @return list<Role>
     */
    public function eligibleRoles(): array
    {
        return match ($this) {
            self::CategoriesManage, self::ReportsView => [Role::Admin, Role::MedicalRecords],
            default => $this->defaultRoles(),
        };
    }

    /** @return list<self> permissions a user with this role may hold */
    public static function eligibleFor(Role $role): array
    {
        return array_values(array_filter(self::cases(), fn (self $permission) => in_array($role, $permission->eligibleRoles(), true)));
    }

    public function label(): string
    {
        return match ($this) {
            self::RequestsCreate => 'Submit requests',
            self::RequestsViewOwn => 'View own requests',
            self::RequestsCancelOwn => 'Cancel own requests',
            self::RequestsViewAll => 'View all requests',
            self::RequestsProcess => 'Receive, verify and complete requests',
            self::RequestsDecide => 'Approve or reject requests',
            self::RequestsReopen => 'Reopen requests',
            self::DocumentsAccess => 'Open documents',
            self::DocumentsShare => 'Share documents with other doctors',
            self::DocumentsManage => 'Upload, preview and publish documents',
            self::DocumentsRestrict => 'Block access to a document',
            self::AccessExtend => 'Extend document access',
            self::AccessRevoke => 'Revoke document access',
            self::CategoriesManage => 'Manage document categories',
            self::SettingsManage => 'Change system settings',
            self::PermissionsManage => 'Manage user permissions',
            self::AuditView => 'View audit logs',
            self::ReportsView => 'View reports',
        };
    }
}
