<script setup lang="ts">
withDefaults(
    defineProps<{
        /** `full` is the mark and the "zanivapost" wordmark, `mark` the mark alone. */
        variant?: 'full' | 'mark';
    }>(),
    { variant: 'full' },
);
</script>

<!--
    ZanivaPost logo. The files in public/images/zanivapost/ come from the
    ZanivaPost brand kit, cropped to the artwork so the logo scales with the
    font size like the original did. The wordmark has a light and a dark file.
-->
<template>
    <span
        class="inline-flex shrink-0 items-center leading-none"
        role="img"
        aria-label="ZanivaPost"
        data-testid="app-logo"
    >
        <img
            src="/images/zanivapost/mark.svg"
            alt=""
            class="size-[1.15em] shrink-0"
            aria-hidden="true"
        />
        <span
            v-if="variant === 'full'"
            class="inline-flex shrink-0"
            aria-hidden="true"
        >
            <img
                src="/images/zanivapost/wordmark.svg"
                alt=""
                class="h-[1.15em] w-auto dark:hidden"
            />
            <img
                src="/images/zanivapost/wordmark-on-dark.svg"
                alt=""
                class="hidden h-[1.15em] w-auto dark:block"
            />
        </span>
    </span>
</template>
