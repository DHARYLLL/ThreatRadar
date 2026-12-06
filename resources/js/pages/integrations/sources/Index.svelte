<script module lang="ts">
    import { index as integrationsIndex } from '@/routes/integrations';
    import { index } from '@/routes/integrations/sources';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Integrations',
                href: integrationsIndex(),
            },
            {
                title: 'Event Sources',
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import { Radio } from '@lucide/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import EmptyState from '@/components/threatradar/EmptyState.svelte';
    import FilterBar from '@/components/threatradar/FilterBar.svelte';
    import PageHeader from '@/components/threatradar/PageHeader.svelte';
    import PaginationBar from '@/components/threatradar/PaginationBar.svelte';
    import ResponsiveTable from '@/components/threatradar/ResponsiveTable.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { debounce } from '@/lib/utils';
    import { show as showIntegration } from '@/routes/integrations';
    import { create, edit, show } from '@/routes/integrations/sources';

    interface EventSourceItem {
        id: number;
        integration_id: number | null;
        name: string;
        source_type: string;
        description: string | null;
        created_at: string;
        integration_name: string | null;
        events_count: number;
    }

    interface PaginationLink {
        url: string | null;
        label: string;
        active: boolean;
    }

    interface Pagination {
        current_page: number;
        data: EventSourceItem[];
        from: number | null;
        last_page: number;
        links: PaginationLink[];
        to: number | null;
        total: number;
    }

    let {
        sources,
        filters = {},
    }: {
        sources: Pagination;
        filters: { search?: string | null; type?: string | null };
    } = $props();

    let search = $state(filters.search ?? '');
    let type = $state(filters.type ?? '');

    const typeOptions = [
        { value: '', label: 'All Source Types' },
        { value: 'url_scanner', label: 'Built-In URL Scanner' },
        { value: 'virustotal', label: 'VirusTotal' },
        { value: 'manual', label: 'Manual' },
    ];

    let isFirstRun = true;

    const applyFilters = debounce(() => {
        if (isFirstRun) {
            isFirstRun = false;
            return;
        }
        router.get(
            index(),
            {
                search: search || undefined,
                type: type || undefined,
            },
            { preserveState: true, replace: true }
        );
    }, 300);

    $effect(() => {
        search;
        type;
        applyFilters();
    });

    function clearFilters() {
        search = '';
        type = '';
    }

    function formatType(val: string): string {
        const found = typeOptions.find((o) => o.value === val);
        return found ? found.label : val;
    }
</script>

<AppHead title="Event Sources" />

<div class="tr-page">
    <PageHeader
        title="Event Sources"
        description="Manage telemetry ingestion streams, syslog listeners, and manual event origins"
    >
        {#snippet actions()}
            <Link href={create()}>
                <Button size="sm">Add Event Source</Button>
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
                    placeholder="Search source name or description..."
                    bind:value={search}
                />
            </div>

            <div class="md:col-span-4 space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground">Source Type</Label>
                <Select type="single" bind:value={type}>
                    <SelectTrigger class="w-full">
                        {typeOptions.find((o) => o.value === type)?.label ?? 'All Source Types'}
                    </SelectTrigger>
                    <SelectContent>
                        {#each typeOptions as opt (opt.value)}
                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="md:col-span-2">
                <Button variant="outline" onclick={clearFilters} class="w-full">Reset</Button>
            </div>
        </div>
    </FilterBar>

    <div class="tr-panel overflow-clip">
        {#if sources.data.length === 0}
            <EmptyState
                title="No Event Sources Found"
                description="No telemetry sources match your current filters, or none have been registered yet."
            >
                {#snippet icon()}
                    <Radio class="size-5 text-primary" />
                {/snippet}
                {#snippet action()}
                    <Link href={create()}>
                        <Button>Add Event Source</Button>
                    </Link>
                {/snippet}
            </EmptyState>
        {:else}
            <ResponsiveTable label="Telemetry Event Sources">
                <table>
                    <thead>
                        <tr>
                            <th>Source Name</th>
                            <th>Type</th>
                            <th>Integration</th>
                            <th>Ingested Events</th>
                            <th>Description</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each sources.data as item (item.id)}
                            <tr>
                                <td data-label="Source Name">
                                    <Link
                                        href={show({ source: item.id })}
                                        class="font-semibold text-foreground hover:text-primary transition-colors"
                                    >
                                        {item.name}
                                    </Link>
                                </td>
                                <td data-label="Type">
                                    <span
                                        class="inline-flex items-center rounded-md border border-border bg-muted px-2 py-0.5 text-xs font-medium text-secondary-foreground"
                                    >
                                        {formatType(item.source_type)}
                                    </span>
                                </td>
                                <td data-label="Integration">
                                    {#if item.integration_id && item.integration_name}
                                        <Link
                                            href={showIntegration({ integration: item.integration_id })}
                                            class="text-sm font-medium text-primary hover:underline"
                                        >
                                            {item.integration_name}
                                        </Link>
                                    {:else}
                                        <span class="text-xs text-muted-foreground">Manual / Standalone</span>
                                    {/if}
                                </td>
                                <td class="font-mono text-xs text-muted-foreground tr-tabular" data-label="Ingested Events">{item.events_count}</td>
                                <td class="max-w-[320px] truncate text-xs text-muted-foreground" data-label="Description">{item.description ?? '—'}</td>
                                <td class="text-right whitespace-nowrap" data-label="Actions">
                                    <div class="inline-flex items-center justify-end gap-3">
                                        <Link href={show({ source: item.id })} class="text-xs font-medium text-primary hover:underline">View</Link>
                                        <Link href={edit({ source: item.id })} class="text-xs font-medium text-primary hover:underline">Edit</Link>
                                    </div>
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </ResponsiveTable>

            <PaginationBar
                from={sources.from}
                to={sources.to}
                total={sources.total}
                lastPage={sources.last_page}
                links={sources.links}
                itemLabel="sources"
            />
        {/if}
    </div>
</div>
