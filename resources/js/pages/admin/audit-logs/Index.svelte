<script module lang="ts">
    import { index } from '@/routes/admin/audit-logs';

    export const layout = {
        breadcrumbs: [
            { title: 'Analytics & Audit', href: index() },
            { title: 'Audit Logs', href: index() },
        ],
    };
</script>

<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import ScrollText from '@lucide/svelte/icons/scroll-text';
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
    import { debounce } from '@/lib/utils';
    import { show } from '@/routes/admin/audit-logs';

    interface AuditActor {
        id: number;
        name: string;
        email: string;
    }

    interface AuditLogItem {
        id: number;
        action: string;
        entity_type: string | null;
        entity_id: number | null;
        entity_url: string | null;
        ip_address: string | null;
        user_agent: string | null;
        created_at: string | null;
        actor: AuditActor | null;
        has_old_values: boolean;
        has_new_values: boolean;
    }

    interface PaginationLink {
        url: string | null;
        label: string;
        active: boolean;
    }

    interface Pagination {
        current_page: number;
        data: AuditLogItem[];
        from: number | null;
        last_page: number;
        links: PaginationLink[];
        to: number | null;
        total: number;
    }

    let {
        logs,
        summary = { total: 0, last_24h: 0, unique_actors: 0, system_events: 0 },
        options = { actions: [], entityTypes: [], actors: [] },
        filters = {},
    }: {
        logs: Pagination;
        summary: { total: number; last_24h: number; unique_actors: number; system_events: number };
        options: {
            actions: string[];
            entityTypes: string[];
            actors: Array<{ id: string; name: string; email: string }>;
        };
        filters?: {
            search?: string | null;
            action?: string | null;
            entity_type?: string | null;
            actor?: string | null;
            date_from?: string | null;
            date_to?: string | null;
        };
    } = $props();

    let search = $state(filters.search ?? '');
    let action = $state(filters.action ?? '');
    let entityType = $state(filters.entity_type ?? '');
    let actor = $state(filters.actor ?? '');
    let dateFrom = $state(filters.date_from ?? '');
    let dateTo = $state(filters.date_to ?? '');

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
                action: action || undefined,
                entity_type: entityType || undefined,
                actor: actor || undefined,
                date_from: dateFrom || undefined,
                date_to: dateTo || undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }, 280);

    $effect(() => {
        void search;
        void action;
        void entityType;
        void actor;
        void dateFrom;
        void dateTo;
        applyFilters();
    });

    function clearFilters() {
        search = '';
        action = '';
        entityType = '';
        actor = '';
        dateFrom = '';
        dateTo = '';
        router.get(index.url(), {}, { preserveState: true, replace: true });
    }

    function actionVariant(act: string): 'critical' | 'high' | 'medium' | 'active' | 'system' | 'default' {
        if (act.includes('deleted') || act.includes('deactivated') || act.includes('failed')) return 'critical';
        if (act.includes('escalated')) return 'high';
        if (act.includes('updated') || act.includes('reviewed')) return 'medium';
        if (act.includes('created') || act.includes('activated') || act.includes('completed')) return 'active';
        if (act.includes('exported') || act.includes('login')) return 'system';
        return 'default';
    }

    function formatDate(iso: string | null): string {
        if (!iso) return '—';
        return new Date(iso).toLocaleString();
    }

    function selectedActorLabel(): string {
        if (!actor) return 'All Actors';
        if (actor === 'system') return 'System (Automated)';
        return options.actors.find((a) => a.id === actor)?.name ?? 'All Actors';
    }
</script>

<AppHead title="Audit Logs" />

<div class="tr-page">
    <PageHeader
        title="Audit Logs"
        description="Append-only operational accountability trail across scans, triage decisions, risk reassessments, authentication, and RBAC changes."
    >
        {#snippet actions()}
            <ThreatBadge variant="system" size="lg">Append-Only · Read-Only</ThreatBadge>
        {/snippet}
    </PageHeader>

    <!-- Audit KPI Strip -->
    <div class="tr-panel grid grid-cols-2 sm:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-border overflow-clip">
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-muted-foreground">Total Events Logged</div>
            <div class="tr-kpi-value text-2xl text-foreground">{summary.total}</div>
        </div>
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-muted-foreground">Last 24 Hours</div>
            <div class="tr-kpi-value text-2xl text-primary">{summary.last_24h}</div>
        </div>
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-muted-foreground">Distinct Operators</div>
            <div class="tr-kpi-value text-2xl text-[var(--tr-signal-safe)]">{summary.unique_actors}</div>
        </div>
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-muted-foreground">Automated / Guest Events</div>
            <div class="tr-kpi-value text-2xl text-foreground">{summary.system_events}</div>
        </div>
    </div>

    <!-- Filter Bar -->
    <FilterBar>
        <div class="grid grid-cols-1 gap-3.5 md:grid-cols-12 items-end">
            <div class="md:col-span-4 space-y-1.5">
                <Label for="audit-search" class="text-xs font-medium text-muted-foreground">Search</Label>
                <Input
                    id="audit-search"
                    type="text"
                    placeholder="Action, entity, ID, IP, or operator..."
                    bind:value={search}
                />
            </div>

            <div class="md:col-span-2 space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground">Action</Label>
                <Select type="single" bind:value={action}>
                    <SelectTrigger class="w-full">
                        {action || 'All Actions'}
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="">All Actions</SelectItem>
                        {#each options.actions as act (act)}
                            <SelectItem value={act}>{act}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="md:col-span-2 space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground">Entity</Label>
                <Select type="single" bind:value={entityType}>
                    <SelectTrigger class="w-full">
                        {entityType || 'All Entities'}
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="">All Entities</SelectItem>
                        {#each options.entityTypes as et (et)}
                            <SelectItem value={et}>{et}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="md:col-span-2 space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground">Actor</Label>
                <Select type="single" bind:value={actor}>
                    <SelectTrigger class="w-full">
                        {selectedActorLabel()}
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="">All Actors</SelectItem>
                        <SelectItem value="system">System (Automated)</SelectItem>
                        {#each options.actors as a (a.id)}
                            <SelectItem value={a.id}>{a.name}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="md:col-span-2">
                <Button variant="outline" onclick={clearFilters} class="w-full">Reset</Button>
            </div>

            <div class="md:col-span-3 space-y-1.5">
                <Label for="audit-from" class="text-xs font-medium text-muted-foreground">From Date</Label>
                <Input id="audit-from" type="date" bind:value={dateFrom} />
            </div>

            <div class="md:col-span-3 space-y-1.5">
                <Label for="audit-to" class="text-xs font-medium text-muted-foreground">To Date</Label>
                <Input id="audit-to" type="date" bind:value={dateTo} />
            </div>
        </div>
    </FilterBar>

    <!-- Audit Table -->
    <div class="tr-panel overflow-clip">
        {#if logs.data.length === 0}
            <EmptyState
                title="No Audit Events Match"
                description="No audit trail records match the selected filters or date range."
            >
                {#snippet icon()}
                    <ScrollText class="size-5 text-primary" />
                {/snippet}
                {#snippet action()}
                    <Button variant="outline" onclick={clearFilters}>Clear Filters</Button>
                {/snippet}
            </EmptyState>
        {:else}
            <ResponsiveTable label="Audit Log Entries">
                <table>
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>Actor</th>
                            <th>Action</th>
                            <th>Entity</th>
                            <th>Changes</th>
                            <th>IP Address</th>
                            <th class="text-right">Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each logs.data as item (item.id)}
                            <tr>
                                <td data-label="Timestamp" class="text-xs text-muted-foreground tr-tabular whitespace-nowrap">
                                    {formatDate(item.created_at)}
                                </td>
                                <td data-label="Actor">
                                    {#if item.actor}
                                        <div class="font-medium text-foreground">{item.actor.name}</div>
                                        <div class="font-mono text-[11px] text-muted-foreground">{item.actor.email}</div>
                                    {:else}
                                        <ThreatBadge variant="default" size="sm">System / Guest</ThreatBadge>
                                    {/if}
                                </td>
                                <td data-label="Action">
                                    <ThreatBadge variant={actionVariant(item.action)} size="sm">
                                        {item.action}
                                    </ThreatBadge>
                                </td>
                                <td data-label="Entity" class="font-mono text-xs">
                                    {#if item.entity_type}
                                        {#if item.entity_url}
                                            <Link href={item.entity_url} class="text-primary hover:underline">
                                                {item.entity_type}{item.entity_id ? ` #${item.entity_id}` : ''}
                                            </Link>
                                        {:else}
                                            <span class="text-foreground">
                                                {item.entity_type}{item.entity_id ? ` #${item.entity_id}` : ''}
                                            </span>
                                        {/if}
                                    {:else}
                                        <span class="text-muted-foreground">—</span>
                                    {/if}
                                </td>
                                <td data-label="Changes" class="font-mono text-[11px] text-muted-foreground">
                                    {#if item.has_old_values && item.has_new_values}
                                        Before → After
                                    {:else if item.has_new_values}
                                        Recorded payload
                                    {:else if item.has_old_values}
                                        Removed snapshot
                                    {:else}
                                        —
                                    {/if}
                                </td>
                                <td data-label="IP Address" class="font-mono text-xs text-muted-foreground">
                                    {item.ip_address ?? '—'}
                                </td>
                                <td data-label="Details" class="text-right">
                                    <Link href={show(item.id)}>
                                        <Button variant="ghost" size="sm" class="text-primary hover:text-primary">
                                            Inspect
                                        </Button>
                                    </Link>
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </ResponsiveTable>

            <PaginationBar
                from={logs.from}
                to={logs.to}
                total={logs.total}
                lastPage={logs.last_page}
                links={logs.links}
                itemLabel="audit events"
            />
        {/if}
    </div>
</div>
