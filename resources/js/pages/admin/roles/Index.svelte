<script module lang="ts">
    import { index } from '@/routes/admin/roles';

    export const layout = {
        breadcrumbs: [
            { title: 'Administration', href: index() },
            { title: 'Roles & Permissions', href: index() },
        ],
    };
</script>

<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import KeyRound from '@lucide/svelte/icons/key-round';
    import Plus from '@lucide/svelte/icons/plus';
    import Users from '@lucide/svelte/icons/users';
    import AppHead from '@/components/AppHead.svelte';
    import EmptyState from '@/components/threatradar/EmptyState.svelte';
    import PageHeader from '@/components/threatradar/PageHeader.svelte';
    import ResponsiveTable from '@/components/threatradar/ResponsiveTable.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { can } from '@/lib/permissions';
    import { create, destroy, edit, show } from '@/routes/admin/roles';
    import { index as usersIndex } from '@/routes/admin/users';

    interface RoleSummary {
        id: number;
        name: string;
        description: string | null;
        is_system_role: boolean;
        users_count: number;
        permissions_count: number;
        modules: string[];
        created_at: string | null;
    }

    let {
        roles = [],
        totalPermissions = 0,
    }: {
        roles: RoleSummary[];
        totalPermissions: number;
    } = $props();

    const userPermissions = $derived(page.props.auth?.permissions ?? []);

    const systemRolesCount = $derived(roles.filter((r) => r.is_system_role).length);
    const customRolesCount = $derived(roles.filter((r) => !r.is_system_role).length);

    function formatRoleName(raw: string): string {
        return raw.replace(/_/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase());
    }

    function handleDelete(role: RoleSummary) {
        if (role.is_system_role || role.users_count > 0) return;
        if (!confirm(`Delete custom role "${formatRoleName(role.name)}"? This cannot be undone.`)) {
            return;
        }
        router.delete(destroy.url(role.id), { preserveScroll: true });
    }
</script>

<AppHead title="Roles & Permissions" />

<div class="tr-page">
    <PageHeader
        title="Roles & Permissions"
        description="Inspect system roles, tailor custom operator roles, and enforce module-scoped RBAC permissions."
    >
        {#snippet actions()}
            {#if can(userPermissions, 'users.manage')}
                <Link href={usersIndex()}>
                    <Button variant="outline">
                        <Users class="size-4" />
                        <span>Manage Users</span>
                    </Button>
                </Link>
            {/if}
            <Link href={create()}>
                <Button>
                    <Plus class="size-4" />
                    <span>New Custom Role</span>
                </Button>
            </Link>
        {/snippet}
    </PageHeader>

    <!-- RBAC KPI Strip -->
    <div class="tr-panel grid grid-cols-2 sm:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-border overflow-clip">
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-muted-foreground">Total Roles</div>
            <div class="tr-kpi-value text-2xl text-foreground">{roles.length}</div>
        </div>
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-muted-foreground">Built-in System Roles</div>
            <div class="tr-kpi-value text-2xl text-primary">{systemRolesCount}</div>
        </div>
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-muted-foreground">Custom Roles</div>
            <div class="tr-kpi-value text-2xl text-[var(--tr-signal-safe)]">{customRolesCount}</div>
        </div>
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-muted-foreground">Module Permissions</div>
            <div class="tr-kpi-value text-2xl text-foreground">{totalPermissions}</div>
        </div>
    </div>

    <div class="tr-panel overflow-clip">
        {#if roles.length === 0}
            <EmptyState
                title="No RBAC Roles Defined"
                description="Run RoleSeeder and PermissionSeeder to initialize ThreatRadar's built-in SOC roles."
            >
                {#snippet icon()}
                    <KeyRound class="size-5 text-primary" />
                {/snippet}
            </EmptyState>
        {:else}
            <ResponsiveTable label="RBAC Roles">
                <table>
                    <thead>
                        <tr>
                            <th>Role</th>
                            <th>Type</th>
                            <th>Operators</th>
                            <th>Permissions</th>
                            <th>Module Coverage</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each roles as role (role.id)}
                            <tr>
                                <td data-label="Role">
                                    <Link href={show(role.id)} class="font-semibold text-foreground hover:text-primary transition-colors">
                                        {formatRoleName(role.name)}
                                    </Link>
                                    <div class="font-mono text-[11px] text-muted-foreground">{role.name}</div>
                                    {#if role.description}
                                        <p class="mt-0.5 max-w-md text-xs text-muted-foreground">{role.description}</p>
                                    {/if}
                                </td>
                                <td data-label="Type">
                                    <ThreatBadge variant={role.name === 'administrator' ? 'critical' : role.is_system_role ? 'system' : 'default'} size="sm">
                                        {role.is_system_role ? 'System Role' : 'Custom'}
                                    </ThreatBadge>
                                </td>
                                <td data-label="Operators" class="font-mono text-xs text-foreground tr-tabular">
                                    {role.users_count}
                                </td>
                                <td data-label="Permissions" class="font-mono text-xs text-primary tr-tabular">
                                    {role.permissions_count} / {totalPermissions}
                                </td>
                                <td data-label="Module Coverage">
                                    <div class="flex flex-wrap gap-1 max-w-xs">
                                        {#each role.modules as mod (mod)}
                                            <span class="rounded border border-border bg-[var(--tr-surface-subtle)] px-1.5 py-0.5 font-mono text-[10px] uppercase text-secondary-foreground">
                                                {mod}
                                            </span>
                                        {/each}
                                    </div>
                                </td>
                                <td data-label="Actions" class="text-right">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <Link href={show(role.id)}>
                                            <Button variant="ghost" size="sm" class="text-primary hover:text-primary">
                                                Inspect
                                            </Button>
                                        </Link>
                                        <Link href={edit(role.id)}>
                                            <Button variant="ghost" size="sm" class="text-secondary-foreground">
                                                Edit Matrix
                                            </Button>
                                        </Link>
                                        {#if !role.is_system_role}
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                disabled={role.users_count > 0}
                                                title={role.users_count > 0 ? 'Unassign users before deleting role' : 'Delete custom role'}
                                                class="text-[var(--tr-signal-critical)] hover:text-[var(--tr-signal-critical)]"
                                                onclick={() => handleDelete(role)}
                                            >
                                                Delete
                                            </Button>
                                        {/if}
                                    </div>
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </ResponsiveTable>
        {/if}
    </div>
</div>
