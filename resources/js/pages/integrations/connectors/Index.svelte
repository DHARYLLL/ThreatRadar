<script module lang="ts">
    import { index } from "@/routes/integrations";

    export const layout = {
        breadcrumbs: [
            {
                title: "Integrations",
                href: index(),
            },
            {
                title: "Connectors",
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, page, router } from "@inertiajs/svelte";
    import { Cpu } from "@lucide/svelte";
    import AppHead from "@/components/AppHead.svelte";
    import EmptyState from "@/components/threatradar/EmptyState.svelte";
    import FilterBar from "@/components/threatradar/FilterBar.svelte";
    import PageHeader from "@/components/threatradar/PageHeader.svelte";
    import PaginationBar from "@/components/threatradar/PaginationBar.svelte";
    import ResponsiveTable from "@/components/threatradar/ResponsiveTable.svelte";
    import ThreatBadge from "@/components/threatradar/ThreatBadge.svelte";
    import { Button } from "@/components/ui/button";
    import { Input } from "@/components/ui/input";
    import { Label } from "@/components/ui/label";
    import {
        Select,
        SelectContent,
        SelectItem,
        SelectTrigger,
    } from "@/components/ui/select";
    import { can } from "@/lib/permissions";
    import { debounce } from "@/lib/utils";
    import { create, edit, show } from "@/routes/integrations";

    const userPermissions = $derived(page.props.auth?.permissions ?? []);

    interface IntegrationItem {
        id: number;
        name: string;
        provider: string;
        status: string;
        last_connected_at: string | null;
        created_at: string;
        sources_count: number;
    }

    interface PaginationLink {
        url: string | null;
        label: string;
        active: boolean;
    }

    interface Pagination {
        current_page: number;
        data: IntegrationItem[];
        from: number | null;
        last_page: number;
        links: PaginationLink[];
        to: number | null;
        total: number;
    }

    let {
        integrations,
        filters = {},
    }: {
        integrations: Pagination;
        filters: {
            search?: string | null;
            provider?: string | null;
            status?: string | null;
        };
    } = $props();

    let search = $state(filters.search ?? "");
    let provider = $state(filters.provider ?? "");
    let status = $state(filters.status ?? "");

    const providerOptions = [
        { value: "", label: "All Providers" },
        { value: "virustotal", label: "VirusTotal" },
    ];

    const statusOptions = [
        { value: "", label: "All Statuses" },
        { value: "active", label: "Active" },
        { value: "inactive", label: "Inactive" },
        { value: "error", label: "Error" },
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
                provider: provider || undefined,
                status: status || undefined,
            },
            { preserveState: true, replace: true },
        );
    }, 300);

    $effect(() => {
        search;
        provider;
        status;
        applyFilters();
    });

    function clearFilters() {
        search = "";
        provider = "";
        status = "";
    }

    function formatDate(iso: string | null): string {
        if (!iso) {
            return "Never";
        }
        return new Date(iso).toLocaleString();
    }

    function formatProvider(val: string): string {
        const found = providerOptions.find((o) => o.value === val);
        return found ? found.label : val;
    }

    function getStatusVariant(val: string): "active" | "critical" | "default" {
        if (val === "active") return "active";
        if (val === "error") return "critical";
        return "default";
    }
</script>

<AppHead title="Integrations" />

<div class="tr-page">
    <PageHeader
        title="Integrations"
        description="Manage external Threat Intelligence API connectors and webhook endpoints"
    >
        {#snippet actions()}
            {#if can(userPermissions, "integrations.manage")}
                <Link href={create()}>
                    <Button size="sm">Add Integration</Button>
                </Link>
            {/if}
        {/snippet}
    </PageHeader>

    <FilterBar>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-12 items-end">
            <div class="md:col-span-5 space-y-1.5">
                <Label for="search" class="text-xs font-medium text-muted-foreground">Search</Label>
                <Input
                    id="search"
                    type="text"
                    placeholder="Search connector name or provider..."
                    bind:value={search}
                />
            </div>

            <div class="md:col-span-3 space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground">Provider</Label>
                <Select type="single" bind:value={provider}>
                    <SelectTrigger class="w-full">
                        {providerOptions.find((o) => o.value === provider)
                            ?.label ?? "All Providers"}
                    </SelectTrigger>
                    <SelectContent>
                        {#each providerOptions as opt (opt.value)}
                            <SelectItem value={opt.value}
                                >{opt.label}</SelectItem
                            >
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="md:col-span-2 space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground">Status</Label>
                <Select type="single" bind:value={status}>
                    <SelectTrigger class="w-full">
                        {statusOptions.find((o) => o.value === status)?.label ??
                            "All Statuses"}
                    </SelectTrigger>
                    <SelectContent>
                        {#each statusOptions as opt (opt.value)}
                            <SelectItem value={opt.value}
                                >{opt.label}</SelectItem
                            >
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="md:col-span-2">
                <Button
                    variant="outline"
                    onclick={clearFilters}
                    class="w-full"
                >
                    Reset
                </Button>
            </div>
        </div>
    </FilterBar>

    <div class="tr-panel overflow-clip">
        {#if integrations.data.length === 0}
            <EmptyState
                title="No Integrations Found"
                description="No external connectors match your current filters, or none have been configured yet."
            >
                {#snippet icon()}
                    <Cpu class="size-5 text-primary" />
                {/snippet}
                {#snippet action()}
                    <Link href={create()}>
                        <Button>Add Integration</Button>
                    </Link>
                {/snippet}
            </EmptyState>
        {:else}
            <ResponsiveTable label="Integration Connectors">
                <table>
                    <thead>
                        <tr>
                            <th>Connector</th>
                            <th>Provider</th>
                            <th>Status</th>
                            <th>Sources</th>
                            <th>Last Connected</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each integrations.data as item (item.id)}
                            <tr>
                                <td data-label="Connector">
                                    <Link
                                        href={show({ integration: item.id })}
                                        class="font-semibold text-foreground hover:text-primary transition-colors"
                                    >
                                        {item.name}
                                    </Link>
                                </td>
                                <td data-label="Provider">
                                    <span
                                        class="inline-flex items-center rounded-md border border-border bg-muted px-2 py-0.5 text-xs font-medium text-secondary-foreground"
                                    >
                                        {formatProvider(item.provider)}
                                    </span>
                                </td>
                                <td data-label="Status">
                                    <ThreatBadge
                                        variant={getStatusVariant(item.status)}
                                        size="sm"
                                        >{item.status}</ThreatBadge
                                    >
                                </td>
                                <td
                                    class="font-mono text-xs text-muted-foreground tr-tabular"
                                    data-label="Sources"
                                    >{item.sources_count}</td
                                >
                                <td
                                    class="text-xs text-muted-foreground tr-tabular"
                                    data-label="Last Connected"
                                    >{formatDate(item.last_connected_at)}</td
                                >
                                <td
                                    class="text-right whitespace-nowrap"
                                    data-label="Actions"
                                >
                                    <div class="inline-flex items-center justify-end gap-3">
                                        <Link
                                            href={show({ integration: item.id })}
                                            class="text-xs font-medium text-primary hover:underline"
                                            >View</Link
                                        >
                                        <Link
                                            href={edit({ integration: item.id })}
                                            class="text-xs font-medium text-primary hover:underline"
                                            >Edit</Link
                                        >
                                    </div>
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </ResponsiveTable>

            <PaginationBar
                from={integrations.from}
                to={integrations.to}
                total={integrations.total}
                lastPage={integrations.last_page}
                links={integrations.links}
                itemLabel="connectors"
            />
        {/if}
    </div>
</div>
