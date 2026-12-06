<div class="tr-backdrop" aria-hidden="true">
    <div class="tr-spotlight"></div>
    <div class="tr-grid"></div>
</div>

<style>
    .tr-backdrop {
        position: fixed;
        inset: 0;
        z-index: 0;
        pointer-events: none;
        overflow: hidden;
        background: var(--background);
    }

    .tr-spotlight {
        position: absolute;
        inset-inline: 0;
        top: 0;
        height: 460px;
        background: radial-gradient(
            ellipse 65% 75% at 50% -10%,
            rgba(2, 132, 199, 0.09) 0%,
            rgba(2, 132, 199, 0.03) 40%,
            transparent 74%
        );
    }

    :global(.dark) .tr-spotlight {
        background: radial-gradient(
            ellipse 65% 75% at 50% -10%,
            rgba(0, 102, 245, 0.16) 0%,
            rgba(56, 189, 248, 0.06) 40%,
            transparent 74%
        );
    }

    .tr-grid {
        position: absolute;
        inset: 0;
        background-image:
            linear-gradient(to right, rgba(15, 23, 42, 0.035) 1px, transparent 1px),
            linear-gradient(to bottom, rgba(15, 23, 42, 0.035) 1px, transparent 1px);
        background-size: 56px 56px;
        mask-image: radial-gradient(ellipse 80% 60% at 50% 0%, #000 15%, transparent 78%);
        -webkit-mask-image: radial-gradient(ellipse 80% 60% at 50% 0%, #000 15%, transparent 78%);
    }

    :global(.dark) .tr-grid {
        background-image:
            linear-gradient(to right, rgba(255, 255, 255, 0.025) 1px, transparent 1px),
            linear-gradient(to bottom, rgba(255, 255, 255, 0.025) 1px, transparent 1px);
    }
</style>
