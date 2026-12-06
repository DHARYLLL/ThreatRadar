<script module lang="ts">
    export const layout = {
        title: 'Create an account',
        description: 'Enter your details below to create your account',
    };
</script>

<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import PasswordInput from '@/components/PasswordInput.svelte';
    import TextLink from '@/components/TextLink.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Spinner } from '@/components/ui/spinner';
    import { login } from '@/routes';
    import { store } from '@/routes/register';

    let { passwordRules }: { passwordRules: string } = $props();
</script>

<AppHead title="Register" />

<Form
    {...store.form()}
    resetOnSuccess={['password', 'password_confirmation']}
    class="flex flex-col gap-5"
>
    {#snippet children({ errors, processing })}
        <div class="grid gap-4">
            <div class="grid gap-1.5">
                <Label for="name" class="text-xs font-medium text-foreground">
                    Full name
                </Label>
                <Input
                    id="name"
                    type="text"
                    required
                    autocomplete="name"
                    name="name"
                    placeholder="Full name"
                    class="h-10"
                />
                <InputError message={errors.name} />
            </div>

            <div class="grid gap-1.5">
                <Label for="email" class="text-xs font-medium text-foreground">
                    Email address
                </Label>
                <Input
                    id="email"
                    type="email"
                    required
                    autocomplete="email"
                    name="email"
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
                    required
                    autocomplete="new-password"
                    name="password"
                    placeholder="Create a password"
                    passwordrules={passwordRules}
                    class="h-10"
                />
                <InputError message={errors.password} />
            </div>

            <div class="grid gap-1.5">
                <Label for="password_confirmation" class="text-xs font-medium text-foreground">
                    Confirm password
                </Label>
                <PasswordInput
                    id="password_confirmation"
                    required
                    autocomplete="new-password"
                    name="password_confirmation"
                    placeholder="Confirm your password"
                    passwordrules={passwordRules}
                    class="h-10"
                />
                <InputError message={errors.password_confirmation} />
            </div>

            <Button
                type="submit"
                class="mt-1 h-10 w-full"
                disabled={processing}
                data-test="register-user-button"
            >
                {#if processing}<Spinner />{/if}
                <span>{processing ? 'Creating account...' : 'Create account'}</span>
            </Button>

            <p class="text-center text-[11px] leading-relaxed text-muted-foreground">
                New accounts start with read-only Manager access until an Administrator assigns an operational role.
            </p>
        </div>

        <div class="border-t border-border pt-4 text-center text-sm text-muted-foreground">
            Already have an account?
            <TextLink href={login()} class="ml-1">Log in</TextLink>
        </div>
    {/snippet}
</Form>
