<script module lang="ts">
    import { create, index } from '@/routes/operations/incidents';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Operations',
                href: index(),
            },
            {
                title: 'Incidents',
                href: index(),
            },
            {
                title: 'Declare Incident',
                href: create(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import AppHead from '@/components/AppHead.svelte';
    import FormFieldError from '@/components/threatradar/FormFieldError.svelte';
    import PageHeader from '@/components/threatradar/PageHeader.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { Textarea } from '@/components/ui/textarea';
    import { store } from '@/routes/operations/incidents';

    interface FindingOption {
        id: number;
        finding_number: string;
        title: string;
        severity: 'critical' | 'high' | 'medium' | 'low';
        status: string;
    }

    let {
        findings = [],
        errors = {},
    }: {
        findings: FindingOption[];
        errors?: Record<string, string>;
    } = $props();

    let title = $state('');
    let description = $state('');
    let severity = $state('high');
    let status = $state('open');
    let detectedAt = $state('');
    let selectedFindingIds = $state<number[]>([]);
    let processing = $state(false);

    const severityOptions = [
        { value: 'critical', label: 'Critical' },
        { value: 'high', label: 'High' },
        { value: 'medium', label: 'Medium' },
        { value: 'low', label: 'Low' },
    ];

    const statusOptions = [
        { value: 'open', label: 'Open' },
        { value: 'investigating', label: 'Investigating' },
        { value: 'contained', label: 'Contained' },
        { value: 'remediating', label: 'Remediating' },
        { value: 'resolved', label: 'Resolved' },
        { value: 'closed', label: 'Closed' },
    ];

    function toggleFinding(id: number) {
        if (selectedFindingIds.includes(id)) {
            selectedFindingIds = selectedFindingIds.filter((f) => f !== id);
        } else {
            selectedFindingIds = [...selectedFindingIds, id];
        }
    }

    function handleSubmit(e: SubmitEvent) {
        e.preventDefault();
        if (processing) return;
        processing = true;
        router.post(
            store.url(),
            {
                title,
                description,
                severity,
                status,
                detected_at: detectedAt || null,
                finding_ids: selectedFindingIds,
            },
            {
                onFinish: () => {
                    processing = false;
                },
            }
        );
    }
</script>

<AppHead title="Declare Incident" />

<div class="tr-page">
    <PageHeader
        title="Declare Security Incident"
        description="Create an incident record and link normalized threat findings (`incident_findings`)"
    >
        {#snippet actions()}
            <Link href={index()}>
                <Button variant="outline" size="sm">
                    <ArrowLeft class="size-3.5" />
                    <span>Back to Incidents</span>
                </Button>
            </Link>
        {/snippet}
    </PageHeader>

    {#if Object.keys(errors).length > 0}
        <FormFieldError message={Object.values(errors)[0]} />
    {/if}

    <form onsubmit={handleSubmit} class="tr-panel p-6 space-y-5">
        <div class="space-y-1.5">
            <Label for="title" class="text-xs font-medium text-muted-foreground">Incident Title *</Label>
            <Input
                id="title"
                type="text"
                placeholder="e.g. Endpoint Ransomware Containment — Finance WS-14"
                bind:value={title}
                required
            />
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground">Incident Severity *</Label>
                <Select type="single" bind:value={severity}>
                    <SelectTrigger class="w-full">
                        <span>{severityOptions.find((o) => o.value === severity)?.label ?? 'High'}</span>
                    </SelectTrigger>
                    <SelectContent>
                        {#each severityOptions as opt (opt.value)}
                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground">Status *</Label>
                <Select type="single" bind:value={status}>
                    <SelectTrigger class="w-full">
                        <span>{statusOptions.find((o) => o.value === status)?.label ?? 'Open'}</span>
                    </SelectTrigger>
                    <SelectContent>
                        {#each statusOptions as opt (opt.value)}
                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="space-y-1.5">
                <Label for="detected_at" class="text-xs font-medium text-muted-foreground">Detected At</Label>
                <Input
                    id="detected_at"
                    type="datetime-local"
                    bind:value={detectedAt}
                />
            </div>
        </div>

        <div class="space-y-1.5">
            <Label for="description" class="text-xs font-medium text-muted-foreground">Description *</Label>
            <Textarea
                id="description"
                rows={4}
                placeholder="Describe incident scope, initial indicators, and containment priority..."
                value={description}
                oninput={(e: Event) => (description = (e.currentTarget as HTMLTextAreaElement).value)}
            />
        </div>

        <div class="space-y-2">
            <Label class="text-xs font-medium text-muted-foreground">Link Threat Findings ({selectedFindingIds.length} selected)</Label>
            {#if findings.length > 0}
                <div class="max-h-60 overflow-y-auto rounded-lg border border-border bg-[var(--tr-surface-subtle)] divide-y divide-border">
                    {#each findings as f (f.id)}
                        <label
                            class="flex items-center gap-3 px-3.5 py-2.5 cursor-pointer transition-colors {selectedFindingIds.includes(f.id)
                                ? 'bg-primary/10'
                                : 'hover:bg-[var(--tr-row-hover)]'}"
                        >
                            <input
                                type="checkbox"
                                class="size-4 rounded border-input accent-primary"
                                checked={selectedFindingIds.includes(f.id)}
                                onchange={() => toggleFinding(f.id)}
                            />
                            <span class="font-mono text-xs font-semibold text-primary shrink-0">{f.finding_number}</span>
                            <span class="flex-1 truncate text-sm text-foreground">{f.title}</span>
                            <ThreatBadge variant={f.severity} size="sm" class="shrink-0">{f.severity}</ThreatBadge>
                        </label>
                    {/each}
                </div>
            {:else}
                <p class="rounded-lg border border-border bg-[var(--tr-surface-subtle)] p-4 text-center text-sm text-muted-foreground">
                    No threat findings available in PostgreSQL yet.
                </p>
            {/if}
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-border pt-4">
            <Link href={index()}>
                <Button type="button" variant="outline">Cancel</Button>
            </Link>
            <Button type="submit" disabled={processing}>
                {processing ? 'Declaring...' : 'Declare Incident'}
            </Button>
        </div>
    </form>
</div>
