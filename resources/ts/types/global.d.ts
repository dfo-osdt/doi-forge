import type { LocalSignInUser } from '@/types/auth'

// Extend ImportMeta interface for Vite...
declare module 'vite/client' {
  interface ImportMetaEnv {
    readonly VITE_APP_NAME: string
    [key: string]: string | boolean | undefined
  }

  interface ImportMeta {
    readonly env: ImportMetaEnv
    readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>
  }
}

declare module '@inertiajs/core' {
  export interface InertiaConfig {
    sharedPageProps: {
      name: string
      locale: string
      auth: App.Data.Auth.AuthData
      sidebarOpen: boolean
      localSignInUsers: LocalSignInUser[] | null
      [key: string]: unknown
    }
    flashDataType: {
      /** When the User last signed in before this sign-in, as ISO 8601 (AC-09). */
      previousSignInAt?: string
    }
  }
}

declare module 'vue' {
  interface ComponentCustomProperties {
    $inertia: typeof Router
    $page: Page
    $headManager: ReturnType<typeof createHeadManager>
  }
}
