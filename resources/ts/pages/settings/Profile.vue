<script setup lang="ts">
import type { BreadcrumbItem } from '@/types'
import { Form, Head, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController'
import Heading from '@/components/Heading.vue'
import InputError from '@/components/InputError.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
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

const breadcrumbItems: BreadcrumbItem[] = [
  {
    title: 'Profile settings',
    href: edit(),
  },
]

const locales = [
  { value: 'en', label: 'English' },
  { value: 'fr', label: 'Français' },
]

const page = usePage()
const user = computed(() => page.props.auth.user)
</script>

<template>
  <AppLayout :breadcrumbs="breadcrumbItems">
    <Head title="Profile settings" />

    <h1 class="sr-only">
      Profile settings
    </h1>

    <SettingsLayout>
      <div v-if="user" class="flex flex-col space-y-6">
        <Heading
          variant="small"
          title="Profile information"
          description="Your name and email come from your organization's directory."
        />

        <div class="grid gap-2">
          <Label for="name">Name</Label>
          <Input
            id="name"
            class="mt-1 block w-full"
            :model-value="`${user.first_name} ${user.last_name}`"
            readonly
          />
        </div>

        <div class="grid gap-2">
          <Label for="email">Email address</Label>
          <Input
            id="email"
            type="email"
            class="mt-1 block w-full"
            :model-value="user.email"
            readonly
          />
        </div>

        <Form
          v-slot="{ errors, processing, recentlySuccessful }"
          v-bind="ProfileController.update.form()"
          class="space-y-6"
        >
          <div class="grid gap-2">
            <Label for="locale">Language</Label>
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
              Save
            </Button>

            <Transition
              enter-active-class="transition ease-in-out"
              enter-from-class="opacity-0"
              leave-active-class="transition ease-in-out"
              leave-to-class="opacity-0"
            >
              <p
                v-show="recentlySuccessful"
                class="text-sm text-neutral-600"
              >
                Saved.
              </p>
            </Transition>
          </div>
        </Form>
      </div>
    </SettingsLayout>
  </AppLayout>
</template>
