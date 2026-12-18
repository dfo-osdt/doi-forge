<script setup lang="ts">
import type { BreadcrumbItem } from '@/types'
import { Form, Head, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController'
import Heading from '@/components/Heading.vue'
import InputError from '@/components/InputError.vue'
import { Button } from '@/components/ui/button'
import { Label } from '@/components/ui/label'
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select'
import AppLayout from '@/layouts/AppLayout.vue'
import SettingsLayout from '@/layouts/settings/Layout.vue'
import { edit } from '@/routes/profile'

const { t } = useI18n()

const breadcrumbItems = computed<BreadcrumbItem[]>(() => [
  {
    title: t('settings.profile.head'),
    href: edit(),
  },
])

const locales = [
  { value: 'en', label: 'English' },
  { value: 'fr', label: 'Français' },
]

const page = usePage()
const user = computed(() => page.props.auth.user)
</script>

<template>
  <AppLayout :breadcrumbs="breadcrumbItems">
    <Head :title="t('settings.profile.head')" />

    <h1 class="sr-only">
      {{ t('settings.profile.head') }}
    </h1>

    <SettingsLayout>
      <div v-if="user" class="flex flex-col space-y-6">
        <Heading
          variant="small"
          :title="t('settings.profile.title')"
          :description="t('settings.profile.description')"
        />

        <dl class="grid gap-4 text-sm" data-test="profile-from-directory">
          <div class="grid gap-1">
            <dt class="font-medium">
              {{ t('settings.profile.name') }}
            </dt>
            <dd class="text-muted-foreground">
              {{ user.first_name }} {{ user.last_name }}
            </dd>
          </div>
          <div class="grid gap-1">
            <dt class="font-medium">
              {{ t('settings.profile.email') }}
            </dt>
            <dd class="break-all text-muted-foreground">
              {{ user.email }}
            </dd>
          </div>
        </dl>

        <Form
          v-slot="{ errors, processing, recentlySuccessful }"
          v-bind="ProfileController.update.form()"
          class="space-y-6"
        >
          <div class="grid gap-2">
            <Label for="locale">{{ t('language.label') }}</Label>
            <!-- eslint-disable-next-line vuejs-accessibility/form-control-has-label -- Reka's Select root is not the control: the label points at SelectTrigger. -->
            <Select name="locale" :default-value="user.locale">
              <SelectTrigger id="locale" class="mt-1 w-full">
                <SelectValue />
              </SelectTrigger>
              <SelectContent>
                <SelectItem v-for="locale in locales" :key="locale.value" :value="locale.value">
                  {{ locale.label }}
                </SelectItem>
              </SelectContent>
            </Select>
            <InputError class="mt-2" :message="errors.locale" />
          </div>

          <div class="flex items-center gap-4">
            <Button
              :disabled="processing"
              data-test="update-profile-button"
            >
              {{ t('settings.profile.save') }}
            </Button>

            <Transition
              enter-active-class="transition ease-in-out"
              enter-from-class="opacity-0"
              leave-active-class="transition ease-in-out"
              leave-to-class="opacity-0"
            >
              <p
                v-show="recentlySuccessful"
                class="text-sm text-muted-foreground"
              >
                {{ t('settings.profile.saved') }}
              </p>
            </Transition>
          </div>
        </Form>
      </div>
    </SettingsLayout>
  </AppLayout>
</template>
