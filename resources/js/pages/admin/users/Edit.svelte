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
                <h2 class="text-base font-semibold text-[#F4F6FB]">Operator Identity &amp; Access</h2>
                <p class="text-xs text-[#98A2B3] mt-0.5">Leave password blank to retain current credentials.</p>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="space-y-1.5">
                    <Label for="name" class="text-xs font-medium text-[#CBD5E1]">Full Name *</Label>
                    <Input id="name" type="text" bind:value={name} required />
                    <FormFieldError message={errors.name} />
                </div>

                <div class="space-y-1.5">
                    <Label for="email" class="text-xs font-medium text-[#CBD5E1]">Email Address *</Label>
                    <Input id="email" type="email" bind:value={email} required />
                    <FormFieldError message={errors.email} />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="space-y-1.5">
                    <Label for="password" class="text-xs font-medium text-[#CBD5E1]">New Password (Optional)</Label>
                    <Input id="password" type="password" bind:value={password} autocomplete="new-password" placeholder="Leave blank to keep" />
                    <FormFieldError message={errors.password} />
                </div>

                <div class="space-y-1.5">
                    <Label for="password_confirmation" class="text-xs font-medium text-[#CBD5E1]">Confirm New Password</Label>
                    <Input
                        id="password_confirmation"
                        type="password"
                        bind:value={passwordConfirmation}
                        autocomplete="new-password"
                    />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 border-t border-white/[0.08] pt-4">
                <label class="flex items-start gap-3 rounded-lg border border-white/10 bg-[#090D16] p-3.5 cursor-pointer hover:border-white/20 transition-colors">
                    <input
                        type="checkbox"
                        bind:checked={isActive}
                        class="mt-0.5 size-4 rounded border-white/25 bg-[#07090F] accent-[#38BDF8]"
                    />
                    <span class="space-y-0.5">
                        <span class="block text-sm font-medium text-[#F4F6FB]">Account Active</span>
                        <span class="block text-xs text-[#98A2B3]">Deactivated users are blocked from signing in.</span>
                    </span>
                </label>

                <label class="flex items-start gap-3 rounded-lg border border-white/10 bg-[#090D16] p-3.5 cursor-pointer hover:border-white/20 transition-colors">
                    <input
                        type="checkbox"
                        bind:checked={markVerified}
                        class="mt-0.5 size-4 rounded border-white/25 bg-[#07090F] accent-[#38BDF8]"
                    />
                    <span class="space-y-0.5">
                        <span class="block text-sm font-medium text-[#F4F6FB]">Email Verified</span>
                        <span class="block text-xs text-[#98A2B3]">Controls verified route middleware eligibility.</span>
                    </span>
                </label>
            </div>
            <FormFieldError message={errors.is_active} />

            <div class="flex items-center justify-end gap-2.5 border-t border-white/[0.08] pt-4">
                <Link href={show(user.id)}>
                    <Button type="button" variant="outline">Cancel</Button>
                </Link>
                <Button type="submit" disabled={processing}>
                    {processing ? 'Saving Changes...' : 'Save Changes'}
                </Button>
            </div>
        </div>

        <div class="tr-panel p-5 sm:p-6 space-y-4 lg:col-span-5">
            <div>
                <h2 class="text-base font-semibold text-[#F4F6FB]">RBAC Role Assignment</h2>
                <p class="text-xs text-[#98A2B3] mt-0.5">Effective permissions combine all selected roles ({selectedRoleIds.length} active).</p>
            </div>

            <FormFieldError message={errors.role_ids} />

            <div class="space-y-2.5">
                {#each roles as role (role.id)}
                    {@const checked = selectedRoleIds.includes(role.id)}
                    <button
                        type="button"
                        onclick={() => toggleRole(role.id)}
                        class="w-full text-left rounded-lg border p-3.5 transition-colors cursor-pointer {checked
                            ? 'border-[#38BDF8]/45 bg-[#38BDF8]/[0.08]'
                            : 'border-white/10 bg-[#090D16] hover:border-white/20'}"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0">
                                <input
                                    type="checkbox"
                                    checked={checked}
                                    tabindex={-1}
                                    readonly
                                    class="pointer-events-none mt-0.5 size-4 rounded border-white/25 accent-[#38BDF8]"
                                />
                                <div class="space-y-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-semibold text-[#F4F6FB]">
                                            {formatRoleName(role.name)}
                                        </span>
                                        <ThreatBadge variant={role.is_system_role ? 'system' : 'default'} size="sm">
                                            {role.is_system_role ? 'System' : 'Custom'}
                                        </ThreatBadge>
                                    </div>
                                    {#if role.description}
                                        <p class="text-xs text-[#98A2B3] leading-relaxed">{role.description}</p>
                                    {/if}
                                </div>
                            </div>
                            <span class="shrink-0 font-mono text-[11px] text-[#7DD3FC] tr-tabular">
                                {role.permissions_count} perms
                            </span>
                        </div>
                    </button>
                {/each}
            </div>
        </div>
    </form>
</div>
