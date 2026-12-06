<script module lang="ts">
    import { index } from '@/routes/threats/events';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Threat Management',
                href: index(),
            },
            {
                title: 'Security Events',
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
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
    import { show } from '@/routes/threats/events';

    interface EventSource {
        id: number;
        name: string;
        source_type: string;
    }

    interface LinkedFinding {
        id: number;
        finding_number: string;
        severity: 'critical' | 'high' | 'medium' | 'low';
    }

    interface SecurityEventItem {
        id: number;
        event_source_id: number | null;
        external_event_id: string | null;
        event_type: string;
        occurred_at: string | null;
        received_at: string | null;
        created_at: string;
        event_source: EventSource | null;
        creator: { name: string } | null;
        findings: LinkedFinding[];
    }

    interface PaginationLink {
        url: string | null;
        label: string;
        active: boolean;
    }

    interface Pagination {
        current_page: number;
        data: SecurityEventItem[];
        from: number | null;
        last_page: number;
        links: PaginationLink[];
        per_page: number;
        to: number | null;
        total: number;
    }

    interface Filters {
        search?: string | null;
        source?: string | null;
        type?: string | null;
        sort?: string | null;
        direction?: string | null;
    }

    let {
        events,
        sources = [],
        eventTypes = [],
        filters = {},
    }: {
        events: Pagination;
        sources: EventSource[];
        eventTypes: string[];
        filters: Filters;
    } = $props();

    let search = $state(filters.search ?? '');
    let source = $state(filters.source ?? '');
    let type = $state(filters.type ?? '');
    let sort = $state(filters.sort ?? 'received_at');
    let direction = $state(filters.direction ?? 'desc');

    let isFirstRun = true;

    const applyFilters = debounce(() => {
        if (isFirstRun) {
            isFirstRun = false;
            return;
        }
        const params: Record<string, string> = {};
        if (search) params.search = search;
        if (source) params.source = source;
        if (type) params.type = type;
        if (sort) params.sort = sort;
        if (direction) params.direction = direction;

        router.get(index.url(), params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }, 280);

    function toggleSort(column: string) {
        if (sort === column) {
            direction = direction === 'asc' ? 'desc' : 'asc';
        } else {
            sort = column;
            direction = 'desc';
        }
        applyFilters();
    }

    function clearFilters() {
        search = '';
        source = '';
        type = '';
        sort = 'received_at';
        direction = 'desc';
        router.get(index.url(), {}, { preserveState: true, replace: true });
    }

    function formatDate(iso: string | null): string {
        if (!iso) return '—';
        const d = new Date(iso);
        return Number.isNaN(d.getTime())
            ? iso
            : d.toLocaleString(undefined, {
                  month: 'short',
                  day: 'numeric',
                  year: 'numeric',
                  hour: '2-digit',
                  minute: '2-digit',
              });
    }

    function formatEventType(val: string): string {
        return val.replace(/_/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase());
    }

    $effect(() => {
        void search;
        void source;
        void type;
        applyFilters();
    });
</script>

<AppHead title="Security Events" />

<div class="tr-page">
    <PageHeader
        title="Security Events"
        description="Raw security telemetry collected from external integrations and internal event sources"
    >
        {#snippet actions()}
            <ThreatBadge variant="active" size="md" pulse={true}>
                Ingestion Pipeline Active
            </ThreatBadge>
        {/snippet}
    </PageHeader>

    <!-- Filters -->
    <FilterBar>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-12 items-end">
            <div class="md:col-span-4 space-y-1.5">
                <Label for="search" class="text-xs font-medium text-muted-foreground">Search</Label>
                <Input
                    id="search"
                    type="text"
                    placeholder="External ID, event type..."
                    bind:value={search}
                />
            </div>

            <div class="md:col-span-3 space-y-1.5">
                <Label for="source" class="text-xs font-medium text-muted-foreground">Event Source</Label>
                <Select bind:value={source}>
                    <SelectTrigger class="w-full">
                        <span>
                            {sources.find((s) => String(s.id) === source)?.name || 'All Sources'}
                        </span>
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="">All Sources</SelectItem>
                        {#each sources as s (s.id)}
                            <SelectItem value={String(s.id)}>{s.name}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="md:col-span-3 space-y-1.5">
                <Label for="type" class="text-xs font-medium text-muted-foreground">Event Type</Label>
                <Select bind:value={type}>
                    <SelectTrigger class="w-full">
                        <span>
                            {type ? formatEventType(type) : 'All Event Types'}
                        </span>
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="">All Event Types</SelectItem>
                        {#each eventTypes as et (et)}
                            <SelectItem value={et}>{formatEventType(et)}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            {#if search || source || type}
                <div class="md:col-span-2">
                    <Button variant="outline" onclick={clearFilters} class="w-full">
                        Reset Filters
                    </Button>
                </div>
            {/if}
        </div>
    </FilterBar>

    <!-- Stats Summary Bar -->
    <div class="tr-panel grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-border overflow-clip">
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-muted-foreground">Total Events</div>
            <div class="tr-kpi-value text-2xl text-foreground">{events.total}</div>
        </div>
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-muted-foreground">Configured Sources</div>
            <div class="tr-kpi-value text-2xl text-foreground">{sources.length}</div>
        </div>
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-muted-foreground">Showing</div>
            <div class="tr-kpi-value text-2xl text-foreground">
                {#if events.from && events.to}
                    {events.from}–{events.to}
                {:else}
                    0
                {/if}
            </div>
        </div>
    </div>

    <!-- Events Table -->
    <div class="tr-panel overflow-clip">
        {#if events.data.length > 0}
            <ResponsiveTable label="Security Events">
                <table>
                    <thead>
                        <tr>
                            <th>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 uppercase tracking-wider cursor-pointer transition-colors hover:text-primary {sort === 'external_event_id' ? 'text-primary' : ''}"
                                    onclick={() => toggleSort('external_event_id')}
                                >
                                    External ID
                                    {#if sort === 'external_event_id'}
                                        <span>{direction === 'asc' ? '↑' : '↓'}</span>
                                    {/if}
                                </button>
                            </th>
                            <th>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 uppercase tracking-wider cursor-pointer transition-colors hover:text-primary {sort === 'event_type' ? 'text-primary' : ''}"
                                    onclick={() => toggleSort('event_type')}
                                >
                                    Event Type
                                    {#if sort === 'event_type'}
                                        <span>{direction === 'asc' ? '↑' : '↓'}</span>
                                    {/if}
                                </button>
                            </th>
                            <th>Source</th>
                            <th>Findings</th>
                            <th>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 uppercase tracking-wider cursor-pointer transition-colors hover:text-primary {sort === 'occurred_at' ? 'text-primary' : ''}"
                                    onclick={() => toggleSort('occurred_at')}
                                >
                                    Occurred
                                    {#if sort === 'occurred_at'}
                                        <span>{direction === 'asc' ? '↑' : '↓'}</span>
                                    {/if}
                                </button>
                            </th>
                            <th>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 uppercase tracking-wider cursor-pointer transition-colors hover:text-primary {sort === 'received_at' ? 'text-primary' : ''}"
                                    onclick={() => toggleSort('received_at')}
                                >
                                    Received
                                    {#if sort === 'received_at'}
                                        <span>{direction === 'asc' ? '↑' : '↓'}</span>
                                    {/if}
                                </button>
                            </th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each events.data as ev (ev.id)}
                            <tr>
                                <td data-label="External ID">
                                    <Link
                                        href={show(ev.id)}
                                        class="font-mono text-xs font-semibold text-primary hover:underline"
                                    >
                                        {ev.external_event_id || `EVT-${ev.id}`}
                                    </Link>
                                </td>
                                <td data-label="Event Type">
                                    <span class="inline-flex items-center rounded-md border border-border bg-muted px-2.5 py-0.5 text-xs font-medium text-foreground">
                                        {formatEventType(ev.event_type)}
                                    </span>
                                </td>
                                <td data-label="Source">
                                    {#if ev.event_source}
                                        <span class="text-xs text-muted-foreground">{ev.event_source.name}</span>
                                    {:else}
                                        <span class="text-xs italic text-muted-foreground">Manual / Direct</span>
                                    {/if}
                                </td>
                                <td data-label="Findings">
                                    {#if ev.findings && ev.findings.length > 0}
                                        <ThreatBadge variant="active" size="sm">
                                            {ev.findings.length} Linked
                                        </ThreatBadge>
                                    {:else}
                                        <ThreatBadge variant="default" size="sm">
                                            Unlinked
                                        </ThreatBadge>
                                    {/if}
                                </td>
                                <td data-label="Occurred" class="text-xs text-muted-foreground whitespace-nowrap tr-tabular">
                                    {formatDate(ev.occurred_at)}
                                </td>
                                <td data-label="Received" class="text-xs text-muted-foreground whitespace-nowrap tr-tabular">
                                    {formatDate(ev.received_at)}
                                </td>
                                <td data-label="Actions" class="text-right">
                                    <Link href={show(ev.id)}>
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
                from={events.from}
                to={events.to}
                total={events.total}
                lastPage={events.last_page}
                links={events.links}
                itemLabel="events"
            />
        {:else}
            <EmptyState
                title="No security events found"
                description={search || source || type
                    ? 'Try adjusting your search or filter criteria.'
                    : 'Security events ingested from integrations or manual feeds will appear here.'}
            >
                {#snippet icon()}
                    <svg
                        class="size-5 text-primary"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                    >
                        <polyline points="22 12 18 12 15 21 9 3 6 12 2 12" />
                    </svg>
                {/snippet}
                {#snippet action()}
                    {#if search || source || type}
                        <Button variant="outline" size="sm" onclick={clearFilters}>
                            Clear Filters
                        </Button>
                    {/if}
                {/snippet}
            </EmptyState>
        {/if}
    </div>
</div>
