<script module lang="ts">
    import { index } from '@/routes/admin/users';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Administration',
                href: index(),
            },
            {
                title: 'Users',
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import KeyRound from '@lucide/svelte/icons/key-round';
    import Plus from '@lucide/svelte/icons/plus';
    import ShieldCheck from '@lucide/svelte/icons/shield-check';
    import UsersIcon from '@lucide/svelte/icons/users';
    import AppHead from '@/components/AppHead.svelte';
    import EmptyState from '@/components/threatradar/EmptyState.svelte';
    import FilterBar from '@/components/threatradar/FilterBar.svelte';
    import PageHeader from '@/components/threatradar/PageHeader.svelte';
    import PaginationBar from '@/components/threatradar/PaginationBar.svelte';
    import ResponsiveTable from '@/components/threatradar/ResponsiveTable.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { can } from '@/lib/permissions';
    import { debounce } from '@/lib/utils';
    import { index as rolesIndex } from '@/routes/admin/roles';
    import { create, edit, show, toggleActive } from '@/routes/admin/users';

    interface RoleRef {
        id: number;
        name: string;
        is_system_role: boolean;
    }

    interface UserItem {
        id: number;
        name: string;
        email: string;
        is_active: boolean;
        email_verified_at: string | null;
        two_factor_enabled: boolean;
        created_at: string | null;
        roles: RoleRef[];
    }

    interface PaginationLink {
        url: string | null;
        label: string;
        active: boolean;
    }

    interface Pagination {
        current_page: number;
        data: UserItem[];
        from: number | null;
        last_page: number;
        links: PaginationLink[];
        to: number | null;
        total: number;
    }

    let {
        users,
        roles = [],
        summary = { total: 0, active: 0, inactive: 0, administrators: 0 },
        filters = {},
    }: {
        users: Pagination;
        roles: Array<{ id: number; name: string; description: string | null; is_system_role: boolean }>;
        summary: { total: number; active: number; inactive: number; administrators: number };
        filters?: { search?: string | null; role?: string | null; status?: string | null };
    } = $props();

    const currentUserId = $derived(page.props.auth?.user?.id ?? null);
    const userPermissions = $derived(page.props.auth?.permissions ?? []);

    let search = $state(filters.search ?? '');
    let role = $state(filters.role ?? '');
    let status = $state(filters.status ?? '');

    const statusOptions = [
        { value: '', label: 'All Statuses' },
        { value: 'active', label: 'Active' },
        { value: 'inactive', label: 'Deactivated' },
    ];

    let isFirstRun = true;

    const applyFilters = debounce(() => {
        if (isFirstRun) {
            isFirstRun = false;
            return;
        }
        router.get(
            index.url(),
            {
                search: search || undefined,
                role: role || undefined,
                status: status || undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }, 280);

    $effect(() => {
        void search;
        void role;
        void status;
        applyFilters();
    });

    function clearFilters() {
        search = '';
        role = '';
        status = '';
        router.get(index.url(), {}, { preserveState: true, replace: true });
    }

    function formatRoleName(name: string): string {
        return name.replace(/_/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase());
    }

    function roleBadgeVariant(r: RoleRef): 'critical' | 'system' | 'default' {
        if (r.name === 'administrator') return 'critical';
        if (r.is_system_role) return 'system';
        return 'default';
    }

    function handleToggleActive(user: UserItem) {
        const actionLabel = user.is_active ? 'deactivate' : 'activate';
        if (!confirm(`Are you sure you want to ${actionLabel} "${user.name}" (${user.email})?`)) {
            return;
        }
        router.patch(toggleActive.url(user.id), {}, { preserveScroll: true });
    }
</script>

<AppHead title="User Administration" />

<div class="tr-page">
    <PageHeader
        title="User Administration"
        description="Provision SOC accounts, control active access status, and assign least-privilege RBAC roles."
    >
        {#snippet actions()}
            {#if can(userPermissions, 'roles.manage')}
                <Link href={rolesIndex()}>
                    <Button variant="outline">
                        <KeyRound class="size-4" />
                        <span>Roles &amp; Permissions</span>
                    </Button>
                </Link>
            {/if}
            <Link href={create()}>
                <Button>
                    <Plus class="size-4" />
                    <span>New User</span>
                </Button>
            </Link>
        {/snippet}
    </PageHeader>

    <!-- Account Posture KPI Rail -->
    <div class="tr-panel grid grid-cols-2 sm:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-border overflow-clip">
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-muted-foreground">Total Accounts</div>
            <div class="tr-kpi-value text-2xl text-foreground">{summary.total}</div>
        </div>
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-muted-foreground">Active Operators</div>
            <div class="tr-kpi-value text-2xl text-[var(--tr-signal-safe)]">{summary.active}</div>
        </div>
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-muted-foreground">Deactivated</div>
            <div class="tr-kpi-value text-2xl text-[var(--tr-signal-critical)]">{summary.inactive}</div>
        </div>
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-muted-foreground">Active Administrators</div>
            <div class="tr-kpi-value text-2xl text-primary">{summary.administrators}</div>
        </div>
    </div>

    <!-- Filter Bar -->
    <FilterBar>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-12 items-end">
            <div class="md:col-span-5 space-y-1.5">
                <Label for="search" class="text-xs font-medium text-muted-foreground">Search Users</Label>
                <Input
                    id="search"
                    type="text"
                    placeholder="Name or email address..."
                    bind:value={search}
                />
            </div>

            <div class="md:col-span-3 space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground">Assigned Role</Label>
                <Select type="single" bind:value={role}>
                    <SelectTrigger class="w-full">
                        {roles.find((r) => String(r.id) === role)
                            ? formatRoleName(roles.find((r) => String(r.id) === role)!.name)
                            : 'All Roles'}
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="">All Roles</SelectItem>
                        {#each roles as r (r.id)}
                            <SelectItem value={String(r.id)}>{formatRoleName(r.name)}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="md:col-span-2 space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground">Account Status</Label>
                <Select type="single" bind:value={status}>
                    <SelectTrigger class="w-full">
                        {statusOptions.find((o) => o.value === status)?.label ?? 'All Statuses'}
                    </SelectTrigger>
                    <SelectContent>
                        {#each statusOptions as opt (opt.value)}
                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="md:col-span-2">
                <Button variant="outline" onclick={clearFilters} class="w-full">
                    Reset
                </Button>
            </div>
        </div>
    </FilterBar>

    <!-- Users Table -->
    <div class="tr-panel overflow-clip">
        {#if users.data.length === 0}
            <EmptyState
                title="No Matching User Accounts"
                description="No operator accounts match the current search or filter criteria."
            >
                {#snippet icon()}
                    <UsersIcon class="size-5 text-primary" />
                {/snippet}
                {#snippet action()}
                    <Button variant="outline" onclick={clearFilters}>Clear Filters</Button>
                {/snippet}
            </EmptyState>
        {:else}
            <ResponsiveTable label="User Accounts">
                <table>
                    <thead>
                        <tr>
                            <th>Operator</th>
                            <th>Assigned Roles</th>
                            <th>Verification &amp; MFA</th>
                            <th>Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each users.data as item (item.id)}
                            <tr>
                                <td data-label="Operator">
                                    <div class="flex items-center gap-2">
                                        <Link href={show(item.id)} class="font-semibold text-foreground hover:text-primary transition-colors">
                                            {item.name}
                                        </Link>
                                        {#if item.id === currentUserId}
                                            <ThreatBadge variant="system" size="sm">You</ThreatBadge>
                                        {/if}
                                    </div>
                                    <div class="font-mono text-xs text-muted-foreground">{item.email}</div>
                                </td>
                                <td data-label="Assigned Roles">
                                    {#if item.roles.length === 0}
                                        <span class="text-xs text-muted-foreground italic">No roles assigned</span>
                                    {:else}
                                        <div class="flex flex-wrap gap-1.5">
                                            {#each item.roles as r (r.id)}
                                                <ThreatBadge variant={roleBadgeVariant(r)} size="sm">
                                                    {formatRoleName(r.name)}
                                                </ThreatBadge>
                                            {/each}
                                        </div>
                                    {/if}
                                </td>
                                <td data-label="Verification & MFA">
                                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                        {#if item.email_verified_at}
                                            <span class="inline-flex items-center gap-1 text-[var(--tr-signal-safe)]">
                                                <ShieldCheck class="size-3.5" /> Verified
                                            </span>
                                        {:else}
                                            <span class="text-[var(--tr-signal-medium)]">Unverified</span>
                                        {/if}
                                        {#if item.two_factor_enabled}
                                            <span class="rounded border border-primary/30 bg-primary/10 px-1.5 py-0.5 font-mono text-[10px] text-primary">
                                                2FA ON
                                            </span>
                                        {/if}
                                    </div>
                                </td>
                                <td data-label="Status">
                                    <ThreatBadge variant={item.is_active ? 'active' : 'critical'} size="sm" pulse={item.is_active}>
                                        {item.is_active ? 'Active' : 'Deactivated'}
                                    </ThreatBadge>
                                </td>
                                <td data-label="Actions" class="text-right">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <Link href={show(item.id)}>
                                            <Button variant="ghost" size="sm" class="text-primary hover:text-primary">
                                                Inspect
                                            </Button>
                                        </Link>
                                        <Link href={edit(item.id)}>
                                            <Button variant="ghost" size="sm" class="text-secondary-foreground">
                                                Edit
                                            </Button>
                                        </Link>
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            disabled={item.id === currentUserId}
                                            class={item.is_active
                                                ? 'text-[var(--tr-signal-critical)] hover:text-[var(--tr-signal-critical)]'
                                                : 'text-[var(--tr-signal-safe)] hover:text-[var(--tr-signal-safe)]'}
                                            onclick={() => handleToggleActive(item)}
                                        >
                                            {item.is_active ? 'Deactivate' : 'Activate'}
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </ResponsiveTable>

            <PaginationBar
                from={users.from}
                to={users.to}
                total={users.total}
                lastPage={users.last_page}
                links={users.links}
                itemLabel="users"
            />
        {/if}
    </div>
</div>
