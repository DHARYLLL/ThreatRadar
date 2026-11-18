<div class="ambient-backdrop" aria-hidden="true">
    <div class="glow-horizon"></div>
    <div class="glow-corner-top-right"></div>
    <div class="glow-corner-bottom-left"></div>
    <div class="glow-vignette"></div>
</div>

<style>
    .ambient-backdrop {
        position: fixed;
        inset: 0;
        width: 100vw;
        height: 100vh;
        z-index: 0;
        pointer-events: none;
        overflow: hidden;
        background: radial-gradient(ellipse 90% 80% at 50% 45%, #040a1e 0%, #04060f 75%);
    }

    /* Soft atmospheric mint/blue horizon glow behind hero & showcase */
    .glow-horizon {
        position: absolute;
        left: 50%;
        top: -18%;
        width: 120vw;
        height: 75vh;
        transform: translateX(-50%);
        background: radial-gradient(
            ellipse 55% 60% at 50% 40%,
            rgba(58, 108, 255, 0.18) 0%,
            rgba(93, 240, 168, 0.08) 38%,
            transparent 72%
        );
        filter: blur(40px);
        will-change: transform;
    }

    /* Corner-flame inspired cyan/blue upper-right glow */
    .glow-corner-top-right {
        position: absolute;
        top: -15%;
        right: -12%;
        width: 65vw;
        height: 65vh;
        background: radial-gradient(
            circle at 75% 25%,
            rgba(193, 250, 255, 0.11) 0%,
            rgba(58, 108, 255, 0.16) 32%,
            transparent 70%
        );
        filter: blur(55px);
    }

    /* Subtle lower-left deep blue/mint counter-glow */
    .glow-corner-bottom-left {
        position: absolute;
        bottom: -20%;
        left: -15%;
        width: 70vw;
        height: 65vh;
        background: radial-gradient(
            circle at 25% 75%,
            rgba(58, 108, 255, 0.15) 0%,
            rgba(47, 211, 138, 0.07) 36%,
            transparent 72%
        );
        filter: blur(60px);
    }

    /* Subtle outer edge vignette */
    .glow-vignette {
        position: absolute;
        inset: 0;
        background: radial-gradient(
            circle at 50% 50%,
            transparent 52%,
            rgba(4, 6, 15, 0.65) 100%
        );
    }
</style>
