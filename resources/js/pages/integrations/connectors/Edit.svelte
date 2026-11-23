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

<div class="edit-shell">
    <div class="edit-header">
        <div>
            <h1 class="edit-title">Edit Integration: {integration.name}</h1>
            <p class="edit-subtitle">
                Update connector settings, JSONB configuration, or rotate encrypted credentials
            </p>
        </div>
        <Link href={show({ integration: integration.id })}>
            <Button variant="outline" class="btn-back">Back to Connector</Button>
        </Link>
    </div>

    <div class="notice-banner">
        <strong>Security Policy:</strong> Leave the credentials field blank to keep existing encrypted credentials untouched.
    </div>

    {#if Object.keys(errors).length > 0}
        <div class="notice-banner" style="border-color: rgba(239,68,68,0.45); background: rgba(239,68,68,0.12); color: #fca5a5;">
            {Object.values(errors)[0]}
        </div>
    {/if}

    <form onsubmit={handleSubmit} class="form-panel">
        <div class="form-grid">
            <div class="field">
                <Label for="name">Connector Name</Label>
                <Input id="name" type="text" bind:value={name} class="glass-input" required />
            </div>

            <div class="field">
                <Label>Provider</Label>
                <Select type="single" bind:value={provider}>
                    <SelectTrigger class="glass-select">
                        {providerOptions.find((o) => o.value === provider)?.label ?? provider}
                    </SelectTrigger>
                    <SelectContent>
                        {#each providerOptions as opt (opt.value)}
                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="field">
                <Label>Status</Label>
                <Select type="single" bind:value={status}>
                    <SelectTrigger class="glass-select">
                        {statusOptions.find((o) => o.value === status)?.label ?? status}
                    </SelectTrigger>
                    <SelectContent>
                        {#each statusOptions as opt (opt.value)}
                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="field field-full">
                <Label for="credentials">Rotate API Credentials (Optional)</Label>
                <Input
                    id="credentials"
                    type="password"
                    autocomplete="new-password"
                    placeholder={integration.has_credentials
                        ? '•••••••••••• (Leave blank to keep existing encrypted credentials)'
                        : 'Enter new API token or credentials'}
                    bind:value={credentials}
                    class="glass-input"
                />
            </div>

            <div class="field field-full">
                <Label for="configuration">Configuration (JSONB)</Label>
                <Textarea
                    id="configuration"
                    rows={6}
                    value={configurationJson}
                    oninput={(e: Event) => (configurationJson = (e.currentTarget as HTMLTextAreaElement).value)}
                    class="glass-input font-mono text-xs"
                />
            </div>
        </div>

        <div class="form-footer">
            <Link href={show({ integration: integration.id })}>
                <Button type="button" variant="outline" class="btn-back">Cancel</Button>
            </Link>
            <Button type="submit" class="btn-primary" disabled={processing}>
                {processing ? 'Updating...' : 'Update Connector'}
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
