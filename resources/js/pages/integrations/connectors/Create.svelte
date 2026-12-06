<script module lang="ts">
    import { create, index } from '@/routes/integrations';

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
                title: 'Add Integration',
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
    import { store } from '@/routes/integrations';

    let { errors = {} }: { errors?: Record<string, string> } = $props();

    let name = $state('');
    let provider = $state('virustotal');
    let status = $state('active');
    let baseUrl = $state('https://www.virustotal.com/api/v3');
    let configurationJson = $state('{\n  "verify_tls": true,\n  "timeout_seconds": 8\n}');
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
        router.post(
            store.url(),
            {
                name,
                provider,
                status,
                base_url: baseUrl || undefined,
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

<AppHead title="Add Integration" />

<div class="tr-page">
    <PageHeader
        title="Add Integration Connector"
        description="Configure your VirusTotal Threat Intelligence API connector with encrypted credentials"
    >
        {#snippet actions()}
            <Link href={index()}>
                <Button variant="outline" size="sm">Back to Integrations</Button>
            </Link>
        {/snippet}
    </PageHeader>

    {#if Object.keys(errors).length > 0}
        <FormFieldError message={Object.values(errors)[0]} />
    {/if}

    <form onsubmit={handleSubmit} class="tr-panel p-5 sm:p-6 space-y-6">
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <div class="space-y-1.5">
                <Label for="name" class="text-xs font-medium text-muted-foreground">Connector Name</Label>
                <Input
                    id="name"
                    type="text"
                    placeholder="e.g. Primary VirusTotal API"
                    bind:value={name}
                    required
                />
            </div>

            <div class="space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground">Provider</Label>
                <Select type="single" bind:value={provider}>
                    <SelectTrigger class="w-full">
                        {providerOptions.find((o) => o.value === provider)?.label ?? 'Select Provider'}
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
                        {statusOptions.find((o) => o.value === status)?.label ?? 'Select Status'}
                    </SelectTrigger>
                    <SelectContent>
                        {#each statusOptions as opt (opt.value)}
                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="space-y-1.5">
                <Label for="base-url" class="text-xs font-medium text-muted-foreground">Endpoint / Base URL</Label>
                <Input
                    id="base-url"
                    type="url"
                    placeholder="https://www.virustotal.com/api/v3"
                    bind:value={baseUrl}
                    class="font-mono"
                />
            </div>

            <div class="md:col-span-2 space-y-1.5">
                <Label for="credentials" class="text-xs font-medium text-muted-foreground">API Token / Credentials (Encrypted at Rest)</Label>
                <Input
                    id="credentials"
                    type="password"
                    autocomplete="new-password"
                    placeholder="Enter API key, bearer token, or username:password"
                    bind:value={credentials}
                />
                <p class="text-xs text-muted-foreground">Stored encrypted via Laravel Crypt; never returned in plaintext after saving.</p>
            </div>

            <div class="md:col-span-2 space-y-1.5">
                <Label for="configuration" class="text-xs font-medium text-muted-foreground">Configuration (JSONB)</Label>
                <Textarea
                    id="configuration"
                    rows={5}
                    value={configurationJson}
                    oninput={(e: Event) => (configurationJson = (e.currentTarget as HTMLTextAreaElement).value)}
                    class="font-mono text-xs"
                />
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-border pt-5">
            <Link href={index()}>
                <Button type="button" variant="outline">Cancel</Button>
            </Link>
            <Button type="submit" disabled={processing}>
                {processing ? 'Saving...' : 'Save Integration'}
            </Button>
        </div>
    </form>
</div>
