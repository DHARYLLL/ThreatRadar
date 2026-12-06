<script module lang="ts">
    export const layout = {
        title: 'Log in to your account',
        description: 'Enter your email and password below to log in',
    };
</script>

<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import PasswordInput from '@/components/PasswordInput.svelte';
    import TextLink from '@/components/TextLink.svelte';
    import { Button } from '@/components/ui/button';
    import { Checkbox } from '@/components/ui/checkbox';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Spinner } from '@/components/ui/spinner';
    import { register } from '@/routes';
    import { store } from '@/routes/login';
    import { request } from '@/routes/password';
    import PasskeyVerify from '@/components/PasskeyVerify.svelte';

    let {
        status = '',
        canResetPassword,
    }: {
        status?: string;
        canResetPassword: boolean;
    } = $props();
</script>

<AppHead title="Log in" />

{#if status}
    <div
        role="status"
        class="mb-5 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-3.5 py-2.5 text-center text-xs font-medium text-[var(--tr-signal-safe)]"
    >
        {status}
    </div>
{/if}

<PasskeyVerify />

<Form
    {...store.form()}
    resetOnSuccess={['password']}
    class="flex flex-col gap-5"
>
    {#snippet children({ errors, processing })}
        <div class="grid gap-4">
            <div class="grid gap-1.5">
                <Label for="email" class="text-xs font-medium text-foreground">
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

            <div class="grid gap-1.5">
                <Label for="password" class="text-xs font-medium text-foreground">
                    Password
                </Label>
                <PasswordInput
                    id="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    placeholder="Enter your password"
                    class="h-10"
                />
                <InputError message={errors.password} />
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                <Label
                    for="remember"
                    class="flex cursor-pointer items-center gap-2.5 text-xs font-normal text-muted-foreground"
                >
                    <Checkbox id="remember" name="remember" />
                    <span>Remember me on this device</span>
                </Label>
                {#if canResetPassword}
                    <TextLink href={request()} class="text-xs">
                        Forgot password?
                    </TextLink>
                {/if}
            </div>

            <Button
                type="submit"
                class="mt-1 h-10 w-full"
                disabled={processing}
                data-test="login-button"
            >
                {#if processing}<Spinner />{/if}
                <span>{processing ? 'Signing in...' : 'Log in'}</span>
            </Button>
        </div>

        <div class="border-t border-border pt-4 text-center text-sm text-muted-foreground">
            Don't have an account?
            <TextLink href={register()} class="ml-1">Create an account</TextLink>
        </div>
    {/snippet}
</Form>
