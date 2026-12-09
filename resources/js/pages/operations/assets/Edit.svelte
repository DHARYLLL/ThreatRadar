<script module lang="ts">
    import { edit, index, show } from '@/routes/operations/assets';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Threat Operations',
                href: index(),
            },
            {
                title: 'Monitored Websites',
                href: index(),
            },
            {
                title: 'Edit Website',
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
    import { update } from '@/routes/operations/assets';

    interface AssetRecord {
        id: number;
        asset_tag: string | null;
        name: string;
        url?: string | null;
        hostname: string | null;
        ip_address: string | null;
        owner_user_id: number | null;
        criticality: string;
        status: string;
        description: string | null;
    }

    interface UserOption {
        id: number;
        name: string;
    }

    let {
        asset,
        users = [],
        errors = {},
    }: {
        asset: AssetRecord;
        users: UserOption[];
        errors?: Record<string, string>;
    } = $props();

    let assetTag = $state(asset.asset_tag ?? '');
    let name = $state(asset.name);
    let url = $state(asset.url ?? '');
    let hostname = $state(asset.hostname ?? '');
    let ipAddress = $state(asset.ip_address ?? '');
    let ownerUserId = $state(asset.owner_user_id ? String(asset.owner_user_id) : '');
    let criticality = $state(asset.criticality);
    let status = $state(asset.status);
    let description = $state(asset.description ?? '');
    let processing = $state(false);

    const criticalityOptions = [
        { value: 'critical', label: 'Critical' },
        { value: 'high', label: 'High' },
        { value: 'medium', label: 'Medium' },
        { value: 'low', label: 'Low' },
    ];

    const statusOptions = [
        { value: 'active', label: 'Active' },
        { value: 'inactive', label: 'Inactive' },
        { value: 'decommissioned', label: 'Decommissioned' },
    ];

    function handleSubmit(e: SubmitEvent) {
        e.preventDefault();
        if (processing) return;
        processing = true;
        router.put(
            update.url(asset.id),
            {
                asset_tag: assetTag || null,
                name,
                url: url || null,
                hostname: hostname || null,
                ip_address: ipAddress || null,
                owner_user_id: ownerUserId ? Number(ownerUserId) : null,
                criticality,
                status,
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

<AppHead title={`Edit ${asset.asset_tag || asset.name}`} />

<div class="tr-page">
    <PageHeader
        title={`Edit Website · ${asset.asset_tag || asset.name}`}
        description="Modify website metadata, domain identifiers, ownership, and criticality"
    >
        {#snippet actions()}
            <Link href={show(asset.id)}>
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
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="space-y-1.5">
                <Label for="name" class="text-xs font-medium text-muted-foreground">Website / Domain Name *</Label>
                <Input id="name" type="text" bind:value={name} required />
            </div>

            <div class="space-y-1.5">
                <Label for="asset_tag" class="text-xs font-medium text-muted-foreground">Website Tag</Label>
                <Input id="asset_tag" type="text" bind:value={assetTag} />
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="space-y-1.5">
                <Label for="url" class="text-xs font-medium text-muted-foreground">Target URL</Label>
                <Input id="url" type="url" bind:value={url} />
            </div>

            <div class="space-y-1.5">
                <Label for="hostname" class="text-xs font-medium text-muted-foreground">Hostname</Label>
                <Input id="hostname" type="text" bind:value={hostname} />
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
            <div class="space-y-1.5">
                <Label for="ip_address" class="text-xs font-medium text-muted-foreground">Resolved IP</Label>
                <Input id="ip_address" type="text" bind:value={ipAddress} />
            </div>

            <div class="space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground">Criticality *</Label>
                <Select type="single" bind:value={criticality}>
                    <SelectTrigger class="w-full">
                        <span>{criticalityOptions.find((o) => o.value === criticality)?.label ?? criticality}</span>
                    </SelectTrigger>
                    <SelectContent>
                        {#each criticalityOptions as opt (opt.value)}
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

            <div class="space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground">Owner</Label>
                <Select type="single" bind:value={ownerUserId}>
                    <SelectTrigger class="w-full">
                        <span>{users.find((u) => String(u.id) === ownerUserId)?.name || 'Unassigned'}</span>
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="">Unassigned</SelectItem>
                        {#each users as u (u.id)}
                            <SelectItem value={String(u.id)}>{u.name}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>
        </div>

        <div class="space-y-1.5">
            <Label for="description" class="text-xs font-medium text-muted-foreground">Notes / Business Context</Label>
            <Textarea
                id="description"
                rows={3}
                value={description}
                oninput={(e: Event) => (description = (e.currentTarget as HTMLTextAreaElement).value)}
            />
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-border pt-4">
            <Link href={show(asset.id)}>
                <Button type="button" variant="outline">Cancel</Button>
            </Link>
            <Button type="submit" disabled={processing}>
                {processing ? 'Updating...' : 'Update Website'}
            </Button>
        </div>
    </form>
</div>
