<script module lang="ts">
    export const layout = {
        title: 'Forgot password',
        description: 'Enter your email to receive a password reset link',
    };
</script>

<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import { onDestroy } from 'svelte';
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

    let retrySecondsRemaining = $state(0);
    let countdownTimer: ReturnType<typeof setInterval> | null = null;

    function clearCountdown(): void {
        if (countdownTimer !== null) {
            clearInterval(countdownTimer);
            countdownTimer = null;
        }
    }

    function startCooldown(seconds = 60): void {
        clearCountdown();
        retrySecondsRemaining = seconds;
        countdownTimer = setInterval(() => {
            if (retrySecondsRemaining <= 1) {
                retrySecondsRemaining = 0;
                clearCountdown();
                return;
            }
            retrySecondsRemaining -= 1;
        }, 1000);
    }

    function handleFormError(errors: Record<string, string>): void {
        const message = errors.email ?? '';
        if (message.toLowerCase().includes('wait before retrying')) {
            startCooldown(60);
        }
    }

    function handleFormSuccess(): void {
        retrySecondsRemaining = 0;
        clearCountdown();
    }

    onDestroy(clearCountdown);
</script>

<AppHead title="Forgot password" />

{#if status}
    <div
        role="status"
        class="mb-5 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-3.5 py-2.5 text-center text-xs font-medium text-[var(--tr-signal-safe)]"
    >
        {status}
    </div>
{/if}

<Form
    {...email.form()}
    onError={handleFormError}
    onSuccess={handleFormSuccess}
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
                {#if retrySecondsRemaining > 0}
                    <p role="timer" aria-live="polite" class="text-xs text-[var(--tr-signal-medium)] tabular-nums">
                        Please wait {retrySecondsRemaining}s before requesting another reset link.
                    </p>
                {/if}
            </div>

            <Button
                type="submit"
                class="mt-1 h-10 w-full"
                disabled={processing || retrySecondsRemaining > 0}
                data-test="email-password-reset-link-button"
            >
                {#if processing}<Spinner />{/if}
                <span>
                    {#if processing}
                        Sending link...
                    {:else if retrySecondsRemaining > 0}
                        Retry available in {retrySecondsRemaining}s
                    {:else}
                        Email password reset link
                    {/if}
                </span>
            </Button>
        </div>

        <div class="border-t border-border pt-4 text-center text-sm text-muted-foreground">
            Or, return to
            <TextLink href={login()} class="ml-1">Log in</TextLink>
        </div>
    {/snippet}
</Form>
