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
    import FormFieldError from '@/components/threatradar/FormFieldError.svelte';
    import PageHeader from '@/components/threatradar/PageHeader.svelte';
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

<div class="tr-page">
    <PageHeader
        title={`Edit Event Source: ${source.name}`}
        description="Update telemetry source classification, integration link, or description"
    >
        {#snippet actions()}
            <Link href={show({ source: source.id })}>
                <Button variant="outline" size="sm">Back to Source</Button>
            </Link>
        {/snippet}
    </PageHeader>

    {#if Object.keys(errors).length > 0}
        <FormFieldError message={Object.values(errors)[0]} />
    {/if}

    <form onsubmit={handleSubmit} class="tr-panel p-5 sm:p-6 space-y-6">
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <div class="space-y-1.5">
                <Label for="name" class="text-xs font-medium text-muted-foreground">Source Name</Label>
                <Input id="name" type="text" bind:value={name} required />
            </div>

            <div class="space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground">Source Type</Label>
                <Select type="single" bind:value={sourceType}>
                    <SelectTrigger class="w-full">
                        {sourceTypeOptions.find((o) => o.value === sourceType)?.label ?? sourceType}
                    </SelectTrigger>
                    <SelectContent>
                        {#each sourceTypeOptions as opt (opt.value)}
                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="md:col-span-2 space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground">Linked Integration Connector (Optional)</Label>
                <Select type="single" bind:value={integrationId}>
                    <SelectTrigger class="w-full">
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

            <div class="md:col-span-2 space-y-1.5">
                <Label for="description" class="text-xs font-medium text-muted-foreground">Description</Label>
                <Textarea
                    id="description"
                    rows={4}
                    value={description}
                    oninput={(e: Event) => (description = (e.currentTarget as HTMLTextAreaElement).value)}
                />
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-border pt-5">
            <Link href={show({ source: source.id })}>
                <Button type="button" variant="outline">Cancel</Button>
            </Link>
            <Button type="submit" disabled={processing}>
                {processing ? 'Updating...' : 'Update Source'}
            </Button>
        </div>
    </form>
</div>
