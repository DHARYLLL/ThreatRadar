<script lang="ts">
    let {
        class: className = '',
        ...rest
    }: {
        class?: string;
        [key: string]: unknown;
    } = $props();
</script>

<svg
    xmlns="http://www.w3.org/2000/svg"
    viewBox="0 0 32 32"
    fill="none"
    class={className}
    {...rest}
>
    <defs>
        <linearGradient id="shieldGrad" x1="16" y1="2" x2="16" y2="30" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#141E3C" stop-opacity="0.9" />
            <stop offset="100%" stop-color="#060A18" stop-opacity="0.95" />
        </linearGradient>
        <radialGradient id="radarGlow" cx="16" cy="16" r="10" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#5DF0A8" stop-opacity="0.25" />
            <stop offset="100%" stop-color="#5DF0A8" stop-opacity="0" />
        </radialGradient>
    </defs>

    <!-- Outer Shield Frame -->
    <path
        d="M16 2.5L5 6.8V15.2C5 22.4 9.7 28.8 16 29.5C22.3 28.8 27 22.4 27 15.2V6.8L16 2.5Z"
        fill="url(#shieldGrad)"
        stroke="rgba(150, 175, 230, 0.35)"
        stroke-width="1.25"
        stroke-linejoin="round"
    />

    <!-- Ambient Radar Field -->
    <circle cx="16" cy="16" r="8.5" fill="url(#radarGlow)" />

    <!-- Radar Range Ring 1 (Outer Range Ring) -->
    <circle
        cx="16"
        cy="16"
        r="7.5"
        stroke="#5DF0A8"
        stroke-width="1"
        stroke-dasharray="2.5 2.5"
        opacity="0.75"
    />

    <!-- Radar Range Ring 2 (Inner Range Ring) -->
    <circle
        cx="16"
        cy="16"
        r="4.25"
        stroke="#5DF0A8"
        stroke-width="1"
        opacity="0.9"
    />

    <!-- Crosshair Ticks -->
    <line x1="16" y1="5.5" x2="16" y2="7.5" stroke="#5DF0A8" stroke-width="1" stroke-linecap="round" />
    <line x1="16" y1="24.5" x2="16" y2="26.5" stroke="#5DF0A8" stroke-width="1" stroke-linecap="round" />
    <line x1="5.5" y1="16" x2="7.5" y2="16" stroke="#5DF0A8" stroke-width="1" stroke-linecap="round" />
    <line x1="24.5" y1="16" x2="26.5" y2="16" stroke="#5DF0A8" stroke-width="1" stroke-linecap="round" />

    <!-- Radar Center Node -->
    <circle
        cx="16"
        cy="16"
        r="1.75"
        fill="#5DF0A8"
    />
</svg>
