/**
 * Check whether the authenticated user's permission list contains a given permission.
 */
export function can(
    permissions: string[] | undefined | null,
    permission: string,
): boolean {
    if (!permissions || permissions.length === 0) {
        return false;
    }

    return permissions.includes(permission);
}

/**
 * Check whether the authenticated user holds any of the supplied permissions.
 */
export function canAny(
    permissions: string[] | undefined | null,
    required: string[],
): boolean {
    if (!permissions || permissions.length === 0) {
        return false;
    }

    return required.some((perm) => permissions.includes(perm));
}

/**
 * Check whether the authenticated user holds a specific role name.
 */
export function hasRole(
    roles: string[] | undefined | null,
    role: string,
): boolean {
    if (!roles || roles.length === 0) {
        return false;
    }

    return roles.includes(role);
}
