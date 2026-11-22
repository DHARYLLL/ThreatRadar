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
    import AppHead from '@/components/AppHead.svelte';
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

<div class="create-shell">
    <div class="create-header">
        <div>
            <h1 class="create-title">Declare Security Incident</h1>
            <p class="create-subtitle">
                Create an incident record and link normalized threat findings (`incident_findings`)
            </p>
        </div>
        <Link href={index()}>
            <Button variant="outline" class="btn-back">Back to Incidents</Button>
        </Link>
    </div>

    {#if Object.keys(errors).length > 0}
        <div class="notice-banner" style="border-color: rgba(239,68,68,0.45); background: rgba(239,68,68,0.12); color: #fca5a5;">
            {Object.values(errors)[0]}
        </div>
    {/if}

    <form onsubmit={handleSubmit} class="form-card">
        <div class="field">
            <Label for="title">Incident Title *</Label>
            <Input
                id="title"
                type="text"
                placeholder="e.g. Endpoint Ransomware Containment — Finance WS-14"
                bind:value={title}
                required
                class="field-input"
            />
        </div>

        <div class="form-grid-3">
            <div class="field">
                <Label>Incident Severity *</Label>
                <Select bind:value={severity}>
                    <SelectTrigger class="field-input">
                        <span>{severityOptions.find((o) => o.value === severity)?.label ?? 'High'}</span>
                    </SelectTrigger>
                    <SelectContent>
                        {#each severityOptions as opt (opt.value)}
                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="field">
                <Label>Status *</Label>
                <Select bind:value={status}>
                    <SelectTrigger class="field-input">
                        <span>{statusOptions.find((o) => o.value === status)?.label ?? 'Open'}</span>
                    </SelectTrigger>
                    <SelectContent>
                        {#each statusOptions as opt (opt.value)}
                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="field">
                <Label for="detected_at">Detected At</Label>
                <Input
                    id="detected_at"
                    type="datetime-local"
                    bind:value={detectedAt}
                    class="field-input"
                />
            </div>
        </div>

        <div class="field">
            <Label for="description">Description *</Label>
            <Textarea
                id="description"
                rows={4}
                placeholder="Describe incident scope, initial indicators, and containment priority..."
                value={description}
                oninput={(e: Event) => (description = (e.currentTarget as HTMLTextAreaElement).value)}
                class="field-input"
            />
        </div>

        <div class="field">
            <Label>Link Threat Findings ({selectedFindingIds.length} selected)</Label>
            {#if findings.length > 0}
                <div class="findings-picker">
                    {#each findings as f (f.id)}
                        <label class="picker-row" class:selected={selectedFindingIds.includes(f.id)}>
                            <input
                                type="checkbox"
                                checked={selectedFindingIds.includes(f.id)}
                                onchange={() => toggleFinding(f.id)}
                            />
                            <span class="picker-num">{f.finding_number}</span>
                            <span class="picker-title">{f.title}</span>
                            <ThreatBadge variant={f.severity} size="sm">{f.severity}</ThreatBadge>
                        </label>
                    {/each}
                </div>
            {:else}
                <p class="empty-picker">No threat findings available in PostgreSQL yet.</p>
            {/if}
        </div>

        <div class="form-actions">
            <Link href={index()}>
                <Button type="button" variant="outline" class="btn-back">Cancel</Button>
            </Link>
            <Button type="submit" class="btn-submit" disabled={processing}>
                {processing ? 'Declaring...' : 'Declare Incident'}
            </Button>
        </div>
    </form>
</div>

<style>
    .create-shell {
        max-width: 960px;
        margin: 0 auto;
        padding: 24px;
    }

    .create-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 20px;
        flex-wrap: wrap;
    }

    .create-title {
        font-size: 28px;
        font-weight: 800;
        color: #f3f6ff;
    }

    .create-subtitle {
        font-size: 14px;
        color: #9aa6c4;
        margin-top: 4px;
    }

    .notice-banner {
        padding: 12px 16px;
        border-radius: 12px;
        background: rgba(93, 240, 168, 0.08);
        border: 1px solid rgba(93, 240, 168, 0.24);
        color: #9aa6c4;
        font-size: 13px;
        margin-bottom: 20px;
    }

    .notice-banner strong {
        color: #5df0a8;
    }

    .form-card {
        padding: 24px;
        border-radius: 16px;
        background: rgba(12, 18, 38, 0.55);
        border: 1px solid rgba(150, 175, 230, 0.12);
        backdrop-filter: blur(14px);
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .form-grid-3 {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 16px;
    }

    .field {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    :global(.field-input) {
        background: rgba(6, 10, 24, 0.65);
        border: 1px solid rgba(150, 175, 230, 0.16);
        color: #f3f6ff;
    }

    .findings-picker {
        display: flex;
        flex-direction: column;
        gap: 8px;
        max-height: 240px;
        overflow-y: auto;
        padding: 10px;
        border-radius: 12px;
        background: rgba(6, 10, 24, 0.55);
        border: 1px solid rgba(150, 175, 230, 0.12);
    }

    .picker-row {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 12px;
        border-radius: 10px;
        background: rgba(12, 18, 38, 0.5);
        border: 1px solid rgba(150, 175, 230, 0.08);
        cursor: pointer;
    }

    .picker-row.selected {
        border-color: rgba(93, 240, 168, 0.45);
        background: rgba(93, 240, 168, 0.06);
    }

    .picker-num {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 12px;
        font-weight: 700;
        color: #5df0a8;
    }

    .picker-title {
        flex: 1;
        font-size: 13.5px;
        color: #f3f6ff;
    }

    .empty-picker {
        font-size: 13px;
        color: #6b7796;
        padding: 16px;
        text-align: center;
        border-radius: 12px;
        background: rgba(6, 10, 24, 0.45);
    }

    .form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 12px;
        padding-top: 8px;
    }

    :global(.btn-back) {
        border-color: rgba(150, 175, 230, 0.22);
        color: #f3f6ff;
        background: rgba(255, 255, 255, 0.04);
    }

    :global(.btn-submit) {
        background: linear-gradient(180deg, #5df0a8, #2fd38a);
        color: #032018;
        font-weight: 600;
        border-radius: 999px;
        padding: 10px 22px;
    }

    @media (max-width: 720px) {
        .form-grid-3 {
            grid-template-columns: 1fr;
        }
    }
</style>
