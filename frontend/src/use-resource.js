import { useEffect, useState } from 'react'
import { api } from './api'

export function useResource(path, pharmacy, load = api) {
  const [revision, setRevision] = useState(0)
  const [result, setResult] = useState({})
  const key = JSON.stringify([path, pharmacy, revision])
  useEffect(() => {
    if (!path) return
    const controller = new AbortController()
    load(path, { pharmacy, signal: controller.signal })
      .then(data => {
        if (!controller.signal.aborted) setResult({ key, data })
      })
      .catch(error => {
        if (!controller.signal.aborted) setResult({ key, error })
      })
    return () => controller.abort()
  }, [key, path, pharmacy, load])
  return {
    ...(result.key === key ? result : {}),
    busy: Boolean(path && result.key !== key),
    refresh: () => setRevision(value => value + 1),
  }
}
