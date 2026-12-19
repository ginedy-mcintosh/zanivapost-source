<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

import ComingSoonIntegrationCard from '@/components/app/integrations/ComingSoonIntegrationCard.vue';
import IntegrationCard from '@/components/app/integrations/IntegrationCard.vue';
import SettingsLayout from '@/layouts/SettingsLayout.vue';
import type { IntegrationId } from '@/types/app/integration';

withDefaults(
    defineProps<{ integrations: IntegrationId[]; comingSoon?: IntegrationId[] }>(),
    { comingSoon: () => [] },
);
</script>

<template>
    <Head :title="$t('integrations.title')" />

    <SettingsLayout
        :title="$t('integrations.title')"
        :description="$t('integrations.description')"
    >
        <div class="grid gap-3 sm:grid-cols-2">
            <IntegrationCard v-for="id in integrations" :id="id" :key="id" />
            <ComingSoonIntegrationCard
                v-for="id in comingSoon"
                :id="id"
                :key="`soon-${id}`"
            />
        </div>
    </SettingsLayout>
</template>
