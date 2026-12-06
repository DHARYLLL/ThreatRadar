<script module lang="ts">
    import { index } from '@/routes/admin/users';

    export const layout = {
        breadcrumbs: [
            { title: 'Administration', href: index() },
            { title: 'Users', href: index() },
            { title: 'Edit User', href: index() },
        ],
    };
</script>

<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import FormFieldError from '@/components/threatradar/FormFieldError.svelte';
    import PageHeader from '@/components/threatradar/PageHeader.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { show, update } from '@/routes/admin/users';

    interface RoleOption {
        id: number;
        name: string;
        description: string | null;
        is_system_role: boolean;
        permissions_count: number;
    }

    interface EditableUser {
        id: number;
        name: string;
        email: string;
        is_active: boolean;
        email_verified: boolean;
        role_ids: number[];
    }

    let {
        user,
        roles = [],
        errors = {},
    }: {
        user: EditableUser;
        roles: RoleOption[];
        errors?: Record<string, string>;
    } = $props();

    let name = $state(user.name);
    let email = $state(user.email);
    let password = $state('');
    let passwordConfirmation = $state('');
    let isActive = $state(user.is_active);
    let markVerified = $state(user.email_verified);
    let selectedRoleIds = $state<number[]>([...user.role_ids]);
    let processing = $state(false);

    function toggleRole(id: number) {
        if (selectedRoleIds.includes(id)) {
            selectedRoleIds = selectedRoleIds.filter((r) => r !== id);
        } else {
            selectedRoleIds = [...selectedRoleIds, id];
        }
    }

    function formatRoleName(raw: string): string {
        return raw.replace(/_/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase());
    }

    function handleSubmit(e: SubmitEvent) {
        e.preventDefault();
        if (processing) return;
        processing = true;

        router.put(
            update.url(user.id),
            {
                name,
                email,
                password: password || undefined,
                password_confirmation: password ? passwordConfirmation : undefined,
                is_active: isActive,
                mark_verified: markVerified,
                role_ids: selectedRoleIds,
            },
            {
                onFinish: () => {
                    processing = false;
                },
            },
        );
    }
</script>

<AppHead title={`Edit · ${user.name}`} />

<div class="tr-page">
    <PageHeader
        title={`Edit Operator: ${user.name}`}
        description="Update operator account details, activation status, password reset, and assigned roles."
    >
        {#snippet actions()}
            <Link href={show(user.id)}>
                <Button variant="outline">Cancel</Button>
            </Link>
        {/snippet}
    </PageHeader>

    <form onsubmit={handleSubmit} class="grid grid-cols-1 gap-5 lg:grid-cols-12 items-start">
        <div class="tr-panel p-5 sm:p-6 space-y-5 lg:col-span-7">
            <div>
                <h2 class="text-base font-semibold text-foreground">Operator Identity &amp; Access</h2>
                <p class="text-xs text-muted-foreground mt-0.5">Leave password blank to retain current credentials.</p>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="space-y-1.5">
                    <Label for="name" class="text-xs font-medium text-foreground">Full Name *</Label>
                    <Input id="name" type="text" bind:value={name} required />
                    <FormFieldError message={errors.name} />
                </div>

                <div class="space-y-1.5">
                    <Label for="email" class="text-xs font-medium text-foreground">Email Address *</Label>
                    <Input id="email" type="email" bind:value={email} required />
                    <FormFieldError message={errors.email} />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="space-y-1.5">
                    <Label for="password" class="text-xs font-medium text-foreground">New Password (Optional)</Label>
                    <Input id="password" type="password" bind:value={password} autocomplete="new-password" placeholder="Leave blank to keep" />
                    <FormFieldError message={errors.password} />
                </div>

                <div class="space-y-1.5">
                    <Label for="password_confirmation" class="text-xs font-medium text-foreground">Confirm New Password</Label>
                    <Input
                        id="password_confirmation"
                        type="password"
                        bind:value={passwordConfirmation}
                        autocomplete="new-password"
                    />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 divide-y sm:divide-y-0 sm:divide-x divide-border rounded-lg border border-border bg-[var(--tr-surface-subtle)] overflow-clip">
                <label class="flex items-start gap-3 p-3.5 cursor-pointer hover:bg-[var(--tr-row-hover)] transition-colors">
                    <input
                        type="checkbox"
                        bind:checked={isActive}
                        class="mt-0.5 size-4 rounded border-input bg-[var(--tr-input-bg)] accent-primary"
                    />
                    <span class="space-y-0.5">
                        <span class="block text-sm font-medium text-foreground">Account Active</span>
                        <span class="block text-xs text-muted-foreground">Deactivated users are blocked from signing in.</span>
                    </span>
                </label>

                <label class="flex items-start gap-3 p-3.5 cursor-pointer hover:bg-[var(--tr-row-hover)] transition-colors">
                    <input
                        type="checkbox"
                        bind:checked={markVerified}
                        class="mt-0.5 size-4 rounded border-input bg-[var(--tr-input-bg)] accent-primary"
                    />
                    <span class="space-y-0.5">
                        <span class="block text-sm font-medium text-foreground">Email Verified</span>
                        <span class="block text-xs text-muted-foreground">Controls verified route middleware eligibility.</span>
                    </span>
                </label>
            </div>
            <FormFieldError message={errors.is_active} />

            <div class="flex items-center justify-end gap-2.5 border-t border-border pt-4">
                <Link href={show(user.id)}>
                    <Button type="button" variant="outline">Cancel</Button>
                </Link>
                <Button type="submit" disabled={processing}>
                    {processing ? 'Saving Changes...' : 'Save Changes'}
                </Button>
            </div>
        </div>

        <div class="tr-panel overflow-clip lg:col-span-5">
            <div class="border-b border-border px-5 py-4">
                <h2 class="text-base font-semibold text-foreground">RBAC Role Assignment</h2>
                <p class="text-xs text-muted-foreground mt-0.5">Effective permissions combine all selected roles ({selectedRoleIds.length} active).</p>
                <FormFieldError class="mt-2" message={errors.role_ids} />
            </div>

            <div class="divide-y divide-border">
                {#each roles as role (role.id)}
                    {@const checked = selectedRoleIds.includes(role.id)}
                    <button
                        type="button"
                        onclick={() => toggleRole(role.id)}
                        class="w-full text-left px-5 py-3.5 transition-colors cursor-pointer {checked
                            ? 'bg-primary/[0.08]'
                            : 'hover:bg-[var(--tr-row-hover)]'}"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0">
                                <input
                                    type="checkbox"
                                    checked={checked}
                                    tabindex={-1}
                                    readonly
                                    class="pointer-events-none mt-0.5 size-4 rounded border-input bg-[var(--tr-input-bg)] accent-primary"
                                />
                                <div class="space-y-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-semibold text-foreground">
                                            {formatRoleName(role.name)}
                                        </span>
                                        <ThreatBadge variant={role.is_system_role ? 'system' : 'default'} size="sm">
                                            {role.is_system_role ? 'System' : 'Custom'}
                                        </ThreatBadge>
                                    </div>
                                    {#if role.description}
                                        <p class="text-xs text-muted-foreground leading-relaxed">{role.description}</p>
                                    {/if}
                                </div>
                            </div>
                            <span class="shrink-0 font-mono text-[11px] text-primary tr-tabular">
                                {role.permissions_count} perms
                            </span>
                        </div>
                    </button>
                {/each}
            </div>
        </div>
    </form>
</div>
