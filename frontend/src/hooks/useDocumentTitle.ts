import { useEffect } from 'react'

const APP_NAME = 'Cars Shop'

/** Sets the browser tab title to "<title> · Cars Shop" while the calling page is mounted. */
export function useDocumentTitle(title: string) {
  useEffect(() => {
    document.title = title ? `${title} · ${APP_NAME}` : APP_NAME
  }, [title])
}
