<script module lang="ts">
    import { index } from '@/routes/admin/users';

    export const layout = {
        breadcrumbs: [
            { title: 'Administration', href: index() },
            { title: 'Users', href: index() },
            { title: 'Operator Profile', href: index() },
        ],
    };
</script>

<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import KeyRound from '@lucide/svelte/icons/key-round';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import AppHead from '@/components/AppHead.svelte';
    import PageHeader from '@/components/threatradar/PageHeader.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { can } from '@/lib/permissions';
    import { show as showRole } from '@/routes/admin/roles';
    import { edit, toggleActive } from '@/routes/admin/users';

    interface RoleSummary {
        id: number;
        name: string;
        description: string | null;
        is_system_role: boolean;
        assigned_at: string | null;
    }

    interface EffectivePermission {
        id: number;
        name: string;
        module: string;
        description: string | null;
    }

    interface UserDetail {
        id: number;
        name: string;
        email: string;
        is_active: boolean;
        email_verified_at: string | null;
        two_factor_enabled: boolean;
        created_at: string | null;
        updated_at: string | null;
        roles: RoleSummary[];
    }

    let {
        user,
        effectivePermissions = [],
    }: {
        user: UserDetail;
        effectivePermissions: EffectivePermission[];
    } = $props();

    const currentUserId = $derived(page.props.auth?.user?.id ?? null);
    const userPermissions = $derived(page.props.auth?.permissions ?? []);

    const permissionsByModule = $derived.by(() => {
        const grouped: Record<string, EffectivePermission[]> = {};
        for (const perm of effectivePermissions) {
            if (!grouped[perm.module]) grouped[perm.module] = [];
            grouped[perm.module].push(perm);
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

    function handleToggleActive() {
        const actionLabel = user.is_active ? 'deactivate' : 'activate';
        if (!confirm(`Are you sure you want to ${actionLabel} "${user.name}"?`)) {
            return;
        }
        router.patch(toggleActive.url(user.id), {}, { preserveScroll: true });
    }
</script>

<AppHead title={`${user.name} · Operator Profile`} />

<div class="tr-page">
    <PageHeader
        title={user.name}
        description={`${user.email} · Effective access derived from ${user.roles.length} assigned role(s) and ${effectivePermissions.length} unique permission(s).`}
    >
        {#snippet actions()}
            {#if user.id !== currentUserId}
                <Button
                    variant="outline"
                    class={user.is_active ? 'text-[#FDA4AF]' : 'text-[#6EE7B7]'}
                    onclick={handleToggleActive}
                >
                    {user.is_active ? 'Deactivate Account' : 'Activate Account'}
                </Button>
            {/if}
            <Link href={edit(user.id)}>
                <Button>Edit Operator</Button>
            </Link>
            <Link href={index()}>
                <Button variant="outline">Back to Users</Button>
            </Link>
        {/snippet}
    </PageHeader>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        <!-- Account Metadata -->
        <section class="tr-panel p-5 sm:p-6 space-y-4 lg:col-span-5">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold text-[#F4F6FB]">Account Security Profile</h2>
                <ThreatBadge variant={user.is_active ? 'active' : 'critical'} size="sm" pulse={user.is_active}>
                    {user.is_active ? 'Active' : 'Deactivated'}
                </ThreatBadge>
            </div>

            <dl class="divide-y divide-white/[0.06] text-sm">
                <div class="flex justify-between gap-4 py-2.5">
                    <dt class="text-[#98A2B3]">Operator Name</dt>
                    <dd class="font-medium text-[#F4F6FB] text-right">{user.name}</dd>
                </div>
                <div class="flex justify-between gap-4 py-2.5">
                    <dt class="text-[#98A2B3]">Email</dt>
                    <dd class="font-mono text-xs text-[#F4F6FB] text-right">{user.email}</dd>
                </div>
                <div class="flex justify-between gap-4 py-2.5">
                    <dt class="text-[#98A2B3]">Email Verification</dt>
                    <dd class="text-right">
                        {#if user.email_verified_at}
                            <span class="inline-flex items-center gap-1 text-xs font-medium text-[#6EE7B7]">
                                <ShieldCheck class="size-3.5" /> Verified
                            </span>
                        {:else}
                            <span class="text-xs font-medium text-[#FBBF24]">Unverified</span>
                        {/if}
                    </dd>
                </div>
                <div class="flex justify-between gap-4 py-2.5">
                    <dt class="text-[#98A2B3]">Two-Factor Auth</dt>
                    <dd class="font-mono text-xs text-right {user.two_factor_enabled ? 'text-[#34D399]' : 'text-[#6B7280]'}">
                        {user.two_factor_enabled ? 'Configured' : 'Disabled'}
                    </dd>
                </div>
                <div class="flex justify-between gap-4 py-2.5">
                    <dt class="text-[#98A2B3]">Provisioned</dt>
                    <dd class="text-xs text-[#CBD5E1] tr-tabular text-right">{formatDate(user.created_at)}</dd>
                </div>
            </dl>
        </section>

        <!-- Assigned Roles -->
        <section class="tr-panel p-5 sm:p-6 space-y-4 lg:col-span-7">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <KeyRound class="size-4 text-[#38BDF8]" />
                    <h2 class="text-base font-semibold text-[#F4F6FB]">Assigned Roles ({user.roles.length})</h2>
                </div>
                <Link href={edit(user.id)} class="text-xs font-medium text-[#38BDF8] hover:underline">
                    Modify Roles
                </Link>
            </div>

            {#if user.roles.length === 0}
                <div class="rounded-lg border border-dashed border-white/12 bg-[#090D16] p-6 text-center text-sm text-[#98A2B3]">
                    No RBAC roles assigned. This user will receive 403 Forbidden across protected SOC modules until a role is granted.
                </div>
            {:else}
                <div class="space-y-2.5">
                    {#each user.roles as role (role.id)}
                        <div class="rounded-lg border border-white/[0.08] bg-[#090D16] p-3.5 flex flex-wrap items-center justify-between gap-3">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    {#if can(userPermissions, 'roles.manage')}
                                        <Link href={showRole(role.id)} class="text-sm font-semibold text-[#38BDF8] hover:underline">
                                            {formatRoleName(role.name)}
                                        </Link>
                                    {:else}
                                        <span class="text-sm font-semibold text-[#F4F6FB]">{formatRoleName(role.name)}</span>
                                    {/if}
                                    <ThreatBadge variant={role.is_system_role ? 'system' : 'default'} size="sm">
                                        {role.is_system_role ? 'System' : 'Custom'}
                                    </ThreatBadge>
                                </div>
                                {#if role.description}
                                    <p class="text-xs text-[#98A2B3]">{role.description}</p>
                                {/if}
                            </div>
                            <span class="font-mono text-[11px] text-[#6B7280] tr-tabular">
                                Assigned {formatDate(role.assigned_at)}
                            </span>
                        </div>
                    {/each}
                </div>
            {/if}
        </section>
    </div>

    <!-- Effective Permissions Matrix -->
    <section class="tr-panel p-5 sm:p-6 space-y-4">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-semibold text-[#F4F6FB]">Effective Module Permissions ({effectivePermissions.length})</h2>
                <p class="text-xs text-[#98A2B3] mt-0.5">Union of all permissions granted by assigned roles.</p>
            </div>
        </div>

        {#if permissionsByModule.length === 0}
            <p class="text-sm text-[#6B7280]">No active module permissions.</p>
        {:else}
            <div class="grid grid-cols-1 gap-3.5 md:grid-cols-2 xl:grid-cols-3">
                {#each permissionsByModule as [moduleName, perms] (moduleName)}
                    <div class="rounded-lg border border-white/[0.08] bg-[#090D16] p-4 space-y-2.5">
                        <div class="text-xs font-mono uppercase tracking-wider text-[#38BDF8]">
                            {moduleName}
                        </div>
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
</div>
