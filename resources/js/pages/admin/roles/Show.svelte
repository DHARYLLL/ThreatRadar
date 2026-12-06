<script module lang="ts">
    import { index } from '@/routes/admin/roles';

    export const layout = {
        breadcrumbs: [
            { title: 'Administration', href: index() },
            { title: 'Roles & Permissions', href: index() },
            { title: 'Role Details', href: index() },
        ],
    };
</script>

<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import PageHeader from '@/components/threatradar/PageHeader.svelte';
    import ResponsiveTable from '@/components/threatradar/ResponsiveTable.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { can } from '@/lib/permissions';
    import { destroy, edit } from '@/routes/admin/roles';
    import { show as showUser } from '@/routes/admin/users';

    interface PermissionDetail {
        id: number;
        name: string;
        module: string;
        description: string | null;
    }

    interface AssignedUser {
        id: number;
        name: string;
        email: string;
        is_active: boolean;
        assigned_at: string | null;
    }

    interface RoleDetail {
        id: number;
        name: string;
        description: string | null;
        is_system_role: boolean;
        created_at: string | null;
        updated_at: string | null;
    }

    let {
        role,
        permissions = [],
        users = [],
    }: {
        role: RoleDetail;
        permissions: PermissionDetail[];
        users: AssignedUser[];
    } = $props();

    const userPermissions = $derived(page.props.auth?.permissions ?? []);

    const permissionsByModule = $derived.by(() => {
        const grouped: Record<string, PermissionDetail[]> = {};
        for (const p of permissions) {
            if (!grouped[p.module]) grouped[p.module] = [];
            grouped[p.module].push(p);
        }
        return Object.entries(grouped);
    });

    function formatRoleName(raw: string): string {
        return raw.replace(/_/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase());
    }

    function formatDate(iso: string | null): string {
        if (!iso) return '—';
        return new Date(iso).toLocaleString();
    }

    function handleDelete() {
        if (role.is_system_role || users.length > 0) return;
        if (!confirm(`Delete custom role "${formatRoleName(role.name)}"?`)) return;
        router.delete(destroy.url(role.id));
    }
</script>

<AppHead title={`Role · ${formatRoleName(role.name)}`} />

<div class="tr-page">
    <PageHeader
        title={formatRoleName(role.name)}
        description={role.description ?? `Identifier: ${role.name}`}
    >
        {#snippet actions()}
            {#if !role.is_system_role && users.length === 0}
                <Button variant="destructive" onclick={handleDelete}>Delete Role</Button>
            {/if}
            <Link href={edit(role.id)}>
                <Button>Edit Permission Matrix</Button>
            </Link>
            <Link href={index()}>
                <Button variant="outline">Back to Roles</Button>
            </Link>
        {/snippet}
    </PageHeader>

    <div class="tr-panel grid grid-cols-2 sm:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-border overflow-clip">
        <div class="p-4 space-y-1">
            <div class="text-xs font-medium text-muted-foreground">Identifier</div>
            <div class="font-mono text-sm font-semibold text-foreground">{role.name}</div>
        </div>
        <div class="p-4 space-y-1">
            <div class="text-xs font-medium text-muted-foreground">Classification</div>
            <div>
                <ThreatBadge variant={role.name === 'administrator' ? 'critical' : role.is_system_role ? 'system' : 'default'} size="sm">
                    {role.is_system_role ? 'System Role' : 'Custom Role'}
                </ThreatBadge>
            </div>
        </div>
        <div class="p-4 space-y-1">
            <div class="text-xs font-medium text-muted-foreground">Granted Permissions</div>
            <div class="tr-kpi-value text-xl text-primary">{permissions.length}</div>
        </div>
        <div class="p-4 space-y-1">
            <div class="text-xs font-medium text-muted-foreground">Assigned Operators</div>
            <div class="tr-kpi-value text-xl text-[var(--tr-signal-safe)]">{users.length}</div>
        </div>
    </div>

    <!-- Permissions by Module -->
    <section class="tr-panel overflow-clip">
        <div class="flex items-center justify-between gap-2 border-b border-border px-5 py-3.5">
            <h2 class="text-sm font-semibold text-foreground">Granted Permissions ({permissions.length})</h2>
            <Link href={edit(role.id)} class="text-xs font-medium text-primary hover:underline">
                Modify Matrix
            </Link>
        </div>

        {#if permissionsByModule.length === 0}
            <p class="p-6 text-sm text-muted-foreground">No permissions assigned to this role.</p>
        {:else}
            <div class="divide-y divide-border">
                {#each permissionsByModule as [moduleName, perms] (moduleName)}
                    <div class="grid grid-cols-1 gap-3 px-5 py-4 md:grid-cols-12">
                        <div class="md:col-span-3">
                            <div class="font-mono text-xs font-semibold uppercase tracking-wider text-primary">{moduleName}</div>
                        </div>
                        <ul class="md:col-span-9 grid grid-cols-1 gap-x-6 gap-y-2 sm:grid-cols-2">
                            {#each perms as p (p.id)}
                                <li class="text-xs">
                                    <span class="font-mono font-medium text-foreground">{p.name}</span>
                                    {#if p.description}
                                        <p class="text-[11px] text-muted-foreground">{p.description}</p>
                                    {/if}
                                </li>
                            {/each}
                        </ul>
                    </div>
                {/each}
            </div>
        {/if}
    </section>

    <!-- Assigned Users -->
    <section class="tr-panel overflow-clip">
        <div class="border-b border-border px-5 py-3.5 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-foreground">Assigned Operators ({users.length})</h2>
        </div>

        {#if users.length === 0}
            <div class="p-6 text-sm text-muted-foreground">No users currently hold this role.</div>
        {:else}
            <ResponsiveTable label="Operators Assigned to Role">
                <table>
                    <thead>
                        <tr>
                            <th>Operator</th>
                            <th>Email</th>
                            <th>Account Status</th>
                            <th>Assigned At</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each users as u (u.id)}
                            <tr>
                                <td data-label="Operator">
                                    {#if can(userPermissions, 'users.manage')}
                                        <Link href={showUser(u.id)} class="font-medium text-primary hover:underline">
                                            {u.name}
                                        </Link>
                                    {:else}
                                        <span class="font-medium text-foreground">{u.name}</span>
                                    {/if}
                                </td>
                                <td data-label="Email" class="font-mono text-xs text-muted-foreground">{u.email}</td>
                                <td data-label="Account Status">
                                    <ThreatBadge variant={u.is_active ? 'active' : 'critical'} size="sm">
                                        {u.is_active ? 'Active' : 'Deactivated'}
                                    </ThreatBadge>
                                </td>
                                <td data-label="Assigned At" class="text-xs text-muted-foreground tr-tabular">
                                    {formatDate(u.assigned_at)}
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </ResponsiveTable>
        {/if}
    </section>
</div>
