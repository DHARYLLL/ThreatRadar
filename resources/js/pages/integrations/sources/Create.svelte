<script module lang="ts">
    import { index as integrationsIndex } from '@/routes/integrations';
    import { create, index } from '@/routes/integrations/sources';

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
                title: 'Add Event Source',
                href: create(),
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
    import { store } from '@/routes/integrations/sources';

    interface IntegrationOption {
        id: number;
        name: string;
        provider: string;
    }

    let {
        integrations = [],
        errors = {},
    }: {
        integrations: IntegrationOption[];
        errors?: Record<string, string>;
    } = $props();

    let name = $state('');
    let sourceType = $state('url_scanner');
    let integrationId = $state('');
    let description = $state('');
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
        router.post(
            store.url(),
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

<AppHead title="Add Event Source" />

<div class="tr-page">
    <PageHeader
        title="Add Event Source"
        description="Define a named telemetry stream or standalone ingestion source"
    >
        {#snippet actions()}
            <Link href={index()}>
                <Button variant="outline" size="sm">Back to Event Sources</Button>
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
                <Input
                    id="name"
                    type="text"
                    placeholder="e.g. Firewall Syslog Feed"
                    bind:value={name}
                    required
                />
            </div>

            <div class="space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground">Source Type</Label>
                <Select type="single" bind:value={sourceType}>
                    <SelectTrigger class="w-full">
                        {sourceTypeOptions.find((o) => o.value === sourceType)?.label ?? 'Select Type'}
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
                    placeholder="Describe the telemetry feed, log format, or ingestion scope..."
                    value={description}
                    oninput={(e: Event) => (description = (e.currentTarget as HTMLTextAreaElement).value)}
                />
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-border pt-5">
            <Link href={index()}>
                <Button type="button" variant="outline">Cancel</Button>
            </Link>
            <Button type="submit" disabled={processing}>
                {processing ? 'Saving...' : 'Save Event Source'}
            </Button>
        </div>
    </form>
</div>
