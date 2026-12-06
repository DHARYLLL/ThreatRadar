<script module lang="ts">
    import { index } from "@/routes/operations/assets";

    export const layout = {
        breadcrumbs: [
            {
                title: "Operations",
                href: index(),
            },
            {
                title: "Assets",
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, page, router } from "@inertiajs/svelte";
    import Plus from "@lucide/svelte/icons/plus";
    import Server from "@lucide/svelte/icons/server";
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
    import { create, show, types } from "@/routes/operations/assets";

    const userPermissions = $derived(page.props.auth?.permissions ?? []);

    interface AssetType {
        id: number;
        name: string;
    }

    interface AssetItem {
        id: number;
        asset_tag: string | null;
        name: string;
        hostname: string | null;
        ip_address: string | null;
        operating_system: string | null;
        location: string | null;
        criticality: "critical" | "high" | "medium" | "low";
        status: string;
        asset_type_name: string | null;
        owner_name: string | null;
        findings_count: number;
    }

    interface PaginationLink {
        url: string | null;
        label: string;
        active: boolean;
    }

    interface Pagination {
        current_page: number;
        data: AssetItem[];
        from: number | null;
        last_page: number;
        links: PaginationLink[];
        to: number | null;
        total: number;
    }

    let {
        assets,
        assetTypes = [],
        filters = {},
    }: {
        assets: Pagination;
        assetTypes: AssetType[];
        filters: {
            search?: string | null;
            type?: string | null;
            criticality?: string | null;
            status?: string | null;
        };
    } = $props();

    let search = $state(filters.search ?? "");
    let type = $state(filters.type ?? "");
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
        if (type) params.type = type;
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
        type = "";
        criticality = "";
        status = "";
        router.get(index.url(), {}, { preserveState: true, replace: true });
    }

    function formatStatus(val: string): string {
        return val.replace(/_/g, " ").replace(/\b\w/g, (l) => l.toUpperCase());
    }

    $effect(() => {
        void search;
        void type;
        void criticality;
        void status;
        applyFilters();
    });
</script>

<AppHead title="Assets" />

<div class="tr-page">
    <PageHeader
        title="Managed Assets"
        description="Organizational servers, applications, and endpoints with criticality ratings and finding telemetry"
    >
        {#snippet actions()}
            <Link href={types()}>
                <Button variant="secondary" size="sm">
                    Asset Types ({assetTypes.length})
                </Button>
            </Link>
            {#if can(userPermissions, "assets.manage")}
                <Link href={create()}>
                    <Button size="sm">
                        <Plus class="size-3.5" />
                        <span>Register Asset</span>
                    </Button>
                </Link>
            {/if}
        {/snippet}
    </PageHeader>

    <!-- KPI Summary Rail -->
    <div
        class="tr-panel grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-border overflow-clip"
    >
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-muted-foreground">
                Total Assets
            </div>
            <div class="tr-kpi-value text-2xl text-foreground">
                {assets.total}
            </div>
        </div>
        <div class="p-4 space-y-0.5">
            <div class="text-xs font-medium text-muted-foreground">
                Asset Types
            </div>
            <div class="tr-kpi-value text-2xl text-foreground">
                {assetTypes.length}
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
            <div class="md:col-span-4 space-y-1.5">
                <Label
                    for="search"
                    class="text-xs font-medium text-muted-foreground"
                    >Search</Label
                >
                <Input
                    id="search"
                    type="text"
                    placeholder="Tag, name, hostname, IP..."
                    bind:value={search}
                />
            </div>

            <div class="md:col-span-2 space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground"
                    >Asset Type</Label
                >
                <Select type="single" bind:value={type}>
                    <SelectTrigger class="w-full">
                        <span
                            >{assetTypes.find((t) => String(t.id) === type)
                                ?.name || "All Types"}</span
                        >
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="">All Types</SelectItem>
                        {#each assetTypes as t (t.id)}
                            <SelectItem value={String(t.id)}>{t.name}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="md:col-span-2 space-y-1.5">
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

            {#if search || type || criticality || status}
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
            <ResponsiveTable label="Managed Assets Inventory">
                <table>
                    <thead>
                        <tr>
                            <th>Tag</th>
                            <th>Asset Name</th>
                            <th>Type</th>
                            <th>Hostname / IP</th>
                            <th>Criticality</th>
                            <th>Status</th>
                            <th>Findings</th>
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
                                        {a.asset_tag || `AST-${a.id}`}
                                    </Link>
                                </td>
                                <td data-label="Asset Name">
                                    <div class="font-medium text-foreground">
                                        {a.name}
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        {a.operating_system ?? "—"}
                                    </div>
                                </td>
                                <td
                                    class="text-xs text-muted-foreground"
                                    data-label="Type"
                                    >{a.asset_type_name ?? "—"}</td
                                >
                                <td data-label="Hostname / IP">
                                    <div
                                        class="font-mono text-xs text-foreground"
                                    >
                                        {a.ip_address ?? "—"}
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        {a.hostname ?? ""}
                                    </div>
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
                                    data-label="Findings"
                                    >{a.findings_count} finding(s)</td
                                >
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
                itemLabel="assets"
            />
        {:else}
            <EmptyState
                title="No managed assets found"
                description={search || type || criticality || status
                    ? "Try adjusting your search or filter criteria."
                    : "Register your first organizational asset to track criticality and threat findings."}
            >
                {#snippet icon()}
                    <Server class="size-5 text-primary" />
                {/snippet}
                {#snippet action()}
                    <Link href={create()}>
                        <Button size="sm">Register Asset</Button>
                    </Link>
                {/snippet}
            </EmptyState>
        {/if}
    </div>
</div>
