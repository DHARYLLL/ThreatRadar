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
            {
                title: 'Edit Event Source',
                href: index(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { Textarea } from '@/components/ui/textarea';
    import { show, update } from '@/routes/integrations/sources';

    interface SourceEdit {
        id: number;
        integration_id: number | null;
        name: string;
        source_type: string;
        description: string | null;
    }

    interface IntegrationOption {
        id: number;
        name: string;
        provider: string;
    }

    let {
        source,
        integrations = [],
        errors = {},
    }: {
        source: SourceEdit;
        integrations: IntegrationOption[];
        errors?: Record<string, string>;
    } = $props();

    let name = $state(source.name);
    let sourceType = $state(source.source_type);
    let integrationId = $state(source.integration_id ? String(source.integration_id) : '');
    let description = $state(source.description ?? '');
    let processing = $state(false);

    const sourceTypeOptions = [
        { value: 'url_scanner', label: 'Built-In URL Scanner' },
        { value: 'virustotal', label: 'VirusTotal' },
        { value: 'manual', label: 'Manual' },
    ];

    function handleSubmit(e: SubmitEvent) {
        e.preventDefault();
        if (processing) return;
        processing = true;
        router.put(
            update.url(source.id),
            {
                name,
                source_type: sourceType,
                integration_id: integrationId || null,
                description: description || null,
            },
            {
                onFinish: () => {
                    processing = false;
                },
            }
        );
    }
</script>

<AppHead title={`Edit ${source.name}`} />

<div class="edit-shell">
    <div class="edit-header">
        <div>
            <h1 class="edit-title">Edit Event Source: {source.name}</h1>
            <p class="edit-subtitle">
                Update telemetry source classification, integration link, or description
            </p>
        </div>
        <Link href={show({ source: source.id })}>
            <Button variant="outline" class="btn-back">Back to Source</Button>
        </Link>
    </div>

    {#if Object.keys(errors).length > 0}
        <div class="notice-banner" style="border-color: rgba(239,68,68,0.45); background: rgba(239,68,68,0.12); color: #fca5a5;">
            {Object.values(errors)[0]}
        </div>
    {/if}

    <form onsubmit={handleSubmit} class="form-panel">
        <div class="form-grid">
            <div class="field">
                <Label for="name">Source Name</Label>
                <Input id="name" type="text" bind:value={name} class="glass-input" required />
            </div>

            <div class="field">
                <Label>Source Type</Label>
                <Select type="single" bind:value={sourceType}>
                    <SelectTrigger class="glass-select">
                        {sourceTypeOptions.find((o) => o.value === sourceType)?.label ?? sourceType}
                    </SelectTrigger>
                    <SelectContent>
                        {#each sourceTypeOptions as opt (opt.value)}
                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="field field-full">
                <Label>Linked Integration Connector (Optional)</Label>
                <Select type="single" bind:value={integrationId}>
                    <SelectTrigger class="glass-select">
                        {integrations.find((i) => String(i.id) === integrationId)?.name ?? 'Manual / Standalone (No Integration)'}
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="">Manual / Standalone (No Integration)</SelectItem>
                        {#each integrations as item (item.id)}
                            <SelectItem value={String(item.id)}>{item.name} ({item.provider})</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="field field-full">
                <Label for="description">Description</Label>
                <Textarea
                    id="description"
                    rows={4}
                    value={description}
                    oninput={(e: Event) => (description = (e.currentTarget as HTMLTextAreaElement).value)}
                    class="glass-input"
                />
            </div>
        </div>

        <div class="form-footer">
            <Link href={show({ source: source.id })}>
                <Button type="button" variant="outline" class="btn-back">Cancel</Button>
            </Link>
            <Button type="submit" class="btn-primary" disabled={processing}>
                {processing ? 'Updating...' : 'Update Source'}
            </Button>
        </div>
    </form>
</div>

<style>
    .edit-shell {
        width: 100%;
        max-width: 1380px;
        margin: 0 auto;
        padding: 1.5rem 1.5rem 3rem;
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
    }

    .edit-header {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
        padding-bottom: 1.25rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }

    .edit-title {
        font-size: 1.5rem;
        font-weight: 700;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: #f4f6fb;
        margin-bottom: 0.25rem;
    }

    .edit-subtitle {
        font-size: 0.875rem;
        color: #98a2b3;
        margin-top: 0.2rem;
    }

    .notice-banner {
        background: rgba(56, 189, 248, 0.08);
        border: 1px solid rgba(56, 189, 248, 0.3);
        border-radius: 0.75rem;
        padding: 0.85rem 1.1rem;
        font-size: 0.85rem;
        color: #d6fbe9;
    }

    .form-panel {
        background: #0e131f;
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 12px;
        padding: 1.5rem;
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 1.15rem;
    }

    @media (max-width: 720px) {
        .form-grid {
            grid-template-columns: 1fr;
        }
    }

    .field {
        display: flex;
        flex-direction: column;
        gap: 0.45rem;
    }

    .field-full {
        grid-column: 1 / -1;
    }

    :global(.glass-input),
    :global(.glass-select) {
        background: #090d16 !important;
        border-color: rgba(154, 166, 196, 0.2) !important;
        color: #f4f6fb !important;
    }

    :global(.btn-back) {
        background: transparent !important;
        border-color: rgba(255, 255, 255, 0.14) !important;
        color: #f4f6fb !important;
    }

    :global(.btn-primary) {
        background: #38bdf8 !important;
        color: #04060f !important;
        font-weight: 600 !important;
        border: none !important;
    }

    .form-footer {
        display: flex;
        justify-content: flex-end;
        gap: 0.75rem;
        margin-top: 1.5rem;
        padding-top: 1.15rem;
        border-top: 1px solid rgba(255, 255, 255, 0.08);
    }
</style>
