// API tokenini saqlash. Standart holatda faqat sessionStorage (tab yopilsa o'chadi);
// "eslab qolish" belgilansa localStorage. Token React holatidan tashqarida turadi, shunda
// API klienti uni render'siz o'qiy oladi va 401 kelganda uni bekor qila oladi.

const KEY = 'flux.api-token'

export interface TokenSnapshot {
  token: string | null
  /** 401 sabab token bekor qilingan (login sahifasida xabar ko'rsatiladi). */
  expired: boolean
}

type Listener = () => void

function readStored(): string | null {
  try {
    return window.sessionStorage.getItem(KEY) ?? window.localStorage.getItem(KEY)
  } catch {
    // Storage bloklangan (maxfiy rejim va hokazo): token faqat xotirada yashaydi.
    return null
  }
}

function removeStored(): void {
  try {
    window.sessionStorage.removeItem(KEY)
    window.localStorage.removeItem(KEY)
  } catch {
    // e'tiborsiz
  }
}

let snapshot: TokenSnapshot = { token: readStored(), expired: false }
const listeners = new Set<Listener>()

function publish(next: TokenSnapshot): void {
  snapshot = next
  listeners.forEach((listener) => listener())
}

export const tokenStore = {
  getSnapshot: (): TokenSnapshot => snapshot,

  getToken: (): string | null => snapshot.token,

  subscribe(listener: Listener): () => void {
    listeners.add(listener)
    return () => {
      listeners.delete(listener)
    }
  },

  set(token: string, remember: boolean): void {
    removeStored()
    try {
      const storage = remember ? window.localStorage : window.sessionStorage
      storage.setItem(KEY, token)
    } catch {
      // saqlab bo'lmasa ham joriy sessiya ishlayveradi
    }
    publish({ token, expired: false })
  },

  clear(): void {
    removeStored()
    publish({ token: null, expired: false })
  },

  expire(): void {
    removeStored()
    publish({ token: null, expired: true })
  },
}
