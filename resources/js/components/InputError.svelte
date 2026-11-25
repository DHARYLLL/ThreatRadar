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
        <p class="text-xs font-medium text-[#E11D48] dark:text-[#FDA4AF]">{message}</p>
    </div>
{/if}
