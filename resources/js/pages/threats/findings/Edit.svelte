<script module lang="ts">
    import { edit, index } from '@/routes/threats/findings';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Threat Management',
                href: index(),
            },
            {
                title: 'Threat Findings',
                href: index(),
            },
            {
                title: 'Edit Finding',
                href: edit(0),
            },
        ],
    };
</script>

<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import FindingsController from '@/actions/App/Http/Controllers/Threats/FindingsController';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { Textarea } from '@/components/ui/textarea';
    import { show } from '@/routes/threats/findings';

    interface ThreatCategory {
        id: number;
        name: string;
        description: string | null;
    }

    interface SecurityEvent {
        id: number;
        event_type: string;
        occurred_at: string | null;
        event_source: {
            name: string;
        } | null;
    }

    interface Finding {
        id: number;
        finding_number: string;
        title: string;
        description: string;
        threat_category_id: number;
        security_event_id: number | null;
        severity: 'critical' | 'high' | 'medium' | 'low';
        status: string;
        detected_at: string | null;
        category: {
            id: number;
            name: string;
        } | null;
        security_event: {
            id: number;
            event_type: string;
        } | null;
    }

    let {
        finding,
        categories,
        events,
    }: {
        finding: Finding;
        categories: ThreatCategory[];
        events: SecurityEvent[];
    } = $props();

    let severity = $state(finding.severity);
    let status = $state(finding.status);
    let threatCategoryId = $state(String(finding.threat_category_id));
    let securityEventId = $state(finding.security_event_id ? String(finding.security_event_id) : '');

    // Format detected_at for datetime-local input
    function formatDatetimeLocal(iso: string | null): string {
        if (!iso) return '';
        const d = new Date(iso);
        if (Number.isNaN(d.getTime())) return '';
        const year = d.getFullYear();
        const month = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        const hours = String(d.getHours()).padStart(2, '0');
        const minutes = String(d.getMinutes()).padStart(2, '0');
        return `${year}-${month}-${day}T${hours}:${minutes}`;
    }

    function formatEventLabel(event: SecurityEvent): string {
        const source = event.event_source?.name || 'Unknown Source';
        const date = event.occurred_at
            ? new Date(event.occurred_at).toLocaleString(undefined, {
                  month: 'short',
                  day: 'numeric',
                  hour: '2-digit',
                  minute: '2-digit',
              })
            : '';
        return `${event.event_type} - ${source}${date ? ` (${date})` : ''}`;
    }

    const detectedAtFormatted = $derived(formatDatetimeLocal(finding.detected_at));
</script>

<AppHead title={`Edit ${finding.finding_number}`} />

<div class="tr-page">
    <div class="border-b border-border pb-5 space-y-2">
        <div class="flex flex-wrap items-center gap-2">
            <span class="rounded-md border border-primary/30 bg-primary/10 px-2.5 py-0.5 font-mono text-xs font-semibold text-primary">
                {finding.finding_number}
            </span>
        </div>
        <h1 class="text-2xl font-semibold tracking-tight text-foreground">Edit Threat Finding</h1>
        <p class="text-sm text-muted-foreground">Update the details of this security threat</p>
    </div>

    <div class="tr-panel p-6 sm:p-8">
        <Form {...FindingsController.update.form(finding.id)} method="put" class="space-y-8">
            {#snippet children({ errors, processing })}
                <div class="space-y-5">
                    <h2 class="border-b border-border pb-3 text-base font-semibold text-foreground">Basic Information</h2>

                    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                        <div class="md:col-span-2 space-y-2">
                            <Label for="title" class="text-xs font-medium text-muted-foreground">Finding Title *</Label>
                            <Input
                                id="title"
                                name="title"
                                type="text"
                                value={finding.title}
                                placeholder="e.g., Suspicious login attempts from unknown IP"
                                required
                            />
                            <InputError message={errors.title} />
                        </div>

                        <div class="md:col-span-2 space-y-2">
                            <Label for="description" class="text-xs font-medium text-muted-foreground">Description *</Label>
                            <Textarea
                                id="description"
                                name="description"
                                value={finding.description}
                                placeholder="Provide detailed information about the threat finding..."
                                rows={5}
                                required
                            />
                            <InputError message={errors.description} />
                            <p class="text-xs text-muted-foreground">
                                Include relevant context, indicators, and potential impact
                            </p>
                        </div>
                    </div>
                </div>

                <div class="space-y-5">
                    <h2 class="border-b border-border pb-3 text-base font-semibold text-foreground">Classification</h2>

                    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                        <div class="space-y-2">
                            <Label for="threat_category_id" class="text-xs font-medium text-muted-foreground">Threat Category *</Label>
                            <Select name="threat_category_id" bind:value={threatCategoryId} required>
                                <SelectTrigger class="w-full">
                                    <span>
                                        {categories.find((c) => String(c.id) === threatCategoryId)?.name ||
                                            'Select category...'}
                                    </span>
                                </SelectTrigger>
                                <SelectContent>
                                    {#each categories as category}
                                        <SelectItem value={String(category.id)}>
                                            <div class="flex flex-col gap-0.5">
                                                <span class="font-medium text-foreground">{category.name}</span>
                                                {#if category.description}
                                                    <span class="text-xs text-muted-foreground">{category.description}</span>
                                                {/if}
                                            </div>
                                        </SelectItem>
                                    {/each}
                                </SelectContent>
                            </Select>
                            <InputError message={errors.threat_category_id} />
                        </div>

                        <div class="space-y-2">
                            <Label for="severity" class="text-xs font-medium text-muted-foreground">Severity *</Label>
                            <Select name="severity" bind:value={severity} required>
                                <SelectTrigger class="w-full">
                                    <span class="capitalize">{severity}</span>
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="critical">
                                        <div class="flex items-center gap-2">
                                            <span class="size-2 rounded-full bg-[var(--tr-signal-critical)]"></span>
                                            Critical
                                        </div>
                                    </SelectItem>
                                    <SelectItem value="high">
                                        <div class="flex items-center gap-2">
                                            <span class="size-2 rounded-full bg-[var(--tr-signal-high)]"></span>
                                            High
                                        </div>
                                    </SelectItem>
                                    <SelectItem value="medium">
                                        <div class="flex items-center gap-2">
                                            <span class="size-2 rounded-full bg-[var(--tr-signal-medium)]"></span>
                                            Medium
                                        </div>
                                    </SelectItem>
                                    <SelectItem value="low">
                                        <div class="flex items-center gap-2">
                                            <span class="size-2 rounded-full bg-[var(--tr-signal-low)]"></span>
                                            Low
                                        </div>
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError message={errors.severity} />
                        </div>

                        <div class="space-y-2">
                            <Label for="status" class="text-xs font-medium text-muted-foreground">Status *</Label>
                            <Select name="status" bind:value={status} required>
                                <SelectTrigger class="w-full">
                                    <span class="capitalize">{status.replace('_', ' ')}</span>
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="new">New</SelectItem>
                                    <SelectItem value="investigating">Investigating</SelectItem>
                                    <SelectItem value="confirmed">Confirmed</SelectItem>
                                    <SelectItem value="false_positive">False Positive</SelectItem>
                                    <SelectItem value="resolved">Resolved</SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError message={errors.status} />
                        </div>

                        <div class="space-y-2">
                            <Label for="detected_at" class="text-xs font-medium text-muted-foreground">Detected At</Label>
                            <Input
                                id="detected_at"
                                name="detected_at"
                                type="datetime-local"
                                value={detectedAtFormatted}
                            />
                            <InputError message={errors.detected_at} />
                            <p class="text-xs text-muted-foreground">When the threat was first detected</p>
                        </div>
                    </div>
                </div>

                <div class="space-y-5">
                    <h2 class="border-b border-border pb-3 text-base font-semibold text-foreground">Related Event (Optional)</h2>

                    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                        <div class="md:col-span-2 space-y-2">
                            <Label for="security_event_id" class="text-xs font-medium text-muted-foreground">Security Event</Label>
                            <Select name="security_event_id" bind:value={securityEventId}>
                                <SelectTrigger class="w-full">
                                    <span>
                                        {securityEventId
                                            ? formatEventLabel(
                                                  events.find((e) => String(e.id) === securityEventId)!,
                                              )
                                            : 'No related event (manual finding)'}
                                    </span>
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="">No related event</SelectItem>
                                    {#each events as event}
                                        <SelectItem value={String(event.id)}>
                                            {formatEventLabel(event)}
                                        </SelectItem>
                                    {/each}
                                </SelectContent>
                            </Select>
                            <InputError message={errors.security_event_id} />
                            <p class="text-xs text-muted-foreground">
                                Link to a security event if this finding originated from one
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 border-t border-border pt-5">
                    <Button
                        type="button"
                        variant="outline"
                        onclick={() => window.history.back()}
                        disabled={processing}
                    >
                        Cancel
                    </Button>
                    <Button type="submit" disabled={processing}>
                        {processing ? 'Saving...' : 'Save Changes'}
                    </Button>
                </div>
            {/snippet}
        </Form>
    </div>
</div>
