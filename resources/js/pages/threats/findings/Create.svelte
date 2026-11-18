<script module lang="ts">
    import { create, index } from '@/routes/threats/findings';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Threat Management',
                href: index(),
            },
            {
                title: 'Threat Findings',
                href: index(),
            },
            {
                title: 'Create Finding',
                href: create(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import FindingsController from '@/actions/App/Http/Controllers/Threats/FindingsController';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { Textarea } from '@/components/ui/textarea';

    interface ThreatCategory {
        id: number;
        name: string;
        description: string | null;
    }

    interface SecurityEvent {
        id: number;
        event_type: string;
        occurred_at: string | null;
        event_source: {
            name: string;
        } | null;
    }

    let {
        categories,
        events,
    }: {
        categories: ThreatCategory[];
        events: SecurityEvent[];
    } = $props();

    let severity = $state('medium');
    let status = $state('new');
    let threatCategoryId = $state<string>('');
    let securityEventId = $state<string>('');

    function formatEventLabel(event: SecurityEvent): string {
        const source = event.event_source?.name || 'Unknown Source';
        const date = event.occurred_at
            ? new Date(event.occurred_at).toLocaleString(undefined, {
                  month: 'short',
                  day: 'numeric',
                  hour: '2-digit',
                  minute: '2-digit',
              })
            : '';
        return `${event.event_type} - ${source}${date ? ` (${date})` : ''}`;
    }
</script>

<AppHead title="Create Threat Finding" />

<div class="create-shell">
    <div class="create-header">
        <div>
            <h1 class="create-title">Create Threat Finding</h1>
            <p class="create-subtitle">Document a new security threat detected in your environment</p>
        </div>
    </div>

    <div class="form-card">
        <Form {...FindingsController.store.form()} class="finding-form">
            {#snippet children({ errors, processing })}
                <div class="form-section">
                    <h2 class="section-title">Basic Information</h2>

                    <div class="form-grid">
                        <div class="form-group full-width">
                            <Label for="title">Finding Title *</Label>
                            <Input
                                id="title"
                                name="title"
                                type="text"
                                placeholder="e.g., Suspicious login attempts from unknown IP"
                                required
                                class="form-input"
                            />
                            <InputError message={errors.title} />
                        </div>

                        <div class="form-group full-width">
                            <Label for="description">Description *</Label>
                            <Textarea
                                id="description"
                                name="description"
                                placeholder="Provide detailed information about the threat finding..."
                                rows={5}
                                required
                                class="form-textarea"
                            />
                            <InputError message={errors.description} />
                            <p class="field-hint">
                                Include relevant context, indicators, and potential impact
                            </p>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <h2 class="section-title">Classification</h2>

                    <div class="form-grid">
                        <div class="form-group">
                            <Label for="threat_category_id">Threat Category *</Label>
                            <Select name="threat_category_id" bind:value={threatCategoryId} required>
                                <SelectTrigger class="form-select">
                                    <span>
                                        {categories.find((c) => String(c.id) === threatCategoryId)?.name ||
                                            'Select category...'}
                                    </span>
                                </SelectTrigger>
                                <SelectContent>
                                    {#each categories as category}
                                        <SelectItem value={String(category.id)}>
                                            <div class="select-option">
                                                <span class="option-name">{category.name}</span>
                                                {#if category.description}
                                                    <span class="option-desc">{category.description}</span>
                                                {/if}
                                            </div>
                                        </SelectItem>
                                    {/each}
                                </SelectContent>
                            </Select>
                            <InputError message={errors.threat_category_id} />
                        </div>

                        <div class="form-group">
                            <Label for="severity">Severity *</Label>
                            <Select name="severity" bind:value={severity} required>
                                <SelectTrigger class="form-select">
                                    <span class="capitalize">{severity}</span>
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="critical">
                                        <div class="severity-option">
                                            <span class="severity-dot critical"></span>
                                            Critical
                                        </div>
                                    </SelectItem>
                                    <SelectItem value="high">
                                        <div class="severity-option">
                                            <span class="severity-dot high"></span>
                                            High
                                        </div>
                                    </SelectItem>
                                    <SelectItem value="medium">
                                        <div class="severity-option">
                                            <span class="severity-dot medium"></span>
                                            Medium
                                        </div>
                                    </SelectItem>
                                    <SelectItem value="low">
                                        <div class="severity-option">
                                            <span class="severity-dot low"></span>
                                            Low
                                        </div>
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError message={errors.severity} />
                        </div>

                        <div class="form-group">
                            <Label for="status">Status *</Label>
                            <Select name="status" bind:value={status} required>
                                <SelectTrigger class="form-select">
                                    <span class="capitalize">{status.replace('_', ' ')}</span>
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="new">New</SelectItem>
                                    <SelectItem value="investigating">Investigating</SelectItem>
                                    <SelectItem value="confirmed">Confirmed</SelectItem>
                                    <SelectItem value="false_positive">False Positive</SelectItem>
                                    <SelectItem value="resolved">Resolved</SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError message={errors.status} />
                        </div>

                        <div class="form-group">
                            <Label for="detected_at">Detected At</Label>
                            <Input
                                id="detected_at"
                                name="detected_at"
                                type="datetime-local"
                                class="form-input"
                            />
                            <InputError message={errors.detected_at} />
                            <p class="field-hint">Leave empty to use current time</p>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <h2 class="section-title">Related Event (Optional)</h2>

                    <div class="form-grid">
                        <div class="form-group full-width">
                            <Label for="security_event_id">Security Event</Label>
                            <Select name="security_event_id" bind:value={securityEventId}>
                                <SelectTrigger class="form-select">
                                    <span>
                                        {securityEventId
                                            ? formatEventLabel(
                                                  events.find((e) => String(e.id) === securityEventId)!,
                                              )
                                            : 'No related event (manual finding)'}
                                    </span>
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="">No related event</SelectItem>
                                    {#each events as event}
                                        <SelectItem value={String(event.id)}>
                                            {formatEventLabel(event)}
                                        </SelectItem>
                                    {/each}
                                </SelectContent>
                            </Select>
                            <InputError message={errors.security_event_id} />
                            <p class="field-hint">
                                Link to a security event if this finding originated from one
                            </p>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <Button
                        type="button"
                        variant="outline"
                        onclick={() => window.history.back()}
                        disabled={processing}
                    >
                        Cancel
                    </Button>
                    <Button type="submit" disabled={processing} class="btn-submit">
                        {processing ? 'Creating...' : 'Create Finding'}
                    </Button>
                </div>
            {/snippet}
        </Form>
    </div>
</div>

<style>
    .create-shell {
        max-width: 900px;
        margin: 0 auto;
        padding: 24px;
    }

    .create-header {
        margin-bottom: 32px;
    }

    .create-title {
        font-size: 28px;
        font-weight: 800;
        color: #f3f6ff;
        line-height: 1.2;
        margin-bottom: 4px;
    }

    .create-subtitle {
        font-size: 14px;
        color: #9aa6c4;
    }

    .form-card {
        background: rgba(12, 18, 38, 0.55);
        border: 1px solid rgba(150, 175, 230, 0.12);
        border-radius: 18px;
        padding: 32px;
        backdrop-filter: blur(14px);
    }

    .finding-form {
        display: flex;
        flex-direction: column;
        gap: 32px;
    }

    .form-section {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .section-title {
        font-size: 18px;
        font-weight: 700;
        color: #f3f6ff;
        padding-bottom: 12px;
        border-bottom: 1px solid rgba(150, 175, 230, 0.1);
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
    }

    .form-group {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .form-group.full-width {
        grid-column: 1 / -1;
    }

    :global(.form-input),
    :global(.form-textarea),
    :global(.form-select) {
        background: rgba(6, 10, 24, 0.6);
        border: 1px solid rgba(150, 175, 230, 0.15);
        color: #f3f6ff;
        transition: all 0.2s;
    }

    :global(.form-input:focus),
    :global(.form-textarea:focus),
    :global(.form-select:focus) {
        border-color: rgba(93, 240, 168, 0.4);
        box-shadow: 0 0 0 3px rgba(93, 240, 168, 0.1);
    }

    .field-hint {
        font-size: 12px;
        color: #6b7796;
        margin-top: -4px;
    }

    .select-option {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .option-name {
        font-weight: 600;
        color: #f3f6ff;
    }

    .option-desc {
        font-size: 12px;
        color: #9aa6c4;
    }

    .severity-option {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .severity-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
    }

    .severity-dot.critical {
        background: #ef4444;
        box-shadow: 0 0 8px rgba(239, 68, 68, 0.6);
    }

    .severity-dot.high {
        background: #f97316;
        box-shadow: 0 0 8px rgba(249, 115, 22, 0.6);
    }

    .severity-dot.medium {
        background: #f59e0b;
        box-shadow: 0 0 8px rgba(245, 158, 11, 0.6);
    }

    .severity-dot.low {
        background: #38bdf8;
        box-shadow: 0 0 8px rgba(56, 189, 248, 0.6);
    }

    .form-actions {
        display: flex;
        gap: 12px;
        justify-content: flex-end;
        padding-top: 20px;
        border-top: 1px solid rgba(150, 175, 230, 0.1);
    }

    :global(.btn-submit) {
        background: linear-gradient(180deg, #5df0a8, #2fd38a);
        color: #032018;
        font-weight: 600;
        box-shadow: 0 10px 30px -8px rgba(93, 240, 168, 0.55);
    }

    :global(.btn-submit:hover) {
        transform: translateY(-2px);
        box-shadow: 0 16px 38px -8px rgba(93, 240, 168, 0.7);
    }

    :global(.btn-submit:disabled) {
        opacity: 0.6;
        cursor: not-allowed;
        transform: none;
    }

    @media (max-width: 768px) {
        .form-card {
            padding: 24px;
        }

        .form-grid {
            grid-template-columns: 1fr;
        }

        .form-actions {
            flex-direction: column-reverse;
        }

        .form-actions :global(button) {
            width: 100%;
        }
    }
</style>
