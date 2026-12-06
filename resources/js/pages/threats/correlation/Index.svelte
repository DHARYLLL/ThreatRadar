<script module lang="ts">
    import { index } from '@/routes/threats/correlation';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Threat Management',
                href: index(),
            },
            {
                title: 'Event Correlation',
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import GitBranch from '@lucide/svelte/icons/git-branch';
    import Globe from '@lucide/svelte/icons/globe';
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
    import { index as scansIndex } from '@/routes/scans';
    import { show } from '@/routes/threats/correlation';

    interface CorrelationGroupItem {
        id: number;
        group_number: string;
        name: string;
        description: string | null;
        status: string;
        reviewed_at: string | null;
        created_at: string;
        creator_name: string | null;
        reviewer_name: string | null;
        findings_count: number;
    }

    interface PaginationLink {
        url: string | null;
        label: string;
        active: boolean;
    }

    interface Pagination {
        current_page: number;
        data: CorrelationGroupItem[];
        from: number | null;
        last_page: number;
        links: PaginationLink[];
        to: number | null;
        total: number;
    }

    let {
        groups,
        filters = {},
    }: {
        groups: Pagination;
        filters: { search?: string | null; status?: string | null };
    } = $props();

    let search = $state(filters.search ?? '');
    let status = $state(filters.status ?? '');

    const statusOptions = [
        { value: '', label: 'All Statuses' },
        { value: 'proposed', label: 'Proposed' },
        { value: 'under_review', label: 'Under Review' },
        { value: 'confirmed', label: 'Confirmed' },
        { value: 'rejected', label: 'Rejected' },
        { value: 'closed', label: 'Closed' },
    ];

    let isFirstRun = true;

    const applyFilters = debounce(() => {
        if (isFirstRun) {
            isFirstRun = false;
            return;
        }
        const params: Record<string, string> = {};
        if (search) params.search = search;
        if (status) params.status = status;

        router.get(index.url(), params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }, 280);

    function clearFilters() {
        search = '';
        status = '';
        router.get(index.url(), {}, { preserveState: true, replace: true });
    }

    function formatStatus(val: string): string {
        return val.replace(/_/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase());
    }

    function statusVariant(val: string): 'active' | 'high' | 'medium' | 'low' | 'default' {
        switch (val) {
            case 'confirmed':
                return 'active';
            case 'under_review':
                return 'medium';
            case 'rejected':
                return 'high';
            case 'proposed':
                return 'low';
            default:
                return 'default';
        }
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
              });
    }

    $effect(() => {
        void search;
        void status;
        applyFilters();
    });
</script>

<AppHead title="Event Correlation" />

<div class="tr-page">
    <PageHeader
        title="Event Correlation"
        description="Automatically proposed finding clusters across shared domains, assets, and resolved IPs for analyst review"
    >
        {#snippet actions()}
            <Link href={scansIndex()}>
                <Button size="sm">
                    <Globe class="size-3.5" />
                    <span>Scan Website</span>
                </Button>
            </Link>
        {/snippet}
    </PageHeader>

    <FilterBar>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-12 items-end">
            <div class="md:col-span-6 space-y-1.5">
                <Label for="search" class="text-xs font-medium text-muted-foreground">Search</Label>
                <Input
                    id="search"
                    type="text"
                    placeholder="Group number, name, description..."
                    bind:value={search}
                />
            </div>

            <div class="md:col-span-4 space-y-1.5">
                <Label for="status" class="text-xs font-medium text-muted-foreground">Review Status</Label>
                <Select bind:value={status}>
                    <SelectTrigger class="w-full">
                        <span>
                            {statusOptions.find((o) => o.value === status)?.label || 'All Statuses'}
                        </span>
                    </SelectTrigger>
                    <SelectContent>
                        {#each statusOptions as opt (opt.value)}
                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            {#if search || status}
                <div class="md:col-span-2">
                    <Button variant="outline" onclick={clearFilters} class="w-full">
                        Reset Filters
                    </Button>
                </div>
            {/if}
        </div>
    </FilterBar>

    <div class="tr-panel grid grid-cols-2 divide-x divide-border overflow-clip">
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-muted-foreground">Correlation Groups</div>
            <div class="tr-kpi-value text-2xl text-foreground">{groups.total}</div>
        </div>
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-muted-foreground">Showing</div>
            <div class="tr-kpi-value text-2xl text-foreground">
                {#if groups.from && groups.to}
                    {groups.from}–{groups.to}
                {:else}
                    0
                {/if}
            </div>
        </div>
    </div>

    <div class="tr-panel overflow-clip">
        {#if groups.data.length > 0}
            <ResponsiveTable label="Event Correlation Groups">
                <table>
                    <thead>
                        <tr>
                            <th>Group #</th>
                            <th>Name</th>
                            <th>Review Status</th>
                            <th>Linked Findings</th>
                            <th>Creator</th>
                            <th>Reviewer</th>
                            <th>Created</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each groups.data as g (g.id)}
                            <tr>
                                <td data-label="Group #">
                                    <Link
                                        href={show(g.id)}
                                        class="font-mono text-xs font-semibold text-primary hover:underline"
                                    >
                                        {g.group_number}
                                    </Link>
                                </td>
                                <td class="font-medium text-foreground" data-label="Name">{g.name}</td>
                                <td data-label="Review Status">
                                    <ThreatBadge variant={statusVariant(g.status)} size="sm">
                                        {formatStatus(g.status)}
                                    </ThreatBadge>
                                </td>
                                <td class="text-xs text-muted-foreground tr-tabular" data-label="Linked Findings">
                                    {g.findings_count} finding(s)
                                </td>
                                <td class="text-xs text-muted-foreground" data-label="Creator">
                                    {g.creator_name ?? 'System'}
                                </td>
                                <td class="text-xs text-muted-foreground" data-label="Reviewer">
                                    {g.reviewer_name ?? 'Pending'}
                                </td>
                                <td class="text-xs text-muted-foreground tr-tabular" data-label="Created">
                                    {formatDate(g.created_at)}
                                </td>
                                <td class="text-right" data-label="Actions">
                                    <Link href={show(g.id)}>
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
                from={groups.from}
                to={groups.to}
                total={groups.total}
                lastPage={groups.last_page}
                links={groups.links}
                itemLabel="groups"
            />
        {:else}
            <EmptyState
                title="No correlation groups proposed yet"
                description={search || status
                    ? 'Try adjusting your search or status filter.'
                    : 'Correlation groups are proposed automatically when URL scans detect multiple threats on the same domain, asset, or shared IP.'}
            >
                {#snippet icon()}
                    <GitBranch class="size-5 text-primary" />
                {/snippet}
                {#snippet action()}
                    <Link href={scansIndex()}>
                        <Button size="sm">
                            <Globe class="size-3.5" />
                            <span>Scan Website</span>
                        </Button>
                    </Link>
                {/snippet}
            </EmptyState>
        {/if}
    </div>
</div>
