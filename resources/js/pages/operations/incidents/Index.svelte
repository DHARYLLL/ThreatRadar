<script module lang="ts">
    import { index } from "@/routes/operations/incidents";

    export const layout = {
        breadcrumbs: [
            {
                title: "Operations",
                href: index(),
            },
            {
                title: "Incidents",
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, page, router } from "@inertiajs/svelte";
    import Flame from "@lucide/svelte/icons/flame";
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
    import { canAny } from "@/lib/permissions";
    import { debounce } from "@/lib/utils";
    import { create, show } from "@/routes/operations/incidents";

    const userPermissions = $derived(page.props.auth?.permissions ?? []);

    interface IncidentItem {
        id: number;
        incident_number: string;
        title: string;
        severity: "critical" | "high" | "medium" | "low";
        status: string;
        detected_at: string | null;
        resolved_at: string | null;
        closed_at: string | null;
        creator_name: string | null;
        findings_count: number;
    }

    interface PaginationLink {
        url: string | null;
        label: string;
        active: boolean;
    }

    interface Pagination {
        current_page: number;
        data: IncidentItem[];
        from: number | null;
        last_page: number;
        links: PaginationLink[];
        to: number | null;
        total: number;
    }

    let {
        incidents,
        statusCounts = {
            open: 0,
            investigating: 0,
            contained: 0,
            remediating: 0,
            resolved: 0,
            closed: 0,
        },
        filters = {},
    }: {
        incidents: Pagination;
        statusCounts: Record<string, number>;
        filters: {
            search?: string | null;
            status?: string | null;
            severity?: string | null;
        };
    } = $props();

    let search = $state(filters.search ?? "");
    let status = $state(filters.status ?? "");
    let severity = $state(filters.severity ?? "");

    const statusOptions = [
        { value: "", label: "All Statuses" },
        { value: "open", label: "Open" },
        { value: "investigating", label: "Investigating" },
        { value: "contained", label: "Contained" },
        { value: "remediating", label: "Remediating" },
        { value: "resolved", label: "Resolved" },
        { value: "closed", label: "Closed" },
    ];

    const severityOptions = [
        { value: "", label: "All Severities" },
        { value: "critical", label: "Critical" },
        { value: "high", label: "High" },
        { value: "medium", label: "Medium" },
        { value: "low", label: "Low" },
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
        if (severity) params.severity = severity;

        router.get(index.url(), params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }, 280);

    function clearFilters() {
        search = "";
        status = "";
        severity = "";
        router.get(index.url(), {}, { preserveState: true, replace: true });
    }

    function formatStatus(val: string): string {
        return val.replace(/_/g, " ").replace(/\b\w/g, (l) => l.toUpperCase());
    }

    function formatDate(iso: string | null): string {
        if (!iso) return "—";
        const d = new Date(iso);
        return Number.isNaN(d.getTime())
            ? iso
            : d.toLocaleString(undefined, {
                  month: "short",
                  day: "numeric",
                  year: "numeric",
                  hour: "2-digit",
                  minute: "2-digit",
              });
    }

    $effect(() => {
        void search;
        void status;
        void severity;
        applyFilters();
    });
</script>

<AppHead title="Incidents" />

<div class="tr-page">
    <PageHeader
        title="Security Incidents"
        description="Track active investigations, responder assignments, containment actions, and incident closure"
    >
        {#snippet actions()}
            {#if canAny(userPermissions, ["incidents.manage", "threats.manage"])}
                <Link href={create()}>
                    <Button size="sm">
                        <Plus class="size-3.5" />
                        <span>Declare Incident</span>
                    </Button>
                </Link>
            {/if}
        {/snippet}
    </PageHeader>

    <!-- 6-Status Overview Rail -->
    <div
        class="tr-panel grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 divide-x divide-y lg:divide-y-0 divide-border overflow-clip"
    >
        {#each statusOptions.slice(1) as opt (opt.value)}
            <div class="p-4 flex items-center justify-between gap-2">
                <span class="text-xs font-medium text-muted-foreground"
                    >{opt.label}</span
                >
                <span
                    class="tr-kpi-value text-xl {opt.value === 'open'
                        ? 'text-[var(--tr-signal-critical)]'
                        : opt.value === 'investigating'
                          ? 'text-[var(--tr-signal-high)]'
                          : opt.value === 'contained'
                            ? 'text-[var(--tr-signal-medium)]'
                            : opt.value === 'remediating'
                              ? 'text-[var(--tr-signal-low)]'
                              : opt.value === 'resolved'
                                ? 'text-[var(--tr-signal-safe)]'
                                : 'text-foreground'}"
                >
                    {statusCounts[opt.value] ?? 0}
                </span>
            </div>
        {/each}
    </div>

    <!-- Filters -->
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
                    placeholder="Incident #, title, description..."
                    bind:value={search}
                />
            </div>

            <div class="md:col-span-3 space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground"
                    >Severity</Label
                >
                <Select type="single" bind:value={severity}>
                    <SelectTrigger class="w-full">
                        <span
                            >{severityOptions.find((o) => o.value === severity)
                                ?.label || "All Severities"}</span
                        >
                    </SelectTrigger>
                    <SelectContent>
                        {#each severityOptions as opt (opt.value)}
                            <SelectItem value={opt.value}
                                >{opt.label}</SelectItem
                            >
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="md:col-span-3 space-y-1.5">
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
                            <SelectItem value={opt.value}
                                >{opt.label}</SelectItem
                            >
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            {#if search || status || severity}
                <div class="md:col-span-1">
                    <Button
                        variant="outline"
                        onclick={clearFilters}
                        class="w-full"
                    >
                        Reset
                    </Button>
                </div>
            {/if}
        </div>
    </FilterBar>

    <div class="tr-panel overflow-clip">
        {#if incidents.data.length > 0}
            <ResponsiveTable label="Security Incidents">
                <table>
                    <thead>
                        <tr>
                            <th>Incident #</th>
                            <th>Title</th>
                            <th>Severity</th>
                            <th>Status</th>
                            <th>Linked Findings</th>
                            <th>Creator</th>
                            <th>Detected</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each incidents.data as inc (inc.id)}
                            <tr>
                                <td
                                    class="font-mono text-xs font-semibold text-primary"
                                    data-label="Incident #"
                                >
                                    <Link
                                        href={show(inc.id)}
                                        class="hover:underline"
                                    >
                                        {inc.incident_number}
                                    </Link>
                                </td>
                                <td
                                    class="max-w-[280px] truncate font-medium text-foreground"
                                    data-label="Title"
                                    >{inc.title}</td
                                >
                                <td data-label="Severity">
                                    <ThreatBadge
                                        variant={inc.severity}
                                        size="sm">{inc.severity}</ThreatBadge
                                    >
                                </td>
                                <td data-label="Status">
                                    <ThreatBadge
                                        variant={inc.status === "resolved" ||
                                        inc.status === "closed"
                                            ? "active"
                                            : "system"}
                                        size="sm"
                                    >
                                        {formatStatus(inc.status)}
                                    </ThreatBadge>
                                </td>
                                <td
                                    class="text-xs text-muted-foreground tr-tabular"
                                    data-label="Linked Findings"
                                    >{inc.findings_count} finding(s)</td
                                >
                                <td
                                    class="text-xs text-muted-foreground"
                                    data-label="Creator"
                                    >{inc.creator_name ?? "System"}</td
                                >
                                <td
                                    class="text-xs text-muted-foreground tr-tabular"
                                    data-label="Detected"
                                    >{formatDate(inc.detected_at)}</td
                                >
                                <td class="text-right" data-label="Actions">
                                    <Link href={show(inc.id)}>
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
                from={incidents.from}
                to={incidents.to}
                total={incidents.total}
                lastPage={incidents.last_page}
                links={incidents.links}
                itemLabel="incidents"
            />
        {:else}
            <EmptyState
                title="No security incidents found"
                description={search || status || severity
                    ? "Try adjusting your search or filter criteria."
                    : "Declare an incident when a threat finding requires coordinated response."}
            >
                {#snippet icon()}
                    <Flame class="size-5 text-primary" />
                {/snippet}
                {#snippet action()}
                    <Link href={create()}>
                        <Button size="sm">Declare Incident</Button>
                    </Link>
                {/snippet}
            </EmptyState>
        {/if}
    </div>
</div>
