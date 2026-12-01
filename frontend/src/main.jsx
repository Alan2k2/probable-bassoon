import React, { useEffect, useState } from 'react'
import { createRoot } from 'react-dom/client'
import './style.css'

const configuredBase = import.meta.env.VITE_CMS_URL?.replace(/\/+$/, '')
const base = configuredBase || (import.meta.env.DEV ? '' : undefined)
const slug = new URLSearchParams(location.search).get('page')

function Site() {
  const [result, setResult] = useState({ loading: true })

  useEffect(() => {
    const controller = new AbortController()
    async function load() {
      try {
        if (base === undefined) throw new Error('Set VITE_CMS_URL to the CMS backend URL and rebuild.')
        const response = await fetch(base + '/api/pages' + (slug ? '/' + encodeURIComponent(slug) : ''), {
          signal: controller.signal,
        })
        if (response.status === 404) throw new Error('Page not found.')
        if (!response.ok) throw new Error('Could not load content.')
        setResult({ content: await response.json() })
      } catch (error) {
        if (!controller.signal.aborted) setResult({ error: error.message })
      }
    }
    load()
    return () => controller.abort()
  }, [])

  return (
    <>
      <header><a href="/">Bassoon CMS</a></header>
      <main>
        {result.loading && <p role="status">Loading content…</p>}
        {result.error && <p role="alert">{result.error}</p>}
        {result.content && (slug ? (
          <article><h1>{result.content.title}</h1><p className="whitespace-pre-wrap break-words">{result.content.body}</p></article>
        ) : (
          <>
            <h1>Bassoon CMS</h1>
            {result.content.length === 0 && <p>There are no published pages yet.</p>}
            <ul>{result.content.map(page => <li key={page.slug}><a href={'/?page=' + encodeURIComponent(page.slug)}>{page.title}</a></li>)}</ul>
          </>
        ))}
      </main>
    </>
  )
}

createRoot(document.getElementById('root')).render(<Site />)
