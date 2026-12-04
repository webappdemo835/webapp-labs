import Echo from 'laravel-echo'
import Pusher, { type ChannelAuthorizationCallback } from 'pusher-js'
import { ensureCsrf } from '../api/api.ts'

// Echo ในเบราว์เซอร์: เอกสารให้ตั้ง window.Pusher ก่อนสร้าง Echo
;(window as unknown as { Pusher: typeof Pusher }).Pusher = Pusher

const API = import.meta.env.VITE_API_URL ?? 'http://127.0.0.1:8000'

function readXsrf(): string | null {
  const hit = document.cookie.split('; ').find((c) => c.startsWith('XSRF-TOKEN='))
  return hit ? decodeURIComponent(hit.slice('XSRF-TOKEN='.length)) : null
}

// ขอสิทธิ์ช่องส่วนตัวด้วยคุกกี้เซสชัน Sanctum (SPA) — ต้อง credentials: 'include' + X-XSRF-TOKEN
export function createEcho(): Echo<'reverb'> {
  return new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST ?? '127.0.0.1',
    wsPort: Number(import.meta.env.VITE_REVERB_PORT ?? 8090),
    wssPort: Number(import.meta.env.VITE_REVERB_PORT ?? 443),
    // ค่าเริ่มต้น = ws ธรรมดา; ใน Codespaces ตั้ง VITE_REVERB_SCHEME=https เพื่อใช้ wss ที่พอร์ต 443 ของที่อยู่ที่ forward
    forceTLS: import.meta.env.VITE_REVERB_SCHEME === 'https',
    enabledTransports: ['ws', 'wss'],
    authorizer: (channel: { name: string }) => ({
      authorize: (socketId: string, callback: ChannelAuthorizationCallback) => {
        void (async () => {
          try {
            await ensureCsrf(new AbortController().signal)
            const res = await fetch(`${API}/api/broadcasting/auth`, {
              method: 'POST',
              credentials: 'include',
              headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': readXsrf() ?? '' },
              body: JSON.stringify({ socket_id: socketId, channel_name: channel.name }),
            })
            if (!res.ok) throw new Error(`auth ${res.status}`)
            callback(null, (await res.json()) as { auth: string })
          } catch (err) {
            callback(err as Error, null)
          }
        })()
      },
    }),
  })
}
