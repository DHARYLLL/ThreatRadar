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

    <div class="tr-panel grid grid-cols-2 sm:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-white/[0.07] overflow-hidden">
        <div class="p-4 space-y-1">
            <div class="text-xs font-medium text-[#98A2B3]">Identifier</div>
            <div class="font-mono text-sm font-semibold text-[#F4F6FB]">{role.name}</div>
        </div>
        <div class="p-4 space-y-1">
            <div class="text-xs font-medium text-[#98A2B3]">Classification</div>
            <div>
                <ThreatBadge variant={role.name === 'administrator' ? 'critical' : role.is_system_role ? 'system' : 'default'} size="sm">
                    {role.is_system_role ? 'System Role' : 'Custom Role'}
                </ThreatBadge>
            </div>
        </div>
        <div class="p-4 space-y-1">
            <div class="text-xs font-medium text-[#98A2B3]">Granted Permissions</div>
            <div class="font-mono text-xl font-bold text-[#38BDF8] tr-tabular">{permissions.length}</div>
        </div>
        <div class="p-4 space-y-1">
            <div class="text-xs font-medium text-[#98A2B3]">Assigned Operators</div>
            <div class="font-mono text-xl font-bold text-[#34D399] tr-tabular">{users.length}</div>
        </div>
    </div>

    <!-- Permissions by Module -->
    <section class="tr-panel p-5 sm:p-6 space-y-4">
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-base font-semibold text-[#F4F6FB]">Granted Permissions ({permissions.length})</h2>
            <Link href={edit(role.id)} class="text-xs font-medium text-[#38BDF8] hover:underline">
                Modify Matrix
            </Link>
        </div>

        {#if permissionsByModule.length === 0}
            <p class="text-sm text-[#6B7280]">No permissions assigned to this role.</p>
        {:else}
            <div class="grid grid-cols-1 gap-3.5 md:grid-cols-2 xl:grid-cols-3">
                {#each permissionsByModule as [moduleName, perms] (moduleName)}
                    <div class="rounded-lg border border-white/[0.08] bg-[#090D16] p-4 space-y-2.5">
                        <div class="text-xs font-mono uppercase tracking-wider text-[#38BDF8]">{moduleName}</div>
                        <ul class="space-y-1.5">
                            {#each perms as p (p.id)}
                                <li class="text-xs">
                                    <span class="font-mono font-medium text-[#F4F6FB]">{p.name}</span>
                                    {#if p.description}
                                        <p class="text-[11px] text-[#98A2B3]">{p.description}</p>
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
    <section class="tr-panel overflow-hidden">
        <div class="border-b border-white/[0.08] px-5 py-3.5 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-[#F4F6FB]">Assigned Operators ({users.length})</h2>
        </div>

        {#if users.length === 0}
            <div class="p-6 text-sm text-[#98A2B3]">No users currently hold this role.</div>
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
                                        <Link href={showUser(u.id)} class="font-medium text-[#38BDF8] hover:underline">
                                            {u.name}
                                        </Link>
                                    {:else}
                                        <span class="font-medium text-[#F4F6FB]">{u.name}</span>
                                    {/if}
                                </td>
                                <td data-label="Email" class="font-mono text-xs text-[#98A2B3]">{u.email}</td>
                                <td data-label="Account Status">
                                    <ThreatBadge variant={u.is_active ? 'active' : 'critical'} size="sm">
                                        {u.is_active ? 'Active' : 'Deactivated'}
                                    </ThreatBadge>
                                </td>
                                <td data-label="Assigned At" class="text-xs text-[#98A2B3] tr-tabular">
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
