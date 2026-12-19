<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import { integrationFor, integrationName } from '@/lib/app/integrations';
import type { IntegrationId } from '@/types/app/integration';

const props = defineProps<{ id: IntegrationId }>();

const page = usePage();
const integration = computed(() => integrationFor(props.id));
const supportEmail = computed(() => page.props.zaniva?.support_email ?? null);
</script>

<template>
    <div
        class="flex items-center gap-3 rounded-xl border border-border bg-card p-4"
        :data-testid="`integration-coming-soon-${id}`"
    >
        <span
            class="inline-flex size-12 shrink-0 items-center justify-center rounded-lg border border-border bg-background"
            aria-hidden="true"
        >
            <component
                :is="integration.logo"
                :class="['size-6 text-foreground', integration.logoClass]"
            />
        </span>
        <span class="flex min-w-0 flex-1 flex-col gap-1">
            <span
                class="truncate text-sm leading-tight font-emphasis text-foreground"
            >
                {{ integrationName(integration, $t) }}
            </span>
            <span class="text-sm text-muted-foreground">
                {{ $t('integrations.coming_soon') }}
                <a
                    v-if="supportEmail"
                    :href="`mailto:${supportEmail}`"
                    class="text-foreground underline underline-offset-2 hover:no-underline"
                    >{{ supportEmail }}</a
                >
            </span>
        </span>
    </div>
</template>
