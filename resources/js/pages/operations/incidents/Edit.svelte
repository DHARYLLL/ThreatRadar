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
    import { Link, router } from '@inertiajs/svelte';
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import AppHead from '@/components/AppHead.svelte';
    import FormFieldError from '@/components/threatradar/FormFieldError.svelte';
    import PageHeader from '@/components/threatradar/PageHeader.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { Textarea } from '@/components/ui/textarea';
    import { update } from '@/routes/operations/incidents';

    interface IncidentRecord {
        id: number;
        incident_number: string;
        title: string;
        description: string;
        severity: string;
        status: string;
        detected_at: string | null;
    }

    let {
        incident,
        errors = {},
    }: {
        incident: IncidentRecord;
        errors?: Record<string, string>;
    } = $props();

    let title = $state(incident.title);
    let description = $state(incident.description);
    let severity = $state(incident.severity);
    let status = $state(incident.status);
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

    function handleSubmit(e: SubmitEvent) {
        e.preventDefault();
        if (processing) return;
        processing = true;
        router.put(
            update.url(incident.id),
            {
                title,
                description,
                severity,
                status,
            },
            {
                onFinish: () => {
                    processing = false;
                },
            }
        );
    }
</script>

<AppHead title={`Edit ${incident.incident_number}`} />

<div class="tr-page">
    <PageHeader
        title={`Edit Incident · ${incident.incident_number}`}
        description="Update incident classification, status workflow, and summary"
    >
        {#snippet actions()}
            <Link href={show(incident.id)}>
                <Button variant="outline" size="sm">
                    <ArrowLeft class="size-3.5" />
                    <span>Back to Details</span>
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
            <Input id="title" type="text" bind:value={title} required />
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground">Incident Severity *</Label>
                <Select type="single" bind:value={severity}>
                    <SelectTrigger class="w-full">
                        <span>{severityOptions.find((o) => o.value === severity)?.label ?? severity}</span>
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

        <div class="space-y-1.5">
            <Label for="description" class="text-xs font-medium text-muted-foreground">Description *</Label>
            <Textarea
                id="description"
                rows={4}
                value={description}
                oninput={(e: Event) => (description = (e.currentTarget as HTMLTextAreaElement).value)}
            />
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-border pt-4">
            <Link href={show(incident.id)}>
                <Button type="button" variant="outline">Cancel</Button>
            </Link>
            <Button type="submit" disabled={processing}>
                {processing ? 'Updating...' : 'Update Incident'}
            </Button>
        </div>
    </form>
</div>
