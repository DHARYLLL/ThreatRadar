<script module lang="ts">
    import { create, index } from '@/routes/admin/roles';

    export const layout = {
        breadcrumbs: [
            { title: 'Administration', href: index() },
            { title: 'Roles & Permissions', href: index() },
            { title: 'New Custom Role', href: create() },
        ],
    };
</script>

<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import FormFieldError from '@/components/threatradar/FormFieldError.svelte';
    import PageHeader from '@/components/threatradar/PageHeader.svelte';
    import RolePermissionMatrix, { type PermissionGroup } from '@/components/threatradar/RolePermissionMatrix.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Textarea } from '@/components/ui/textarea';
    import { store } from '@/routes/admin/roles';

    let {
        permissionGroups = [],
        errors = {},
    }: {
        permissionGroups: PermissionGroup[];
        errors?: Record<string, string>;
    } = $props();

    let name = $state('');
    let description = $state('');
    let permissionIds = $state<number[]>([]);
    let processing = $state(false);

    function handleSubmit(e: SubmitEvent) {
        e.preventDefault();
        if (processing) return;
        processing = true;

        router.post(
            store.url(),
            {
                name,
                description: description || null,
                permission_ids: permissionIds,
            },
            {
                onFinish: () => {
                    processing = false;
                },
            },
        );
    }
</script>

<AppHead title="New Custom Role" />

<div class="tr-page">
    <PageHeader
        title="Create Custom Role"
        description="Define a specialized RBAC role with an explicit subset of ThreatRadar module permissions."
    >
        {#snippet actions()}
            <Link href={index()}>
                <Button variant="outline">Back to Roles</Button>
            </Link>
        {/snippet}
    </PageHeader>

    <form onsubmit={handleSubmit} class="space-y-5">
        <div class="tr-panel p-5 sm:p-6 space-y-4">
            <h2 class="text-base font-semibold text-foreground">Role Definition</h2>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="space-y-1.5">
                    <Label for="name" class="text-xs font-medium text-foreground">Role Identifier * (lowercase slug)</Label>
                    <Input
                        id="name"
                        type="text"
                        bind:value={name}
                        required
                        placeholder="e.g. junior_analyst"
                        class="font-mono"
                    />
                    <p class="text-[11px] text-muted-foreground">Lowercase letters, numbers, underscores, or hyphens only.</p>
                    <FormFieldError message={errors.name} />
                </div>

                <div class="space-y-1.5">
                    <Label for="description" class="text-xs font-medium text-foreground">Description</Label>
                    <Textarea
                        id="description"
                        bind:value={description}
                        rows={2}
                        placeholder="Describe operational scope and responsibilities..."
                    />
                    <FormFieldError message={errors.description} />
                </div>
            </div>
        </div>

        <RolePermissionMatrix
            {permissionGroups}
            bind:selectedIds={permissionIds}
            errorMessage={errors.permission_ids}
        />

        <div class="flex items-center justify-end gap-2.5">
            <Link href={index()}>
                <Button type="button" variant="outline">Cancel</Button>
            </Link>
            <Button type="submit" disabled={processing}>
                {processing ? 'Creating Role...' : 'Create Role'}
            </Button>
        </div>
    </form>
</div>
