<script module lang="ts">
    import { index } from '@/routes/integrations';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Integrations',
                href: index(),
            },
            {
                title: 'Connectors',
                href: index(),
            },
            {
                title: 'Edit Integration',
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
    import { show, update } from '@/routes/integrations';

    interface IntegrationEdit {
        id: number;
        name: string;
        provider: string;
        status: string;
        configuration: unknown;
        has_credentials: boolean;
    }

    let {
        integration,
        errors = {},
    }: {
        integration: IntegrationEdit;
        errors?: Record<string, string>;
    } = $props();

    function initialConfigString(config: unknown): string {
        if (!config) return '{}';
        if (typeof config === 'string') {
            try {
                return JSON.stringify(JSON.parse(config), null, 2);
            } catch {
                return config;
            }
        }
        return JSON.stringify(config, null, 2);
    }

    let name = $state(integration.name);
    let provider = $state(integration.provider);
    let status = $state(integration.status);
    let configurationJson = $state(initialConfigString(integration.configuration));
    let credentials = $state('');
    let processing = $state(false);

    const providerOptions = [
        { value: 'virustotal', label: 'VirusTotal' },
    ];

    const statusOptions = [
        { value: 'active', label: 'Active' },
        { value: 'inactive', label: 'Inactive' },
        { value: 'error', label: 'Error' },
    ];

    function handleSubmit(e: SubmitEvent) {
        e.preventDefault();
        if (processing) return;
        processing = true;
        router.put(
            update.url(integration.id),
            {
                name,
                provider,
                status,
                configuration_json: configurationJson,
                credentials: credentials || undefined,
            },
            {
                onFinish: () => {
                    processing = false;
                },
            }
        );
    }
</script>

<AppHead title={`Edit ${integration.name}`} />

<div class="tr-page">
    <PageHeader
        title={`Edit Integration: ${integration.name}`}
        description="Update connector settings, JSONB configuration, or rotate encrypted credentials"
    >
        {#snippet actions()}
            <Link href={show({ integration: integration.id })}>
                <Button variant="outline" size="sm">Back to Connector</Button>
            </Link>
        {/snippet}
    </PageHeader>

    <div class="rounded-lg border border-[var(--tr-command-border)] bg-accent/40 px-4 py-3 text-sm text-foreground">
        <strong class="font-semibold text-primary">Security Policy:</strong> Leave the credentials field blank to keep existing encrypted credentials untouched.
    </div>

    {#if Object.keys(errors).length > 0}
        <FormFieldError message={Object.values(errors)[0]} />
    {/if}

    <form onsubmit={handleSubmit} class="tr-panel p-5 sm:p-6 space-y-6">
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <div class="space-y-1.5">
                <Label for="name" class="text-xs font-medium text-muted-foreground">Connector Name</Label>
                <Input id="name" type="text" bind:value={name} required />
            </div>

            <div class="space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground">Provider</Label>
                <Select type="single" bind:value={provider}>
                    <SelectTrigger class="w-full">
                        {providerOptions.find((o) => o.value === provider)?.label ?? provider}
                    </SelectTrigger>
                    <SelectContent>
                        {#each providerOptions as opt (opt.value)}
                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground">Status</Label>
                <Select type="single" bind:value={status}>
                    <SelectTrigger class="w-full">
                        {statusOptions.find((o) => o.value === status)?.label ?? status}
                    </SelectTrigger>
                    <SelectContent>
                        {#each statusOptions as opt (opt.value)}
                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="md:col-span-2 space-y-1.5">
                <Label for="credentials" class="text-xs font-medium text-muted-foreground">Rotate API Credentials (Optional)</Label>
                <Input
                    id="credentials"
                    type="password"
                    autocomplete="new-password"
                    placeholder={integration.has_credentials
                        ? '•••••••••••• (Leave blank to keep existing encrypted credentials)'
                        : 'Enter new API token or credentials'}
                    bind:value={credentials}
                />
            </div>

            <div class="md:col-span-2 space-y-1.5">
                <Label for="configuration" class="text-xs font-medium text-muted-foreground">Configuration (JSONB)</Label>
                <Textarea
                    id="configuration"
                    rows={6}
                    value={configurationJson}
                    oninput={(e: Event) => (configurationJson = (e.currentTarget as HTMLTextAreaElement).value)}
                    class="font-mono text-xs"
                />
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-border pt-5">
            <Link href={show({ integration: integration.id })}>
                <Button type="button" variant="outline">Cancel</Button>
            </Link>
            <Button type="submit" disabled={processing}>
                {processing ? 'Updating...' : 'Update Connector'}
            </Button>
        </div>
    </form>
</div>
