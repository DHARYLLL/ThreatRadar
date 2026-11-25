<script module lang="ts">
    export const layout = {
        title: 'Forgot password',
        description: 'Enter your email to receive a password reset link',
    };
</script>

<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import TextLink from '@/components/TextLink.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Spinner } from '@/components/ui/spinner';
    import { login } from '@/routes';
    import { email } from '@/routes/password';

    let {
        status = '',
    }: {
        status?: string;
    } = $props();
</script>

<AppHead title="Forgot password" />

{#if status}
    <div
        role="status"
        class="mb-5 rounded-lg border border-[#34D399]/30 bg-[#34D399]/10 px-3.5 py-2.5 text-center text-xs font-medium text-[#6EE7B7]"
    >
        {status}
    </div>
{/if}

<Form {...email.form()} class="flex flex-col gap-5">
    {#snippet children({ errors, processing })}
        <div class="grid gap-4">
            <div class="grid gap-1.5">
                <Label for="email" class="text-xs font-medium text-[#CBD5E1]">
                    Email address
                </Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    required
                    autocomplete="email"
                    placeholder="email@example.com"
                    class="h-10"
                />
                <InputError message={errors.email} />
            </div>

            <Button
                type="submit"
                class="mt-1 h-10 w-full"
                disabled={processing}
                data-test="email-password-reset-link-button"
            >
                {#if processing}<Spinner />{/if}
                <span>{processing ? 'Sending link...' : 'Email password reset link'}</span>
            </Button>
        </div>

        <div class="border-t border-white/[0.08] pt-4 text-center text-sm text-[#98A2B3]">
            Or, return to
            <TextLink href={login()} class="ml-1">Log in</TextLink>
        </div>
    {/snippet}
</Form>
