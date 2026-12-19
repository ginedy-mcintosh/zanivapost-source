<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import { Button } from '@/components/ui/button';
import AuthLayout from '@/layouts/AuthLayout.vue';

const page = usePage();
const supportEmail = computed(() => page.props.zaniva?.support_email ?? null);
</script>

<template>
    <AuthLayout
        :title="$t('auth.blocked_title')"
        :description="$t('auth.blocked_help')"
    >
        <Head :title="$t('auth.blocked_title')" />

        <Button v-if="supportEmail" as-child class="w-full">
            <a
                :href="`mailto:${supportEmail}`"
                data-testid="blocked-contact-support"
            >
                {{ $t('auth.blocked_contact') }}
            </a>
        </Button>
    </AuthLayout>
</template>
