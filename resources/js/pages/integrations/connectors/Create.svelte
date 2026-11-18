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
    import { Link } from '@inertiajs/svelte';
    import { toast } from 'svelte-sonner';
    import AppHead from '@/components/AppHead.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { Textarea } from '@/components/ui/textarea';

    let name = $state('');
    let provider = $state('wazuh');
    let status = $state('active');
    let baseUrl = $state('');
    let configurationJson = $state('{\n  "verify_tls": true,\n  "timeout_seconds": 30\n}');
    let credentials = $state('');

    const providerOptions = [
        { value: 'wazuh', label: 'Wazuh' },
        { value: 'custom_siem', label: 'Custom SIEM' },
        { value: 'webhook', label: 'Webhook' },
        { value: 'syslog', label: 'Syslog' },
    ];

    const statusOptions = [
        { value: 'active', label: 'Active' },
        { value: 'inactive', label: 'Inactive' },
        { value: 'error', label: 'Error' },
    ];

    function handlePreviewSubmit(e: SubmitEvent) {
        e.preventDefault();
        toast.info('UI Preview Only', {
            description: 'Encrypted connector persistence and live API handshakes will be enabled in the backend integration phase.',
        });
    }
</script>

<AppHead title="Add Integration" />

<div class="create-shell">
    <div class="create-header">
        <div>
            <h1 class="create-title">Add Integration Connector</h1>
            <p class="create-subtitle">
                Configure an external telemetry provider, Wazuh manager, or SIEM webhook
            </p>
        </div>
        <Link href={index()}>
            <Button variant="outline" class="btn-back">Back to Integrations</Button>
        </Link>
    </div>

    <div class="notice-banner">
        <strong>UI Preview Mode:</strong> Reflects all ERD fields (`integrations`). Credentials are masked and never persisted in UI preview mode.
    </div>

    <form onsubmit={handlePreviewSubmit} class="form-panel">
        <div class="form-grid">
            <div class="field">
                <Label for="name">Connector Name</Label>
                <Input
                    id="name"
                    type="text"
                    placeholder="e.g. Primary Wazuh Manager"
                    bind:value={name}
                    class="glass-input"
                    required
                />
            </div>

            <div class="field">
                <Label>Provider</Label>
                <Select type="single" bind:value={provider}>
                    <SelectTrigger class="glass-select">
                        {providerOptions.find((o) => o.value === provider)?.label ?? 'Select Provider'}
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
                        {statusOptions.find((o) => o.value === status)?.label ?? 'Select Status'}
                    </SelectTrigger>
                    <SelectContent>
                        {#each statusOptions as opt (opt.value)}
                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="field">
                <Label for="base-url">Endpoint / Manager URL</Label>
                <Input
                    id="base-url"
                    type="url"
                    placeholder="https://wazuh.internal:55000"
                    bind:value={baseUrl}
                    class="glass-input"
                />
            </div>

            <div class="field field-full">
                <Label for="credentials">API Token / Credentials (Encrypted at Rest)</Label>
                <Input
                    id="credentials"
                    type="password"
                    autocomplete="new-password"
                    placeholder="Enter API key, bearer token, or username:password"
                    bind:value={credentials}
                    class="glass-input"
                />
                <span class="field-hint">Stored encrypted via Laravel Crypt; never returned in plaintext after saving.</span>
            </div>

            <div class="field field-full">
                <Label for="configuration">Configuration (JSONB)</Label>
                <Textarea
                    id="configuration"
                    rows={5}
                    value={configurationJson}
                    oninput={(e: Event) => (configurationJson = (e.currentTarget as HTMLTextAreaElement).value)}
                    class="glass-input font-mono text-xs"
                />
            </div>
        </div>

        <div class="form-footer">
            <Link href={index()}>
                <Button type="button" variant="outline" class="btn-back">Cancel</Button>
            </Link>
            <Button type="submit" class="btn-primary">Save Integration (Preview)</Button>
        </div>
    </form>
</div>

<style>
    .create-shell {
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
        padding: 1.5rem;
        max-width: 960px;
        margin: 0 auto;
    }

    .create-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
    }

    .create-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: #f3f6ff;
    }

    .create-subtitle {
        font-size: 0.875rem;
        color: #9aa6c4;
        margin-top: 0.2rem;
    }

    .notice-banner {
        background: rgba(93, 240, 168, 0.08);
        border: 1px solid rgba(93, 240, 168, 0.3);
        border-radius: 0.75rem;
        padding: 0.85rem 1.1rem;
        font-size: 0.85rem;
        color: #d6fbe9;
    }

    .form-panel {
        background: rgba(12, 18, 38, 0.55);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        border: 1px solid rgba(154, 166, 196, 0.14);
        border-radius: 0.875rem;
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

    .field-hint {
        font-size: 0.75rem;
        color: #9aa6c4;
    }

    :global(.glass-input),
    :global(.glass-select) {
        background: rgba(4, 6, 15, 0.65) !important;
        border-color: rgba(154, 166, 196, 0.2) !important;
        color: #f3f6ff !important;
    }

    :global(.btn-back) {
        background: transparent !important;
        border-color: rgba(154, 166, 196, 0.25) !important;
        color: #f3f6ff !important;
    }

    :global(.btn-primary) {
        background: #5df0a8 !important;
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
        border-top: 1px solid rgba(154, 166, 196, 0.12);
    }
</style>
