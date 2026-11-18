<script module lang="ts">
    import { edit, index, show } from '@/routes/operations/incidents';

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
                title: 'Edit Incident',
                href: edit(0),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import { toast } from 'svelte-sonner';
    import AppHead from '@/components/AppHead.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { Textarea } from '@/components/ui/textarea';

    interface IncidentRecord {
        id: number;
        incident_number: string;
        title: string;
        description: string;
        severity: string;
        status: string;
        detected_at: string | null;
    }

    let { incident }: { incident: IncidentRecord } = $props();

    let title = $state(incident.title);
    let description = $state(incident.description);
    let severity = $state(incident.severity);
    let status = $state(incident.status);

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

    function handlePreviewSubmit(e: SubmitEvent) {
        e.preventDefault();
        toast.info('UI Preview Only', {
            description: 'Incident workflow updates will be persisted in Phase 8.',
        });
    }
</script>

<AppHead title={`Edit ${incident.incident_number}`} />

<div class="edit-shell">
    <div class="edit-header">
        <div>
            <h1 class="edit-title">Edit Incident · {incident.incident_number}</h1>
            <p class="edit-subtitle">Update incident classification, status workflow, and summary</p>
        </div>
        <Link href={show(incident.id)}>
            <Button variant="outline" class="btn-back">Back to Details</Button>
        </Link>
    </div>

    <div class="notice-banner">
        <strong>UI Preview Mode:</strong> Backend update endpoint will be wired in Phase 8.
    </div>

    <form onsubmit={handlePreviewSubmit} class="form-card">
        <div class="field">
            <Label for="title">Incident Title *</Label>
            <Input id="title" type="text" bind:value={title} required class="field-input" />
        </div>

        <div class="form-grid-2">
            <div class="field">
                <Label>Incident Severity *</Label>
                <Select bind:value={severity}>
                    <SelectTrigger class="field-input">
                        <span>{severityOptions.find((o) => o.value === severity)?.label ?? severity}</span>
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
                        <span>{statusOptions.find((o) => o.value === status)?.label ?? status}</span>
                    </SelectTrigger>
                    <SelectContent>
                        {#each statusOptions as opt (opt.value)}
                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>
        </div>

        <div class="field">
            <Label for="description">Description *</Label>
            <Textarea
                id="description"
                rows={4}
                value={description}
                oninput={(e: Event) => (description = (e.currentTarget as HTMLTextAreaElement).value)}
                class="field-input"
            />
        </div>

        <div class="form-actions">
            <Link href={show(incident.id)}>
                <Button type="button" variant="outline" class="btn-back">Cancel</Button>
            </Link>
            <Button type="submit" class="btn-submit">Update Incident (UI Preview)</Button>
        </div>
    </form>
</div>

<style>
    .edit-shell {
        max-width: 900px;
        margin: 0 auto;
        padding: 24px;
    }

    .edit-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 20px;
        flex-wrap: wrap;
    }

    .edit-title {
        font-size: 26px;
        font-weight: 800;
        color: #f3f6ff;
    }

    .edit-subtitle {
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

    .form-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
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

    .form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 12px;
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

    @media (max-width: 640px) {
        .form-grid-2 {
            grid-template-columns: 1fr;
        }
    }
</style>
