// A module, so the declarations below augment these packages instead of replacing them.
export {}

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
      idleSignOut: App.Data.Auth.IdleSignOutData | null
      sidebarOpen: boolean
      localSignInUsers: App.Data.Auth.LocalSignInUserData[] | null
      [key: string]: unknown
    }
    flashDataType: {
      /** When the User last signed in before this sign-in, as ISO 8601 (AC-09). */
      previousSignInAt?: string
      /** Set when the idle timer signed the User out after inactivity (AC-12). */
      idleSignOut?: boolean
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
