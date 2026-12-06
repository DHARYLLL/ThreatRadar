<script lang="ts">
    let {
        message = '',
        class: className = '',
    }: {
        message?: string;
        class?: string;
    } = $props();
</script>

{#if message}
    <div class={className}>
        <p class="text-xs font-medium text-destructive">{message}</p>
    </div>
{/if}
