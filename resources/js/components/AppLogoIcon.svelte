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
    viewBox="0 0 64 64"
    fill="none"
    class={className}
    aria-hidden="true"
    {...rest}
>
    <defs>
        <linearGradient id="tr-shield-stroke" x1="12" y1="6" x2="52" y2="58" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#0A3A9C" />
            <stop offset="50%" stop-color="#0070F3" />
            <stop offset="100%" stop-color="#07318A" />
        </linearGradient>
        <radialGradient id="tr-radar-fill" cx="32" cy="33" r="19" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#0C4AA8" />
            <stop offset="100%" stop-color="#041F54" />
        </radialGradient>
        <linearGradient id="tr-sweep-fill" x1="32" y1="33" x2="48" y2="19" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#00C4FF" stop-opacity="0.95" />
            <stop offset="100%" stop-color="#6BF7FF" stop-opacity="0.95" />
        </linearGradient>
    </defs>

    <!-- Outer ThreatRadar Shield -->
    <path
        d="M32 4.5L10.5 12.6V29C10.5 43.3 19.9 55.4 32 59.5C44.1 55.4 53.5 43.3 53.5 29V12.6L32 4.5Z"
        fill="#061433"
        stroke="url(#tr-shield-stroke)"
        stroke-width="4.2"
        stroke-linejoin="round"
    />

    <!-- Inner Radar Dish -->
    <circle cx="32" cy="33" r="17.5" fill="url(#tr-radar-fill)" />

    <!-- Cyan Radar Sweep Sector -->
    <path
        d="M32 33L43.5 19.8A17.5 17.5 0 0 1 47.8 25.4L32 33Z"
        fill="url(#tr-sweep-fill)"
    />

    <!-- Concentric Radar Range Rings -->
    <circle cx="32" cy="33" r="13.8" stroke="#00B8FF" stroke-width="1.4" opacity="0.9" />
    <circle cx="32" cy="33" r="9.4" stroke="#00B8FF" stroke-width="1.4" opacity="0.9" />
    <circle cx="32" cy="33" r="5" stroke="#00CCFF" stroke-width="1.4" opacity="0.95" />

    <!-- Radar Crosshairs -->
    <line x1="32" y1="15.5" x2="32" y2="50.5" stroke="#00B8FF" stroke-width="1.4" opacity="0.9" />
    <line x1="14.5" y1="33" x2="49.5" y2="33" stroke="#00B8FF" stroke-width="1.4" opacity="0.9" />

    <!-- Center Node -->
    <circle cx="32" cy="33" r="2.6" fill="#00D4FF" />

    <!-- Detected Target Blips -->
    <circle cx="24" cy="24.5" r="1.9" fill="#FFFFFF" />
    <circle cx="42.2" cy="23.5" r="2.1" fill="#FFFFFF" />
    <circle cx="24.5" cy="42" r="1.9" fill="#FFFFFF" />
    <circle cx="40.5" cy="42" r="1.9" fill="#FFFFFF" />
</svg>
