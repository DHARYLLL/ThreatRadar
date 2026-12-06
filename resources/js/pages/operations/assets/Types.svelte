<script module lang="ts">
    import { index, types } from '@/routes/operations/assets';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Operations',
                href: index(),
            },
            {
                title: 'Assets',
                href: index(),
            },
            {
                title: 'Asset Types',
                href: types(),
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
    import ResponsiveTable from '@/components/threatradar/ResponsiveTable.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Textarea } from '@/components/ui/textarea';
    import { store as storeType } from '@/routes/operations/assets/types';

    interface AssetTypeRow {
        id: number;
        name: string;
        description: string | null;
        created_at: string;
        assets_count: number;
    }

    let {
        types: assetTypes = [],
        errors = {},
    }: {
        types: AssetTypeRow[];
        errors?: Record<string, string>;
    } = $props();

    let newName = $state('');
    let newDescription = $state('');
    let processing = $state(false);

    function handleSubmit(e: SubmitEvent) {
        e.preventDefault();
        if (!newName.trim() || processing) return;
        processing = true;
        router.post(
            storeType.url(),
            {
                name: newName,
                description: newDescription || null,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    newName = '';
                    newDescription = '';
                },
                onFinish: () => {
                    processing = false;
                },
            }
        );
    }
</script>

<AppHead title="Asset Types" />

<div class="tr-page">
    <PageHeader
        title="Asset Types"
        description="Classification categories for organizational hardware and software assets"
    >
        {#snippet actions()}
            <Link href={index()}>
                <Button variant="outline" size="sm">
                    <ArrowLeft class="size-3.5" />
                    <span>Back to Assets</span>
                </Button>
            </Link>
        {/snippet}
    </PageHeader>

    <div class="tr-bento items-start">
        <div class="col-span-12 lg:col-span-7 tr-panel overflow-clip">
            <ResponsiveTable label="Asset Types">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Description</th>
                            <th>Assets</th>
                        </tr>
                    </thead>
                    <tbody>
                        {#each assetTypes as t (t.id)}
                            <tr>
                                <td class="font-semibold text-primary" data-label="Name">{t.name}</td>
                                <td class="text-xs text-muted-foreground" data-label="Description">{t.description ?? '—'}</td>
                                <td data-label="Assets">
                                    <ThreatBadge variant="system" size="sm">{t.assets_count}</ThreatBadge>
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </ResponsiveTable>
        </div>

        <form onsubmit={handleSubmit} class="col-span-12 lg:col-span-5 tr-panel p-5 space-y-4">
            <h2 class="text-sm font-semibold text-foreground border-b border-border pb-3">Add Asset Type</h2>
            {#if errors?.name}
                <FormFieldError message={errors.name} />
            {/if}
            <div class="space-y-1.5">
                <Label for="type_name" class="text-xs font-medium text-muted-foreground">Type Name *</Label>
                <Input id="type_name" type="text" placeholder="e.g. Container Cluster" bind:value={newName} required />
            </div>
            <div class="space-y-1.5">
                <Label for="type_desc" class="text-xs font-medium text-muted-foreground">Description</Label>
                <Textarea
                    id="type_desc"
                    rows={3}
                    placeholder="Optional classification notes..."
                    value={newDescription}
                    oninput={(e: Event) => (newDescription = (e.currentTarget as HTMLTextAreaElement).value)}
                />
            </div>
            <Button type="submit" class="w-full" disabled={processing}>
                {processing ? 'Adding...' : 'Add Asset Type'}
            </Button>
        </form>
    </div>
</div>
