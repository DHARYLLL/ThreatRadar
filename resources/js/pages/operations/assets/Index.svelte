<script module lang="ts">
    import { index } from "@/routes/operations/assets";

    export const layout = {
        breadcrumbs: [
            {
                title: "Threat Operations",
                href: index(),
            },
            {
                title: "Monitored Websites",
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, page, router } from "@inertiajs/svelte";
    import Globe from "@lucide/svelte/icons/globe";
    import Plus from "@lucide/svelte/icons/plus";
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
    import { create, show } from "@/routes/operations/assets";

    const userPermissions = $derived(page.props.auth?.permissions ?? []);

    interface WebsiteAssetItem {
        id: number;
        asset_tag: string | null;
        name: string;
        url: string | null;
        hostname: string | null;
        ip_address: string | null;
        criticality: "critical" | "high" | "medium" | "low";
        status: string;
        owner_name: string | null;
        findings_count: number;
        scans_count: number;
    }

    interface PaginationLink {
        url: string | null;
        label: string;
        active: boolean;
    }

    interface Pagination {
        current_page: number;
        data: WebsiteAssetItem[];
        from: number | null;
        last_page: number;
        links: PaginationLink[];
        to: number | null;
        total: number;
    }

    let {
        assets,
        filters = {},
    }: {
        assets: Pagination;
        filters: {
            search?: string | null;
            criticality?: string | null;
            status?: string | null;
        };
    } = $props();

    let search = $state(filters.search ?? "");
    let criticality = $state(filters.criticality ?? "");
    let status = $state(filters.status ?? "");

    const criticalityOptions = [
        { value: "", label: "All Criticalities" },
        { value: "critical", label: "Critical" },
        { value: "high", label: "High" },
        { value: "medium", label: "Medium" },
        { value: "low", label: "Low" },
    ];

    const statusOptions = [
        { value: "", label: "All Statuses" },
        { value: "active", label: "Active" },
        { value: "inactive", label: "Inactive" },
        { value: "decommissioned", label: "Decommissioned" },
    ];

    let isFirstRun = true;

    const applyFilters = debounce(() => {
        if (isFirstRun) {
            isFirstRun = false;
            return;
        }
        const params: Record<string, string> = {};
        if (search) params.search = search;
        if (criticality) params.criticality = criticality;
        if (status) params.status = status;

        router.get(index.url(), params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }, 280);

    function clearFilters() {
        search = "";
        criticality = "";
        status = "";
        router.get(index.url(), {}, { preserveState: true, replace: true });
    }

    function formatStatus(val: string): string {
        return val.replace(/_/g, " ").replace(/\b\w/g, (l) => l.toUpperCase());
    }

    $effect(() => {
        void search;
        void criticality;
        void status;
        applyFilters();
    });
</script>

<AppHead title="Monitored Websites" />

<div class="tr-page">
    <PageHeader
        title="Monitored Websites"
        description="Auto-registered and managed website targets with business criticality, ownership, scan history, and finding telemetry"
    >
        {#snippet actions()}
            {#if can(userPermissions, "assets.manage")}
                <Link href={create()}>
                    <Button size="sm">
                        <Plus class="size-3.5" />
                        <span>Add Website</span>
                    </Button>
                </Link>
            {/if}
        {/snippet}
    </PageHeader>

    <!-- KPI Summary Rail -->
    <div
        class="tr-panel grid grid-cols-1 sm:grid-cols-2 divide-y sm:divide-y-0 sm:divide-x divide-border overflow-clip"
    >
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-muted-foreground">
                Total Monitored Websites
            </div>
            <div class="tr-kpi-value text-2xl text-foreground">
                {assets.total}
            </div>
        </div>
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-muted-foreground">Showing</div>
            <div class="tr-kpi-value text-2xl text-foreground">
                {#if assets.from && assets.to}
                    {assets.from}–{assets.to}
                {:else}
                    0
                {/if}
            </div>
        </div>
    </div>

    <FilterBar>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-12 items-end">
            <div class="md:col-span-5 space-y-1.5">
                <Label
                    for="search"
                    class="text-xs font-medium text-muted-foreground"
                    >Search</Label
                >
                <Input
                    id="search"
                    type="text"
                    placeholder="Tag, domain, URL, IP..."
                    bind:value={search}
                />
            </div>

            <div class="md:col-span-3 space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground"
                    >Criticality</Label
                >
                <Select type="single" bind:value={criticality}>
                    <SelectTrigger class="w-full">
                        <span
                            >{criticalityOptions.find(
                                (o) => o.value === criticality,
                            )?.label || "All Criticalities"}</span
                        >
                    </SelectTrigger>
                    <SelectContent>
                        {#each criticalityOptions as opt (opt.value)}
                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="md:col-span-2 space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground"
                    >Status</Label
                >
                <Select type="single" bind:value={status}>
                    <SelectTrigger class="w-full">
                        <span
                            >{statusOptions.find((o) => o.value === status)
                                ?.label || "All Statuses"}</span
                        >
                    </SelectTrigger>
                    <SelectContent>
                        {#each statusOptions as opt (opt.value)}
                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            {#if search || criticality || status}
                <div class="md:col-span-2">
                    <Button
                        variant="outline"
                        onclick={clearFilters}
                        class="w-full"
                    >
                        Reset Filters
                    </Button>
                </div>
            {/if}
        </div>
    </FilterBar>

    <div class="tr-panel overflow-clip">
        {#if assets.data.length > 0}
            <ResponsiveTable label="Monitored Websites Directory">
                <table>
                    <thead>
                        <tr>
                            <th>Tag</th>
                            <th>Website</th>
                            <th>Hostname / IP</th>
                            <th>Owner</th>
                            <th>Criticality</th>
                            <th>Status</th>
                            <th>Activity</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each assets.data as a (a.id)}
                            <tr>
                                <td
                                    class="font-mono text-xs font-semibold text-primary"
                                    data-label="Tag"
                                >
                                    <Link
                                        href={show(a.id)}
                                        class="hover:underline"
                                    >
                                        {a.asset_tag || `WEB-${a.id}`}
                                    </Link>
                                </td>
                                <td data-label="Website">
                                    <div class="font-medium text-foreground">
                                        {a.name}
                                    </div>
                                    <div class="max-w-xs truncate font-mono text-xs text-muted-foreground">
                                        {a.url ?? "—"}
                                    </div>
                                </td>
                                <td data-label="Hostname / IP">
                                    <div class="font-mono text-xs text-foreground">
                                        {a.hostname ?? "—"}
                                    </div>
                                    <div class="font-mono text-xs text-muted-foreground">
                                        {a.ip_address ?? ""}
                                    </div>
                                </td>
                                <td
                                    class="text-xs text-muted-foreground"
                                    data-label="Owner"
                                >
                                    {a.owner_name ?? "Unassigned"}
                                </td>
                                <td data-label="Criticality">
                                    <ThreatBadge
                                        variant={a.criticality}
                                        size="sm">{a.criticality}</ThreatBadge
                                    >
                                </td>
                                <td data-label="Status">
                                    <ThreatBadge
                                        variant={a.status === "active"
                                            ? "active"
                                            : "default"}
                                        size="sm"
                                    >
                                        {formatStatus(a.status)}
                                    </ThreatBadge>
                                </td>
                                <td
                                    class="text-xs text-muted-foreground tr-tabular"
                                    data-label="Activity"
                                >
                                    {a.scans_count} scan(s) · {a.findings_count} finding(s)
                                </td>
                                <td class="text-right" data-label="Actions">
                                    <Link href={show(a.id)}>
                                        <Button
                                            variant="ghost"
                                            size="sm"
                                            class="text-primary hover:text-primary"
                                            >Inspect</Button
                                        >
                                    </Link>
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </ResponsiveTable>

            <PaginationBar
                from={assets.from}
                to={assets.to}
                total={assets.total}
                lastPage={assets.last_page}
                links={assets.links}
                itemLabel="websites"
            />
        {:else}
            <EmptyState
                title="No monitored websites found"
                description={search || criticality || status
                    ? "Try adjusting your search or filter criteria."
                    : "Scan a website URL or register a target website to track criticality and threat findings."}
            >
                {#snippet icon()}
                    <Globe class="size-5 text-primary" />
                {/snippet}
                {#snippet action()}
                    {#if can(userPermissions, "assets.manage")}
                        <Link href={create()}>
                            <Button size="sm">Add Website</Button>
                        </Link>
                    {/if}
                {/snippet}
            </EmptyState>
        {/if}
    </div>
</div>
