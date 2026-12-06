import { createContext } from 'react'

export interface Notify {
  success: (text: string) => void
  error: (text: string) => void
  info: (text: string) => void
}

export const SnackbarContext = createContext<Notify | null>(null)
