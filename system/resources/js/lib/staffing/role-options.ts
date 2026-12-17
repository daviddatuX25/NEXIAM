export type StaffOffice = 'admin' | 'registrar' | 'guidance' | 'program';

export interface RoleHelperOption {
    name: string;
    display_name: string;
}

export const OFFICE_ROLE_ORDER: Record<StaffOffice, readonly string[]> = {
    admin: ['institutional_admin', 'hr_administrator'],
    registrar: ['registrar_admin', 'registrar_clerk', 'registrar_support_staff'],
    guidance: ['guidance_counselor', 'guidance_clerk', 'guidance_support_staff'],
    program: ['program_head'],
};

export const DEFAULT_ROLE_DISPLAY_NAMES: Record<string, string> = {
    institutional_admin: 'Institutional Administrator',
    hr_administrator: 'Staffing / HR Administrator',
    registrar_admin: 'Registrar Administrator',
    registrar_clerk: 'Registrar Clerk',
    registrar_support_staff: 'Registrar Support Staff',
    guidance_counselor: 'Guidance Counselor',
    guidance_clerk: 'Guidance Clerk',
    guidance_support_staff: 'Guidance Support Staff',
    program_head: 'Program Head',
};

export function normalizeRoleOptions(roles: readonly (RoleHelperOption | string)[]): RoleHelperOption[] {
    return roles.map((item) =>
        typeof item === 'string'
            ? { name: item, display_name: DEFAULT_ROLE_DISPLAY_NAMES[item] ?? item.replaceAll('_', ' ') }
            : item,
    );
}

export function filterRoleOptionsForOffice(
    roleOptions: readonly (RoleHelperOption | string)[],
    office: string,
): RoleHelperOption[] {
    const allowedOrder = OFFICE_ROLE_ORDER[office as StaffOffice] ?? OFFICE_ROLE_ORDER.admin;
    const normalized = normalizeRoleOptions(roleOptions);
    const byName = new Map(normalized.map((role) => [role.name, role]));

    return allowedOrder
        .map((name) => byName.get(name))
        .filter((role): role is RoleHelperOption => Boolean(role));
}

export function fallbackRoleOptionsForAuthority(canFullHr: boolean, actorOffice: string): RoleHelperOption[] {
    if (canFullHr) {
        return [
            'institutional_admin',
            'hr_administrator',
            'registrar_admin',
            'registrar_clerk',
            'guidance_counselor',
            'guidance_clerk',
            'program_head',
        ].map((name) => ({ name, display_name: DEFAULT_ROLE_DISPLAY_NAMES[name] ?? name }));
    }

    if (actorOffice === 'registrar') {
        return [{ name: 'registrar_support_staff', display_name: DEFAULT_ROLE_DISPLAY_NAMES.registrar_support_staff }];
    }
    if (actorOffice === 'guidance') {
        return [{ name: 'guidance_support_staff', display_name: DEFAULT_ROLE_DISPLAY_NAMES.guidance_support_staff }];
    }
    return [];
}
